<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registre des consentements (preuve CNIL).
 */
class GCook_Log {

	const CRON = 'gcook_purge_log';

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'gcook_log';
	}

	public static function init() {
		add_action( 'wp_ajax_gcook_log', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_gcook_log', array( __CLASS__, 'ajax' ) );
		add_action( self::CRON, array( __CLASS__, 'purge' ) );
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON );
		}
	}

	public static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$table   = self::table();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			consent_id varchar(36) NOT NULL DEFAULT '',
			created datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			action varchar(32) NOT NULL DEFAULT '',
			choices varchar(255) NOT NULL DEFAULT '',
			revision int(10) unsigned NOT NULL DEFAULT 1,
			ip_anon varchar(45) NOT NULL DEFAULT '',
			url varchar(255) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY consent_id (consent_id),
			KEY created (created)
		) {$charset};";
		dbDelta( $sql );
	}

	private static function anon_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			return preg_replace( '/\.\d+$/', '.0', $ip );
		}
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$packed = inet_pton( $ip );
			if ( false !== $packed ) {
				return inet_ntop( substr( $packed, 0, 6 ) . str_repeat( "\0", 10 ) );
			}
		}
		return '';
	}

	public static function ajax() {
		if ( ! GCook_Options::get( 'log_enabled' ) ) {
			wp_die( '', '', array( 'response' => 204 ) );
		}
		$id = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		if ( ! preg_match( '/^[a-f0-9-]{36}$/', $id ) ) {
			wp_die( '', '', array( 'response' => 400 ) );
		}
		$raw     = isset( $_POST['c'] ) ? wp_unslash( $_POST['c'] ) : '';
		$decoded = json_decode( (string) $raw, true );
		$choices = array();
		if ( is_array( $decoded ) ) {
			foreach ( array( 'analytics', 'marketing', 'external' ) as $cat ) {
				$choices[ $cat ] = empty( $decoded[ $cat ] ) ? 0 : 1;
			}
		}
		$action = isset( $_POST['a'] ) ? sanitize_key( wp_unslash( $_POST['a'] ) ) : '';
		$url    = isset( $_POST['u'] ) ? esc_url_raw( wp_unslash( $_POST['u'] ) ) : '';

		// Limite simple : 10 enregistrements par identifiant et par heure.
		$key   = 'gcook_rl_' . md5( $id );
		$count = (int) get_transient( $key );
		if ( $count >= 10 ) {
			wp_die( '', '', array( 'response' => 429 ) );
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		global $wpdb;
		$wpdb->insert(
			self::table(),
			array(
				'consent_id' => $id,
				'created'    => current_time( 'mysql', true ),
				'action'     => substr( $action, 0, 32 ),
				'choices'    => wp_json_encode( $choices ),
				'revision'   => isset( $_POST['r'] ) ? absint( $_POST['r'] ) : 1,
				'ip_anon'    => self::anon_ip(),
				'url'        => substr( $url, 0, 255 ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
		);
		wp_die( '', '', array( 'response' => 204 ) );
	}

	public static function purge() {
		global $wpdb;
		$months = max( 1, (int) GCook_Options::get( 'log_months' ) );
		$limit  = gmdate( 'Y-m-d H:i:s', time() - $months * 30 * DAY_IN_SECONDS );
		$table  = self::table();
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created < %s", $limit ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	public static function stats() {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT action, COUNT(*) AS n FROM {$table} WHERE created > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 DAY) GROUP BY action", ARRAY_A ); // phpcs:ignore
		$out   = array(
			'total'      => 0,
			'accept_all' => 0,
			'refuse_all' => 0,
			'custom'     => 0,
		);
		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$out['total'] += (int) $r['n'];
				if ( 'accept_all' === $r['action'] ) {
					$out['accept_all'] += (int) $r['n'];
				} elseif ( 'refuse_all' === $r['action'] || 'skip' === $r['action'] ) {
					$out['refuse_all'] += (int) $r['n'];
				} else {
					$out['custom'] += (int) $r['n'];
				}
			}
		}
		return $out;
	}

	public static function latest( $limit = 50 ) {
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", $limit ), ARRAY_A ); // phpcs:ignore
		return is_array( $rows ) ? $rows : array();
	}

	public static function export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Accès refusé.' );
		}
		check_admin_referer( 'gcook_export' );
		global $wpdb;
		$table = self::table();
		$rows  = $wpdb->get_results( "SELECT consent_id, created, action, choices, revision, ip_anon, url FROM {$table} ORDER BY id DESC", ARRAY_A ); // phpcs:ignore
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=registre-consentements-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'Identifiant', 'Date (UTC)', 'Action', 'Choix', 'Version', 'IP anonymisée', 'Page' ), ';' );
		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				fputcsv( $out, array_values( $r ), ';' );
			}
		}
		fclose( $out );
		exit;
	}
}
