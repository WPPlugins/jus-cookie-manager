/**
 * JUS. Cookie Manager — WP Consent API köprüsü.
 *
 * JUS banner'ı (window.JusCookieManager) her onay kararında ve kayıtlı karar sayfa açılışında
 * yeniden uygulandığında updateConsentState() çağırır. Bu köprü o çağrıyı sarar ve kararı
 * WP Consent API kategorilerine aktarır (wp_set_consent):
 *
 *   functionality/personalization_storage -> preferences
 *   analytics_storage                     -> statistics, statistics-anonymous
 *   ad_storage                            -> marketing
 *   (functional: WP Consent API'de her zaman izinli; zorunlu çerezler)
 *
 * Banner script'i asenkron yüklendiği için JusCookieManager hazır olana dek kısa süre beklenir.
 */
( function () {
	'use strict';

	var MAX_WAIT_MS = 15000;
	var POLL_MS = 100;

	var CATEGORY_MAP = {
		preferences: 'functionality_storage',
		statistics: 'analytics_storage',
		'statistics-anonymous': 'analytics_storage',
		marketing: 'ad_storage'
	};

	function push( state ) {
		if ( typeof window.wp_set_consent !== 'function' || ! state ) {
			return;
		}
		Object.keys( CATEGORY_MAP ).forEach( function ( category ) {
			var granted = state[ CATEGORY_MAP[ category ] ] === 'granted';
			window.wp_set_consent( category, granted ? 'allow' : 'deny' );
		} );
	}

	function hasStoredDecision( jcm ) {
		try {
			return typeof jcm._readRawConsentCookie === 'function' && !! jcm._readRawConsentCookie();
		} catch ( e ) {
			return false;
		}
	}

	function attach( jcm ) {
		if ( jcm.__jusWpConsentBridge || typeof jcm.updateConsentState !== 'function' ) {
			return;
		}
		jcm.__jusWpConsentBridge = true;

		var original = jcm.updateConsentState;
		jcm.updateConsentState = function () {
			var result = original.apply( jcm, arguments );
			push( jcm._currentConsentState );
			return result;
		};

		// Karar banner'dan önce uygulanmışsa (kayıtlı onay) mevcut durumu bir kez aktar.
		if ( hasStoredDecision( jcm ) ) {
			push( jcm._currentConsentState );
		}
	}

	var waited = 0;
	( function waitForCmp() {
		var jcm = window.JusCookieManager;
		if ( jcm && typeof jcm.updateConsentState === 'function' ) {
			attach( jcm );
			return;
		}
		waited += POLL_MS;
		if ( waited < MAX_WAIT_MS ) {
			window.setTimeout( waitForCmp, POLL_MS );
		}
	} )();
} )();
