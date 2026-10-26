<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Catégories et services connus, motifs de blocage.
 */
class GCook_Services {

	public static function categories() {
		return array(
			'necessary' => array(
				'label'    => 'Nécessaires',
				'desc'     => 'Indispensables au fonctionnement du site et à sa sécurité. Ils ne peuvent pas être désactivés.',
				'required' => true,
			),
			'analytics' => array(
				'label'    => 'Mesure d’audience',
				'desc'     => 'Nous aident à savoir quelles pages sont consultées et comment le site est utilisé, pour l’améliorer.',
				'required' => false,
			),
			'marketing' => array(
				'label'    => 'Publicité et réseaux sociaux',
				'desc'     => 'Permettent de mesurer l’efficacité de nos campagnes et de vous proposer des publicités adaptées.',
				'required' => false,
			),
			'external'  => array(
				'label'    => 'Contenus externes',
				'desc'     => 'Affichent des vidéos, des cartes ou des avis hébergés par d’autres services, qui peuvent déposer leurs propres cookies.',
				'required' => false,
			),
		);
	}

	/**
	 * Tous les services connus.
	 * key => [name, cat, provider, cookies, duration, purpose, privacy, patterns, inline, option]
	 */
	public static function catalog() {
		return array(
			'gcook'      => array(
				'name'     => 'Graph’in Cookies',
				'cat'      => 'necessary',
				'provider' => 'Ce site',
				'cookies'  => 'gcook_consent',
				'duration' => '%duree%',
				'purpose'  => 'Mémorise vos choix concernant les cookies.',
				'privacy'  => '',
				'patterns' => array(),
				'inline'   => array(),
				'option'   => null,
			),
			'recaptcha'  => array(
				'name'     => 'Google reCAPTCHA',
				'cat'      => 'necessary',
				'provider' => 'Google Ireland Limited',
				'cookies'  => '_GRECAPTCHA',
				'duration' => '6 mois',
				'purpose'  => 'Protège les formulaires contre les envois automatisés (spam).',
				'privacy'  => 'https://policies.google.com/privacy?hl=fr',
				'patterns' => array(),
				'inline'   => array(),
				'option'   => 'svc_recaptcha',
			),
			'ga4'        => array(
				'name'     => 'Google Analytics',
				'cat'      => 'analytics',
				'provider' => 'Google Ireland Limited',
				'cookies'  => '_ga, _ga_*',
				'duration' => '13 mois',
				'purpose'  => 'Statistiques de fréquentation du site.',
				'privacy'  => 'https://policies.google.com/privacy?hl=fr',
				'patterns' => array( 'google-analytics.com', 'analytics.google.com', 'googletagmanager.com/gtag/js' ),
				'inline'   => array( 'gtag(', 'google-analytics.com', 'GoogleAnalyticsObject' ),
				'option'   => 'always',
			),
			'gtm'        => array(
				'name'     => 'Google Tag Manager',
				'cat'      => 'analytics',
				'provider' => 'Google Ireland Limited',
				'cookies'  => 'Selon les balises configurées',
				'duration' => '13 mois maximum',
				'purpose'  => 'Chargement des outils de mesure configurés par le site.',
				'privacy'  => 'https://policies.google.com/privacy?hl=fr',
				'patterns' => array( 'googletagmanager.com/gtm.js', 'googletagmanager.com/ns.html' ),
				'inline'   => array( 'googletagmanager.com/gtm.js', 'gtm.start' ),
				'option'   => 'always',
			),
			'meta'       => array(
				'name'     => 'Pixel Meta (Facebook, Instagram)',
				'cat'      => 'marketing',
				'provider' => 'Meta Platforms Ireland Limited',
				'cookies'  => '_fbp, _fbc',
				'duration' => '3 mois',
				'purpose'  => 'Mesure des campagnes publicitaires sur Facebook et Instagram.',
				'privacy'  => 'https://www.facebook.com/privacy/policy/',
				'patterns' => array( 'connect.facebook.net', 'facebook.com/tr' ),
				'inline'   => array( 'fbq(', 'connect.facebook.net' ),
				'option'   => 'always',
			),
			'youtube'    => array(
				'name'     => 'YouTube',
				'cat'      => 'external',
				'provider' => 'Google Ireland Limited',
				'cookies'  => 'YSC, VISITOR_INFO1_LIVE, PREF',
				'duration' => '6 mois',
				'purpose'  => 'Lecture des vidéos intégrées.',
				'privacy'  => 'https://policies.google.com/privacy?hl=fr',
				'patterns' => array( 'youtube.com', 'youtube-nocookie.com', 'youtu.be', 'ytimg.com' ),
				'inline'   => array(),
				'option'   => 'svc_youtube',
			),
			'vimeo'      => array(
				'name'     => 'Vimeo',
				'cat'      => 'external',
				'provider' => 'Vimeo.com, Inc.',
				'cookies'  => 'vuid, __cf_bm',
				'duration' => '2 ans',
				'purpose'  => 'Lecture des vidéos intégrées.',
				'privacy'  => 'https://vimeo.com/privacy',
				'patterns' => array( 'player.vimeo.com', 'vimeocdn.com' ),
				'inline'   => array(),
				'option'   => 'svc_vimeo',
			),
			'maps'       => array(
				'name'     => 'Google Maps',
				'cat'      => 'external',
				'provider' => 'Google Ireland Limited',
				'cookies'  => 'NID',
				'duration' => '6 mois',
				'purpose'  => 'Affichage des cartes interactives.',
				'privacy'  => 'https://policies.google.com/privacy?hl=fr',
				'patterns' => array( 'maps.googleapis.com', 'maps.google.', 'google.com/maps', 'google.fr/maps', 'maps.gstatic.com' ),
				'inline'   => array(),
				'option'   => 'svc_maps',
			),
			'trustindex' => array(
				'name'     => 'Trustindex',
				'cat'      => 'external',
				'provider' => 'Trustindex Kft.',
				'cookies'  => 'Aucun cookie publicitaire connu',
				'duration' => 'Session',
				'purpose'  => 'Affichage des avis Google.',
				'privacy'  => 'https://www.trustindex.io/privacy-policy/',
				'patterns' => array( 'trustindex.io' ),
				'inline'   => array(),
				'option'   => 'svc_trustindex',
			),
		);
	}

