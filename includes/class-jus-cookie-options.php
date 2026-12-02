<?php
/**
 * Eklenti ayarlarının (site kimliği, bağlantı durumu) saklanması.
 *
 * @package JusCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site kimliği ve bağlantı bilgilerini WordPress options tablosunda tutar.
 *
 * Not: site_secret yüksek entropili bir sırdır; sunucuda (options tablosu) saklanır ve
 * yalnız JUS'a giden HTTPS isteklerinde (connect, HMAC imzalama) kullanılır. Hiçbir
 * zaman ön yüze (frontend) yazdırılmaz.
 */
class Jus_Cookie_Consent_Options {

	const OPTION_KEY = 'jus_cookie_consent_settings';

	/**
	 * Tüm ayarları döndürür.
	 *
	 * @return array
	 */
	public static function all() {
		$defaults = array(
			'site_id'           => '',
			'site_secret'       => '',
			'domain_id'         => '',
			'script_url'        => '',
			'plan_code'         => '',
			'banner_configured' => false,
			'site_name'         => '',
			'admin_email'       => '',
			'connected_at'      => 0,
			'registered_at'     => 0,
			'link_initiated_at' => 0,
		);
		$stored   = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return wp_parse_args( $stored, $defaults );
	}

	/**
	 * Tek bir ayarı döndürür.
	 *
	 * @param string $key     Ayar anahtarı.
	 * @param mixed  $fallback Varsayılan değer.
	 * @return mixed
	 */
	public static function get( $key, $fallback = '' ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Verilen ayarları birleştirerek kaydeder.
	 *
	 * @param array $values Güncellenecek ayarlar.
	 */
	public static function update( array $values ) {
		$all = self::all();
		$all = array_merge( $all, $values );
		update_option( self::OPTION_KEY, $all, false );
	}

	/**
	 * Site bu kuruluma ait bir kimlik ve sır üretilmiş mi?
	 *
	 * @return bool
	 */
	public static function has_identity() {
		$all = self::all();
		return '' !== $all['site_id'] && '' !== $all['site_secret'];
	}

	/**
	 * Site JUS'a bağlı (provizyon tamam, domain kimliği var) mı?
	 *
	 * @return bool
	 */
	public static function is_connected() {
		$all = self::all();
		return self::has_identity() && '' !== $all['domain_id'];
	}

	/**
	 * Kullanıcı bağlanmayı başlattı (portala yönlendi) ama henüz hesabına bağlanmadı mı?
	 * Bu durumda onboarding "bağlantı bekleniyor" ekranı gösterilir.
	 *
	 * @return bool
	 */
	public static function is_link_pending() {
		$all = self::all();
		return (int) $all['link_initiated_at'] > 0 && '' === $all['domain_id'];
	}

	/**
	 * Yönetici JUS servisine bağlanmayı hiç başlattı mı ("Ücretsiz başla" / "Mevcut hesapla bağlan")?
	 *
	 * WordPress.org kuralı (Guideline 7): kullanıcı açıkça bağlanmayı seçmeden JUS'a hiçbir çağrı
	 * yapılmaz. Kaldırma (uninstall) dahil tüm dış çağrılar bu koşula bağlıdır.
	 *
	 * @return bool
	 */
	public static function has_opted_in() {
		$all = self::all();
		return self::has_identity() && (
			(int) $all['registered_at'] > 0
			|| (int) $all['link_initiated_at'] > 0
			|| (int) $all['connected_at'] > 0
			|| '' !== $all['domain_id']
		);
	}

	/**
	 * Kullanıcı "kayıt ol/giriş yap" ile portala yönlendirildiğinde işaretlenir
	 * (arayüz bir sonraki açılışta "bağlantı bekleniyor" durumuna geçer).
	 */
	public static function mark_link_initiated() {
		self::update( array( 'link_initiated_at' => time() ) );
	}

	/**
	 * Bu kuruluma özel site kimliği (uuid v4) ve sırrı yoksa üretir.
	 *
	 * Not: site_id JUS tarafında birincil anahtar + ExternalInstanceId'dir; sabit kalmalı.
	 * site_secret 32 bayt (64 hex) yüksek entropili sırdır.
	 */
	public static function ensure_identity() {
		$all     = self::all();
		$changed = false;

		if ( '' === $all['site_id'] ) {
			$all['site_id'] = wp_generate_uuid4();
			$changed        = true;
		}
		if ( '' === $all['site_secret'] ) {
			$all['site_secret'] = bin2hex( self::random_bytes( 32 ) );
			$changed            = true;
		}

		if ( $changed ) {
			self::update(
				array(
					'site_id'     => $all['site_id'],
					'site_secret' => $all['site_secret'],
				)
			);
		}
	}

	/**
	 * Kaydı tamamen siler (kaldırma / sıfırlama).
	 */
	public static function delete() {
		delete_option( self::OPTION_KEY );
	}

	/**
	 * Kriptografik olarak güvenli rastgele bayt üretir.
	 *
	 * @param int $length Bayt sayısı.
	 * @return string
	 */
	private static function random_bytes( $length ) {
		if ( function_exists( 'random_bytes' ) ) {
			try {
				return random_bytes( $length );
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Bilinçli: aşağıdaki WP yedeğine düşülür.
				unset( $e );
			}
		}
		// WordPress 5.2+ güvenli yedek.
		return wp_generate_password( $length, true, true );
	}
}
