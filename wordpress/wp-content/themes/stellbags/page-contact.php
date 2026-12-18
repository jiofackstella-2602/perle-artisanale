<?php
/**
 * Contact : coordonnées, carte, horaires, livraison.
 * Cette page ne contient pas de formulaire : le cahier des charges n'en demande
 * pas (US-80).
 * La carte Google ne se charge qu'au clic : cela allège la page et évite de
 * déposer des traceurs sans accord (Q15).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

$stb_telephone = stellbags_reglage( 'stb_telephone' );
$stb_quartier  = stellbags_reglage( 'stb_quartier' );
$stb_horaires  = stellbags_reglage( 'stb_horaires' );
$stb_carte     = stellbags_reglage( 'stb_carte_url' );
?>
<section class="stb-section stb-conteneur">
	<h1><?php the_title(); ?></h1>

	<h2><?php esc_html_e( 'Nous joindre', 'stellbags' ); ?></h2>
	<table class="stb-tableau">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'WhatsApp', 'stellbags' ); ?></th>
				<td><a href="<?php echo stellbags_lien_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"><?php echo esc_html( stellbags_numero_lisible() ); ?></a></td>
			</tr>
			<?php if ( '' !== $stb_telephone ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Téléphone', 'stellbags' ); ?></th>
					<td><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $stb_telephone ) ); ?>"><?php echo esc_html( $stb_telephone ); ?></a></td>
				</tr>
			<?php endif; ?>
			<?php if ( is_email( stellbags_email_reception() ) ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'E-mail', 'stellbags' ); ?></th>
					<td><a href="mailto:<?php echo esc_attr( stellbags_email_reception() ); ?>"><?php echo esc_html( stellbags_email_reception() ); ?></a></td>
				</tr>
			<?php endif; ?>
		</tbody>
	</table>

	<h2><?php esc_html_e( 'Où nous trouver', 'stellbags' ); ?></h2>
	<?php if ( '' !== $stb_quartier ) : ?>
		<p><?php echo esc_html( $stb_quartier ); ?></p>
	<?php endif; ?>
	<?php if ( '' !== $stb_carte ) : ?>
		<p><a class="stb-btn" href="<?php echo esc_url( $stb_carte ); ?>" rel="noopener"><?php esc_html_e( 'Ouvrir le plan', 'stellbags' ); ?></a></p>
	<?php endif; ?>

	<?php if ( '' !== $stb_horaires ) : ?>
		<h2><?php esc_html_e( 'Horaires', 'stellbags' ); ?></h2>
		<?php echo wp_kses_post( wpautop( $stb_horaires ) ); ?>
	<?php endif; ?>

	<h2 id="livraison"><?php esc_html_e( 'Conditions de livraison', 'stellbags' ); ?></h2>
	<?php
	// Le contenu de la page porte les trois cas : Yaoundé, autres villes, international.
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
</section>
<?php
get_footer();
