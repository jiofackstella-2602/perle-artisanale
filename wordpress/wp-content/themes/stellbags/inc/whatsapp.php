<?php
/**
 * Fabrication des liens WhatsApp pré-remplis.
 * docs/architecture.md section 7. Trois messages, un seul numéro.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Le numéro, lu dans les réglages pour qu'il se corrige à un seul endroit. */
function stellbags_numero_whatsapp() {
	$numero = preg_replace( '/\D/', '', stellbags_reglage( 'stb_whatsapp' ) );
	return $numero ? $numero : '237681701156';
}

/**
 * Le titre d'un contenu tel que la gérante l'a saisi, pour un texte brut
 * (message WhatsApp, e-mail en texte). Jamais pour du HTML : dans un gabarit,
 * on garde get_the_title() ou the_title() avec leur échappement habituel.
 *
 * Pourquoi pas get_the_title() : il passe par le filtre the_title, sur lequel
 * le cœur accroche wptexturize, qui change ' en &#8217; ; wp_specialchars_decode()
 * ne décode pas cette entité, qui arrivait telle quelle dans la conversation (B-2).
 * On lit donc le titre enregistré, sans filtre d'affichage (contexte 'raw'),
 * puis on décode les entités qu'un enregistrement filtré a pu y laisser
 * (& enregistré en &amp; par exemple).
 *
 * @param int $post_id Identifiant du contenu.
 * @return string Titre en texte brut, chaîne vide si le contenu est introuvable.
 */
function stellbags_titre_brut( $post_id ) {
	$titre = get_post_field( 'post_title', $post_id, 'raw' );
	if ( ! is_string( $titre ) || '' === $titre ) {
		return '';
	}
	// Une balise n'a rien à faire dans un texte brut : on la retire avant de
	// décoder, pour qu'un « &lt; » saisi volontairement reste un « < ».
	$titre = wp_strip_all_tags( $titre );
	return trim( html_entity_decode( $titre, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/**
 * Le message d'un produit.
 * « le sac » pour la catégorie Sacs, « la création » pour les porte-clés et les
 * accessoires : « le sac » serait faux (RG-11, RG-12, Q5). Depuis le 20/12/2026
 * les sacs de mariée sont dans « Sacs », la catégorie Cérémonie ayant disparu.
 * Référence absente : la parenthèse entière disparaît (RG-13).
 */
function stellbags_message_produit( $post_id ) {
	// Titre brut, sans entité HTML : l'adresse est encodée plus bas par
	// rawurlencode, et WhatsApp affiche le texte tel quel (B-2).
	$nom       = stellbags_titre_brut( $post_id );
	$reference = trim( (string) get_post_meta( $post_id, 'stb_reference', true ) );

	$categories = wp_get_object_terms( $post_id, 'categorie-produit', array( 'fields' => 'slugs' ) );
	$slug       = ( ! is_wp_error( $categories ) && ! empty( $categories ) ) ? $categories[0] : '';
	$est_sac    = ( 'sacs' === $slug );

	$parenthese = ( '' !== $reference ) ? sprintf( ' (réf. %s)', $reference ) : '';

	if ( $est_sac ) {
		return sprintf( 'Bonjour STELLBAGS, je suis intéressée par le sac %s%s vu sur le site.', $nom, $parenthese );
	}
	return sprintf( 'Bonjour STELLBAGS, je suis intéressée par la création %s%s vue sur le site.', $nom, $parenthese );
}

/** Le message du bouton flottant (RG-14). */
function stellbags_message_general() {
	return 'Bonjour STELLBAGS, je vous écris depuis le site.';
}

/**
 * L'adresse complète, déjà échappée.
 * rawurlencode et non urlencode : une espace doit devenir %20 et non +,
 * sinon WhatsApp affiche des + dans le texte du message.
 */
function stellbags_lien_whatsapp( $post_id = 0 ) {
	$message = $post_id ? stellbags_message_produit( $post_id ) : stellbags_message_general();

	return esc_url(
		sprintf( 'https://wa.me/%s?text=%s', stellbags_numero_whatsapp(), rawurlencode( $message ) )
	);
}

/** Le numéro tel qu'on l'écrit à l'écran : (+237) 681 70 11 56. */
function stellbags_numero_lisible() {
	$n = stellbags_numero_whatsapp();
	if ( 12 === strlen( $n ) && str_starts_with( $n, '237' ) ) {
		return sprintf(
			'(+%s) %s %s %s %s',
			substr( $n, 0, 3 ), substr( $n, 3, 3 ),
			substr( $n, 6, 2 ), substr( $n, 8, 2 ), substr( $n, 10, 2 )
		);
	}
	return '+' . $n;
}
