<?php
/**
 * Plugin Name:       JUS. Cookie Manager
 * Plugin URI:        https://portal.jus.com.tr/
 * Description:       KVKK and GDPR compliant cookie consent banner with Google Consent Mode v2 and WP Consent API support. Start free, upgrade when you need more.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            JUS
 * Author URI:        https://jus.com.tr/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       jus-cookie-manager
 * Domain Path:       /languages
 *
 * @package JusCookieConsent
 */

// Doğrudan erişim engeli.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'JUS_COOKIE_CONSENT_VERSION', '1.0.0' );
define( 'JUS_COOKIE_CONSENT_FILE', __FILE__ );
define( 'JUS_COOKIE_CONSENT_DIR', plugin_dir_path( __FILE__ ) );
define( 'JUS_COOKIE_CONSENT_URL', plugin_dir_url( __FILE__ ) );
define( 'JUS_COOKIE_CONSENT_BASENAME', plugin_basename( __FILE__ ) );

/**
 * JUS servis adresleri.
 *
 * Üretim varsayılanları sabittir (WordPress.org eklentisi). Geliştirme/test için
 * wp-config.php içinde JUS_COOKIE_API_BASE ve/veya JUS_COOKIE_PANEL_BASE ile geçersiz kılınabilir.
 * - API_BASE:   provizyon uçları + banner.js servisi
 * - PANEL_BASE: gömülü yönetim paneli (iframe) rotası (/wordpress)
 */
if ( ! defined( 'JUS_COOKIE_API_BASE' ) ) {
	define( 'JUS_COOKIE_API_BASE', 'https://portal.jus.com.tr' );
}
if ( ! defined( 'JUS_COOKIE_PANEL_BASE' ) ) {
	define( 'JUS_COOKIE_PANEL_BASE', 'https://portal.jus.com.tr' );
}

require_once JUS_COOKIE_CONSENT_DIR . 'includes/class-jus-cookie-options.php';
require_once JUS_COOKIE_CONSENT_DIR . 'includes/class-jus-cookie-api-client.php';
require_once JUS_COOKIE_CONSENT_DIR . 'includes/class-jus-cookie-script-injector.php';
require_once JUS_COOKIE_CONSENT_DIR . 'includes/class-jus-cookie-wp-consent-api.php';
require_once JUS_COOKIE_CONSENT_DIR . 'includes/class-jus-cookie-admin.php';
require_once JUS_COOKIE_CONSENT_DIR . 'includes/class-jus-cookie-plugin.php';

/**
 * Eklentiyi başlatır.
 *
 * @return Jus_Cookie_Consent_Plugin
 */
function jus_cookie_consent() {
	static $plugin = null;
	if ( null === $plugin ) {
		$plugin = new Jus_Cookie_Consent_Plugin();
	}
	return $plugin;
}

add_action( 'plugins_loaded', 'jus_cookie_consent_boot' );

/**
 * Eklentiyi kurar (çeviriler WordPress.org üzerinden otomatik yüklenir).
 */
function jus_cookie_consent_boot() {
	jus_cookie_consent()->init();
}

// Deaktivasyonda zamanlanmış görev yoksa özel işlem gerekmez; kaldırma işlemi uninstall.php'de.
register_deactivation_hook( __FILE__, array( 'Jus_Cookie_Consent_Plugin', 'on_deactivate' ) );
