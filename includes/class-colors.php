<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lecture des couleurs du site : Enfold d'abord, puis theme.json, puis Customizer.
 */
class GCook_Colors {

	public static function palette() {
		$opts = GCook_Options::all();

		if ( 'manual' === $opts['color_mode'] ) {
			$p = array(
				'bg'      => $opts['color_bg'],
				'text'    => $opts['color_text'],
				'primary' => $opts['color_primary'],
				'border'  => $opts['color_border'],
				'source'  => 'manuel',
			);
		} else {
			$p = self::detect();
		}

		$p['bg']      = self::hex( $p['bg'], '#ffffff' );
		$p['text']    = self::hex( $p['text'], '#222222' );
		$p['primary'] = self::hex( $p['primary'], '#2271b1' );
		$p['border']  = self::hex( $p['border'], self::mix( $p['text'], $p['bg'], 0.15 ) );

		// Couleur d'accent : la première couleur vraiment colorée et lisible sur le fond.
		// (Enfold met souvent un gris en « primary » et la couleur de marque en « secondary ».)
		$candidates = array( $p['primary'] );
		if ( ! empty( $p['candidates'] ) && 'manual' !== $opts['color_mode'] ) {
			$candidates = array_merge( $candidates, (array) $p['candidates'] );
		}
		$accent = '';
		foreach ( $candidates as $c ) {
			$c = self::hex( $c, '' );
			if ( '' !== $c && self::saturation( $c ) >= 0.25 && self::contrast( $c, $p['bg'] ) >= 2 ) {
				$accent = $c;
				break;
			}
		}
		if ( '' === $accent ) {
			$accent = self::contrast( $p['primary'], $p['bg'] ) >= 1.6 ? $p['primary'] : $p['text'];
		}
		if ( 'manual' === $opts['color_mode'] ) {
			$accent = $p['primary'];
		}
		$p['primary'] = $accent;

		// Texte lisible : on fonce (ou éclaircit) jusqu'à un contraste de 4,5:1.
		$target = self::lum( $p['bg'] ) > 0.4 ? '#000000' : '#ffffff';
		for ( $i = 0; $i < 10 && self::contrast( $p['text'], $p['bg'] ) < 4.5; $i++ ) {
			$p['text'] = self::mix( $p['text'], $target, 0.2 );
		}

		// Texte des boutons : blanc dès que c'est lisible (texte en gras), comme le font les thèmes.
		$p['on_primary'] = self::contrast( '#ffffff', $p['primary'] ) >= 3 ? '#ffffff' : '#111111';
		$p['muted']      = self::mix( $p['text'], $p['bg'], 0.25 );
		if ( self::contrast( $p['muted'], $p['bg'] ) < 4.5 ) {
			$p['muted'] = $p['text'];
		}
		$p['soft']       = self::mix( $p['primary'], $p['bg'], 0.92 );

		return $p;
	}

	public static function detect() {
		$enfold = self::from_enfold();
		if ( $enfold ) {
			return $enfold;
		}
		$json = self::from_theme_json();
		if ( $json ) {
			return $json;
		}
		$bg = get_theme_mod( 'background_color', 'ffffff' );
		return array(
			'bg'      => '#' . ltrim( (string) $bg, '#' ),
			'text'    => '#222222',
			'primary' => '#2271b1',
			'border'  => '',
			'source'  => 'Customizer',
		);
	}

	private static function enfold_option( $key ) {
		if ( function_exists( 'avia_get_option' ) ) {
			$v = avia_get_option( $key );
			if ( is_string( $v ) && '' !== $v ) {
				return $v;
			}
		}
		$names = array( 'avia_options_enfold_child', 'avia_options_enfold' );
		$theme = wp_get_theme();
		if ( $theme && $theme->get_stylesheet() ) {
			array_unshift( $names, 'avia_options_' . strtolower( $theme->get_stylesheet() ) );
		}
		foreach ( $names as $name ) {
			$all = get_option( $name );
			if ( is_array( $all ) && isset( $all['avia'][ $key ] ) && '' !== $all['avia'][ $key ] ) {
				return $all['avia'][ $key ];
			}
		}
		return '';
	}

