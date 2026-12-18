<?php
/**
 * Page introuvable. Renvoie bien un code 404, et sert aussi à l'adresse
 * d'un produit masqué (US-04, US-101).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<section class="stb-section stb-conteneur">
	<div class="stb-vide">
		<h1><?php esc_html_e( 'Page introuvable', 'stellbags' ); ?></h1>
		<p><?php echo esc_html( stellbags_texte( 'T1' ) ); ?></p>
		<p><a class="stb-btn stb-btn--plein" href="<?php echo esc_url( stellbags_lien_catalogue() ); ?>"><?php esc_html_e( 'Voir les créations', 'stellbags' ); ?></a></p>
		<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( "Revenir à l'accueil", 'stellbags' ); ?></a></p>
	</div>
</section>
<?php
get_footer();
