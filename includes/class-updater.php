<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mises à jour depuis les releases GitHub du dépôt graphin-wp/graphin-cookies.
 * Passe par le mécanisme standard de WordPress : mises à jour automatiques, bouton « Mettre à jour »
 * et pilotage par la console fonctionnent sans rien de plus.
 */
class GCook_Updater {

	const TRANSIENT = 'gcook_gh_release';

	public static function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'flush' ), 10, 0 );
	}

	public static function flush() {
		delete_site_transient( self::TRANSIENT );
	}

	private static function release() {
		$cached = get_site_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$headers = array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'graphin-cookies/' . GCOOK_VERSION,
		);
		if ( defined( 'GCOOK_GITHUB_TOKEN' ) && GCOOK_GITHUB_TOKEN ) {
			$headers['Authorization'] = 'Bearer ' . GCOOK_GITHUB_TOKEN;
		}
		$res = wp_remote_get(
			'https://api.github.com/repos/' . GCOOK_REPO . '/releases/latest',
			array(
				'timeout' => 8,
				'headers' => $headers,
			)
		);

		$data = array();
		if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
			$json = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( is_array( $json ) && ! empty( $json['tag_name'] ) ) {
				$package = '';
				if ( ! empty( $json['assets'] ) && is_array( $json['assets'] ) ) {
					foreach ( $json['assets'] as $asset ) {
						if ( isset( $asset['name'], $asset['browser_download_url'] ) && GCOOK_SLUG . '.zip' === $asset['name'] ) {
							$package = $asset['browser_download_url'];
						}
					}
				}
				if ( '' === $package && ! empty( $json['zipball_url'] ) ) {
					$package = $json['zipball_url'];
				}
				$data = array(
					'version'   => ltrim( $json['tag_name'], 'vV' ),
					'package'   => $package,
					'notes'     => isset( $json['body'] ) ? (string) $json['body'] : '',
					'published' => isset( $json['published_at'] ) ? $json['published_at'] : '',
					'url'       => isset( $json['html_url'] ) ? $json['html_url'] : 'https://github.com/' . GCOOK_REPO,
				);
			}
		}

		// En cas d'échec, on réessaie dans une heure seulement, pour ne jamais ralentir l'administration.
		set_site_transient( self::TRANSIENT, $data, $data ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
		return $data;
	}

	public static function check( $transient ) {
		if ( ! is_object( $transient ) ) {
			return $transient;
		}
		$r = self::release();
		if ( empty( $r['version'] ) || empty( $r['package'] ) ) {
			return $transient;
		}
		$item = (object) array(
			'id'            => 'github.com/' . GCOOK_REPO,
			'slug'          => GCOOK_SLUG,
			'plugin'        => GCOOK_BASENAME,
			'new_version'   => $r['version'],
			'url'           => 'https://github.com/' . GCOOK_REPO,
			'package'       => $r['package'],
			'tested'        => get_bloginfo( 'version' ),
			'requires_php'  => '7.2',
			'icons'         => array(),
			'banners'       => array(),
		);
		if ( version_compare( $r['version'], GCOOK_VERSION, '>' ) ) {
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
				$transient->response = array();
			}
			$transient->response[ GCOOK_BASENAME ] = $item;
		} else {
			if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
				$transient->no_update = array();
			}
			$transient->no_update[ GCOOK_BASENAME ] = $item;
		}
		return $transient;
	}

	public static function info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || GCOOK_SLUG !== $args->slug ) {
			return $result;
		}
		$r = self::release();
		return (object) array(
			'name'          => 'Graph’in Cookies',
			'slug'          => GCOOK_SLUG,
			'version'       => ! empty( $r['version'] ) ? $r['version'] : GCOOK_VERSION,
			'author'        => '<a href="https://www.graph-in.fr">Graph’in</a>',
			'homepage'      => 'https://github.com/' . GCOOK_REPO,
			'requires'      => '5.6',
			'requires_php'  => '7.2',
			'tested'        => get_bloginfo( 'version' ),
			'last_updated'  => ! empty( $r['published'] ) ? $r['published'] : '',
			'download_link' => ! empty( $r['package'] ) ? $r['package'] : '',
			'sections'      => array(
				'description' => 'Bandeau de consentement aux cookies conforme CNIL, développé par Graph’in.',
				'changelog'   => ! empty( $r['notes'] ) ? nl2br( esc_html( $r['notes'] ) ) : 'Voir les releases sur GitHub.',
			),
		);
	}

	/**
	 * Une archive GitHub contient un dossier « depot-sha » : on le renomme en graphin-cookies.
	 */
	public static function fix_folder( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;
		$is_ours = ( isset( $hook_extra['plugin'] ) && GCOOK_BASENAME === $hook_extra['plugin'] )
			|| false !== stripos( basename( $source ), 'graphin-cookies' );
		if ( ! $is_ours || ! $wp_filesystem ) {
			return $source;
		}
		$wanted = trailingslashit( $remote_source ) . GCOOK_SLUG . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $wanted ) ) {
			return $source;
		}
		if ( $wp_filesystem->move( $source, $wanted, true ) ) {
			return $wanted;
		}
		return $source;
	}
}
