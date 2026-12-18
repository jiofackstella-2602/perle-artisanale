<?php
/**
 * Créations similaires : 4 produits visibles au maximum de la même catégorie,
 * jamais le produit en cours. Aucun résultat : le bloc entier disparaît (US-34).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$stb_id        = $args['post_id'] ?? get_the_ID();
$stb_categorie = stellbags_categorie_du_produit( $stb_id );
$stb_proches   = $stb_categorie ? stellbags_produits( 4, $stb_categorie->slug, $stb_id ) : array();

if ( ! $stb_proches ) {
	return;
}
?>
<section class="stb-section stb-conteneur">
	<h2><?php esc_html_e( 'Créations similaires', 'stellbags' ); ?></h2>
	<ul class="stb-grille">
		<?php foreach ( $stb_proches as $stb_proche ) : ?>
			<?php get_template_part( 'gabarits/carte-produit', null, array( 'post_id' => $stb_proche->ID ) ); ?>
		<?php endforeach; ?>
	</ul>
</section>
