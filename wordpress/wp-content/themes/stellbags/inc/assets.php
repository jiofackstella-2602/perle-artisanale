<?php
/**
 * Chargement des styles et des scripts.
 * Une seule feuille de style, et aucun JavaScript bloquant : le site doit
 * s'afficher en moins de 3 secondes en 3G (RG-30).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Les deux polices téléchargées, et leurs fichiers attendus dans fonts/.
 * Le texte courant n'est pas dans cette liste : il utilise la police déjà
 * installée sur le téléphone, donc zéro téléchargement (charte 2.1).
 */
function stellbags_polices() {
	return array(
		array(
			'famille' => 'Cormorant Garamond',
			'graisse' => 600,
			'fichier' => 'cormorant-garamond-600.woff2',
		),
		array(
			'famille' => 'Dancing Script',
			'graisse' => 600,
			'fichier' => 'dancing-script-600.woff2',
		),
	);
}

/**
 * Les polices réellement présentes sur le disque.
 * Si un fichier manque, on ne déclare rien pour lui : le navigateur retombe
 * sur la pile système, qui est lisible. Jamais de requête vers un fichier absent.
 */
function stellbags_polices_presentes() {
	$presentes = array();
	foreach ( stellbags_polices() as $police ) {
		if ( file_exists( STELLBAGS_DIR . '/fonts/' . $police['fichier'] ) ) {
			$presentes[] = $police;
		}
	}
	return $presentes;
}

/**
 * Les règles @font-face, ajoutées à la feuille de style existante plutôt que
 * dans un fichier à part : le site ne charge qu'une seule feuille (RG-30).
 */
function stellbags_css_polices() {
	$css = '';
	foreach ( stellbags_polices_presentes() as $police ) {
		$css .= sprintf(
			'@font-face{font-family:"%1$s";font-style:normal;font-weight:%2$d;font-display:swap;src:url("%3$s") format("woff2");}',
			$police['famille'],
			(int) $police['graisse'],
			esc_url( get_template_directory_uri() . '/fonts/' . $police['fichier'] )
		);
	}
	return $css;
}

/**
 * Demande au navigateur de charger les polices tout de suite, en même temps
 * que la feuille de style, au lieu d'attendre de les rencontrer dans le CSS.
 */
function stellbags_precharger_polices() {
	foreach ( stellbags_polices_presentes() as $police ) {
		printf(
			'<link rel="preload" as="font" type="font/woff2" crossorigin href="%s">' . "\n",
			esc_url( get_template_directory_uri() . '/fonts/' . $police['fichier'] )
		);
	}
}
add_action( 'wp_head', 'stellbags_precharger_polices', 2 );

function stellbags_assets() {
	wp_enqueue_style( 'stellbags', get_stylesheet_uri(), array(), STELLBAGS_VERSION );

	$polices = stellbags_css_polices();
	if ( '' !== $polices ) {
		wp_add_inline_style( 'stellbags', $polices );
	}

	// Confort uniquement : les pages fonctionnent sans ces deux fichiers.
	wp_enqueue_script( 'stellbags-menu', get_template_directory_uri() . '/js/menu.js', array(), STELLBAGS_VERSION, true );
	wp_enqueue_script( 'stellbags-lightbox', get_template_directory_uri() . '/js/lightbox.js', array(), STELLBAGS_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'stellbags_assets' );

/** jQuery n'est pas chargé côté public : aucun script du thème n'en a besoin. */
function stellbags_sans_jquery() {
	if ( ! is_admin() ) {
		wp_deregister_script( 'jquery' );
	}
}
add_action( 'wp_enqueue_scripts', 'stellbags_sans_jquery', 1 );

/** Le thème n'utilise pas les styles de blocs du cœur de WordPress. */
function stellbags_retirer_styles_blocs() {
	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );
}
add_action( 'wp_enqueue_scripts', 'stellbags_retirer_styles_blocs', 100 );

/** Pas d'emojis : une requête et un script de moins sur chaque page. */
function stellbags_sans_emojis() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
}
add_action( 'init', 'stellbags_sans_emojis' );
