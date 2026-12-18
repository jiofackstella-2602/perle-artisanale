<?php
/**
 * Le corps commun du catalogue et des pages de catégorie.
 * Zéro résultat : texte T2 et deux portes de sortie, jamais de grille vide (US-22).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wp_query;
?>
<div class="stb-catalogue">
	<div>
		<?php get_template_part( 'gabarits/bloc-filtres' ); ?>
	</div>

	<div>
		<?php if ( have_posts() ) : ?>
			<p class="stb-resultats">
				<?php
				printf(
					esc_html(
						/* translators: %s : nombre de créations. */
						_n( '%s création', '%s créations', (int) $wp_query->found_posts, 'stellbags' )
					),
					esc_html( number_format_i18n( (int) $wp_query->found_posts ) )
				);
				?>
			</p>

			<ul class="stb-grille">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'gabarits/carte-produit', null, array( 'post_id' => get_the_ID() ) );
				endwhile;
				?>
			</ul>

			<?php
			the_posts_pagination(
				array(
					'mid_size'           => 1,
					'prev_text'          => __( 'Précédent', 'stellbags' ),
					'next_text'          => __( 'Suivant', 'stellbags' ),
					'screen_reader_text' => __( 'Pages de résultats', 'stellbags' ),
					'class'              => 'stb-pagination',
				)
			);
			?>
		<?php else : ?>
			<p class="stb-resultats"><?php esc_html_e( '0 création', 'stellbags' ); ?></p>
			<div class="stb-vide">
				<p><?php echo esc_html( stellbags_texte( 'T2' ) ); ?></p>
				<p>
					<a href="<?php echo esc_url( stellbags_lien_catalogue() ); ?>"><?php esc_html_e( 'Voir tout le catalogue', 'stellbags' ); ?></a>
					<?php esc_html_e( 'ou', 'stellbags' ); ?>
					<a href="<?php echo esc_url( stellbags_lien_page( 'sur-mesure' ) ); ?>"><?php esc_html_e( 'demander une création sur mesure', 'stellbags' ); ?></a>.
				</p>
			</div>
		<?php endif; ?>
	</div>
</div>
