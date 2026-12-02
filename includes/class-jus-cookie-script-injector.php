<?php
/**
 * Çerez banner script'ini ön yüze (wp_head) gömer.
 *
 * @package JusCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site JUS'a bağlıyken banner.js script etiketini sitenin HEAD'ine ekler.
 *
 * Wix entegrasyonunun uzaktan "Embedded Script" API'sinin WordPress karşılığı: burada
 * script yerel olarak (wp_head) gömülür, uzaktan çağrı gerekmez. CMP'nin onaydan ÖNCE
 * yüklenmesi için script HEAD'e ve olabildiğince erken eklenir.
 */
class Jus_Cookie_Consent_Script_Injector {

	/**
	 * Hook'ları bağlar.
	 */
	public function register() {
		// Erken yükle (CMP onaydan önce çalışmalı): HEAD'e, ilk sıralarda kuyruğa alınır.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_banner_script' ), 1 );
	}

	/**
	 * Banner script'ini WordPress script kuyruğuna (HEAD, defer) ekler.
	 *
	 * WordPress.org kuralı: script'ler doğrudan <script> etiketiyle değil wp_enqueue_script() ile
	 * eklenir. banner.js kendini document.currentScript ile bulur; etiket kimliğine bağlı değildir.
	 */
	public function enqueue_banner_script() {
		if ( is_admin() ) {
			return;
		}
		if ( ! Jus_Cookie_Consent_Options::is_connected() ) {
			return;
		}

		$opts       = Jus_Cookie_Consent_Options::all();
		$script_url = $opts['script_url'];

		// Backend script_url döndürmediyse domain kimliğinden güvenli biçimde kur.
		if ( '' === $script_url && '' !== $opts['domain_id'] ) {
			$script_url = Jus_Cookie_Consent_Api_Client::api_base()
				. '/AttachmentFiles/CookieBanner/' . rawurlencode( $opts['domain_id'] ) . '/banner.js';
		}

		if ( '' === $script_url ) {
			return;
		}

		wp_enqueue_script(
			'jus-cookie-management',
			esc_url_raw( $script_url ),
			array(),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- Uzak servis script'i; sürümü JUS yönetir (önbellek kırma sunucuda).
			array(
				'in_footer' => false,
				'strategy'  => 'defer',
			)
		);
	}
}
