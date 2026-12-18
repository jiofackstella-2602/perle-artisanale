<?php
/**
 * Page simple : L'atelier, mentions légales, données personnelles.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

while ( have_posts() ) :
	the_post();
	?>
	<section class="stb-section stb-conteneur">
		<h1><?php the_title(); ?></h1>
		<?php the_content(); ?>

		<?php if ( is_page( 'atelier' ) ) : ?>
			<a class="stb-btn stb-btn--whatsapp" href="<?php echo stellbags_lien_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
				<?php stellbags_icone_whatsapp(); ?>
				<?php esc_html_e( "Écrire à l'atelier", 'stellbags' ); ?>
			</a>
		<?php endif; ?>
	</section>
	<?php
endwhile;

get_footer();
