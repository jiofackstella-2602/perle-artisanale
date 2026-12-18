<?php
/**
 * Galerie de créations portées. Sans photo publiée : texte T7 (US-60).
 * Une photo n'est publiée qu'avec l'accord de la personne (RG-25) : le contrôle
 * se fait à l'enregistrement, il n'y a donc rien à filtrer ici.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

$stb_photos = get_posts(
	array(
		'post_type'      => 'realisation',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);
?>
<section class="stb-section stb-conteneur">
	<h1><?php the_title(); ?></h1>
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>

	<?php if ( $stb_photos ) : ?>
		<ul class="stb-galerie">
			<?php foreach ( $stb_photos as $stb_index => $stb_photo ) : ?>
				<?php $stb_legende = (string) get_post_meta( $stb_photo->ID, 'stb_legende', true ); ?>
				<li>
					<figure>
						<?php
						// Les photos sous le premier écran ne se chargent qu'à l'approche (US-60).
						echo stellbags_photo_principale( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							$stb_photo->ID,
							'stb-galerie',
							'',
							$stb_index < 2
						);
						?>
						<?php if ( '' !== $stb_legende ) : ?>
							<figcaption><?php echo esc_html( $stb_legende ); ?></figcaption>
						<?php endif; ?>
					</figure>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<div class="stb-vide">
			<p><?php echo esc_html( stellbags_texte( 'T7' ) ); ?></p>
			<p><a href="<?php echo esc_url( stellbags_lien_catalogue() ); ?>"><?php esc_html_e( 'Voir les créations', 'stellbags' ); ?></a></p>
		</div>
	<?php endif; ?>
</section>

<?php
/*
 * L'encart « Vous voulez la même, à votre façon ? » a été retiré le 19/12/2026 :
 * le texte fourni par la cliente dit déjà qu'une création peut en inspirer une
 * autre. Seul l'appel à l'action est conservé, sinon la page le disait deux fois.
 */
?>
<section class="stb-section stb-conteneur">
	<a class="stb-btn stb-btn--plein" href="<?php echo esc_url( stellbags_lien_page( 'sur-mesure' ) . '#devis' ); ?>"><?php esc_html_e( 'Demander une création sur mesure', 'stellbags' ); ?></a>
</section>
<?php
get_footer();