	/**
	 * Services actifs pour ce site.
	 */
	public static function active() {
		$opts = GCook_Options::all();
		$out  = array();
		foreach ( self::catalog() as $key => $svc ) {
			$opt = $svc['option'];
			if ( null === $opt ) {
				$out[ $key ] = $svc;
			} elseif ( 'always' === $opt ) {
				$out[ $key ] = $svc;
			} elseif ( ! empty( $opts[ $opt ] ) ) {
				$out[ $key ] = $svc;
			}
		}
		$months = (int) $opts['duration_months'];
		$out['gcook']['duration'] = $months . ' mois';
		return $out;
	}

	/**
	 * Services réellement présents à mentionner dans la politique (GA/GTM/Meta seulement si configurés).
	 */
	public static function for_policy() {
		$opts   = GCook_Options::all();
		$active = self::active();
		$extra  = ( '' !== trim( $opts['extra_head_code'] . $opts['extra_body_code'] ) );
		$code   = $opts['extra_head_code'] . $opts['extra_body_code'];

		$has_ga   = ! empty( $opts['ga4_id'] ) || ! empty( $opts['gtm_id'] ) || ! empty( $opts['declare_ga'] ) || ( $extra && false !== stripos( $code, 'gtag' ) );
		$has_gtm  = ! empty( $opts['gtm_id'] ) || ( $extra && false !== stripos( $code, 'gtm.js' ) );
		$has_meta = ! empty( $opts['meta_pixel_id'] ) || ! empty( $opts['declare_meta'] ) || ( $extra && false !== stripos( $code, 'fbq(' ) );

		if ( ! $has_ga ) {
			unset( $active['ga4'] );
		}
		if ( ! $has_gtm ) {
			unset( $active['gtm'] );
		}
		if ( ! $has_meta ) {
			unset( $active['meta'] );
		}
		return $active;
	}

	/**
	 * Motifs d'URL par catégorie (scripts et iframes).
	 */
	public static function patterns() {
		$out = array(
			'analytics' => array(),
			'marketing' => array(),
			'external'  => array(),
		);
		foreach ( self::active() as $svc ) {
			if ( isset( $out[ $svc['cat'] ] ) ) {
				foreach ( $svc['patterns'] as $p ) {
					$out[ $svc['cat'] ][] = $p;
				}
			}
		}
		foreach ( self::custom() as $row ) {
			$out[ $row['cat'] ][] = $row['pattern'];
		}
		foreach ( $out as $k => $v ) {
			$out[ $k ] = array_values( array_unique( $v ) );
		}
		return $out;
	}

	/**
	 * Marqueurs de scripts en ligne par catégorie.
	 */
	public static function inline_markers() {
		$out = array(
			'analytics' => array(),
			'marketing' => array(),
		);
		foreach ( self::active() as $svc ) {
			if ( isset( $out[ $svc['cat'] ] ) ) {
				foreach ( $svc['inline'] as $p ) {
					$out[ $svc['cat'] ][] = $p;
				}
			}
		}
		return $out;
	}

	/**
	 * Lignes « domaine | catégorie » saisies dans les réglages.
	 */
	public static function custom() {
		$raw  = (string) GCook_Options::get( 'custom_patterns' );
		$rows = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
			$line = trim( $line );
			if ( '' === $line || 0 === strpos( $line, '#' ) ) {
				continue;
			}
			$parts   = array_map( 'trim', explode( '|', $line ) );
			$pattern = $parts[0];
			$cat     = isset( $parts[1] ) ? strtolower( $parts[1] ) : 'marketing';
			if ( ! in_array( $cat, array( 'analytics', 'marketing', 'external' ), true ) ) {
				$cat = 'marketing';
			}
			if ( '' !== $pattern ) {
				$rows[] = array(
					'pattern' => $pattern,
					'cat'     => $cat,
				);
			}
		}
		return $rows;
	}

	/**
	 * Nom lisible du service correspondant à une URL.
	 */
	public static function name_for_url( $url ) {
		foreach ( self::active() as $svc ) {
			foreach ( $svc['patterns'] as $p ) {
				if ( false !== stripos( $url, $p ) ) {
					return $svc['name'];
				}
			}
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		return $host ? $host : 'un service externe';
	}

	/**
	 * Catégorie correspondant à une URL, ou null.
	 */
	public static function match_url( $url ) {
		if ( '' === (string) $url ) {
			return null;
		}
		foreach ( self::patterns() as $cat => $list ) {
			foreach ( $list as $p ) {
				if ( false !== stripos( $url, $p ) ) {
					return $cat;
				}
			}
		}
		return null;
	}
}
