<?php
/**
 * Fonctions d'aide des gabarits.
 * Elles rendent des valeurs brutes : l'échappement se fait dans le gabarit,
 * sauf stellbags_lien_whatsapp, qui rend une adresse déjà échappée.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Le prix d'un produit, formaté selon RG-04.
 * Espace insécable entre les milliers et avant FCFA.
 * Montant absent : « Prix sur demande », jamais « 0 FCFA » (RG-05).
 */
function stellbags_prix( $post_id ) {
	$montant = (int) get_post_meta( $post_id, 'stb_montant', true );

	if ( $montant <= 0 ) {
		return __( 'Prix sur demande', 'stellbags' );
	}

	$nombre = number_format( $montant, 0, ',', "\xc2\xa0" );
	$prix   = $nombre . "\xc2\xa0" . 'FCFA';

	if ( 'a_partir_de' === get_post_meta( $post_id, 'stb_mode_prix', true ) ) {
		/* translators: %s : le prix formaté. */
		return sprintf( __( 'À partir de %s', 'stellbags' ), $prix );
	}
	return $prix;
}

/** Vrai si le produit porte la mention « Épuisé ». */
function stellbags_est_epuise( $post_id ) {
	return '1' === (string) get_post_meta( $post_id, 'stb_epuise', true );
}

/** Vrai si le produit est personnalisable. */
function stellbags_est_personnalisable( $post_id ) {
	return '1' === (string) get_post_meta( $post_id, 'stb_personnalisable', true );
}

/**
 * Le terme de la page en cours, ou null.
 * Une adresse comme /creations/?categorie=sacs peut être lue par WordPress
 * comme une archive de type de contenu plutôt que comme une page de taxonomie :
 * on ne suppose donc jamais que l'objet interrogé est un terme.
 */
function stellbags_terme_courant( $taxonomie ) {
	$objet = get_queried_object();
	if ( $objet instanceof WP_Term && $objet->taxonomy === $taxonomie ) {
		return $objet;
	}
	$slug = (string) get_query_var( 'categorie-produit' === $taxonomie ? 'categorie' : $taxonomie );
	if ( '' === $slug ) {
		return null;
	}
	$terme = get_term_by( 'slug', $slug, $taxonomie );
	return $terme instanceof WP_Term ? $terme : null;
}

/** La catégorie d'un produit : objet terme, ou null. */
function stellbags_categorie_du_produit( $post_id ) {
	$termes = wp_get_object_terms( $post_id, 'categorie-produit' );
	if ( is_wp_error( $termes ) || empty( $termes ) ) {
		return null;
	}
	return $termes[0];
}


/** L'adresse d'une page du site par son slug. */
function stellbags_lien_page( $slug ) {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' );
}

/** L'adresse du catalogue. */
function stellbags_lien_catalogue() {
	return get_post_type_archive_link( 'produit' );
}

/** Les textes d'interface T1 à T8 des spécifications, en un seul endroit. */
function stellbags_texte( $code ) {
	$textes = array(
		'T1' => __( "Cette page n'existe pas ou n'est plus disponible.", 'stellbags' ),
		'T2' => __( 'Aucune création ne correspond à votre recherche pour le moment.', 'stellbags' ),
		'T3' => __( 'Merci, votre demande a bien été envoyée. Nous vous répondrons sur WhatsApp.', 'stellbags' ),
		'T4' => __( "Merci, votre demande d'inscription a bien été envoyée. Nous vous contacterons sur WhatsApp pour la confirmer.", 'stellbags' ),
		'T5' => __( "Votre demande n'a pas pu être envoyée. Réessayez ou écrivez-nous sur WhatsApp.", 'stellbags' ),
		'T6' => __( 'Les prochaines dates seront bientôt annoncées. Écrivez-nous sur WhatsApp pour être informée.', 'stellbags' ),
		'T7' => __( 'Nos réalisations arrivent bientôt.', 'stellbags' ),
		'T8' => __( 'Vos informations servent uniquement à répondre à votre demande.', 'stellbags' ),
	);
	return $textes[ $code ] ?? '';
}

/**
 * Le menu des six rubriques.
 * Si aucun menu n'a été réglé dans WordPress, on affiche les six rubriques
 * dans l'ordre des spécifications, plutôt que rien.
 */
function stellbags_menu_principal() {
	if ( has_nav_menu( 'principal' ) ) {
		wp_nav_menu(
			array(
				'theme_location' => 'principal',
				'container'      => false,
				'items_wrap'     => '%3$s',
				'depth'          => 1,
				'link_before'    => '',
				'walker'         => new Stellbags_Menu(),
			)
		);
		return;
	}

	$rubriques = array(
		// « Accueil » en premier, demandé le 19/12/2026 : le logo mène déjà à
		// l'accueil, mais toutes les visiteuses ne connaissent pas cette convention.
		array( 'nom' => __( 'Accueil', 'stellbags' ),     'url' => home_url( '/' ),                       'actif' => is_front_page() ),
		array( 'nom' => __( 'Créations', 'stellbags' ),   'url' => stellbags_lien_catalogue(),            'actif' => is_post_type_archive( 'produit' ) || is_singular( 'produit' ) || is_tax( 'categorie-produit' ) ),
		array( 'nom' => __( 'Sur mesure', 'stellbags' ),  'url' => stellbags_lien_page( 'sur-mesure' ),   'actif' => is_page( 'sur-mesure' ) ),
		array( 'nom' => __( 'Formation', 'stellbags' ),   'url' => stellbags_lien_page( 'formation' ),    'actif' => is_page( 'formation' ) ),
		array( 'nom' => __( 'Réalisations', 'stellbags' ),'url' => stellbags_lien_page( 'realisations' ), 'actif' => is_page( 'realisations' ) ),
		array( 'nom' => __( 'Atelier', 'stellbags' ),      'url' => stellbags_lien_page( 'atelier' ),      'actif' => is_page( 'atelier' ) ),
		array( 'nom' => __( 'Contact', 'stellbags' ),     'url' => stellbags_lien_page( 'contact' ),      'actif' => is_page( 'contact' ) ),
	);

	foreach ( $rubriques as $rubrique ) {
		printf(
			'<li><a class="stb-menu__lien%1$s" href="%2$s"%3$s>%4$s</a></li>',
			$rubrique['actif'] ? ' stb-menu__lien--actif' : '',
			esc_url( $rubrique['url'] ),
			$rubrique['actif'] ? ' aria-current="page"' : '',
			esc_html( $rubrique['nom'] )
		);
	}
}

