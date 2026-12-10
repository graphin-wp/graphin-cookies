<?php
/**
 * Plugin Name:       Graph'in Cookies
 * Plugin URI:        https://github.com/graphin-wp/graphin-cookies
 * Description:       Bandeau de consentement aux cookies conforme aux recommandations de la CNIL. Blocage préalable des traceurs, Google Consent Mode v2, registre des consentements, politique de cookies générée. Reprend les couleurs du site.
 * Version:           1.3.0
 * Requires at least: 5.6
 * Requires PHP:      7.2
 * Author:            Graph'in
 * Author URI:        https://www.graph-in.fr
 * License:           GPL-2.0-or-later
 * Text Domain:       graphin-cookies
 * Update URI:        https://github.com/graphin-wp/graphin-cookies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GCOOK_VERSION', '1.3.0' );
define( 'GCOOK_DB_VERSION', '1' );
define( 'GCOOK_FILE', __FILE__ );
define( 'GCOOK_BASENAME', plugin_basename( __FILE__ ) );
define( 'GCOOK_DIR', plugin_dir_path( __FILE__ ) );
define( 'GCOOK_URL', plugin_dir_url( __FILE__ ) );

require_once GCOOK_DIR . 'includes/graphin-identity/load.php';
graphin_identity_use( 'cookies' );
add_filter( 'graphin_identity_legacy_cookies', array( 'GCook_Options', 'legacy_identity' ) );
require_once GCOOK_DIR . 'includes/class-i18n.php';
require_once GCOOK_DIR . 'includes/class-options.php';
require_once GCOOK_DIR . 'includes/class-services.php';
require_once GCOOK_DIR . 'includes/class-colors.php';
require_once GCOOK_DIR . 'includes/class-log.php';
require_once GCOOK_DIR . 'includes/class-install.php';
require_once GCOOK_DIR . 'includes/class-migration.php';
require_once GCOOK_DIR . 'includes/class-blocker.php';
require_once GCOOK_DIR . 'includes/class-frontend.php';
require_once GCOOK_DIR . 'includes/class-shortcodes.php';
require_once GCOOK_DIR . 'includes/class-admin.php';
require_once GCOOK_DIR . 'includes/class-graphin-gh-updater.php';

Graphin_GH_Updater_V1::boot( array(
	'repo'         => 'graphin-wp/graphin-cookies',
	'slug'         => 'graphin-cookies',
	'basename'     => GCOOK_BASENAME,
	'version'      => GCOOK_VERSION,
	'name'         => "Graph'in Cookies",
	'description'  => "Bandeau de consentement aux cookies conforme aux recommandations de la CNIL.",
	'requires_php' => '7.2',
	'requires_wp'  => '5.6',
) );
require_once GCOOK_DIR . 'includes/class-health.php';

register_activation_hook( __FILE__, array( 'GCook_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GCook_Install', 'deactivate' ) );

add_action( 'plugins_loaded', 'gcook_boot', 5 );

function gcook_boot() {
	GCook_Install::maybe_upgrade();
	GCook_Log::init();
	GCook_Migration::init();
	GCook_Shortcodes::init();
	GCook_Health::init();

	if ( is_admin() ) {
		GCook_Admin::init();
	} else {
		GCook_Frontend::init();
		GCook_Blocker::init();
	}
}
