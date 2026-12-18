<?php
/**
 * Champs personnalisés d'un produit, écrits à la main.
 * Noms et caractère obligatoire fixés par docs/architecture.md section 4.2.
 * Pas d'extension de champs : voir la justification en 4.1.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * La définition des champs, en un seul endroit.
 * obligatoire : 'oui' bloque la publication, 'attendu' avertit, 'non' est facultatif.
 */
function stellbags_champs_produit() {
	return array(
		'stb_reference'       => array( 'libelle' => __( 'Référence', 'stellbags' ),            'type' => 'text',   'obligatoire' => 'oui',     'aide' => __( 'Unique. Deux produits ne peuvent pas avoir la même.', 'stellbags' ) ),
		'stb_mode_prix'       => array( 'libelle' => __( 'Mode de prix', 'stellbags' ),         'type' => 'choix',  'obligatoire' => 'oui',     'options' => array( 'fixe' => 'Prix fixe', 'a_partir_de' => 'À partir de' ), 'defaut' => 'fixe' ),
		'stb_montant'         => array( 'libelle' => __( 'Montant en FCFA', 'stellbags' ),      'type' => 'nombre', 'obligatoire' => 'oui',     'aide' => __( 'Nombre entier, sans espace ni « FCFA ».', 'stellbags' ) ),
		'stb_dimensions'      => array( 'libelle' => __( 'Dimensions', 'stellbags' ),           'type' => 'text',   'obligatoire' => 'attendu', 'aide' => __( 'En centimètres. Exemple : 25 x 18 x 9 cm.', 'stellbags' ) ),
		'stb_delai'           => array( 'libelle' => __( 'Délai de fabrication', 'stellbags' ), 'type' => 'text',   'obligatoire' => 'attendu' ),
		'stb_personnalisable' => array( 'libelle' => __( 'Personnalisable', 'stellbags' ),      'type' => 'case',   'obligatoire' => 'attendu' ),
		'stb_epuise'          => array( 'libelle' => __( 'Épuisé', 'stellbags' ),               'type' => 'case',   'obligatoire' => 'attendu', 'aide' => __( 'Le produit reste visible, avec la mention « Épuisé ».', 'stellbags' ) ),
		'stb_masque'          => array( 'libelle' => __( 'Masqué', 'stellbags' ),               'type' => 'case',   'obligatoire' => 'attendu', 'aide' => __( 'Le produit disparaît entièrement du site public.', 'stellbags' ) ),
		'stb_galerie'         => array( 'libelle' => __( 'Photos supplémentaires', 'stellbags' ), 'type' => 'medias', 'obligatoire' => 'non',   'aide' => __( 'Identifiants des médias, séparés par des virgules. 5 au maximum, en plus de la photo principale.', 'stellbags' ) ),
	);
}

/** Déclare les métadonnées, pour qu'elles soient disponibles partout. */
function stellbags_enregistrer_meta_produit() {
	foreach ( stellbags_champs_produit() as $cle => $champ ) {
		register_post_meta(
			'produit',
			$cle,
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => function () {
					return current_user_can( 'edit_produits' );
				},
			)
		);
	}
}
add_action( 'init', 'stellbags_enregistrer_meta_produit' );

/** La boîte d'édition. */
function stellbags_boite_produit() {
	add_meta_box(
		'stellbags_produit',
		__( 'Informations du produit', 'stellbags' ),
		'stellbags_afficher_boite_produit',
		'produit',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'stellbags_boite_produit' );

function stellbags_afficher_boite_produit( $post ) {
	wp_nonce_field( 'stellbags_produit', 'stellbags_produit_nonce' );

	echo '<style>.stb-admin p{margin:0 0 16px}.stb-admin label{display:block;font-weight:600;margin-bottom:4px}.stb-admin input[type=text],.stb-admin input[type=number],.stb-admin select{width:100%;max-width:420px}.stb-admin .description{font-weight:400}</style>';
	echo '<div class="stb-admin">';

	foreach ( stellbags_champs_produit() as $cle => $champ ) {
		$valeur = get_post_meta( $post->ID, $cle, true );
		if ( '' === $valeur && isset( $champ['defaut'] ) ) {
			$valeur = $champ['defaut'];
		}
		$etoile = ( 'oui' === $champ['obligatoire'] ) ? ' <span style="color:#9B2C2C">*</span>' : '';

		echo '<p>';
		printf( '<label for="%1$s">%2$s%3$s</label>', esc_attr( $cle ), esc_html( $champ['libelle'] ), $etoile ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $etoile est du HTML littéral.

		switch ( $champ['type'] ) {
			case 'nombre':
				printf( '<input type="number" min="1" step="1" id="%1$s" name="%1$s" value="%2$s">', esc_attr( $cle ), esc_attr( $valeur ) );
				break;
			case 'case':
				printf(
					'<label style="font-weight:400"><input type="checkbox" id="%1$s" name="%1$s" value="1" %2$s> %3$s</label>',
					esc_attr( $cle ),
					checked( $valeur, '1', false ),
					esc_html__( 'Oui', 'stellbags' )
				);
				break;
			case 'choix':
				printf( '<select id="%1$s" name="%1$s">', esc_attr( $cle ) );
				foreach ( $champ['options'] as $v => $libelle ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $v ), selected( $valeur, $v, false ), esc_html( $libelle ) );
				}
				echo '</select>';
				break;
			default:
				printf( '<input type="text" id="%1$s" name="%1$s" value="%2$s">', esc_attr( $cle ), esc_attr( $valeur ) );
		}

		if ( ! empty( $champ['aide'] ) ) {
			echo '<span class="description" style="display:block">' . esc_html( $champ['aide'] ) . '</span>';
		}
		echo '</p>';
	}

	echo '</div>';
}

