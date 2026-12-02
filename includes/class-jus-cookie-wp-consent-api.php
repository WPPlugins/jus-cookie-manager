<?php
/**
 * WP Consent API entegrasyonu.
 *
 * @package JusCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * JUS banner'ında verilen onayı WP Consent API'ye aktarır.
 *
 * WP Consent API (https://wordpress.org/plugins/wp-consent-api/) kuruluysa diğer eklentiler
 * (WooCommerce, Site Kit, form eklentileri vb.) ziyaretçinin onayını wp_has_consent() ile okur.
 * Bu sınıf:
 *  - eklentiyi Consent API'ye "kayıtlı CMP" olarak bildirir,
 *  - onay tipini KVKK/GDPR gereği "optin" yapar (karar verilene kadar her şey reddedilmiş sayılır),
 *  - banner kararını tarayıcıda wp_set_consent() ile aktaran köprü script'ini yükler.
 *
 * Consent API kurulu değilse hiçbir şey yapmaz.
 */
class Jus_Cookie_Consent_Wp_Consent_Api {

	/**
	 * Hook'ları bağlar.
	 */
	public function register() {
		add_filter( 'wp_consent_api_registered_' . JUS_COOKIE_CONSENT_BASENAME, '__return_true' );
		add_filter( 'wp_get_consent_type', array( $this, 'consent_type' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_bridge' ), 2 );
	}

	/**
	 * Bağlıyken onay tipini "optin" yapar (KVKK/GDPR: önce izin, sonra işleme).
	 *
	 * @param string|false $type Mevcut onay tipi.
	 * @return string|false
	 */
	public function consent_type( $type ) {
		if ( Jus_Cookie_Consent_Options::is_connected() ) {
			return 'optin';
		}
		return $type;
	}

	/**
	 * Köprü script'ini yalnız site bağlıyken ve WP Consent API etkinken yükler.
	 */
	public function enqueue_bridge() {
		if ( ! function_exists( 'wp_has_consent' ) || ! Jus_Cookie_Consent_Options::is_connected() ) {
			return;
		}
		wp_enqueue_script(
			'jus-cookie-manager-wp-consent',
			JUS_COOKIE_CONSENT_URL . 'assets/wp-consent-bridge.js',
			array(),
			JUS_COOKIE_CONSENT_VERSION,
			array(
				'in_footer' => false,
				'strategy'  => 'defer',
			)
		);
	}
}
