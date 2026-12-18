<?php
/**
 * Référencement, codé dans le thème plutôt qu'avec une extension.
 * Pour une dizaine de pages, une boîte « titre et description » suffit et ne
 * pèse rien côté public (architecture 8.2, décision Q-A6).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Boîte d'édition sur les pages et les produits. */
function stellbags_boite_seo() {
	foreach ( array( 'page', 'produit' ) as $type ) {
		add_meta_box( 'stellbags_seo', __( 'Référencement', 'stellbags' ), 'stellbags_afficher_boite_seo', $type, 'normal', 'low' );
	}
}
add_action( 'add_meta_boxes', 'stellbags_boite_seo' );

function stellbags_afficher_boite_seo( $post ) {
	wp_nonce_field( 'stellbags_seo', 'stellbags_seo_nonce' );
	$titre       = get_post_meta( $post->ID, 'stb_seo_titre', true );
	$description = get_post_meta( $post->ID, 'stb_seo_description', true );
	?>
	<p>
		<label for="stb_seo_titre" style="display:block;font-weight:600"><?php esc_html_e( 'Titre dans Google', 'stellbags' ); ?></label>
		<input type="text" id="stb_seo_titre" name="stb_seo_titre" value="<?php echo esc_attr( $titre ); ?>" style="width:100%" maxlength="70">
		<span class="description"><?php esc_html_e( 'Laissez vide pour reprendre le titre de la page. 70 caractères au maximum.', 'stellbags' ); ?></span>
	</p>
	<p>
		<label for="stb_seo_description" style="display:block;font-weight:600"><?php esc_html_e( 'Description dans Google', 'stellbags' ); ?></label>
		<textarea id="stb_seo_description" name="stb_seo_description" rows="2" style="width:100%" maxlength="160"><?php echo esc_textarea( $description ); ?></textarea>
		<span class="description"><?php esc_html_e( '160 caractères au maximum. Une description différente sur chaque page.', 'stellbags' ); ?></span>
	</p>
	<?php
}

function stellbags_enregistrer_seo( $post_id ) {
	if ( ! isset( $_POST['stellbags_seo_nonce'] ) ) {
		return;
	}
	if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['stellbags_seo_nonce'] ) ), 'stellbags_seo' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	update_post_meta( $post_id, 'stb_seo_titre', isset( $_POST['stb_seo_titre'] ) ? sanitize_text_field( wp_unslash( $_POST['stb_seo_titre'] ) ) : '' );
	update_post_meta( $post_id, 'stb_seo_description', isset( $_POST['stb_seo_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['stb_seo_description'] ) ) : '' );
}
add_action( 'save_post', 'stellbags_enregistrer_seo' );

/** Le titre affiché dans Google, s'il a été saisi. */
function stellbags_filtrer_titre( $parties ) {
	if ( is_singular() ) {
		$titre = (string) get_post_meta( get_queried_object_id(), 'stb_seo_titre', true );
		if ( '' !== $titre ) {
			$parties['title'] = $titre;
		}
	}
	return $parties;
}
add_filter( 'document_title_parts', 'stellbags_filtrer_titre' );

/** La description de la page en cours. */
function stellbags_description() {
	if ( is_singular() ) {
		$id          = get_queried_object_id();
		$description = (string) get_post_meta( $id, 'stb_seo_description', true );
		if ( '' !== $description ) {
			return $description;
		}
		return wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ), 28, '…' );
	}
	if ( is_tax() ) {
		$terme = get_queried_object();
		if ( $terme && ! empty( $terme->description ) ) {
			return wp_trim_words( wp_strip_all_tags( $terme->description ), 28, '…' );
		}
	}
	return get_bloginfo( 'description' );
}

/**
 * Balises de description et de partage.
 * L'aperçu WhatsApp et Facebook doit montrer la photo principale et le nom
 * du produit (US-35) ; sans photo, l'image par défaut du site.
 */
function stellbags_balises_tete() {
	$description = stellbags_description();
	$titre       = wp_get_document_title();

	$image = stellbags_image_remplacement();
	if ( is_singular() ) {
		$id = get_post_thumbnail_id( get_queried_object_id() );
		if ( $id ) {
			$partage = wp_get_attachment_image_src( $id, 'stb-partage' );
			if ( $partage ) {
				$image = $partage[0];
			}
		}
	}

	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
	printf( '<meta property="og:title" content="%s">' . "\n", esc_attr( $titre ) );
	printf( '<meta property="og:description" content="%s">' . "\n", esc_attr( $description ) );
	printf( '<meta property="og:image" content="%s">' . "\n", esc_url( $image ) );
	printf( '<meta property="og:type" content="%s">' . "\n", esc_attr( is_singular( 'produit' ) ? 'product' : 'website' ) );
	printf( '<meta property="og:locale" content="fr_FR">' . "\n" );
	printf( '<meta name="twitter:card" content="summary_large_image">' . "\n" );

	// Une vue filtrée n'est pas une page à indexer : elle pointe vers le catalogue.
	if ( is_post_type_archive( 'produit' ) && get_query_var( 'couleur' ) ) {
		printf( '<link rel="canonical" href="%s">' . "\n", esc_url( stellbags_lien_catalogue() ) );
		printf( '<meta name="robots" content="noindex,follow">' . "\n" );
	}
}
add_action( 'wp_head', 'stellbags_balises_tete', 1 );
