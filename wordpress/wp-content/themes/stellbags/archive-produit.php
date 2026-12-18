<?php
/**
 * Le catalogue : /creations/
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<section class="stb-section stb-conteneur">
	<h1><?php esc_html_e( 'Créations', 'stellbags' ); ?></h1>
	<p><?php esc_html_e( 'Toutes nos créations en perles, faites main à l\'atelier. Choisissez votre modèle, puis commandez sur WhatsApp en une touche.', 'stellbags' ); ?></p>
	<?php get_template_part( 'gabarits/liste-produits' ); ?>
</section>

<section class="stb-section stb-conteneur">
	<div class="stb-encart">
		<h2><?php esc_html_e( 'Vous ne trouvez pas votre modèle ?', 'stellbags' ); ?></h2>
		<p><?php esc_html_e( 'Nous fabriquons sur mesure : couleur, taille, prénom, assortiment à une tenue.', 'stellbags' ); ?></p>
		<a class="stb-btn" href="<?php echo esc_url( stellbags_lien_page( 'sur-mesure' ) . '#devis' ); ?>"><?php esc_html_e( 'Demander un devis', 'stellbags' ); ?></a>
	</div>
</section>
<?php
get_footer();
