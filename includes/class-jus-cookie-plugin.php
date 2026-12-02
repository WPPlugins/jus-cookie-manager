<?php
/**
 * Eklenti orkestrasyonu: bileşenleri bağlar.
 *
 * @package JusCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Eklentinin ana sınıfı; alt bileşenleri (admin, script enjektörü) başlatır.
 */
class Jus_Cookie_Consent_Plugin {

	/**
	 * Admin bileşeni.
	 *
	 * @var Jus_Cookie_Consent_Admin
	 */
	private $admin;

	/**
	 * Script enjektörü.
	 *
	 * @var Jus_Cookie_Consent_Script_Injector
	 */
	private $injector;

	/**
	 * WP Consent API entegrasyonu.
	 *
	 * @var Jus_Cookie_Consent_Wp_Consent_Api
	 */
	private $consent_api;

	/**
	 * Bileşenleri kurar ve hook'ları bağlar.
	 */
	public function init() {
		$this->injector = new Jus_Cookie_Consent_Script_Injector();
		$this->injector->register();

		$this->consent_api = new Jus_Cookie_Consent_Wp_Consent_Api();
		$this->consent_api->register();

		if ( is_admin() ) {
			$this->admin = new Jus_Cookie_Consent_Admin();
			$this->admin->register();
		}
	}

	/**
	 * Eklenti deaktive edildiğinde çalışır. Bağlantıyı kaldırmaz (veriler korunur);
	 * yalnız ön yüze script enjeksiyonu eklenti pasifken zaten durur. Kalıcı kaldırma
	 * uninstall.php'de yapılır.
	 */
	public static function on_deactivate() {
		// Şimdilik özel bir temizlik gerekmiyor.
	}
}
