<?php
/**
 * Une carte produit dans une grille.
 * Attend $args['post_id'], ou utilise le produit courant de la boucle.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$stb_id = $args['post_id'] ?? get_the_ID();
?>
<li class="stb-carte">
	<?php if ( stellbags_est_epuise( $stb_id ) ) : ?>
		<p class="stb-etiquette stb-etiquette--epuise"><?php esc_html_e( 'Épuisé', 'stellbags' ); ?></p>
	<?php endif; ?>

	<?php
	// Jamais d'image cassée : sans photo, un visuel neutre (US-30).
	echo stellbags_photo_principale( $stb_id, 'stb-carte', 'stb-carte__photo' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	?>

	<div class="stb-carte__corps">
		<h3 class="stb-carte__nom">
			<a class="stb-carte__lien" href="<?php echo esc_url( get_permalink( $stb_id ) ); ?>"><?php echo esc_html( get_the_title( $stb_id ) ); ?></a>
		</h3>
		<p class="stb-carte__prix"><?php echo esc_html( stellbags_prix( $stb_id ) ); ?></p>
		<?php $stb_reference = (string) get_post_meta( $stb_id, 'stb_reference', true ); ?>
		<?php if ( '' !== $stb_reference ) : ?>
			<p class="stb-carte__ref"><?php printf( esc_html__( 'Réf. %s', 'stellbags' ), esc_html( $stb_reference ) ); ?></p>
		<?php endif; ?>
	</div>
</li>
