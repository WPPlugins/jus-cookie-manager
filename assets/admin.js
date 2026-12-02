/**
 * JUS. Cookie Manager — admin onboarding.
 *
 * "Ücretsiz başla" / "Mevcut hesapla bağlan" formu yeni sekmede gönderilir (target="_blank"):
 * o sekmede site JUS'a tanıtılır ve JUS kayıt/giriş sayfası açılır. Bu sekme kısa bir süre sonra
 * "bağlantı bekleniyor" ekranına geçer.
 */
( function () {
	'use strict';

	var form = document.getElementById( 'jus-connect-form' );
	if ( ! form ) {
		return;
	}

	form.addEventListener( 'submit', function () {
		var pendingUrl = form.getAttribute( 'data-jus-pending' );
		if ( pendingUrl ) {
			window.setTimeout( function () {
				window.location.assign( pendingUrl );
			}, 1500 );
		}
	} );
} )();
