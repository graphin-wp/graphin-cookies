<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocage préalable côté serveur : les scripts et iframes tiers sont neutralisés dans le HTML,
 * puis réactivés en JavaScript après consentement. Le HTML produit est identique pour tous
 * les visiteurs, ce qui le rend compatible avec les caches de page.
 */
class GCook_Blocker {

	private static $js_types = array( '', 'text/javascript', 'application/javascript', 'module', 'text/ecmascript', 'application/ecmascript' );

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'start' ), 99 );
	}

	public static function start() {
		if ( is_feed() || is_robots() || is_trackback() || is_embed() ) {
			return;
		}
		if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		if ( defined( 'GCOOK_DISABLE_BLOCKER' ) && GCOOK_DISABLE_BLOCKER ) {
			return;
		}
		if ( apply_filters( 'gcook_skip_blocker', false ) ) {
			return;
		}
		ob_start( array( __CLASS__, 'process' ) );
	}

	public static function process( $html ) {
		if ( ! is_string( $html ) || '' === $html ) {
			return $html;
		}
		if ( false === stripos( $html, '<html' ) && false === stripos( $html, '<body' ) ) {
			return $html;
		}
		foreach ( headers_list() as $h ) {
			if ( 0 === stripos( $h, 'content-type:' ) && false === stripos( $h, 'text/html' ) ) {
				return $html;
			}
		}

		$out = preg_replace_callback( '#<script\b([^>]*)>(.*?)</script\s*>#is', array( __CLASS__, 'script' ), $html );
		if ( null !== $out ) {
			$html = $out;
		}

		$out = preg_replace_callback( '#<iframe\b([^>]*)>(.*?)</iframe\s*>#is', array( __CLASS__, 'iframe' ), $html );
		if ( null !== $out ) {
			$html = $out;
		}

		// Pixel Meta en <noscript> : supprimé, il ne peut pas attendre un consentement.
		$out = preg_replace( '#<noscript>\s*<img\b[^>]*facebook\.com/tr[^>]*>\s*</noscript>#is', '', $html );
		if ( null !== $out ) {
			$html = $out;
		}

		return $html;
	}

	public static function attr( $attrs, $name ) {
		if ( preg_match( '/(?<![-\w])' . preg_quote( $name, '/' ) . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $attrs, $m ) ) {
			if ( isset( $m[3] ) && '' !== $m[3] ) {
				return $m[3];
			}
			if ( isset( $m[2] ) && '' !== $m[2] ) {
				return $m[2];
			}
			return $m[1];
		}
		return null;
	}

	private static function remove_attr( $attrs, $name ) {
		return preg_replace( '/\s(?<![-\w])' . preg_quote( $name, '/' ) . '\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $attrs );
	}

	public static function script( $m ) {
		$attrs   = $m[1];
		$content = $m[2];

		if ( false !== stripos( $attrs, 'data-gcook' ) ) {
			return $m[0];
		}
		$type = self::attr( $attrs, 'type' );
		$type = null === $type ? '' : strtolower( trim( $type ) );
		if ( ! in_array( $type, self::$js_types, true ) ) {
			return $m[0];
		}

		$cat = null;
		$src = self::attr( $attrs, 'src' );
		if ( null !== $src && '' !== $src ) {
			$cat = GCook_Services::match_url( html_entity_decode( $src ) );
		} elseif ( '' !== trim( $content ) ) {
			foreach ( GCook_Services::inline_markers() as $c => $markers ) {
				foreach ( $markers as $marker ) {
					if ( false !== strpos( $content, $marker ) ) {
						$cat = $c;
						break 2;
					}
				}
			}
		}
		if ( null === $cat ) {
			return $m[0];
		}

		$attrs = self::remove_attr( $attrs, 'type' );
		return '<script type="text/plain" data-gcook="' . esc_attr( $cat ) . '" data-gcook-type="' . esc_attr( $type ) . '"' . $attrs . '>' . $content . '</script>';
	}

	public static function iframe( $m ) {
		$attrs = $m[1];
		if ( false !== stripos( $attrs, 'data-gcook' ) ) {
			return $m[0];
		}
		$src      = self::attr( $attrs, 'src' );
		$data_src = self::attr( $attrs, 'data-src' );
		$check    = ( null !== $src && 'about:blank' !== $src && '' !== $src ) ? $src : $data_src;
		if ( null === $check || '' === $check ) {
			return $m[0];
		}
		$check = html_entity_decode( $check );
		$cat   = GCook_Services::match_url( $check );
		if ( null === $cat ) {
			return $m[0];
		}

		$new = $attrs;
		if ( null !== $src ) {
			$new = self::remove_attr( $new, 'src' );
			$new .= ' data-gcook-src="' . esc_attr( html_entity_decode( $src ) ) . '"';
		}
		if ( null !== $data_src ) {
			$new = self::remove_attr( $new, 'data-src' );
			$new .= ' data-gcook-datasrc="' . esc_attr( html_entity_decode( $data_src ) ) . '"';
			if ( null === $src ) {
				$new .= ' data-gcook-src="' . esc_attr( html_entity_decode( $data_src ) ) . '"';
			}
		}
		$new = self::remove_attr( $new, 'srcdoc' );
		$new .= ' data-gcook="' . esc_attr( $cat ) . '" srcdoc="' . esc_attr( self::placeholder( GCook_Services::name_for_url( $check ), $cat ) ) . '"';

		return '<iframe' . $new . '>' . $m[2] . '</iframe>';
	}

	/**
	 * Contenu affiché à la place d'une iframe bloquée. Le même gabarit sert au JavaScript.
	 */
	public static function placeholder_template() {
		$p    = GCook_Colors::palette();
		$css  = 'html,body{margin:0;height:100%;}body{display:flex;align-items:center;justify-content:center;background:' . $p['soft'] . ';color:' . $p['text'] . ';font:15px/1.45 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Helvetica,Arial,sans-serif;text-align:center;}';
		$css .= '.w{padding:16px;max-width:420px;}p{margin:0 0 12px;}button{cursor:pointer;border:0;border-radius:3px;padding:10px 16px;background:' . $p['primary'] . ';color:' . $p['on_primary'] . ';font:inherit;font-weight:600;}a{display:inline-block;margin-top:10px;color:' . $p['text'] . ';font-size:13px;}';
		$en   = GCook_I18n::is_english();
		$text = $en ? 'This content is provided by <strong>{service}</strong>, which may set cookies.' : 'Ce contenu est fourni par <strong>{service}</strong>, qui peut déposer des cookies.';
		$ok   = $en ? 'Allow and show' : 'Autoriser et afficher';
		$more = $en ? 'Cookie settings' : 'Paramétrer mes cookies';
		return '<!doctype html><html lang="' . ( $en ? 'en' : 'fr' ) . '"><head><meta charset="utf-8"><style>' . $css . '</style></head><body><div class="w"><p>' . $text . '</p><button type="button" onclick="try{parent.GCook.grant(\'{cat}\')}catch(e){}">' . $ok . '</button><br><a href="#" onclick="try{parent.GCook.open()}catch(e){};return false;">' . $more . '</a></div></body></html>';
	}

	public static function placeholder( $service, $cat ) {
		return str_replace( array( '{service}', '{cat}' ), array( esc_html( $service ), esc_js( $cat ) ), self::placeholder_template() );
	}
}
