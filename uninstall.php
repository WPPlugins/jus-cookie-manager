<?php
/**
 * Eklenti kaldırıldığında (silindiğinde) çalışır.
 *
 * Bağlantıyı JUS tarafında kaldırır (en iyi çaba; verileriniz JUS'ta korunur, yeniden
 * kurulumda geri gelir) ve yerel ayarları siler.
 *
 * @package JusCookieConsent
 */

// Yalnız WordPress kaldırma akışından çalıştırılabilir.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( ! defined( 'JUS_COOKIE_API_BASE' ) ) {
	define( 'JUS_COOKIE_API_BASE', 'https://portal.jus.com.tr' );
}
if ( ! defined( 'JUS_COOKIE_PANEL_BASE' ) ) {
	define( 'JUS_COOKIE_PANEL_BASE', 'https://portal.jus.com.tr' );
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-jus-cookie-options.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-jus-cookie-api-client.php';

// En iyi çaba: JUS tarafında kurulumu kaldır (hata kaldırmayı durdurmaz). Yalnız yönetici daha önce
// JUS'a bağlanmayı seçtiyse; aksi hâlde JUS'a hiçbir çağrı yapılmaz.
if ( Jus_Cookie_Consent_Options::has_opted_in() ) {
	Jus_Cookie_Consent_Api_Client::disconnect();
}

// Yerel ayarları temizle.
Jus_Cookie_Consent_Options::delete();
