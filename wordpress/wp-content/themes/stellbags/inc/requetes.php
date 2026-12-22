<?php
/**
 * Tri, pagination, produits masqués, sessions passées, cache de pages.
 * docs/architecture.md sections 5, 6 et 9.3.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Un produit masqué n'est visible nulle part sur le site public (RG-02). */
function stellbags_est_visible( $post_id ) {
	return '1' !== (string) get_post_meta( $post_id, 'stb_masque', true );
}

/** La condition qui écarte les produits masqués d'une requête. */
function stellbags_condition_visible() {
	return array(
		'relation' => 'OR',
		array( 'key' => 'stb_masque', 'value' => '1', 'compare' => '!=' ),
		array( 'key' => 'stb_masque', 'compare' => 'NOT EXISTS' ),
	);
}

/**
 * Règle les requêtes du catalogue et des pages de catégorie.
 */
function stellbags_requetes( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	$est_catalogue = $query->is_post_type_archive( 'produit' )
		|| $query->is_tax( 'categorie-produit' );

	if ( ! $est_catalogue ) {
		return;
	}

	$query->set( 'post_type', 'produit' );
	$query->set( 'posts_per_page', 12 );   // Pagination par 12 (US-20).
	$query->set( 'orderby', 'date' );      // Du plus récent au plus ancien.
	$query->set( 'order', 'DESC' );
	$query->set( 'meta_query', stellbags_condition_visible() );
}
add_action( 'pre_get_posts', 'stellbags_requetes' );

/**
 * L'adresse directe d'un produit masqué affiche la page 404 (US-101).
 */
function stellbags_404_si_masque() {
	if ( ! is_singular( 'produit' ) ) {
		return;
	}
	if ( stellbags_est_visible( get_queried_object_id() ) ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
	include get_query_template( '404' );
	exit;
}
add_action( 'template_redirect', 'stellbags_404_si_masque' );

/**
 * Le plan de site destiné à Google ne contient aucun produit masqué (US-110).
 */
function stellbags_sitemap_sans_masques( $args, $post_type ) {
	if ( 'produit' === $post_type ) {
		$args['meta_query'] = stellbags_condition_visible();
	}
	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'stellbags_sitemap_sans_masques', 10, 2 );

/**
 * Les produits visibles d'une catégorie, du plus récent au plus ancien.
 * Sert aux nouveautés de l'accueil et aux créations similaires.
 */
function stellbags_produits( $nombre = 4, $categorie = '', $exclure = 0 ) {
	$args = array(
		'post_type'      => 'produit',
		'post_status'    => 'publish',
		'posts_per_page' => $nombre,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'meta_query'     => stellbags_condition_visible(),
		'no_found_rows'  => true,
	);
	if ( $exclure ) {
		$args['post__not_in'] = array( (int) $exclure );
	}
	if ( $categorie ) {
		$args['tax_query'] = array(
			array( 'taxonomy' => 'categorie-produit', 'field' => 'slug', 'terms' => $categorie ),
		);
	}
	return get_posts( $args );
}

/**
 * Les sessions à venir, de la plus proche à la plus lointaine.
 * Le filtre sur la date se fait dans la requête : une session passée disparaît
 * toute seule, sans intervention de la gérante (US-50).
 */
function stellbags_sessions_a_venir() {
	return get_posts(
		array(
			'post_type'      => 'session',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_key'       => 'stb_date_debut',
			'orderby'        => 'meta_value',   // Format AAAA-MM-JJ : le tri texte est le bon tri.
			'order'          => 'ASC',
			'meta_query'     => array(
				array(
					'key'     => 'stb_date_debut',
					'value'   => current_time( 'Y-m-d' ),
					'compare' => '>=',
					'type'    => 'CHAR',
				),
			),
		)
	);
}


/**
 * Vide le cache de pages dès qu'un contenu change, pour tenir le délai de
 * 5 minutes de US-100 et US-102.
 * Chaque extension de cache expose sa propre fonction : on ne l'appelle que si
 * elle existe vraiment, plutôt que de supposer laquelle est installée.
 */
function stellbags_vider_cache() {
	if ( function_exists( 'wp_cache_clear_cache' ) ) {
		wp_cache_clear_cache();   // WP Super Cache
	}
}
add_action( 'save_post_produit', 'stellbags_vider_cache' );
add_action( 'save_post_formation', 'stellbags_vider_cache' );
add_action( 'save_post_session', 'stellbags_vider_cache' );
add_action( 'save_post_realisation', 'stellbags_vider_cache' );

/**
 * Les pages à formulaire ne sont jamais mises en cache (docs/architecture.md
 * section 9.3, écart E-2). Leur HTML contient un nonce, un horodatage et un
 * jeton à usage unique : en cache, le même jeton serait servi à toutes les
 * visiteuses et les envois suivants seraient pris pour des doubles envois.
 *
 * Pourquoi template_redirect :
 * - la requête principale est déjà analysée, donc is_page() sait quelle page
 *   est demandée (ce n'est pas le cas sur init ou plugins_loaded) ;
 * - aucun octet de la page n'est encore produit : une extension de cache en
 *   mode PHP, qui décide d'enregistrer ou non la page à la fin de la mise en
 *   mémoire tampon, voit donc la constante avant de décider.
 * Priorité 0 : avant le traitement des formulaires (priorité 10, formulaires.php),
 * qui peut afficher une page d'erreur ou rediriger.
 *
 * Les pages sont reconnues par leur slug (section 5 de l'architecture), pas par
 * leur ID, qui change d'une installation à l'autre.
 */
function stellbags_pages_sans_cache() {
	if ( ! is_page( array( 'sur-mesure', 'formation' ) ) ) {
		return;
	}
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true );
	}
}
add_action( 'template_redirect', 'stellbags_pages_sans_cache', 0 );
