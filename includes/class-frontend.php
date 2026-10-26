<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GCook_Frontend {

	const SAFE_ATTRS = 'data-gcook-skip data-two-no-delay data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1" data-pagespeed-no-defer nowprocket';

	public static function init() {
		add_action( 'wp_head', array( __CLASS__, 'head_early' ), -1000 );
		add_action( 'wp_head', array( __CLASS__, 'head_tags' ), 2 );
		add_action( 'wp_footer', array( __CLASS__, 'footer_tags' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'tag_attrs' ), 10, 2 );

		// Exclusions pour les extensions d'optimisation (sans effet si elles sont absentes).
		$exclude = function ( $list ) {
			$list   = (array) $list;
			$list[] = 'graphin-cookies';
			$list[] = 'GCOOK_CFG';
			$list[] = 'gcook';
			return $list;
		};
		add_filter( 'rocket_delay_js_exclusions', $exclude );
		add_filter( 'rocket_exclude_defer_js', $exclude );
		add_filter( 'rocket_exclude_js', $exclude );
		add_filter( 'rocket_excluded_inline_js_content', $exclude );
		add_filter( 'litespeed_optm_js_defer_exc', $exclude );
		add_filter( 'litespeed_optimize_js_excludes', $exclude );
		add_filter( 'autoptimize_filter_js_exclude', array( __CLASS__, 'autoptimize' ) );
		add_filter( 'sgo_javascript_combine_excluded_inline_content', $exclude );
		add_filter( 'sgo_js_async_exclude', $exclude );
	}

	public static function autoptimize( $list ) {
		return trim( (string) $list . ', graphin-cookies, GCOOK_CFG', ', ' );
	}

	public static function config() {
		$o    = GCook_Options::all();
		$cats = array();
		$svcs = GCook_Services::for_policy();
		foreach ( GCook_Services::categories() as $id => $cat ) {
			$names = array();
			foreach ( $svcs as $svc ) {
				if ( $svc['cat'] === $id ) {
					$names[] = $svc['name'];
				}
			}
			$cats[] = array(
				'id'       => $id,
				'label'    => $cat['label'],
				'desc'     => $cat['desc'],
				'required' => $cat['required'],
				'services' => $names,
			);
		}

		return array(
			'rev'       => (int) $o['revision'],
			'months'    => max( 1, min( 13, (int) $o['duration_months'] ) ),
			'cats'      => $cats,
			'patterns'  => GCook_Services::patterns(),
			'layout'    => in_array( $o['layout'], array( 'bar', 'box', 'modal' ), true ) ? $o['layout'] : 'box',
			'reopenBtn' => (bool) $o['reopen_button'],
			'log'       => (bool) $o['log_enabled'],
			'ajax'      => admin_url( 'admin-ajax.php' ),
			'policy'    => GCook_Options::page_url( 'policy_page' ),
			'privacy'   => GCook_Options::page_url( 'privacy_page' ),
			'ph'        => GCook_Blocker::placeholder_template(),
			't'         => array(
				'title'     => $o['title'],
				'message'   => $o['message'],
				'accept'    => $o['accept'],
				'refuse'    => $o['refuse'],
				'customize' => $o['customize'],
				'save'      => $o['save'],
				'skip'      => $o['skip'],
				'reopen'    => $o['reopen'],
				'policy'    => 'Politique de cookies',
				'privacy'   => 'Politique de confidentialité',
				'always'    => 'Toujours actifs',
				'services'  => 'Services concernés :',
				'close'     => 'Fermer',
			),
		);
	}

	public static function head_early() {
		$json = wp_json_encode( self::config(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
		$js   = file_get_contents( GCOOK_DIR . 'assets/head.js' ); // phpcs:ignore
		echo "<script id=\"graphin-cookies-head\" " . self::SAFE_ATTRS . ">window.GCOOK_CFG=" . $json . ";\n" . $js . "</script>\n"; // phpcs:ignore
	}

	public static function assets() {
		wp_enqueue_style( 'graphin-cookies', GCOOK_URL . 'assets/banner.css', array(), GCOOK_VERSION );
		wp_add_inline_style( 'graphin-cookies', GCook_Colors::css_vars() );
		wp_enqueue_script( 'graphin-cookies', GCOOK_URL . 'assets/banner.js', array(), GCOOK_VERSION, true );
	}

	public static function tag_attrs( $tag, $handle ) {
		if ( 'graphin-cookies' === $handle && false === strpos( $tag, 'data-gcook-skip' ) ) {
			$tag = str_replace( '<script ', '<script ' . self::SAFE_ATTRS . ' ', $tag );
		}
		return $tag;
	}

	private static function blocked( $code, $cat ) {
		return '<script type="text/plain" data-gcook="' . esc_attr( $cat ) . '" data-gcook-type="">' . $code . '</script>' . "\n";
	}

	private static function blocked_src( $src, $cat ) {
		return '<script type="text/plain" data-gcook="' . esc_attr( $cat ) . '" data-gcook-type="" async src="' . esc_url( $src ) . '"></script>' . "\n";
	}

	public static function head_tags() {
		$o = GCook_Options::all();

		$gtm = strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $o['gtm_id'] ) );
		if ( $gtm ) {
			echo self::blocked( "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . esc_js( $gtm ) . "');", 'analytics' ); // phpcs:ignore
		}

		$ga = strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $o['ga4_id'] ) );
		if ( $ga ) {
			echo self::blocked_src( 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( $ga ), 'analytics' ); // phpcs:ignore
			echo self::blocked( "window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . esc_js( $ga ) . "');", 'analytics' ); // phpcs:ignore
		}

		$px = preg_replace( '/[^0-9]/', '', (string) $o['meta_pixel_id'] );
		if ( $px ) {
			echo self::blocked( "!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','" . esc_js( $px ) . "');fbq('track','PageView');", 'marketing' ); // phpcs:ignore
		}

		if ( '' !== trim( (string) $o['extra_head_code'] ) ) {
			echo self::convert_code( $o['extra_head_code'], $o['extra_code_cat'] ); // phpcs:ignore
		}
	}

	public static function footer_tags() {
		$o = GCook_Options::all();
		if ( '' !== trim( (string) $o['extra_body_code'] ) ) {
			echo self::convert_code( $o['extra_body_code'], $o['extra_code_cat'] ); // phpcs:ignore
		}
	}

	/**
	 * Code collé dans les réglages : chaque <script> est bloqué jusqu'au consentement.
	 */
	public static function convert_code( $code, $cat ) {
		if ( ! in_array( $cat, array( 'analytics', 'marketing', 'external' ), true ) ) {
			$cat = 'analytics';
		}
		$code = preg_replace( '#<noscript\b[^>]*>.*?</noscript\s*>#is', '', (string) $code );
		if ( false === stripos( $code, '<script' ) ) {
			return self::blocked( $code, $cat );
		}
		$out = preg_replace_callback(
			'#<script\b([^>]*)>(.*?)</script\s*>#is',
			function ( $m ) use ( $cat ) {
				$attrs = $m[1];
				$type  = GCook_Blocker::attr( $attrs, 'type' );
				$type  = null === $type ? '' : strtolower( trim( $type ) );
				if ( ! in_array( $type, array( '', 'text/javascript', 'application/javascript', 'module' ), true ) ) {
					return $m[0];
				}
				$attrs = preg_replace( '/\stype\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $attrs );
				return '<script type="text/plain" data-gcook="' . esc_attr( $cat ) . '" data-gcook-type="' . esc_attr( $type ) . '"' . $attrs . '>' . $m[2] . '</script>';
			},
			$code
		);
		return ( null === $out ? '' : $out ) . "\n";
	}
}
