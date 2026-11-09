<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reprise de Cookie Notice & Compliance (Hu-manity) et compatibilité de ses shortcodes et fonctions.
 */
class GCook_Migration {

	const CN_FILE = 'cookie-notice/cookie-notice.php';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'watch' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'plugins_loaded', array( __CLASS__, 'compat_functions' ), 20 );
	}

	/**
	 * Si Cookie Compliance est réactivé ou installé plus tard, on reprend la main.
	 */
	public static function watch() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( self::cn_active() ) {
			self::from_cookie_notice();
		}
	}

	private static function cn_active() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( self::CN_FILE ) || ( is_multisite() && is_plugin_active_for_network( self::CN_FILE ) );
	}

	public static function from_cookie_notice() {
		$cn = get_option( 'cookie_notice_options' );
		if ( ! is_array( $cn ) && is_multisite() ) {
			$cn = get_site_option( 'cookie_notice_options' );
		}

		if ( is_array( $cn ) && ! get_option( 'gcook_migrated_cn' ) ) {
			$new = array();

			// Lien « En savoir plus » de Cookie Compliance : souvent la politique de confidentialité.
			if ( ! empty( $cn['see_more_opt'] ) && is_array( $cn['see_more_opt'] ) ) {
				$opt = $cn['see_more_opt'];
				if ( isset( $opt['link_type'] ) && 'page' === $opt['link_type'] && ! empty( $opt['id'] ) && get_post( (int) $opt['id'] ) ) {
					graphin_identity_boot();
					$manual = Graphin_Identity::manual();
					if ( empty( $manual['privacy_page'] ) ) {
						Graphin_Identity::set_manual( array( 'privacy_page' => (int) $opt['id'] ) );
					}
				}
			}

			// Message personnalisé en français (on ignore le texte anglais d'origine).
			if ( ! empty( $cn['message_text'] ) ) {
				$msg = wp_strip_all_tags( $cn['message_text'] );
				if ( '' !== trim( $msg ) && false === stripos( $msg, 'we use cookies' ) ) {
					$new['message'] = $msg;
				}
			}

			// Scripts collés dans « Script blocking » de Cookie Compliance : on les garde, bloqués jusqu'au consentement.
			$head = isset( $cn['refuse_code_head'] ) ? trim( (string) $cn['refuse_code_head'] ) : '';
			$body = isset( $cn['refuse_code'] ) ? trim( (string) $cn['refuse_code'] ) : '';
			if ( '' !== $head ) {
				$new['extra_head_code'] = $head;
			}
			if ( '' !== $body ) {
				$new['extra_body_code'] = $body;
			}
			if ( '' !== $head . $body ) {
				$code                  = $head . $body;
				$new['extra_code_cat'] = ( false !== stripos( $code, 'fbq(' ) && false === stripos( $code, 'gtag' ) ) ? 'marketing' : 'analytics';
			}

			if ( $new ) {
				GCook_Options::update( $new );
			}
			update_option( 'gcook_migrated_cn', time(), false );
		}

		if ( self::cn_active() ) {
			if ( is_multisite() && is_plugin_active_for_network( self::CN_FILE ) ) {
				deactivate_plugins( self::CN_FILE, true, true );
			} else {
				deactivate_plugins( self::CN_FILE, true );
			}
			set_transient( 'gcook_cn_deactivated', 1, DAY_IN_SECONDS );
		}
	}

	public static function notice() {
		if ( ! current_user_can( 'activate_plugins' ) || ! get_transient( 'gcook_cn_deactivated' ) ) {
			return;
		}
		delete_transient( 'gcook_cn_deactivated' );
		$url = admin_url( 'options-general.php?page=graphin-cookies' );
		echo '<div class="notice notice-success is-dismissible"><p><strong>Graph’in Cookies</strong> a pris le relais : Cookie Compliance est désactivé, ses scripts et le lien vers votre politique de confidentialité ont été repris. Vous pouvez supprimer Cookie Compliance. <a href="' . esc_url( $url ) . '">Vérifier les réglages</a></p></div>';
	}

	/**
	 * Fonctions de Cookie Compliance parfois appelées dans les thèmes enfants.
	 */
	public static function compat_functions() {
		if ( ! function_exists( 'cn_cookies_accepted' ) ) {
			require_once GCOOK_DIR . 'includes/compat-cn.php';
		}
	}

	/**
	 * Lecture côté serveur du cookie de consentement (sans cache de page uniquement).
	 */
	public static function server_state() {
		if ( empty( $_COOKIE['gcook_consent'] ) ) {
			return null;
		}
		$data = json_decode( wp_unslash( $_COOKIE['gcook_consent'] ), true ); // phpcs:ignore
		if ( ! is_array( $data ) || ! isset( $data['r'] ) || (int) $data['r'] !== (int) GCook_Options::get( 'revision' ) ) {
			return null;
		}
		return $data;
	}
}
