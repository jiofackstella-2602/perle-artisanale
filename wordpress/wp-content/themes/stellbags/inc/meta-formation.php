<?php
/**
 * Champs d'un niveau de formation et d'une session.
 * docs/architecture.md sections 4.3 et 4.4.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function stellbags_champs_formation() {
	return array(
		'stb_duree'    => array( 'libelle' => __( 'Durée', 'stellbags' ),           'type' => 'text' ),
		'stb_tarif'    => array( 'libelle' => __( 'Tarif en FCFA', 'stellbags' ),   'type' => 'nombre' ),
		'stb_materiel' => array( 'libelle' => __( 'Matériel fourni', 'stellbags' ), 'type' => 'zone' ),
	);
}

function stellbags_boites_formation() {
	add_meta_box( 'stellbags_formation', __( 'Détails du niveau', 'stellbags' ), 'stellbags_afficher_boite_formation', 'formation', 'normal', 'high' );
	add_meta_box( 'stellbags_session', __( 'Détails de la session', 'stellbags' ), 'stellbags_afficher_boite_session', 'session', 'normal', 'high' );
}
add_action( 'add_meta_boxes', 'stellbags_boites_formation' );

function stellbags_afficher_boite_formation( $post ) {
	wp_nonce_field( 'stellbags_formation', 'stellbags_formation_nonce' );
	echo '<div class="stb-admin">';
	foreach ( stellbags_champs_formation() as $cle => $champ ) {
		$valeur = get_post_meta( $post->ID, $cle, true );
		echo '<p>';
		printf( '<label for="%1$s" style="display:block;font-weight:600">%2$s</label>', esc_attr( $cle ), esc_html( $champ['libelle'] ) );
		if ( 'zone' === $champ['type'] ) {
			printf( '<textarea id="%1$s" name="%1$s" rows="3" style="width:100%%;max-width:420px">%2$s</textarea>', esc_attr( $cle ), esc_textarea( $valeur ) );
		} elseif ( 'nombre' === $champ['type'] ) {
			printf( '<input type="number" min="0" step="1" id="%1$s" name="%1$s" value="%2$s" style="width:100%%;max-width:420px">', esc_attr( $cle ), esc_attr( $valeur ) );
		} else {
			printf( '<input type="text" id="%1$s" name="%1$s" value="%2$s" style="width:100%%;max-width:420px">', esc_attr( $cle ), esc_attr( $valeur ) );
		}
		echo '</p>';
	}
	echo '</div>';
}

function stellbags_enregistrer_formation( $post_id ) {
	if ( ! isset( $_POST['stellbags_formation_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['stellbags_formation_nonce'] ) ), 'stellbags_formation' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_produit', $post_id ) ) {
		return;
	}
	foreach ( stellbags_champs_formation() as $cle => $champ ) {
		if ( ! isset( $_POST[ $cle ] ) ) {
			continue;
		}
		$valeur = ( 'zone' === $champ['type'] )
			? sanitize_textarea_field( wp_unslash( $_POST[ $cle ] ) )
			: sanitize_text_field( wp_unslash( $_POST[ $cle ] ) );
		if ( 'nombre' === $champ['type'] ) {
			$valeur = (string) absint( $valeur );
		}
		update_post_meta( $post_id, $cle, $valeur );
	}
}
add_action( 'save_post_formation', 'stellbags_enregistrer_formation' );

/* ---- Session ---------------------------------------------------------- */

function stellbags_afficher_boite_session( $post ) {
	wp_nonce_field( 'stellbags_session', 'stellbags_session_nonce' );
	$date    = get_post_meta( $post->ID, 'stb_date_debut', true );
	$niveau  = (int) get_post_meta( $post->ID, 'stb_formation_id', true );
	$niveaux = get_posts( array( 'post_type' => 'formation', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );

	echo '<div class="stb-admin">';
	echo '<p><label for="stb_date_debut" style="display:block;font-weight:600">' . esc_html__( 'Date de début', 'stellbags' ) . '</label>';
	printf( '<input type="date" id="stb_date_debut" name="stb_date_debut" value="%s">', esc_attr( $date ) );
	echo '<span class="description" style="display:block">' . esc_html__( 'Une session dont la date est passée disparaît toute seule du site.', 'stellbags' ) . '</span></p>';

	echo '<p><label for="stb_formation_id" style="display:block;font-weight:600">' . esc_html__( 'Niveau concerné', 'stellbags' ) . '</label>';
	echo '<select id="stb_formation_id" name="stb_formation_id">';
	echo '<option value="0">' . esc_html__( '— Choisissez —', 'stellbags' ) . '</option>';
	foreach ( $niveaux as $n ) {
		printf( '<option value="%d" %s>%s</option>', (int) $n->ID, selected( $niveau, $n->ID, false ), esc_html( get_the_title( $n ) ) );
	}
	echo '</select></p></div>';
}

function stellbags_enregistrer_session( $post_id ) {
	if ( ! isset( $_POST['stellbags_session_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['stellbags_session_nonce'] ) ), 'stellbags_session' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_produit', $post_id ) ) {
		return;
	}

	$date = isset( $_POST['stb_date_debut'] ) ? sanitize_text_field( wp_unslash( $_POST['stb_date_debut'] ) ) : '';
	// Format AAAA-MM-JJ imposé : il se trie comme du texte (architecture 4.4).
	if ( '' !== $date && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		$date = '';
	}
	update_post_meta( $post_id, 'stb_date_debut', $date );
	update_post_meta( $post_id, 'stb_formation_id', isset( $_POST['stb_formation_id'] ) ? absint( $_POST['stb_formation_id'] ) : 0 );
}
add_action( 'save_post_session', 'stellbags_enregistrer_session' );
