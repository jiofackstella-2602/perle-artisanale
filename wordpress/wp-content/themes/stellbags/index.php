<?php
/**
 * Gabarit de repli, exigé par WordPress. Le site n'a pas de blog : si une
 * requête arrive ici, on renvoie vers le catalogue plutôt que d'afficher une
 * liste d'articles qui n'existe pas.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<section class="stb-section stb-conteneur">
	<div class="stb-vide">
		<h1><?php esc_html_e( 'Rien à afficher ici', 'stellbags' ); ?></h1>
		<p><a class="stb-btn stb-btn--plein" href="<?php echo esc_url( stellbags_lien_catalogue() ); ?>"><?php esc_html_e( 'Voir les créations', 'stellbags' ); ?></a></p>
	</div>
</section>
<?php
get_footer();
