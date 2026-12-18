/**
 * Agrandissement des photos, au toucher et au clavier.
 * Confort uniquement : sans ce fichier, les photos restent visibles à leur
 * taille normale et la page reste utilisable.
 */
( function () {
	'use strict';

	var photos = document.querySelectorAll( '.stb-fiche__photo, .stb-fiche__miniatures img, .stb-galerie img' );
	if ( ! photos.length ) {
		return;
	}

	var voile = null;
	var declencheur = null;

	function fermer() {
		if ( ! voile ) {
			return;
		}
		voile.remove();
		voile = null;
		document.body.style.overflow = '';
		if ( declencheur ) {
			declencheur.focus();
		}
	}

	function ouvrir( image ) {
		fermer();
		declencheur = image;

		voile = document.createElement( 'div' );
		voile.setAttribute( 'role', 'dialog' );
		voile.setAttribute( 'aria-modal', 'true' );
		voile.setAttribute( 'aria-label', image.alt || 'Photo agrandie' );
		voile.style.cssText =
			'position:fixed;inset:0;z-index:100;background:rgba(59,42,32,.88);' +
			'display:flex;align-items:center;justify-content:center;padding:16px';

		var grande = document.createElement( 'img' );
		grande.src = image.currentSrc || image.src;
		grande.alt = image.alt || '';
		grande.style.cssText = 'max-width:100%;max-height:100%;border-radius:8px';

		var bouton = document.createElement( 'button' );
		bouton.type = 'button';
		bouton.textContent = 'Fermer';
		bouton.setAttribute( 'aria-label', 'Fermer la photo agrandie' );
		bouton.style.cssText =
			'position:absolute;top:16px;right:16px;min-width:44px;min-height:44px;' +
			'padding:0 16px;border:0;border-radius:999px;background:#FFFDF9;color:#3B2A20;' +
			'font:inherit;font-weight:600;cursor:pointer';

		voile.appendChild( grande );
		voile.appendChild( bouton );
		document.body.appendChild( voile );
		document.body.style.overflow = 'hidden';
		bouton.focus();

		bouton.addEventListener( 'click', fermer );
		voile.addEventListener( 'click', function ( evenement ) {
			if ( evenement.target === voile ) {
				fermer();
			}
		} );
	}

	document.addEventListener( 'keydown', function ( evenement ) {
		if ( 'Escape' === evenement.key ) {
			fermer();
		}
	} );

	Array.prototype.forEach.call( photos, function ( image ) {
		// Les photos deviennent actionnables au clavier comme au toucher.
		image.setAttribute( 'tabindex', '0' );
		image.setAttribute( 'role', 'button' );
		image.style.cursor = 'zoom-in';

		image.addEventListener( 'click', function () {
			ouvrir( image );
		} );
		image.addEventListener( 'keydown', function ( evenement ) {
			if ( 'Enter' === evenement.key || ' ' === evenement.key ) {
				evenement.preventDefault();
				ouvrir( image );
			}
		} );
	} );
}() );
