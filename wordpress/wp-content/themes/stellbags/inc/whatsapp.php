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
 * Le message d'un produit.
 * « le sac » pour la catégorie Sacs, « la création » pour les porte-clés et les
 * accessoires : « le sac » serait faux (RG-11, RG-12, Q5). Depuis le 20/12/2026
 * les sacs de mariée sont dans « Sacs », la catégorie Cérémonie ayant disparu.
 * Référence absente : la parenthèse entière disparaît (RG-13).
 */
function stellbags_message_produit( $post_id ) {
	// Les entités HTML doivent être décodées avant l'encodage de l'adresse,
	// sinon une apostrophe arriverait sous la forme &#039; dans la conversation.
	$nom       = wp_specialchars_decode( get_the_title( $post_id ), ENT_QUOTES );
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
