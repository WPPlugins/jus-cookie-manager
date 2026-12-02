=== JUS. Cookie Manager ===
Contributors: juspoint
Tags: cookie consent, gdpr, kvkk, cookie banner, consent mode
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

KVKK and GDPR compliant cookie consent banner with Google Consent Mode v2 and WP Consent API support. Start free.

== Description ==

JUS. Cookie Manager adds a KVKK (Turkish data protection law) and GDPR compliant cookie consent
banner to your site, with built-in **Google Consent Mode v2** and **WP Consent API** support.
Install the plugin, create a free JUS account (or connect an existing one) and the banner goes live
on your site. Banner design, consent logs and plan upgrades are managed in the JUS panel, which
opens in a new browser tab from the plugin's admin page.

The plugin's admin screen is currently in Turkish. Button labels in this readme are given in
English with the Turkish label in parentheses.

**Features**

* KVKK / GDPR compliant cookie consent banner
* Free plan to get started instantly
* Visitor consent logs and reporting
* Google Consent Mode v2 support
* WP Consent API support: plugins such as WooCommerce, Site Kit and form plugins can read the
  visitor's choice from the banner (requires the WP Consent API plugin)
* Connection, plan and banner status in the WordPress admin; one click opens the JUS panel
* Upgrade to a higher quota plan by credit card

== External services ==

This plugin relies on the JUS cookie consent service (portal.jus.com.tr), operated by JUS.
The cookie banner does not work without it.

What is sent, and when:

* **When you click "Start free" ("Ücretsiz başla") or "Connect existing account" ("Mevcut hesapla bağlan"):** your site URL, site name,
  the e-mail address shown on the form (the site admin e-mail by default), the admin language
  and a randomly generated site ID and secret. This registers your site so it can be linked to
  your JUS account. The JUS sign-up / sign-in page then opens in a new browser tab.
* **When you click "Check status" ("Durumu kontrol et"), "Refresh status" ("Durumu yenile"),
  "Open JUS panel" ("JUS. panelini aç") or "Disconnect" ("Bağlantıyı kaldır"):** the site ID
  with an HMAC signature (the secret itself is never sent again), to check the link, obtain a
  short-lived one-time panel session (the panel then opens in a new tab) or remove the site.
* **On your public pages, once linked:** the banner script is loaded from portal.jus.com.tr. It
  records each visitor's consent decision together with technical data (IP address,
  browser/device information, time of consent) as the legally required consent log.
* **On uninstall (only if you connected the site before):** the site ID with an HMAC signature,
  to remove the site from JUS.

Nothing is sent to JUS, and no site ID is created, until you click "Start free" or
"Connect existing account". The plugin does not embed any external page in the WordPress admin.

Service provider: JUS — https://jus.com.tr/
Terms of use: https://jus.com.tr/legal/privacy/cookie-manager-terms
Privacy policy: https://jus.com.tr/legal/privacy/cookie-manager-privacy

== Installation ==

1. Install and activate the plugin.
2. Open **JUS.** from the WordPress admin menu.
3. Click **Start free** ("Ücretsiz başla") for a new account or **Connect existing account**
   ("Mevcut hesapla bağlan").
4. Complete sign-up / sign-in in the new tab, then return to WordPress and click **Check status**
   ("Durumu kontrol et").
5. The banner goes live on your site. Click **Open JUS panel** ("JUS. panelini aç") to design it;
   the panel opens in a new tab.

== Frequently Asked Questions ==

= Is it free? =

Yes, you start on the free plan. For a higher quota (more monthly consents, multiple languages,
more frequent scans) you can upgrade to a paid plan by credit card in the JUS panel.

= Do I need a JUS account? =

Yes. The connect buttons open the JUS sign-up / sign-in page, where you create a free account
(or use an existing one) and link your site to it. After that, the plugin's admin page shows the
connection status and opens the JUS panel in a new tab.

= Where are card payments processed? =

Payments are made inside the JUS panel through the PayTR payment page. The plugin never sees or
stores card data.

= What happens when I disconnect or uninstall? =

The banner is removed from your site immediately and the site is removed from your JUS account.
Local plugin settings are deleted on uninstall.

== Changelog ==

= 1.0.0 =
* Initial public release on WordPress.org as JUS. Cookie Manager.
* WP Consent API support (consent type: opt-in).
* Scripts are loaded with wp_enqueue_script; readme in English.

= 0.9.6 =
* Fix: on a fresh install the site ID was missing from the "Start free" / "Connect existing account"
  portal link, so a newly created account could not be linked to the site.

= 0.1.0 =
* Initial release: connect to JUS, free plan provisioning and banner script injection.

== Upgrade Notice ==

= 1.0.0 =
Initial public release.
