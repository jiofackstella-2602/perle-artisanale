<?php
/**
 * Supports du thème, menu, et création des pages obligatoires à l'activation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Déclare ce que le thème sait faire.
 */
function stellbags_setup() {
	load_theme_textdomain( 'stellbags', STELLBAGS_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );

	register_nav_menus(
		array(
			'principal' => __( 'Menu principal (les six rubriques)', 'stellbags' ),
			'pied'      => __( 'Pied de page', 'stellbags' ),
		)
	);
}
add_action( 'after_setup_theme', 'stellbags_setup' );

/**
 * Les pages du site, avec le gabarit qui leur correspond.
 * Le nom du fichier de gabarit dépend du slug : page-sur-mesure.php pour sur-mesure.
 * Changer un slug ici casse les liens partagés : voir la question Q1 des spécifications.
 */
function stellbags_pages_obligatoires() {
	return array(
		'accueil'             => __( 'Accueil', 'stellbags' ),
		'sur-mesure'          => __( 'Sur mesure', 'stellbags' ),
		'formation'           => __( 'Formation', 'stellbags' ),
		'realisations'        => __( 'Réalisations', 'stellbags' ),
		'atelier'             => __( "L'atelier", 'stellbags' ),
		'contact'             => __( 'Contact', 'stellbags' ),
		'mentions-legales'    => __( 'Mentions légales', 'stellbags' ),
		'donnees-personnelles'=> __( 'Données personnelles', 'stellbags' ),
	);
}

/**
 * Le contenu de départ d'une page, quand il est déjà connu et validé par la cliente.
 * Renvoie une chaîne vide pour les pages dont le texte reste à fournir.
 *
 * CONTENU RÉEL : le texte de « L'atelier » a été fourni par la cliente et la version
 * courte a été retenue le 19/12/2026. Ce n'est pas du texte de démonstration :
 * ne pas le réécrire, et ne pas revenir à la version longue de la veille.
 * Le texte parle au nom de l'atelier (« nous »), pas à la première personne.
 * Les pages Formation et Sur mesure attendent encore leur texte.
 */
function stellbags_contenu_page( $slug ) {
	if ( 'atelier' !== $slug ) {
		return '';
	}

	$paragraphes = array(
		__( "STELLBAGS est un atelier de perlage fondé à Yaoundé en 2026, né d'une passion devenue savoir-faire.", 'stellbags' ),
		__( "Chaque sac, chaque pièce de mariée, chaque accessoire est monté à la main, perle après perle. Pas de production en série : des pièces uniques.", 'stellbags' ),
		__( "Nous créons sur mesure, et nous transmettons ce métier à travers nos formations au perlage.", 'stellbags' ),
	);

	$blocs = array();
	foreach ( $paragraphes as $paragraphe ) {
		$blocs[] = "<!-- wp:paragraph -->\n<p>" . $paragraphe . "</p>\n<!-- /wp:paragraph -->";
	}

	return implode( "\n\n", $blocs );
}

/**
 * À l'activation du thème : crée les pages manquantes, règle l'accueil,
 * crée les quatre catégories, le rôle gérante, et régénère les adresses.
 */
function stellbags_activation() {
	foreach ( stellbags_pages_obligatoires() as $slug => $titre ) {
		$contenu = stellbags_contenu_page( $slug );
		$page    = get_page_by_path( $slug );

		if ( $page ) {
			// La page existe déjà. On n'écrase jamais un texte saisi dans l'administration :
			// on ne remplit que si elle est restée vide.
			if ( '' !== $contenu && '' === trim( (string) $page->post_content ) ) {
				wp_update_post(
					array(
						'ID'           => $page->ID,
						'post_content' => $contenu,
					)
				);
			}
			continue;
		}

		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_name'    => $slug,
				'post_title'   => $titre,
				'post_status'  => 'publish',
				'post_content' => $contenu,
			)
		);
	}

	$accueil = get_page_by_path( 'accueil' );
	if ( $accueil ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $accueil->ID );
	}

	stellbags_creer_categories();
	stellbags_creer_role_gerante();

	// Les CPT et taxonomies viennent d'être déclarés : il faut réécrire les adresses.
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'stellbags_activation' );
