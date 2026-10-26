<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GCook_Install {

	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			$sites = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);
			foreach ( $sites as $site_id ) {
				switch_to_blog( $site_id );
				self::install_site();
				restore_current_blog();
			}
		} else {
			self::install_site();
		}
		self::enable_auto_update();
	}

	public static function install_site() {
		GCook_Log::create_table();
		update_option( 'gcook_db_version', GCOOK_DB_VERSION, false );

		if ( false === get_option( GCook_Options::KEY, false ) ) {
			add_option( GCook_Options::KEY, GCook_Options::defaults(), '', true );
		}
		GCook_Options::flush();

		GCook_Migration::from_cookie_notice();
		self::ensure_policy_page();
	}

	public static function maybe_upgrade() {
		if ( GCOOK_DB_VERSION !== get_option( 'gcook_db_version' ) ) {
			self::install_site();
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( GCook_Log::CRON );
	}

	/**
	 * Crée la page « Politique de cookies » si aucune n'existe. Ne modifie jamais une page existante.
	 */
	public static function ensure_policy_page() {
		$id = (int) GCook_Options::get( 'policy_page' );
		if ( $id && get_post( $id ) ) {
			return;
		}
		$existing = get_page_by_path( 'politique-de-cookies' );
		if ( ! $existing ) {
			$existing = get_page_by_path( 'politique-cookies' );
		}
		if ( $existing ) {
			GCook_Options::update( array( 'policy_page' => (int) $existing->ID ) );
			return;
		}
		$new_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Politique de cookies',
				'post_name'    => 'politique-de-cookies',
				'post_content' => '[graphin_cookies_politique]',
				'comment_status' => 'closed',
			),
			true
		);
		if ( ! is_wp_error( $new_id ) ) {
			GCook_Options::update( array( 'policy_page' => (int) $new_id ) );
		}
	}

	/**
	 * Active les mises à jour automatiques du plugin (modifiable ensuite dans la liste des extensions).
	 */
	private static function enable_auto_update() {
		$list = (array) get_site_option( 'auto_update_plugins', array() );
		if ( ! in_array( GCOOK_BASENAME, $list, true ) ) {
			$list[] = GCOOK_BASENAME;
			update_site_option( 'auto_update_plugins', $list );
		}
	}
}
