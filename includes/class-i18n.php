<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bandeau en anglais sur les pages non françaises d'un site multilingue (Polylang ou WPML).
 * Sans extension de langues, rien ne change : les textes saisis dans les réglages s'affichent.
 */
class GCook_I18n {

	/** Textes du bandeau modifiables dans les réglages (version anglaise : même clé suffixée _en). */
	const EDITABLE = array( 'title', 'message', 'accept', 'refuse', 'customize', 'save', 'skip', 'reopen' );

	public static function is_multilingual() {
		return function_exists( 'pll_current_language' ) || defined( 'ICL_SITEPRESS_VERSION' );
	}

	/** Vrai quand la page en cours est dans une autre langue que le français. */
	public static function is_english() {
		$lang = '';
		if ( function_exists( 'pll_current_language' ) ) {
			$lang = (string) pll_current_language( 'slug' );
		} elseif ( defined( 'ICL_LANGUAGE_CODE' ) ) {
			$lang = (string) ICL_LANGUAGE_CODE;
		}
		return '' !== $lang && 'all' !== $lang && 0 !== strpos( $lang, 'fr' );
	}

	public static function defaults() {
		return array(
			'title_en'     => 'Your cookie choices',
			'message_en'   => 'This site uses cookies to measure its audience and to display external content such as videos or maps. You can accept all, reject all or choose service by service, and change your mind at any time.',
			'accept_en'    => 'Accept all',
			'refuse_en'    => 'Reject all',
			'customize_en' => 'Customise',
			'save_en'      => 'Save my choices',
			'skip_en'      => 'Continue without accepting',
			'reopen_en'    => 'Manage my cookies',
		);
	}

	/** Un texte modifiable du bandeau, dans la langue de la page. */
	public static function text( $key ) {
		return GCook_Options::get( self::is_english() ? $key . '_en' : $key );
	}

	/** Tous les textes du bandeau dans la langue de la page. */
	public static function texts() {
		$en  = self::is_english();
		$out = array();
		foreach ( self::EDITABLE as $k ) {
			$out[ $k ] = self::text( $k );
		}
		return $out + array(
			'policy'   => $en ? 'Cookie policy' : 'Politique de cookies',
			'privacy'  => $en ? 'Privacy policy' : 'Politique de confidentialité',
			'always'   => $en ? 'Always on' : 'Toujours actifs',
			'services' => $en ? 'Services:' : 'Services concernés :',
			'close'    => $en ? 'Close' : 'Fermer',
		);
	}

	/** Noms et descriptions des catégories dans la langue de la page. */
	public static function categories( array $cats ) {
		if ( ! self::is_english() ) {
			return $cats;
		}
		$en = array(
			'necessary' => array( 'Necessary', 'Required for the site to work and stay secure. They cannot be turned off.' ),
			'analytics' => array( 'Audience measurement', 'Help us understand which pages are visited and how the site is used, so we can improve it.' ),
			'marketing' => array( 'Advertising and social media', 'Let us measure how well our campaigns work and show you relevant ads.' ),
			'external'  => array( 'External content', 'Display videos, maps or reviews hosted by other services, which may set their own cookies.' ),
		);
		foreach ( $cats as $id => $cat ) {
			if ( isset( $en[ $id ] ) ) {
				$cats[ $id ]['label'] = $en[ $id ][0];
				$cats[ $id ]['desc']  = $en[ $id ][1];
			}
		}
		return $cats;
	}

	/** Traduction publiée d'une page dans la langue en cours, si Polylang en connaît une. */
	public static function page_id( $id ) {
		$tr = $id && function_exists( 'pll_get_post' ) ? (int) pll_get_post( $id ) : 0;
		return $tr && 'publish' === get_post_status( $tr ) ? $tr : $id;
	}
}
