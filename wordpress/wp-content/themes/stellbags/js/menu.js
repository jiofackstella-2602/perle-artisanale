/**
 * Confort du menu. La page fonctionne entièrement sans ce fichier :
 * le repli est assuré par la balise details, pas par du JavaScript.
 */
( function () {
	'use strict';

	var menu = document.querySelector( '.stb-menu' );
	if ( ! menu ) {
		return;
	}

	// Échap referme le menu et redonne le focus au bouton.
	document.addEventListener( 'keydown', function ( evenement ) {
		if ( 'Escape' !== evenement.key || ! menu.open ) {
			return;
		}
		menu.open = false;
		var bouton = menu.querySelector( '.stb-menu__bouton' );
		if ( bouton ) {
			bouton.focus();
		}
	} );

	// Un clic en dehors referme le menu.
	document.addEventListener( 'click', function ( evenement ) {
		if ( menu.open && ! menu.contains( evenement.target ) ) {
			menu.open = false;
		}
	} );
}() );