/** Marque la rubrique en cours dans un menu réglé à la main. */
class Stellbags_Menu extends Walker_Nav_Menu {
	public function start_el( &$sortie, $element, $profondeur = 0, $args = null, $id = 0 ) {
		$actif = in_array( 'current-menu-item', (array) $element->classes, true )
			|| in_array( 'current-menu-ancestor', (array) $element->classes, true );
		$sortie .= sprintf(
			'<li><a class="stb-menu__lien%1$s" href="%2$s"%3$s>%4$s</a>',
			$actif ? ' stb-menu__lien--actif' : '',
			esc_url( $element->url ),
			$actif ? ' aria-current="page"' : '',
			esc_html( $element->title )
		);
	}
}

/**
 * Classe de page : réserve 88 px en bas quand la page porte un bouton d'envoi,
 * pour que le bouton flottant ne le recouvre pas (US-02).
 */
function stellbags_classe_page() {
	$avec_action = is_singular( 'produit' ) || is_page( array( 'sur-mesure', 'formation' ) );
	return $avec_action ? array( 'stb-page--avec-action' ) : array();
}

/** L'icône WhatsApp, en SVG, sans fichier à télécharger. */
function stellbags_icone_whatsapp( $taille = 20 ) {
	printf(
		'<svg class="stb-btn__icone" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.4-.7-1.7-.8-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.1-.2 0-.4.1-.5l.4-.5c.1-.2.2-.3.3-.5v-.4l-.7-1.7c-.2-.4-.4-.4-.5-.4h-.5c-.2 0-.5.1-.7.3-.8.8-1 1.9-.6 3a9.9 9.9 0 0 0 4.3 4.7c1.5.7 2.4.8 3.2.7.5-.1 1.4-.6 1.6-1.2.2-.6.2-1.1.1-1.2 0-.1-.2-.2-.4-.3z"/></svg>',
		(int) $taille
	);
}

/** Le fil d'ariane, quand la page en a un. */
function stellbags_ariane( $etapes ) {
	if ( ! $etapes ) {
		return;
	}
	echo '<nav class="stb-ariane stb-conteneur" aria-label="' . esc_attr__( "Fil d'ariane", 'stellbags' ) . '"><ol>';
	foreach ( $etapes as $etape ) {
		if ( ! empty( $etape['url'] ) ) {
			printf( '<li><a href="%s">%s</a></li>', esc_url( $etape['url'] ), esc_html( $etape['nom'] ) );
		} else {
			printf( '<li><span aria-current="page">%s</span></li>', esc_html( $etape['nom'] ) );
		}
	}
	echo '</ol></nav>';
}

/**
 * Les logos du thème.
 * - L'emblème (img/logo-marque.png, 96 px) occupe la barre du haut, à gauche du
 *   nom. Absent, le dessin SVG livré avec le thème prend sa place.
 * - Le logo en grand (img/logo-stellbags.png) s'affiche sur l'accueil. Absent,
 *   c'est l'emblème qui s'affiche : rien ne casse.
 */
function stellbags_logo_marque() {
	if ( file_exists( get_theme_file_path( 'img/logo-marque.png' ) ) ) {
		return get_theme_file_uri( 'img/logo-marque.png' );
	}
	return stellbags_logo_simplifie();
}

function stellbags_logo_simplifie() {
	return get_theme_file_uri( 'img/logo-stellbags.svg' );
}

/**
 * Le logo en grand de l'accueil (docs/architecture.md section 6.1, écart E-1).
 * Renvoie l'adresse de img/logo-stellbags.png s'il a été déposé dans le thème,
 * sinon une chaîne vide : le gabarit se rabat alors sur stellbags_logo_marque().
 * L'adresse n'est pas échappée ici : c'est au gabarit de le faire (esc_url).
 */
function stellbags_logo_complet() {
	if ( file_exists( get_theme_file_path( 'img/logo-stellbags.png' ) ) ) {
		return get_theme_file_uri( 'img/logo-stellbags.png' );
	}
	return '';
}

/** Icône d'onglet : l'emblème, qui est le plus léger des trois fichiers. */
function stellbags_icone_onglet() {
	if ( has_site_icon() ) {
		return; // La gérante en a choisi une dans WordPress : on la laisse faire.
	}
	printf( '<link rel="icon" href="%s">' . "\n", esc_url( stellbags_logo_marque() ) );
}
add_action( 'wp_head', 'stellbags_icone_onglet', 3 );
