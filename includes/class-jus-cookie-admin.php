<?php
/**
 * WordPress yönetici arayüzü: onboarding (kayıt/giriş), bağlantı durumu ve gömülü banner paneli.
 *
 * Akış (CookieYes benzeri, gerçek hesap modeli):
 *   1. Kullanıcı "Yeni hesap oluştur" / "Mevcut hesapla bağlan" der → site JUS'a "beklemede"
 *      kaydedilir (register) ve kullanıcı portal kayıt/giriş sayfasına yönlendirilir.
 *   2. Portalda hesabını açar/giriş yapar ve WordPress sitesini hesabına bağlar; WP admin'e döner.
 *   3. "Durumu kontrol et" ile bağlantı doğrulanır → banner yayına girer, panel açılır.
 *
 * @package JusCookieConsent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Eklentinin yönetici menüsü, onboarding sayfası ve form aksiyonları.
 */
class Jus_Cookie_Consent_Admin {

	const MENU_SLUG         = 'jus-cookie-manager';
	const CAPABILITY        = 'manage_options';
	const REGISTER_ACTION   = 'jus_cookie_register';
	const CHECK_ACTION      = 'jus_cookie_check';
	const DISCONNECT_ACTION = 'jus_cookie_disconnect';
	const PANEL_ACTION      = 'jus_cookie_open_panel';
	const TERMS_URL         = 'https://jus.com.tr/legal/privacy/cookie-manager-terms';
	const PRIVACY_URL       = 'https://jus.com.tr/legal/privacy/cookie-manager-privacy';