	private static function from_enfold() {
		$theme  = wp_get_theme();
		$is_enf = $theme && ( 'enfold' === strtolower( $theme->get_template() ) || function_exists( 'avia_get_option' ) );
		if ( ! $is_enf ) {
			return null;
		}
		$bg      = self::enfold_option( 'colorset-main_color-bg' );
		$text    = self::enfold_option( 'colorset-main_color-color' );
		$primary = self::enfold_option( 'colorset-main_color-primary' );
		$border  = self::enfold_option( 'colorset-main_color-border' );
		if ( '' === $primary && '' === $bg ) {
			return null;
		}
		return array(
			'bg'      => $bg,
			'text'    => $text,
			'primary' => $primary,
			'border'  => $border,
			'candidates' => array(
				self::enfold_option( 'colorset-main_color-secondary' ),
				self::enfold_option( 'colorset-header_color-primary' ),
				self::enfold_option( 'colorset-main_color-heading' ),
			),
			'source'  => 'Enfold',
		);
	}

	private static function from_theme_json() {
		if ( ! function_exists( 'wp_get_global_settings' ) ) {
			return null;
		}
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		if ( empty( $palette ) || ! is_array( $palette ) ) {
			return null;
		}
		$map = array();
		foreach ( $palette as $c ) {
			if ( isset( $c['slug'], $c['color'] ) ) {
				$map[ $c['slug'] ] = $c['color'];
			}
		}
		$pick = function ( $slugs ) use ( $map ) {
			foreach ( $slugs as $s ) {
				if ( isset( $map[ $s ] ) ) {
					return $map[ $s ];
				}
			}
			return '';
		};
		$primary = $pick( array( 'primary', 'accent', 'accent-1', 'secondary' ) );
		if ( '' === $primary ) {
			return null;
		}
		return array(
			'bg'      => $pick( array( 'base', 'background', 'white' ) ),
			'text'    => $pick( array( 'contrast', 'foreground', 'black', 'text' ) ),
			'primary' => $primary,
			'border'  => '',
			'source'  => 'theme.json',
		);
	}

	public static function hex( $v, $fallback ) {
		$v = trim( (string) $v );
		if ( preg_match( '/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', $v, $m ) ) {
			$h = $m[1];
			if ( 3 === strlen( $h ) ) {
				$h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
			}
			return '#' . strtolower( $h );
		}
		return $fallback;
	}

	private static function rgb( $hex ) {
		$hex = ltrim( $hex, '#' );
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	public static function saturation( $hex ) {
		$rgb = self::rgb( $hex );
		$max = max( $rgb ) / 255;
		$min = min( $rgb ) / 255;
		if ( $max === $min ) {
			return 0;
		}
		$l = ( $max + $min ) / 2;
		return ( $max - $min ) / ( 1 - abs( 2 * $l - 1 ) );
	}

	private static function lum( $hex ) {
		$out = array();
		foreach ( self::rgb( $hex ) as $c ) {
			$c     = $c / 255;
			$out[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $out[0] + 0.7152 * $out[1] + 0.0722 * $out[2];
	}

	public static function contrast( $a, $b ) {
		$la = self::lum( $a );
		$lb = self::lum( $b );
		return ( max( $la, $lb ) + 0.05 ) / ( min( $la, $lb ) + 0.05 );
	}

	public static function mix( $a, $b, $weight_b ) {
		$ra  = self::rgb( self::hex( $a, '#000000' ) );
		$rb  = self::rgb( self::hex( $b, '#ffffff' ) );
		$out = '#';
		for ( $i = 0; $i < 3; $i++ ) {
			$out .= str_pad( dechex( (int) round( $ra[ $i ] * ( 1 - $weight_b ) + $rb[ $i ] * $weight_b ) ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	public static function css_vars() {
		$p = self::palette();
		return ':root{--gcook-bg:' . $p['bg'] . ';--gcook-text:' . $p['text'] . ';--gcook-primary:' . $p['primary'] . ';--gcook-on-primary:' . $p['on_primary'] . ';--gcook-border:' . $p['border'] . ';--gcook-muted:' . $p['muted'] . ';--gcook-soft:' . $p['soft'] . ';}';
	}
}
