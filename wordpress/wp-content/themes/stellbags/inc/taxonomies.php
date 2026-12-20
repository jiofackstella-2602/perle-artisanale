<?php
/**
 * Catégorie de produit : trois termes fixes.
 * La taxonomie « couleur » a été retirée le 20/12/2026 à la demande de Dakris.
 * docs/architecture.md section 3.3.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Les trois catégories, dans l'ordre d'affichage. Nom => slug.
 * « Cérémonie » a été retirée le 20/12/2026 : les sacs de mariée sont rangés
 * dans « Sacs ». Ne pas la remettre sans le demander à Dakris.
 */
function stellbags_categories() {
	return array(
		'Sacs'       => 'sacs',
		'Porte-clés' => 'porte-cles',
		'Accessoires'=> 'accessoires',
	);
}

function stellbags_taxonomies() {

	register_taxonomy(
		'categorie-produit',
		array( 'produit' ),
		array(
			'labels'            => array(
				'name'          => __( 'Catégories de produit', 'stellbags' ),
				'singular_name' => __( 'Catégorie de produit', 'stellbags' ),
				'menu_name'     => __( 'Catégories', 'stellbags' ),
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			// query_var explicite : « categorie » est plus simple à écrire dans un formulaire
			// que le nom de la taxonomie, qui contient un tiret.
			'query_var'         => 'categorie',
			'rewrite'           => array( 'slug' => 'creations', 'with_front' => false ),
			// La gérante peut classer un produit, mais pas créer ou renommer une catégorie.
			'capabilities'      => array(
				'manage_terms' => 'manage_categories_produit',
				'edit_terms'   => 'manage_categories_produit',
				'delete_terms' => 'manage_categories_produit',
				'assign_terms' => 'assign_categories_produit',
			),
			// Affichage en liste déroulante : une seule catégorie par produit (Q4).
			'meta_box_cb'       => 'stellbags_meta_box_categorie',
		)
	);

}
add_action( 'init', 'stellbags_taxonomies' );

/**
 * Crée les trois catégories si elles n'existent pas. Appelé à l'activation.
 */
function stellbags_creer_categories() {
	foreach ( stellbags_categories() as $nom => $slug ) {
		if ( ! term_exists( $slug, 'categorie-produit' ) ) {
			wp_insert_term( $nom, 'categorie-produit', array( 'slug' => $slug ) );
		}
	}
}

/**
 * Un terme de catégorie ne peut pas s'appeler « produit » : son adresse
 * entrerait en conflit avec celle des fiches produit (architecture 3.3).
 */
function stellbags_refuser_slug_produit( $slug, $term_id, $taxonomy ) {
	if ( 'categorie-produit' === $taxonomy && 'produit' === $slug ) {
		return 'produit-2';
	}
	return $slug;
}
add_filter( 'pre_term_slug', 'stellbags_refuser_slug_produit', 10, 3 );

/**
 * Liste déroulante de catégorie, à la place des cases à cocher.
 * Une seule catégorie par produit tant que la cliente n'a pas répondu à Q4.
 */
function stellbags_meta_box_categorie( $post ) {
	$actuels = wp_get_object_terms( $post->ID, 'categorie-produit', array( 'fields' => 'ids' ) );
	$actuel  = ! empty( $actuels ) ? (int) $actuels[0] : 0;
	$termes  = get_terms( array( 'taxonomy' => 'categorie-produit', 'hide_empty' => false ) );

	wp_nonce_field( 'stellbags_categorie', 'stellbags_categorie_nonce' );
	echo '<label class="screen-reader-text" for="stellbags_categorie">' . esc_html__( 'Catégorie', 'stellbags' ) . '</label>';
	echo '<select name="stellbags_categorie" id="stellbags_categorie" style="width:100%">';
	echo '<option value="0">' . esc_html__( '— Choisissez une catégorie —', 'stellbags' ) . '</option>';
	foreach ( $termes as $terme ) {
		printf(
			'<option value="%d" %s>%s</option>',
			(int) $terme->term_id,
			selected( $actuel, (int) $terme->term_id, false ),
			esc_html( $terme->name )
		);
	}
	echo '</select>';
	echo '<p class="description">' . esc_html__( 'Une seule catégorie par produit.', 'stellbags' ) . '</p>';
}

/**
 * Enregistre la catégorie choisie dans la liste déroulante.
 */
function stellbags_enregistrer_categorie( $post_id ) {
	if ( ! isset( $_POST['stellbags_categorie_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['stellbags_categorie_nonce'] ) ), 'stellbags_categorie' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_produit', $post_id ) ) {
		return;
	}

	$terme = isset( $_POST['stellbags_categorie'] ) ? absint( $_POST['stellbags_categorie'] ) : 0;
	wp_set_object_terms( $post_id, $terme ? array( $terme ) : array(), 'categorie-produit', false );
}
add_action( 'save_post_produit', 'stellbags_enregistrer_categorie' );