	/**
	 * Hook'ları bağlar.
	 */
	public function register() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_' . self::REGISTER_ACTION, array( $this, 'handle_register' ) );
		add_action( 'admin_post_' . self::CHECK_ACTION, array( $this, 'handle_check' ) );
		add_action( 'admin_post_' . self::DISCONNECT_ACTION, array( $this, 'handle_disconnect' ) );
		add_action( 'admin_post_' . self::PANEL_ACTION, array( $this, 'handle_open_panel' ) );
		add_filter( 'allowed_redirect_hosts', array( $this, 'allowed_redirect_hosts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . JUS_COOKIE_CONSENT_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Yönetici menüsüne sayfayı ekler ("JUS." + JUS ikonu).
	 */
	public function add_menu() {
		add_menu_page(
			__( 'JUS.', 'jus-cookie-manager' ),
			__( 'JUS.', 'jus-cookie-manager' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_page' ),
			$this->menu_icon(),
			80
		);
	}

	/**
	 * Menü ikonu: base64 data-URI olarak gömülü SVG (JUS cookie markası). Dosya URL'i yerine
	 * data-URI kullanılır; WordPress bunu ".wp-menu-image svg" olarak 20px arka plan ikonu gibi
	 * boyutlar (dosya URL'i <img> olarak doğal boyutta/büyük çizilir).
	 *
	 * @return string
	 */
	private function menu_icon() {
		// WordPress yönetici menüsü ikonları TEK RENGE boyanır (renk şemasına göre beyaz/gri). Bu yüzden
		// dolu (çok renkli) bir şekil tek renge düşünce "beyaz daire" gibi görünür. Çözüm: tek-renk kurabiye
		// SİLÜETİ; delikler ve ısırık `fill-rule="evenodd"` ile SAYDAM oyulur → boyanınca bile kurabiye okunur.
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20">'
			. '<path fill="#a7aaad" fill-rule="evenodd" clip-rule="evenodd" d="'
			// Dış kurabiye + sağ üstte ısırık (ısırık kenarı içe doğru iki yay ile oyulur).
			. 'M10 1.6c-.9 0-1.77.12-2.6.34a8.4 8.4 0 1 0 10.66 10.66A3.1 3.1 0 0 1 14 9.5a3.1 3.1 0 0 1-2.9-4.2A8.38 8.38 0 0 1 10 1.6Z'
			// Delikler (çikolata parçaları) — saydam oyulur.
			. 'M6.7 7.2a1.25 1.25 0 1 0 0 2.5 1.25 1.25 0 0 0 0-2.5Z'
			. 'M11.4 11.2a1.15 1.15 0 1 0 0 2.3 1.15 1.15 0 0 0 0-2.3Z'
			. 'M7 12.2a1 1 0 1 0 0 2 1 1 0 0 0 0-2Z'
			. 'M9.6 8.4a.85.85 0 1 0 0 1.7.85.85 0 0 0 0-1.7Z'
			. '"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Eklenti listesine "Ayarlar" kısayolu ekler.
	 *
	 * @param array $links Mevcut bağlantılar.
	 * @return array
	 */
	public function action_links( $links ) {
		$url      = admin_url( 'admin.php?page=' . self::MENU_SLUG );
		$settings = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ayarlar', 'jus-cookie-manager' ) . '</a>';
		array_unshift( $links, $settings );
		return $links;
	}

	/**
	 * Admin stilini yükler (yalnız kendi sayfamızda).
	 *
	 * @param string $hook Mevcut admin sayfası hook'u.
	 */
	public function enqueue_assets( $hook ) {
		if ( 'toplevel_page_' . self::MENU_SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'jus-cookie-manager-admin',
			JUS_COOKIE_CONSENT_URL . 'assets/admin.css',
			array(),
			JUS_COOKIE_CONSENT_VERSION
		);
		wp_enqueue_script(
			'jus-cookie-manager-admin',
			JUS_COOKIE_CONSENT_URL . 'assets/admin.js',
			array(),
			JUS_COOKIE_CONSENT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * "Kayıt ol / Giriş yap" aksiyonu: siteyi beklemede kaydeder ve "bağlantı bekleniyor" durumuna
	 * geçer. Portal kayıt/giriş sayfası YENİ SEKMEDE (tarayıcıda, JS window.open ile) açılır; bu uç
	 * yalnız mevcut WordPress sekmesini pending ekranına döndürür.
	 */
	public function handle_register() {
		$this->guard( self::REGISTER_ACTION );

		// İsteğe bağlı kullanıcı girdileri (site adı / yetkili e-postası).
		// Nonce + yetki guard() içinde check_admin_referer() ve current_user_can() ile doğrulandı.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$values = array();
		if ( isset( $_POST['jus_site_name'] ) ) {
			$values['site_name'] = sanitize_text_field( wp_unslash( $_POST['jus_site_name'] ) );
		}
		if ( isset( $_POST['jus_admin_email'] ) ) {
			$email = sanitize_email( wp_unslash( $_POST['jus_admin_email'] ) );
			if ( '' !== $email ) {
				$values['admin_email'] = $email;
			}
		}
		if ( ! empty( $values ) ) {
			Jus_Cookie_Consent_Options::update( $values );
		}

		$mode = ( isset( $_POST['jus_mode'] ) && 'login' === sanitize_key( wp_unslash( $_POST['jus_mode'] ) ) ) ? 'login' : 'signup';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		// Yönetici bağlanmayı burada açıkça seçti: site kimliği ancak şimdi üretilir ve site JUS'a
		// "beklemede" olarak tanıtılır. Backend geçici ulaşılamazsa bile akış sürer; bağlantı portalda
		// tamamlanıp "Durumu kontrol et" ile doğrulanır.
		Jus_Cookie_Consent_Options::ensure_identity();
		Jus_Cookie_Consent_Api_Client::register();
		Jus_Cookie_Consent_Options::mark_link_initiated();

		// Bu istek yeni sekmede açıldı (form target="_blank"): o sekme JUS kayıt/giriş sayfasına gider.
		wp_safe_redirect( Jus_Cookie_Consent_Api_Client::build_portal_url( $mode ) );
		exit;
	}

	/**
	 * "Durumu kontrol et" aksiyonu: site hesaba bağlandı mı diye yoklar.
	 */
	public function handle_check() {
		$this->guard( self::CHECK_ACTION );

		$result = Jus_Cookie_Consent_Api_Client::check_status();
		$status = ! empty( $result['linked'] ) ? 'connected' : 'link_pending';

		$this->redirect_back( array( 'jus_status' => $status ) );
	}

	/**
	 * "Bağlantıyı Kaldır" aksiyonu.
	 */
	public function handle_disconnect() {
		$this->guard( self::DISCONNECT_ACTION );

		$ok = Jus_Cookie_Consent_Api_Client::disconnect();

		// Yerel bağlantı durumunu temizle (kimlik korunur; yeniden bağlanınca aynı site geri gelir).
		Jus_Cookie_Consent_Options::update(
			array(
				'domain_id'         => '',
				'script_url'        => '',
				'banner_configured' => false,
				'connected_at'      => 0,
				'link_initiated_at' => 0,
			)
		);

		$this->redirect_back( array( 'jus_status' => $ok ? 'disconnected' : 'disconnect_failed' ) );
	}

	/**
	 * "JUS. panelini aç" aksiyonu: tek kullanımlık panel oturumu alır ve JUS panelini açar.
	 *
	 * Panel WordPress içine gömülmez (iframe yok); form yeni sekmede gönderilir ve o sekme JUS
	 * paneline yönlenir. Oturum yalnız bu tıklamada istenir.
	 */
	public function handle_open_panel() {
		$this->guard( self::PANEL_ACTION );

		if ( ! Jus_Cookie_Consent_Options::is_connected() ) {
			$this->redirect_back( array() );
		}

		$panel_url = Jus_Cookie_Consent_Api_Client::build_panel_url();
		if ( is_wp_error( $panel_url ) ) {
			$this->redirect_back( array( 'jus_status' => 'panel_failed' ) );
		}

		wp_safe_redirect( $panel_url );
		exit;
	}

	/**
	 * JUS portal adresini güvenli yönlendirme listesine ekler (wp_safe_redirect).
	 *
	 * @param string[] $hosts İzinli host'lar.
	 * @return string[]
	 */
	public function allowed_redirect_hosts( $hosts ) {
		foreach ( array( Jus_Cookie_Consent_Api_Client::panel_base(), Jus_Cookie_Consent_Api_Client::api_base() ) as $base ) {
			$host = wp_parse_url( $base, PHP_URL_HOST );
			if ( $host && ! in_array( $host, $hosts, true ) ) {
				$hosts[] = $host;
			}
		}
		return $hosts;
	}

	/**
	 * Sayfayı duruma göre çizer.
	 */
	public function render_page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Bu sayfaya erişim yetkiniz yok.', 'jus-cookie-manager' ) );
		}

		// Bağlanma başlatıldı ama henüz bağlı değilse (portaldan yeni dönülmüş olabilir): durumu
		// OTOMATİK yokla — kullanıcı "Durumu kontrol et"e basmadan/sayfayı yenilemeden bağlanınca geçsin.
		if ( Jus_Cookie_Consent_Options::is_link_pending() ) {
			Jus_Cookie_Consent_Api_Client::check_status();
		}

		$opts      = Jus_Cookie_Consent_Options::all();
		$connected = Jus_Cookie_Consent_Options::is_connected();

		echo '<div class="wrap jus-wrap">';
		$this->render_header();
		$this->render_notice();

		if ( $connected ) {
			$this->render_connected_view( $opts );
		} else {
			// Bağlı değilken DAİMA ilk tasarım (hero onboarding). Kullanıcı bağlanmayı başlattıysa
			// ayrı/sade bir ekrana geçme; onboarding'in içine "durumu kontrol et" şeridi ekle.
			$this->render_onboarding_view( $opts );
		}

		echo '</div>';
	}

	/**
	 * Üst başlık (JUS logosu + modül adı).
	 */
	private function render_header() {
		echo '<div class="jus-topbar">';
		printf(
			'<img class="jus-logo" src="%s" alt="%s" />',
			esc_url( JUS_COOKIE_CONSENT_URL . 'assets/jus-logo.svg' ),
			esc_attr__( 'JUS.', 'jus-cookie-manager' )
		);
		echo '<span class="jus-topbar-sub">' . esc_html__( 'Çerez Yönetimi', 'jus-cookie-manager' ) . '</span>';
		echo '</div>';
	}

	/**
	 * Bağlı değilken: CookieYes benzeri onboarding (adımlar + kayıt/giriş).
	 *
	 * @param array $opts Ayarlar.
	 */
	private function render_onboarding_view( $opts ) {
		$site_name   = '' !== $opts['site_name'] ? $opts['site_name'] : get_bloginfo( 'name' );
		$admin_email = '' !== $opts['admin_email'] ? $opts['admin_email'] : get_bloginfo( 'admin_email' );

		// Bağlanma başlatıldıysa (portala gidildi) ilk tasarımın üstünde ince bir "durumu kontrol et"
		// şeridi göster — ekranı sade bir sayfaya çevirme.
		if ( Jus_Cookie_Consent_Options::is_link_pending() ) {
			echo '<div class="jus-pending-bar">';
			echo '<div class="jus-pending-text"><strong>' . esc_html__( 'Bağlantı bekleniyor', 'jus-cookie-manager' ) . '</strong> — '
				. esc_html__( 'Portalda sitenizi hesabınıza bağlamayı tamamladıysanız durumu kontrol edin.', 'jus-cookie-manager' ) . '</div>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( self::CHECK_ACTION );
			echo '<input type="hidden" name="action" value="' . esc_attr( self::CHECK_ACTION ) . '" />';
			echo '<button type="submit" class="jus-btn jus-btn-navy">' . esc_html__( 'Durumu kontrol et', 'jus-cookie-manager' ) . '</button>';
			echo '</form>';
			echo '</div>';
		}

		// Markalı hero: başlık + çağrı butonları (kayıt / giriş).
		echo '<div class="jus-hero">';
		echo '<div class="jus-hero-body">';
		echo '<span class="jus-hero-badge">' . esc_html__( 'KVKK & GDPR uyumlu', 'jus-cookie-manager' ) . '</span>';
		echo '<h2 class="jus-hero-title">' . esc_html__( 'Çerez onayınızı tek panelden yönetin', 'jus-cookie-manager' ) . '</h2>';
		echo '<p class="jus-hero-text">' . esc_html__( 'JUS. hesabınıza bağlanın; çerez banner\'ınızı tasarlayıp yayınlayın, ziyaretçi onaylarını güvenle saklayın. Ücretsiz başlayın, dilerseniz kredi kartıyla üst pakete geçin.', 'jus-cookie-manager' ) . '</p>';

		// Form YENİ SEKMEDE gönderilir: o sekmede site JUS'a tanıtılır ve JUS kayıt/giriş sayfası açılır.
		// Bu sekme assets/admin.js ile "bağlantı bekleniyor" durumuna geçer. Sayfa açılışında JUS'a
		// hiçbir çağrı yapılmaz ve site kimliği üretilmez; ikisi de yalnız bu tıklamayla olur.
		$pending_url = add_query_arg(
			array(
				'page'       => self::MENU_SLUG,
				'jus_status' => 'linking',
			),
			admin_url( 'admin.php' )
		);

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" target="_blank" rel="noopener" class="jus-hero-actions" id="jus-connect-form" data-jus-pending="' . esc_url( $pending_url ) . '">';
		wp_nonce_field( self::REGISTER_ACTION );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::REGISTER_ACTION ) . '" />';
		echo '<input type="hidden" name="jus_site_name" value="' . esc_attr( $site_name ) . '" />';
		echo '<input type="hidden" name="jus_admin_email" value="' . esc_attr( $admin_email ) . '" />';
		echo '<button type="submit" name="jus_mode" value="signup" class="jus-btn jus-btn-accent">'
			. esc_html__( 'Ücretsiz başla — yeni hesap', 'jus-cookie-manager' ) . '</button>';
		echo '<button type="submit" name="jus_mode" value="login" class="jus-btn jus-btn-ghost">'
			. esc_html__( 'Mevcut hesapla bağlan', 'jus-cookie-manager' ) . '</button>';
		echo '</form>';
		echo '</div>';
		echo '</div>';

		// Tıklamada portalı yeni sekmede açan davranış assets/admin.js'te (enqueue_assets ile yüklenir).

		// Özellik kartları (kendi tasarımımız — adım listesi değil).
		$features = array(
			array(
				'icon'  => $this->icon_shield(),
				'title' => __( 'Hazır çerez banner\'ı', 'jus-cookie-manager' ),
				'text'  => __( 'KVKK/GDPR uyumlu banner sitenize otomatik eklenir; tasarımı panelden değiştirirsiniz.', 'jus-cookie-manager' ),
			),
			array(
				'icon'  => $this->icon_doc(),
				'title' => __( 'Onay kayıtları', 'jus-cookie-manager' ),
				'text'  => __( 'Ziyaretçilerin çerez tercihleri güvenle saklanır; gerektiğinde kanıt olarak sunulur.', 'jus-cookie-manager' ),
			),
			array(
				'icon'  => $this->icon_spark(),
				'title' => __( 'Kolay yükseltme', 'jus-cookie-manager' ),
				'text'  => __( 'Trafiğiniz büyüdükçe kredi kartıyla birkaç saniyede üst pakete geçersiniz.', 'jus-cookie-manager' ),
			),
		);

		echo '<div class="jus-features">';
		foreach ( $features as $f ) {
			echo '<div class="jus-feature">';
			echo '<span class="jus-feature-ic">' . $f['icon'] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<strong>' . esc_html( $f['title'] ) . '</strong>';
			echo '<p class="jus-muted">' . esc_html( $f['text'] ) . '</p>';
			echo '</div>';
		}
		echo '</div>';

		// "Bağlanınca ne olur" — ince not.
		echo '<p class="jus-footnote">'
			. esc_html__( 'Bağlandığınızda banner JUS. üzerinden yüklenir, seçtiğiniz paketin aylık görüntülenme limiti geçerli olur ve istediğiniz zaman bağlantıyı kaldırabilirsiniz.', 'jus-cookie-manager' )
			. ' <a href="' . esc_url( self::TERMS_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Kullanım Koşulları', 'jus-cookie-manager' ) . '</a>'
			. ' · <a href="' . esc_url( self::PRIVACY_URL ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Gizlilik Politikası', 'jus-cookie-manager' ) . '</a>'
			. '</p>';
	}

	/** Kalkan ikonu (inline SVG). @return string */
	private function icon_shield() {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg>';
	}

	/** Belge/kayıt ikonu (inline SVG). @return string */
	private function icon_doc() {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M9.5 12h5M9.5 15.5h5"/></svg>';
	}

	/** Yükselme/kıvılcım ikonu (inline SVG). @return string */
	private function icon_spark() {
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4v10"/><path d="M8 8l4-4 4 4"/><path d="M5 18h14"/></svg>';
	}

	/**
	 * Bağlıyken: bağlantı/paket/banner durumu + JUS panelini yeni sekmede açma + bağlantıyı kaldırma.
	 *
	 * JUS paneli WordPress içine gömülmez (iframe yok). Panel, yönetici "JUS. panelini aç"a bastığında
	 * tek kullanımlık oturumla yeni sekmede açılır.
	 *
	 * @param array $opts Ayarlar.
	 */
	private function render_connected_view( $opts ) {
		$site_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$plan      = '' !== $opts['plan_code'] ? ucfirst( $opts['plan_code'] ) : __( 'Ücretsiz', 'jus-cookie-manager' );
		$live      = '' !== $opts['script_url'] || '' !== $opts['domain_id'];

		echo '<div class="jus-card jus-connected">';
		echo '<h2 class="jus-card-title">' . esc_html__( 'Siteniz JUS. hesabınıza bağlı', 'jus-cookie-manager' ) . '</h2>';

		echo '<table class="widefat striped jus-status-table"><tbody>';
		printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html__( 'Site', 'jus-cookie-manager' ), esc_html( (string) $site_host ) );
		printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html__( 'Paket', 'jus-cookie-manager' ), esc_html( $plan ) );
		printf(
			'<tr><th scope="row">%s</th><td>%s</td></tr>',
			esc_html__( 'Çerez banner\'ı', 'jus-cookie-manager' ),
			$live ? esc_html__( 'Sitenizde yayında', 'jus-cookie-manager' ) : esc_html__( 'Henüz yayında değil', 'jus-cookie-manager' )
		);
		echo '</tbody></table>';

		echo '<p class="jus-muted">' . esc_html__( 'Banner tasarımı, onay kayıtları ve paket yükseltme JUS. panelinde yapılır. Panel yeni sekmede açılır.', 'jus-cookie-manager' ) . '</p>';

		echo '<div class="jus-connected-actions">';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" target="_blank" rel="noopener">';
		wp_nonce_field( self::PANEL_ACTION );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::PANEL_ACTION ) . '" />';
		echo '<button type="submit" class="button button-primary">' . esc_html__( 'JUS. panelini aç', 'jus-cookie-manager' ) . '</button>';
		echo '</form>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( self::CHECK_ACTION );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::CHECK_ACTION ) . '" />';
		echo '<button type="submit" class="button">' . esc_html__( 'Durumu yenile', 'jus-cookie-manager' ) . '</button>';
		echo '</form>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="jus-disconnect">';
		wp_nonce_field( self::DISCONNECT_ACTION );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::DISCONNECT_ACTION ) . '" />';
		echo '<button type="submit" class="button-link jus-danger">' . esc_html__( 'Bağlantıyı kaldır', 'jus-cookie-manager' ) . '</button>';
		echo '</form>';
		echo '</div>';
		echo '</div>';
	}

	/**
	 * Aksiyon sonrası bildirim (başarı/hata/bilgi) gösterir.
	 */
	private function render_notice() {
		if ( ! isset( $_GET['jus_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$status = sanitize_key( wp_unslash( $_GET['jus_status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$map    = array(
			'connected'         => array( 'success', __( 'Siteniz JUS. hesabınıza bağlandı.', 'jus-cookie-manager' ) ),
			'linking'           => array( 'info', __( 'Portalda bağlamayı tamamladıysanız "Durumu kontrol et"e basın.', 'jus-cookie-manager' ) ),
			'link_pending'      => array( 'warning', __( 'Bağlantı henüz tamamlanmadı. Portalda sitenizi hesabınıza bağlayıp tekrar deneyin.', 'jus-cookie-manager' ) ),
			'disconnected'      => array( 'success', __( 'Bağlantı kaldırıldı.', 'jus-cookie-manager' ) ),
			'disconnect_failed' => array( 'error', __( 'Bağlantı kaldırılamadı. Lütfen tekrar deneyin.', 'jus-cookie-manager' ) ),
			'panel_failed'      => array( 'error', __( 'JUS. paneli şu anda açılamadı. Lütfen tekrar deneyin.', 'jus-cookie-manager' ) ),
		);
		if ( ! isset( $map[ $status ] ) ) {
			return;
		}
		list( $type, $text ) = $map[ $status ];

		printf(
			'<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
			esc_attr( $type ),
			esc_html( $text )
		);
	}

	/**
	 * Aksiyon öncesi nonce + yetki kontrolü.
	 *
	 * @param string $action Aksiyon adı (nonce).
	 */
	private function guard( $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Yetkiniz yok.', 'jus-cookie-manager' ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Ayar sayfasına geri yönlendirir.
	 *
	 * @param array $args Sorgu parametreleri.
	 */
	private function redirect_back( array $args ) {
		$args = array_merge( array( 'page' => self::MENU_SLUG ), $args );
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
		exit;
	}
}
