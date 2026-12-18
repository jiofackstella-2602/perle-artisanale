<?php
/**
 * Le rôle « gérante ».
 * Elle gère tout le contenu du site et ses réglages, mais ne peut ni installer
 * d'extension, ni modifier de fichier, ni créer d'utilisateur (architecture 10).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Les droits liés aux contenus du site. */
function stellbags_capacites_contenu() {
	return array(
		'read'                      => true,
		'upload_files'              => true,
		'edit_produits'             => true,
		'edit_others_produits'      => true,
		'edit_published_produits'   => true,
		'edit_private_produits'     => true,
		'publish_produits'          => true,
		'read_private_produits'     => true,
		'delete_produits'           => true,
		'delete_others_produits'    => true,
		'delete_published_produits' => true,
		'delete_private_produits'   => true,
		'create_produits'           => true,
		'assign_categories_produit' => true,
		'manage_couleurs'           => true,
		'assign_couleurs'           => true,
		'manage_stellbags'          => true,
		// Pour modifier les pages de contenu : atelier, contact, mentions légales.
		'edit_pages'                => true,
		'edit_others_pages'         => true,
		'edit_published_pages'      => true,
		'publish_pages'             => true,
	);
}

/** Crée le rôle. Appelé à l'activation du thème. */
function stellbags_creer_role_gerante() {
	remove_role( 'gerante' );
	add_role( 'gerante', __( 'Gérante', 'stellbags' ), stellbags_capacites_contenu() );

	// L'administrateur doit garder la main sur tout, catégories comprises.
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		foreach ( array_keys( stellbags_capacites_contenu() ) as $capacite ) {
			$admin->add_cap( $capacite );
		}
		$admin->add_cap( 'manage_categories_produit' );
	}
}

/**
 * La gérante ne voit pas les écrans qui ne la concernent pas.
 */
function stellbags_nettoyer_menu_admin() {
	if ( ! current_user_can( 'gerante' ) && ! in_array( 'gerante', (array) wp_get_current_user()->roles, true ) ) {
		return;
	}
	remove_menu_page( 'edit.php' );          // Articles de blog : le site n'en a pas.
	remove_menu_page( 'edit-comments.php' ); // Commentaires : le site n'en a pas.
	remove_menu_page( 'tools.php' );
}
add_action( 'admin_menu', 'stellbags_nettoyer_menu_admin', 999 );
