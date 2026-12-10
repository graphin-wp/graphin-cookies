<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GCook_Options {

	const KEY = 'gcook_settings';

	private static $cache = null;

	public static function defaults() {
		return GCook_I18n::defaults() + array(
			'title'            => 'Vos choix en matière de cookies',
			'message'          => 'Ce site utilise des cookies pour mesurer son audience et afficher certains contenus externes comme les vidéos ou les cartes. Vous pouvez tout accepter, tout refuser ou choisir service par service. Vous pourrez changer d’avis à tout moment.',
			'accept'           => 'Tout accepter',
			'refuse'           => 'Tout refuser',
			'customize'        => 'Personnaliser',
			'save'             => 'Enregistrer mes choix',
			'skip'             => 'Continuer sans accepter',
			'reopen'           => 'Gérer mes cookies',
			'layout'           => 'box',
			'reopen_button'    => 1,
			'color_mode'       => 'auto',
			'color_bg'         => '#ffffff',
			'color_text'       => '#222222',
			'color_primary'    => '#2271b1',
			'color_border'     => '#e1e1e1',
			'duration_months'  => 6,
			'revision'         => 1,
			'policy_page'      => 0,
			'ga4_id'           => '',
			'gtm_id'           => '',
			'meta_pixel_id'    => '',
			'declare_ga'       => 0,
			'declare_meta'     => 0,
			'svc_youtube'      => 1,
			'svc_vimeo'        => 1,
			'svc_maps'         => 1,
			'svc_trustindex'   => 1,
			'svc_recaptcha'    => 1,
			'custom_patterns'  => '',
			'extra_head_code'  => '',
			'extra_body_code'  => '',
			'extra_code_cat'   => 'analytics',
			'log_enabled'      => 1,
			'log_months'       => 13,
		);
	}

	public static function all() {
		if ( null === self::$cache ) {
			$saved = get_option( self::KEY, array() );
			if ( ! is_array( $saved ) ) {
				$saved = array();
			}
			self::$cache = array_merge( self::defaults(), $saved );
		}
		return self::$cache;
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function update( array $values ) {
		$current = get_option( self::KEY, array() );
		if ( ! is_array( $current ) ) {
			$current = array();
		}
		$new = array_merge( self::defaults(), $current, $values );
		update_option( self::KEY, $new, true );
		self::$cache = null;
	}

	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Page confidentialité choisie dans Cookies 1.0, reprise une fois par la
	 * fiche d'identité si elle diffère de celle de WordPress.
	 */
	public static function legacy_identity( $values ) {
		$saved = get_option( self::KEY, array() );
		if ( is_array( $saved ) && ! empty( $saved['privacy_page'] ) && (int) $saved['privacy_page'] !== (int) get_option( 'wp_page_for_privacy_policy', 0 ) ) {
			$values['privacy_page'] = (int) $saved['privacy_page'];
		}
		return $values;
	}

	/** Adresse d'une page : politique de cookies ici, pages légales dans la fiche d'identité commune. */
	public static function page_url( $key ) {
		$identity = in_array( $key, array( 'privacy_page', 'legal_page' ), true );
		$id       = GCook_I18n::page_id( (int) ( $identity ? Graphin_Identity::get( $key, 0 ) : self::get( $key ) ) );
		return $id && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
	}
}