/** Enregistrement des champs. */
function stellbags_enregistrer_produit( $post_id, $post ) {
	if ( ! isset( $_POST['stellbags_produit_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['stellbags_produit_nonce'] ) ), 'stellbags_produit' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_produit', $post_id ) ) {
		return;
	}

	foreach ( stellbags_champs_produit() as $cle => $champ ) {
		if ( 'case' === $champ['type'] ) {
			update_post_meta( $post_id, $cle, isset( $_POST[ $cle ] ) ? '1' : '0' );
			continue;
		}
		if ( ! isset( $_POST[ $cle ] ) ) {
			continue;
		}
		$brut = sanitize_text_field( wp_unslash( $_POST[ $cle ] ) );

		if ( 'nombre' === $champ['type'] ) {
			$brut = (string) absint( $brut );
			if ( '0' === $brut ) {
				$brut = '';
			}
		}
		if ( 'choix' === $champ['type'] && ! isset( $champ['options'][ $brut ] ) ) {
			$brut = $champ['defaut'];
		}
		if ( 'medias' === $champ['type'] ) {
			$ids  = array_filter( array_map( 'absint', explode( ',', $brut ) ) );
			$ids  = array_slice( $ids, 0, 5 );
			$brut = implode( ',', $ids );
		}
		update_post_meta( $post_id, $cle, $brut );
	}

	stellbags_controler_produit( $post_id, $post );
}
add_action( 'save_post_produit', 'stellbags_enregistrer_produit', 10, 2 );

/**
 * Contrôles de publication.
 * Un champ bloquant manquant, ou une référence en double, repasse le produit
 * en brouillon et nomme le champ fautif (spécifications US-100).
 */
function stellbags_controler_produit( $post_id, $post ) {
	if ( 'publish' !== $post->post_status ) {
		return;
	}

	$manquants = array();

	foreach ( stellbags_champs_produit() as $cle => $champ ) {
		if ( 'oui' !== $champ['obligatoire'] ) {
			continue;
		}
		if ( '' === (string) get_post_meta( $post_id, $cle, true ) ) {
			$manquants[] = $champ['libelle'];
		}
	}

	if ( ! has_post_thumbnail( $post_id ) ) {
		$manquants[] = __( 'Photo principale', 'stellbags' );
	}

	if ( ! wp_get_object_terms( $post_id, 'categorie-produit', array( 'fields' => 'ids' ) ) ) {
		$manquants[] = __( 'Catégorie', 'stellbags' );
	}

	$reference = (string) get_post_meta( $post_id, 'stb_reference', true );
	if ( '' !== $reference && stellbags_reference_en_double( $reference, $post_id ) ) {
		$manquants[] = sprintf(
			/* translators: %s : la référence saisie. */
			__( 'Référence « %s » déjà utilisée par un autre produit', 'stellbags' ),
			$reference
		);
	}

	if ( ! $manquants ) {
		return;
	}

	set_transient( 'stellbags_erreurs_' . $post_id, $manquants, 60 );

	remove_action( 'save_post_produit', 'stellbags_enregistrer_produit', 10 );
	wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
	add_action( 'save_post_produit', 'stellbags_enregistrer_produit', 10, 2 );
}

/** Cherche un autre produit portant la même référence. */
function stellbags_reference_en_double( $reference, $post_id ) {
	$autres = get_posts(
		array(
			'post_type'        => 'produit',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page'   => 1,
			'post__not_in'     => array( $post_id ),
			'fields'           => 'ids',
			'meta_key'         => 'stb_reference',
			'meta_value'       => $reference,
			'suppress_filters' => false,
		)
	);
	return ! empty( $autres );
}

/** Affiche le message qui nomme les champs manquants. */
function stellbags_message_erreurs() {
	$ecran = get_current_screen();
	if ( ! $ecran || 'produit' !== $ecran->post_type ) {
		return;
	}
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $post_id ) {
		return;
	}
	$erreurs = get_transient( 'stellbags_erreurs_' . $post_id );
	if ( ! $erreurs ) {
		return;
	}
	delete_transient( 'stellbags_erreurs_' . $post_id );

	echo '<div class="notice notice-error"><p><strong>' .
		esc_html__( "Le produit n'a pas été publié. Il manque :", 'stellbags' ) .
		'</strong></p><ul style="list-style:disc;padding-left:20px">';
	foreach ( $erreurs as $erreur ) {
		echo '<li>' . esc_html( $erreur ) . '</li>';
	}
	echo '</ul></div>';
}
add_action( 'admin_notices', 'stellbags_message_erreurs' );

