<?php
/**
 * Champs d'une photo de réalisation.
 * L'accord de la personne photographiée est bloquant : RG-25.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function stellbags_boite_realisation() {
	add_meta_box( 'stellbags_realisation', __( 'Photo de réalisation', 'stellbags' ), 'stellbags_afficher_boite_realisation', 'realisation', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'stellbags_boite_realisation' );

function stellbags_afficher_boite_realisation( $post ) {
	wp_nonce_field( 'stellbags_realisation', 'stellbags_realisation_nonce' );
	$accord  = get_post_meta( $post->ID, 'stb_accord', true );
	$legende = get_post_meta( $post->ID, 'stb_legende', true );

	echo '<div class="stb-admin">';
	echo '<p><label style="font-weight:600"><input type="checkbox" name="stb_accord" value="1" ' . checked( $accord, '1', false ) . '> ' .
		esc_html__( 'La personne photographiée a donné son accord', 'stellbags' ) . '</label>';
	echo '<span class="description" style="display:block">' . esc_html__( "Sans cet accord, la photo n'est pas publiée. Cette information n'apparaît jamais sur le site.", 'stellbags' ) . '</span></p>';

	echo '<p><label for="stb_legende" style="display:block;font-weight:600">' . esc_html__( 'Légende', 'stellbags' ) . '</label>';
	printf( '<input type="text" id="stb_legende" name="stb_legende" value="%s" style="width:100%%;max-width:420px">', esc_attr( $legende ) );
	echo '<span class="description" style="display:block">' . esc_html__( "Facultative. N'écrivez le nom d'une cliente qu'avec son accord.", 'stellbags' ) . '</span></p>';
	echo '</div>';
}

function stellbags_enregistrer_realisation( $post_id, $post ) {
	if ( ! isset( $_POST['stellbags_realisation_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['stellbags_realisation_nonce'] ) ), 'stellbags_realisation' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_produit', $post_id ) ) {
		return;
	}

	$accord = isset( $_POST['stb_accord'] ) ? '1' : '0';
	update_post_meta( $post_id, 'stb_accord', $accord );
	update_post_meta( $post_id, 'stb_legende', isset( $_POST['stb_legende'] ) ? sanitize_text_field( wp_unslash( $_POST['stb_legende'] ) ) : '' );

	if ( 'publish' !== $post->post_status ) {
		return;
	}

	$manquants = array();
	if ( '1' !== $accord ) {
		$manquants[] = __( 'Accord de la personne photographiée', 'stellbags' );
	}
	if ( ! has_post_thumbnail( $post_id ) ) {
		$manquants[] = __( 'Photo', 'stellbags' );
	}
	if ( ! $manquants ) {
		return;
	}

	set_transient( 'stellbags_erreurs_' . $post_id, $manquants, 60 );
	remove_action( 'save_post_realisation', 'stellbags_enregistrer_realisation', 10 );
	wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
	add_action( 'save_post_realisation', 'stellbags_enregistrer_realisation', 10, 2 );
}
add_action( 'save_post_realisation', 'stellbags_enregistrer_realisation', 10, 2 );
