<?php
/**
 * La fiche produit : la page qui doit déclencher la prise de contact.
 * L'ordre des blocs est celui des spécifications 4.4. Le bouton WhatsApp est
 * placé AVANT la description : il doit rester visible avec au plus un écran de
 * défilement à 360 x 640 px (US-32).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

while ( have_posts() ) :
	the_post();

	$stb_id        = get_the_ID();
	$stb_categorie = stellbags_categorie_du_produit( $stb_id );
	$stb_photos    = stellbags_galerie( $stb_id );
	$stb_reference = (string) get_post_meta( $stb_id, 'stb_reference', true );
	$stb_dimensions= (string) get_post_meta( $stb_id, 'stb_dimensions', true );
	$stb_delai     = (string) get_post_meta( $stb_id, 'stb_delai', true );
	$stb_couleurs  = stellbags_couleurs_du_produit( $stb_id );

	stellbags_ariane(
		array_filter(
			array(
				array( 'nom' => __( 'Accueil', 'stellbags' ),   'url' => home_url( '/' ) ),
				array( 'nom' => __( 'Créations', 'stellbags' ), 'url' => stellbags_lien_catalogue() ),
				$stb_categorie ? array( 'nom' => $stb_categorie->name, 'url' => get_term_link( $stb_categorie ) ) : null,
				array( 'nom' => get_the_title() ),
			)
		)
	);
	?>
	<section class="stb-section stb-conteneur">
		<div class="stb-fiche">
			<div>
				<?php echo stellbags_photo_principale( $stb_id, 'stb-fiche', 'stb-fiche__photo', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

				<?php // Avec une seule photo, aucune miniature inutile (US-30). ?>
				<?php if ( count( $stb_photos ) > 1 ) : ?>
					<ul class="stb-fiche__miniatures">
						<?php foreach ( $stb_photos as $stb_index => $stb_photo ) : ?>
							<li>
								<?php
								echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									$stb_photo,
									'stb-miniature',
									false,
									array(
										'alt'     => sprintf(
											/* translators: 1 : nom du produit, 2 : numéro de la vue. */
											__( '%1$s, vue %2$d', 'stellbags' ),
											get_the_title(),
											$stb_index + 1
										),
										'loading' => 'lazy',
									)
								);
								?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<div>
				<h1><?php the_title(); ?></h1>

				<?php if ( '' !== $stb_reference ) : ?>
					<p class="stb-fiche__ref"><?php printf( esc_html__( 'Réf. %s', 'stellbags' ), esc_html( $stb_reference ) ); ?></p>
				<?php endif; ?>

				<p class="stb-fiche__prix"><?php echo esc_html( stellbags_prix( $stb_id ) ); ?></p>

				<?php if ( stellbags_est_epuise( $stb_id ) || stellbags_est_personnalisable( $stb_id ) ) : ?>
					<p class="stb-fiche__etiquettes">
						<?php if ( stellbags_est_epuise( $stb_id ) ) : ?>
							<span class="stb-etiquette stb-etiquette--epuise"><?php esc_html_e( 'Épuisé', 'stellbags' ); ?></span>
						<?php endif; ?>
						<?php if ( stellbags_est_personnalisable( $stb_id ) ) : ?>
							<span class="stb-etiquette stb-etiquette--perso"><?php esc_html_e( 'Personnalisable', 'stellbags' ); ?></span>
						<?php endif; ?>
					</p>
				<?php endif; ?>

				<?php if ( '' !== $stb_delai ) : ?>
					<p class="stb-fiche__delai"><?php printf( esc_html__( 'Délai de fabrication : %s', 'stellbags' ), esc_html( $stb_delai ) ); ?></p>
				<?php endif; ?>

				<?php // Un produit épuisé garde son bouton actif : on peut le refaire (US-33, Q7). ?>
				<p class="stb-fiche__action">
					<a class="stb-btn stb-btn--whatsapp" href="<?php echo stellbags_lien_whatsapp( $stb_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
						<?php stellbags_icone_whatsapp(); ?>
						<?php esc_html_e( 'Commander sur WhatsApp', 'stellbags' ); ?>
					</a>
				</p>

				<?php // Un champ vide ne laisse ni libellé seul, ni ligne vide (US-31). ?>
				<table class="stb-tableau">
					<tbody>
						<?php if ( '' !== $stb_couleurs ) : ?>
							<tr><th scope="row"><?php esc_html_e( 'Couleurs disponibles', 'stellbags' ); ?></th><td><?php echo esc_html( $stb_couleurs ); ?></td></tr>
						<?php endif; ?>
						<?php if ( '' !== $stb_dimensions ) : ?>
							<tr><th scope="row"><?php esc_html_e( 'Dimensions', 'stellbags' ); ?></th><td><?php echo esc_html( $stb_dimensions ); ?></td></tr>
						<?php endif; ?>
						<?php if ( $stb_categorie ) : ?>
							<tr><th scope="row"><?php esc_html_e( 'Catégorie', 'stellbags' ); ?></th><td><a href="<?php echo esc_url( get_term_link( $stb_categorie ) ); ?>"><?php echo esc_html( $stb_categorie->name ); ?></a></td></tr>
						<?php endif; ?>
					</tbody>
				</table>

				<?php if ( '' !== trim( (string) get_the_content() ) ) : ?>
					<h2><?php esc_html_e( 'Description', 'stellbags' ); ?></h2>
					<?php the_content(); ?>
				<?php endif; ?>

				<p><a href="<?php echo esc_url( stellbags_lien_page( 'contact' ) . '#livraison' ); ?>"><?php esc_html_e( 'Conditions de livraison', 'stellbags' ); ?></a></p>
			</div>
		</div>
	</section>

	<?php get_template_part( 'gabarits/bloc-produits-similaires', null, array( 'post_id' => $stb_id ) ); ?>
	<?php
endwhile;

get_footer();