/** Moins de trois photos : on avertit, sans bloquer (architecture 4.2). */
function stellbags_avertir_photos() {
	$ecran = get_current_screen();
	if ( ! $ecran || 'produit' !== $ecran->post_type ) {
		return;
	}
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $post_id || 'publish' !== get_post_status( $post_id ) ) {
		return;
	}
	if ( count( stellbags_galerie( $post_id ) ) >= 3 ) {
		return;
	}
	echo '<div class="notice notice-warning"><p>' .
		esc_html__( 'Ce produit a moins de trois photos. La cliente en demande trois à six. Il reste publié.', 'stellbags' ) .
		'</p></div>';
}
add_action( 'admin_notices', 'stellbags_avertir_photos' );

/* ---------------------------------------------------------------------------
 * Dupliquer un produit.
 * Décision de Dakris du 18/12/2026 : un même modèle décliné en plusieurs
 * couleurs donne un produit par coloris, pas un produit à plusieurs couleurs.
 * La duplication évite à la gérante de ressaisir douze champs pour changer
 * une couleur, une référence et des photos.
 * ------------------------------------------------------------------------- */

/** Ajoute le lien « Dupliquer » dans la liste des produits. */
function stellbags_lien_dupliquer( $actions, $post ) {
	if ( 'produit' !== $post->post_type || ! current_user_can( 'create_produits' ) ) {
		return $actions;
	}
	$url = wp_nonce_url(
		admin_url( 'admin.php?action=stellbags_dupliquer&post=' . (int) $post->ID ),
		'stellbags_dupliquer_' . $post->ID
	);
	$actions['stellbags_dupliquer'] = sprintf(
		'<a href="%s">%s</a>',
		esc_url( $url ),
		esc_html__( 'Dupliquer', 'stellbags' )
	);
	return $actions;
}
add_filter( 'post_row_actions', 'stellbags_lien_dupliquer', 10, 2 );

/**
 * Crée la copie : même catégorie, mêmes champs, mêmes photos.
 * La référence n'est pas copiée, puisqu'elle doit rester unique, et la couleur
 * non plus, puisque c'est elle qu'on vient changer.
 * La copie part en brouillon : elle ne peut pas partir en ligne par accident.
 */
function stellbags_dupliquer_produit() {
	$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	$nonce   = isset( $_GET['_wpnonce'] ) ? sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ) : '';

	if ( ! $post_id || ! wp_verify_nonce( $nonce, 'stellbags_dupliquer_' . $post_id ) ) {
		wp_die( esc_html__( 'Lien de duplication invalide.', 'stellbags' ) );
	}
	if ( ! current_user_can( 'create_produits' ) ) {
		wp_die( esc_html__( "Vous n'avez pas le droit de dupliquer un produit.", 'stellbags' ) );
	}

	$original = get_post( $post_id );
	if ( ! $original || 'produit' !== $original->post_type ) {
		wp_die( esc_html__( 'Produit introuvable.', 'stellbags' ) );
	}

	$copie_id = wp_insert_post(
		array(
			'post_type'    => 'produit',
			'post_status'  => 'draft',
			'post_title'   => $original->post_title,
			'post_content' => $original->post_content,
		),
		true
	);

	if ( is_wp_error( $copie_id ) ) {
		wp_die( esc_html__( "La copie n'a pas pu être créée.", 'stellbags' ) );
	}

	// Champs recopiés, sauf la référence : elle doit rester unique.
	foreach ( stellbags_champs_produit() as $cle => $champ ) {
		if ( 'stb_reference' === $cle ) {
			continue;
		}
		$valeur = get_post_meta( $post_id, $cle, true );
		if ( '' !== (string) $valeur ) {
			update_post_meta( $copie_id, $cle, $valeur );
		}
	}

	// Même catégorie. La couleur n'est pas reprise : c'est ce qu'on vient changer.
	$categories = wp_get_object_terms( $post_id, 'categorie-produit', array( 'fields' => 'ids' ) );
	if ( ! is_wp_error( $categories ) && $categories ) {
		wp_set_object_terms( $copie_id, $categories, 'categorie-produit', false );
	}

	// Photos reprises, pour que la gérante n'ait à remplacer que celles qui changent.
	$vignette = get_post_thumbnail_id( $post_id );
	if ( $vignette ) {
		set_post_thumbnail( $copie_id, $vignette );
	}

	wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . (int) $copie_id . '&stellbags_duplique=1' ) );
	exit;
}
add_action( 'admin_action_stellbags_dupliquer', 'stellbags_dupliquer_produit' );

/** Explique à la gérante ce qu'il lui reste à changer après une duplication. */
function stellbags_message_duplication() {
	if ( empty( $_GET['stellbags_duplique'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	echo '<div class="notice notice-info"><p>' .
		esc_html__( 'Copie créée, en brouillon. Changez la couleur, la référence et les photos, puis publiez.', 'stellbags' ) .
		'</p></div>';
}
add_action( 'admin_notices', 'stellbags_message_duplication' );
