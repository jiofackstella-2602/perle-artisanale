<?php
/**
 * Les quatre types de contenu du site.
 * Noms techniques fixés par docs/architecture.md section 3.1. Ne pas les changer :
 * ils sont repris par les gabarits, le QA et le DevOps.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function stellbags_post_types() {

	/* ---- produit : le catalogue ------------------------------------- */
	register_post_type(
		'produit',
		array(
			'labels'              => array(
				'name'               => __( 'Produits', 'stellbags' ),
				'singular_name'      => __( 'Produit', 'stellbags' ),
				'add_new'            => __( 'Ajouter un produit', 'stellbags' ),
				'add_new_item'       => __( 'Ajouter un produit', 'stellbags' ),
				'edit_item'          => __( 'Modifier le produit', 'stellbags' ),
				'new_item'           => __( 'Nouveau produit', 'stellbags' ),
				'view_item'          => __( 'Voir le produit', 'stellbags' ),
				'search_items'       => __( 'Rechercher un produit', 'stellbags' ),
				'not_found'          => __( 'Aucun produit', 'stellbags' ),
				'not_found_in_trash' => __( 'Aucun produit dans la corbeille', 'stellbags' ),
				'menu_name'          => __( 'Produits', 'stellbags' ),
			),
			'public'              => true,
			'has_archive'         => 'creations',
			'rewrite'             => array( 'slug' => 'creations/produit', 'with_front' => false ),
			'menu_icon'           => 'dashicons-products',
			'menu_position'       => 20,
			'supports'            => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest'        => true,
			'capability_type'     => array( 'produit', 'produits' ),
			'map_meta_cap'        => true,
			'exclude_from_search' => false,
		)
	);

	/* ---- formation : un niveau (initiation, perfectionnement) -------- */
	register_post_type(
		'formation',
		array(
			'labels'          => array(
				'name'          => __( 'Niveaux de formation', 'stellbags' ),
				'singular_name' => __( 'Niveau de formation', 'stellbags' ),
				'add_new_item'  => __( 'Ajouter un niveau', 'stellbags' ),
				'edit_item'     => __( 'Modifier le niveau', 'stellbags' ),
				'menu_name'     => __( 'Formation', 'stellbags' ),
			),
			// public false : le niveau s'affiche dans la page Formation, il n'a pas d'adresse à lui.
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => true,
			'menu_icon'       => 'dashicons-welcome-learn-more',
			'menu_position'   => 21,
			'supports'        => array( 'title', 'editor', 'page-attributes' ),
			'capability_type' => array( 'produit', 'produits' ),
			'map_meta_cap'    => true,
		)
	);

	/* ---- session : une date de formation ---------------------------- */
	register_post_type(
		'session',
		array(
			'labels'          => array(
				'name'          => __( 'Sessions', 'stellbags' ),
				'singular_name' => __( 'Session', 'stellbags' ),
				'add_new_item'  => __( 'Ajouter une session', 'stellbags' ),
				'edit_item'     => __( 'Modifier la session', 'stellbags' ),
				'menu_name'     => __( 'Sessions', 'stellbags' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'edit.php?post_type=formation',
			'supports'        => array( 'title' ),
			'capability_type' => array( 'produit', 'produits' ),
			'map_meta_cap'    => true,
		)
	);

	/* ---- realisation : une photo de la galerie ---------------------- */
	register_post_type(
		'realisation',
		array(
			'labels'          => array(
				'name'          => __( 'Réalisations', 'stellbags' ),
				'singular_name' => __( 'Réalisation', 'stellbags' ),
				'add_new_item'  => __( 'Ajouter une photo', 'stellbags' ),
				'edit_item'     => __( 'Modifier la photo', 'stellbags' ),
				'menu_name'     => __( 'Réalisations', 'stellbags' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-format-gallery',
			'menu_position'   => 22,
			'supports'        => array( 'title', 'thumbnail' ),
			'capability_type' => array( 'produit', 'produits' ),
			'map_meta_cap'    => true,
		)
	);
}
add_action( 'init', 'stellbags_post_types' );
