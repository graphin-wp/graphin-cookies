<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Test ajouté à Santé du site : il confirme que le consentement est géré, sans jamais signaler d'erreur critique.
 */
class GCook_Health {

	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'register' ) );
	}

	public static function register( $tests ) {
		$tests['direct']['graphin_cookies'] = array(
			'label' => 'Consentement aux cookies',
			'test'  => array( __CLASS__, 'test' ),
		);
		return $tests;
	}

	public static function test() {
		$policy = GCook_Options::page_url( 'policy_page' );
		$ok     = '' !== $policy;
		return array(
			'label'       => $ok ? 'Le consentement aux cookies est géré par Graph’in Cookies' : 'Aucune page de politique de cookies n’est reliée au bandeau',
			'status'      => $ok ? 'good' : 'recommended',
			'badge'       => array(
				'label' => 'Confidentialité',
				'color' => 'blue',
			),
			'description' => $ok
				? '<p>Les traceurs sont bloqués tant que le visiteur n’a pas donné son accord, et chaque choix est enregistré.</p>'
				: '<p>Le bandeau fonctionne, mais il manque le lien vers une page qui détaille les cookies utilisés.</p>',
			'actions'     => '<p><a href="' . esc_url( admin_url( 'options-general.php?page=graphin-cookies' ) ) . '">Réglages des cookies</a></p>',
			'test'        => 'graphin_cookies',
		);
	}
}
