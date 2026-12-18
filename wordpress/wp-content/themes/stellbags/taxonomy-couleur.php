<?php
/**
 * Une vue filtrée par couleur seule : /creations/?couleur=ivoire
 * Elle montre exactement le catalogue, filtré. On réutilise donc le même corps,
 * pour qu'il n'y ait jamais deux mises en page à maintenir.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

$stb_terme = stellbags_terme_courant( 'couleur' );
?>
<section class="stb-section stb-conteneur">
	<h1><?php esc_html_e( 'Créations', 'stellbags' ); ?></h1>
	<?php if ( $stb_terme ) : ?>
		<p><?php printf( esc_html__( 'Créations de couleur %s.', 'stellbags' ), esc_html( $stb_terme->name ) ); ?></p>
	<?php endif; ?>
	<?php get_template_part( 'gabarits/liste-produits' ); ?>
</section>
<?php
get_footer();
