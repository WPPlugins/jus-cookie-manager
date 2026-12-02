<?php
/**
 * JUS backend ile iletişim (provizyon, oturum ticket'ı, bağlantı kaldırma).
 *
 * @package JusCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * JUS public WordPress uçlarına istek atan istemci.
 *
 * Kontrat (Faz 1):
 *  - POST {api}/api/v1/public/wordpress/connect          → provizyon + çerez domain'i
 *  - POST {api}/api/v1/public/wordpress/session-ticket   → gömülü panel için tek kullanımlık ticket
 *  - POST {api}/api/v1/public/wordpress/disconnect       → lisans/kurulum kaldırma
 */
class Jus_Cookie_Consent_Api_Client {

	/**
	 * API kök adresi (sondaki / olmadan).
	 *
	 * @return string
	 */
	public static function api_base() {
		return untrailingslashit( JUS_COOKIE_API_BASE );
	}

	/**
	 * Gömülü panelin (FE) kök adresi.
	 *
	 * @return string
	 */
	public static function panel_base() {
		return untrailingslashit( JUS_COOKIE_PANEL_BASE );
	}

	/**
	 * Gömülü panel için tek kullanımlık ticket alır (sunucu taraflı HMAC ile kimlik).
	 *
	 * @return array { @type bool $success; @type string $ticket; @type int $expires_in; @type string $message }
	 */
	public static function request_session_ticket() {
		if ( ! Jus_Cookie_Consent_Options::has_identity() ) {
			return array(
				'success' => false,
				'message' => __( 'Site henüz JUS\'a bağlı değil.', 'jus-cookie-manager' ),
			);
		}

		$opts      = Jus_Cookie_Consent_Options::all();
		$site_id   = $opts['site_id'];
		$timestamp = time();
		$nonce     = self::random_hex( 8 );
		$signature = self::sign( $opts['site_secret'], $site_id . '.' . $timestamp . '.' . $nonce );

		$response = self::post(
			'/api/v1/public/wordpress/session-ticket',
			array(
				'siteId'    => $site_id,
				'timestamp' => $timestamp,
				'nonce'     => $nonce,
				'signature' => $signature,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}
		if ( empty( $response['success'] ) || empty( $response['ticket'] ) ) {
			return array(
				'success' => false,
				'message' => isset( $response['message'] ) ? $response['message'] : __( 'Panel oturumu açılamadı.', 'jus-cookie-manager' ),
			);
		}

		return array(
			'success'    => true,
			'ticket'     => (string) $response['ticket'],
			'expires_in' => isset( $response['expiresInSeconds'] ) ? (int) $response['expiresInSeconds'] : 120,
		);
	}

	/**
	 * JUS panelinin (yeni sekmede açılan) adresini taze, tek kullanımlık ticket ile üretir.
	 *
	 * @return string|WP_Error
	 */
	public static function build_panel_url() {
		$ticket = self::request_session_ticket();
		if ( empty( $ticket['success'] ) ) {
			return new WP_Error( 'jus_ticket', isset( $ticket['message'] ) ? $ticket['message'] : 'ticket error' );
		}
		return add_query_arg(
			array(
				'ticket' => rawurlencode( $ticket['ticket'] ),
				'locale' => rawurlencode( self::language() ),
			),
			self::panel_base() . '/wordpress'
		);
	}

	/**
	 * Siteyi JUS'tan ayırır (lisans/kurulum kaldırma). HMAC ile kimlik.
	 *
	 * @return bool
	 */
	public static function disconnect() {
		if ( ! Jus_Cookie_Consent_Options::has_identity() ) {
			return true;
		}
		$opts      = Jus_Cookie_Consent_Options::all();
		$site_id   = $opts['site_id'];
		$timestamp = time();
		$nonce     = self::random_hex( 8 );
		$signature = self::sign( $opts['site_secret'], $site_id . '.' . $timestamp . '.' . $nonce );

		$response = self::post(
			'/api/v1/public/wordpress/disconnect',
			array(
				'siteId'    => $site_id,
				'timestamp' => $timestamp,
				'nonce'     => $nonce,
				'signature' => $signature,
			)
		);

		return ! is_wp_error( $response ) && ! empty( $response['success'] );
	}

	/**
	 * Siteyi JUS'a "beklemede" (PendingLink) olarak kaydeder: siteId + siteSecret'i backend'e
	 * tanıtır ama henüz bir kuruma bağlamaz. Kullanıcı portalda kayıt olup/giriş yapıp siteyi
	 * hesabına bağladığında aktifleşir. Idempotent.
	 *
	 * @return array { @type bool $success; @type string $message }
	 */
	public static function register() {
		Jus_Cookie_Consent_Options::ensure_identity();
		$opts        = Jus_Cookie_Consent_Options::all();
		$admin_email = '' !== $opts['admin_email'] ? $opts['admin_email'] : get_bloginfo( 'admin_email' );
		$site_name   = '' !== $opts['site_name'] ? $opts['site_name'] : get_bloginfo( 'name' );

		$response = self::post(
			'/api/v1/public/wordpress/register',
			array(
				'siteId'     => $opts['site_id'],
				'siteSecret' => $opts['site_secret'],
				'siteUrl'    => home_url(),
				'siteName'   => $site_name,
				'adminEmail' => $admin_email,
				'language'   => self::language(),
			)
		);

		Jus_Cookie_Consent_Options::update(
			array(
				'admin_email' => $admin_email,
				'site_name'   => $site_name,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
			);
		}
		$ok = ! empty( $response['success'] );
		if ( $ok ) {
			Jus_Cookie_Consent_Options::update( array( 'registered_at' => time() ) );
		}
		return array(
			'success' => $ok,
			'message' => isset( $response['message'] ) ? (string) $response['message'] : '',
		);
	}

	/**
	 * Sitenin hesaba bağlanıp bağlanmadığını (HMAC imzalı) yoklar. Bağlandıysa domain kimliği
	 * ve paket bilgisi yerel ayarlara yazılır (banner.js bundan sonra gömülür).
	 *
	 * @return array { @type bool $success; @type bool $linked; @type string $message }
	 */
	public static function check_status() {
		if ( ! Jus_Cookie_Consent_Options::has_identity() ) {
			return array(
				'success' => false,
				'linked'  => false,
			);
		}
		$opts      = Jus_Cookie_Consent_Options::all();
		$site_id   = $opts['site_id'];
		$timestamp = time();
		$nonce     = self::random_hex( 8 );
		$signature = self::sign( $opts['site_secret'], $site_id . '.' . $timestamp . '.' . $nonce );

		$response = self::get(
			'/api/v1/public/wordpress/status',
			array(
				'siteId'    => $site_id,
				'timestamp' => $timestamp,
				'nonce'     => $nonce,
				'signature' => $signature,
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'linked'  => false,
				'message' => $response->get_error_message(),
			);
		}

		// Backend status'u IDataResult zarfıyla döner: { data: {...}, success, message }. linked/domainId
		// alanları "data" altındadır (connect flat dönüyordu; status zarflı). Zarfı aç.
		$payload = ( isset( $response['data'] ) && is_array( $response['data'] ) ) ? $response['data'] : $response;

		$domain_id = isset( $payload['domainId'] ) ? (string) $payload['domainId'] : '';
		$linked    = ! empty( $payload['linked'] ) || '' !== $domain_id;

		if ( $linked ) {
			Jus_Cookie_Consent_Options::update(
				array(
					'domain_id'         => '' !== $domain_id ? $domain_id : $opts['domain_id'],
					'script_url'        => isset( $payload['scriptUrl'] ) ? (string) $payload['scriptUrl'] : $opts['script_url'],
					'plan_code'         => isset( $payload['planCode'] ) ? (string) $payload['planCode'] : ( '' !== $opts['plan_code'] ? $opts['plan_code'] : 'free' ),
					'banner_configured' => ! empty( $payload['bannerConfigured'] ),
					'connected_at'      => (int) $opts['connected_at'] > 0 ? $opts['connected_at'] : time(),
				)
			);
		}

		return array(
			'success' => true,
			'linked'  => $linked,
		);
	}

	/**
	 * Portal kayıt/giriş URL'ini (siteId + dönüş adresi gömülü) üretir. Kullanıcı burada
	 * hesabını açar/giriş yapar ve WordPress sitesini hesabına bağlar.
	 *
	 * @param string $mode 'signup' (yeni hesap) veya 'login' (mevcut hesap).
	 * @return string
	 */
	public static function build_portal_url( $mode ) {
		// Site kimliği taze kurulumda henüz yok (yalnız register()/connect üretiyordu); adres sayfa açılırken
		// hazırlanıp butonla hemen yeni sekmede açıldığı için wpSiteId BOŞ gidiyor ve portal siteyi yeni hesaba
		// bağlayamıyordu (JUSP-9561). Kimlik burada üretilir; sonraki register() aynı kimliği kullanır (idempotent).
		Jus_Cookie_Consent_Options::ensure_identity();
		$opts   = Jus_Cookie_Consent_Options::all();
		$path   = ( 'login' === $mode ) ? '/login' : '/signup';
		$return = admin_url( 'admin.php?page=' . Jus_Cookie_Consent_Admin::MENU_SLUG . '&jus_status=linking' );

		return add_query_arg(
			array(
				'source'   => 'wordpress',
				'module'   => 'cookie',
				'plan'     => 'free',
				'lang'     => self::language(),
				'wpSiteId' => $opts['site_id'],
				'wpReturn' => $return,
			),
			self::panel_base() . $path
		);
	}

	/**
	 * HMAC-SHA256 imzası (Base64).
	 *
	 * @param string $secret  Site sırrı.
	 * @param string $message İmzalanacak mesaj.
	 * @return string
	 */
	private static function sign( $secret, $message ) {
		return base64_encode( hash_hmac( 'sha256', $message, $secret, true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HMAC imzasının taşıma kodlaması (kod gizleme değil).
	}

	/**
	 * Kriptografik olarak güvenli rastgele hex dizgi (nonce için). CSPRNG kullanılamazsa
	 * (nadir ortam) fatal yerine WordPress'in güvenli yedeğine düşer.
	 *
	 * @param int $bytes Bayt sayısı.
	 * @return string 2*$bytes uzunlukta hex.
	 */
	private static function random_hex( $bytes ) {
		if ( function_exists( 'random_bytes' ) ) {
			try {
				return bin2hex( random_bytes( $bytes ) );
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Bilinçli: aşağıdaki WP yedeğine düşülür.
				unset( $e );
			}
		}
		return substr( hash( 'sha256', wp_generate_password( 32, true, true ) . microtime( true ) . wp_rand() ), 0, $bytes * 2 );
	}

	/**
	 * İstek dili (tr/en).
	 *
	 * @return string
	 */
	private static function language() {
		$locale = get_locale();
		return ( 0 === strpos( $locale, 'tr' ) ) ? 'tr' : 'en';
	}

	/**
	 * JSON POST isteği gönderir ve yanıtı dizi olarak döndürür.
	 *
	 * @param string $path Göreli yol (/ ile başlar).
	 * @param array  $body Gövde.
	 * @return array|WP_Error
	 */
	private static function post( $path, array $body ) {
		$url = self::api_base() . $path;

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 20,
				'headers' => array(
					'Content-Type' => 'application/json; charset=utf-8',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) ) {
			// Hata gövdesi JSON değilse HTTP koduna göre anlamlı mesaj üret.
			if ( $code >= 200 && $code < 300 ) {
				return array( 'success' => true );
			}
			return new WP_Error(
				'jus_http',
				sprintf(
					/* translators: %d: HTTP durum kodu */
					__( 'JUS. servisine ulaşılamadı (HTTP %d).', 'jus-cookie-manager' ),
					$code
				)
			);
		}

		return $data;
	}

	/**
	 * JSON GET isteği gönderir ve yanıtı dizi olarak döndürür.
	 *
	 * @param string $path  Göreli yol (/ ile başlar).
	 * @param array  $query Sorgu parametreleri.
	 * @return array|WP_Error
	 */
	private static function get( $path, array $query = array() ) {
		$url = self::api_base() . $path;
		if ( ! empty( $query ) ) {
			// http_build_query (RFC3986) ile RAW url-encode: imza base64 olduğundan '+' '/' '=' içerir;
			// add_query_arg bunları ENCODE ETMEZ (WP build_query urlencode=false) → '+' sunucuda boşluğa
			// döner, HMAC imzası bozulurdu. rawurlencode ile doğru iletilir.
			$url = $url . '?' . http_build_query( $query, '', '&', PHP_QUERY_RFC3986 );
		}

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 20,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) ) {
			if ( $code >= 200 && $code < 300 ) {
				return array( 'success' => true );
			}
			return new WP_Error(
				'jus_http',
				sprintf(
					/* translators: %d: HTTP durum kodu */
					__( 'JUS. servisine ulaşılamadı (HTTP %d).', 'jus-cookie-manager' ),
					$code
				)
			);
		}

		return $data;
	}
}
