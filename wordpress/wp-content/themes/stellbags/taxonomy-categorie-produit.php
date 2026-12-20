<?php
/**
 * Une page de catégorie : /creations/sacs/ et les deux autres.
 * La page Sacs répond à la « page dédiée cérémonie » du cahier des charges depuis
 * le 20/12/2026, la catégorie Cérémonie ayant été retirée : c'est sa description
 * de terme qui porte le texte sur la personnalisation et les délais, saisi par la
 * gérante (Q11).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

$stb_terme = stellbags_terme_courant( 'categorie-produit' );

if ( $stb_terme ) {
	stellbags_ariane(
		array(
			array( 'nom' => __( 'Accueil', 'stellbags' ),   'url' => home_url( '/' ) ),
			array( 'nom' => __( 'Créations', 'stellbags' ), 'url' => stellbags_lien_catalogue() ),
			array( 'nom' => $stb_terme->name ),
		)
	);
}
?>
<section class="stb-section stb-conteneur">
	<h1><?php echo esc_html( $stb_terme ? $stb_terme->name : __( 'Créations', 'stellbags' ) ); ?></h1>

	<?php if ( $stb_terme && ! empty( $stb_terme->description ) ) : ?>
		<div class="stb-encart">
			<?php echo wp_kses_post( wpautop( $stb_terme->description ) ); ?>
			<?php if ( $stb_terme && 'sacs' === $stb_terme->slug ) : ?>
				<a class="stb-btn" href="<?php echo esc_url( stellbags_lien_page( 'sur-mesure' ) . '#devis' ); ?>"><?php esc_html_e( 'Demander un devis', 'stellbags' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php get_template_part( 'gabarits/liste-produits' ); ?>
</section>
<?php
get_footer();
