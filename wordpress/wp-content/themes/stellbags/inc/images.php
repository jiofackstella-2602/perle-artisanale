<?php
/**
 * Tailles d'images et visuel de remplacement.
 * Valeurs figées par docs/charte.md section 3.2, reprises dans architecture.md 9.2.
 * Toutes les photos de produit sont en 4:5, sauf l'aperçu de partage, en bannière.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function stellbags_tailles_images() {
	add_image_size( 'stb-carte', 640, 800, true );
	add_image_size( 'stb-fiche', 1000, 1250, true );
	add_image_size( 'stb-miniature', 160, 200, true );
	add_image_size( 'stb-galerie', 800, 1000, true );
	add_image_size( 'stb-partage', 1200, 630, true );
	add_image_size( 'stb-ouverture', 1200, 1500, true );
}
add_action( 'after_setup_theme', 'stellbags_tailles_images' );

/**
 * Désactive les tailles du cœur de WordPress dont le thème ne se sert pas :
 * elles multiplient les fichiers sur un hébergement mutualisé pour rien.
 */
function stellbags_retirer_tailles_inutiles( $tailles ) {
	unset( $tailles['medium_large'], $tailles['1536x1536'], $tailles['2048x2048'] );
	return $tailles;
}
add_filter( 'intermediate_image_sizes_advanced', 'stellbags_retirer_tailles_inutiles' );

/** Adresse du visuel neutre, affiché quand un produit n'a aucune photo (US-30). */
function stellbags_image_remplacement() {
	return get_template_directory_uri() . '/img/produit-sans-photo.svg';
}

/**
 * Les photos d'un produit : la photo principale d'abord, puis la galerie.
 * Rend un tableau d'identifiants de médias.
 */
function stellbags_galerie( $post_id ) {
	$ids = array();

	$principale = get_post_thumbnail_id( $post_id );
	if ( $principale ) {
		$ids[] = (int) $principale;
	}

	$supplementaires = (string) get_post_meta( $post_id, 'stb_galerie', true );
	foreach ( array_filter( array_map( 'absint', explode( ',', $supplementaires ) ) ) as $id ) {
		if ( ! in_array( $id, $ids, true ) && wp_attachment_is_image( $id ) ) {
			$ids[] = $id;
		}
	}

	// Six photos au maximum (architecture 4.2).
	return array_slice( $ids, 0, 6 );
}

/**
 * La balise img de la photo principale, ou le visuel neutre si le produit n'en a pas.
 * Ne rend jamais une image cassée.
 */
function stellbags_photo_principale( $post_id, $taille = 'stb-carte', $classe = '', $prioritaire = false ) {
	$dimensions = array(
		'stb-carte'     => array( 640, 800 ),
		'stb-fiche'     => array( 1000, 1250 ),
		'stb-miniature' => array( 160, 200 ),
		'stb-galerie'   => array( 800, 1000 ),
		'stb-ouverture' => array( 1200, 1500 ),
	);
	list( $largeur, $hauteur ) = $dimensions[ $taille ] ?? $dimensions['stb-carte'];

	$attributs = array(
		'class'   => $classe,
		'loading' => $prioritaire ? 'eager' : 'lazy',
	);
	if ( $prioritaire ) {
		$attributs['fetchpriority'] = 'high';
	}

	$id = get_post_thumbnail_id( $post_id );
	if ( $id ) {
		// Si le texte alternatif est vide, on reprend le nom du produit (architecture 4.2).
		$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		if ( '' === $alt ) {
			$attributs['alt'] = get_the_title( $post_id );
		}
		return wp_get_attachment_image( $id, $taille, false, $attributs );
	}

	return sprintf(
		'<img src="%1$s" width="%2$d" height="%3$d" class="%4$s" alt="" loading="%5$s">',
		esc_url( stellbags_image_remplacement() ),
		$largeur,
		$hauteur,
		esc_attr( $classe ),
		esc_attr( $attributs['loading'] )
	);
}
