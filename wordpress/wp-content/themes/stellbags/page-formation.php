<?php
/**
 * Formation : niveaux, dates à venir, inscription.
 * Une session passée disparaît toute seule (US-50).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

$stb_niveaux  = get_posts( array( 'post_type' => 'formation', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
$stb_sessions = stellbags_sessions_a_venir();
?>
<section class="stb-section stb-conteneur">
	<h1><?php the_title(); ?></h1>
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>

	<?php foreach ( $stb_niveaux as $stb_niveau ) : ?>
		<?php
		$stb_duree    = (string) get_post_meta( $stb_niveau->ID, 'stb_duree', true );
		$stb_tarif    = (int) get_post_meta( $stb_niveau->ID, 'stb_tarif', true );
		$stb_materiel = (string) get_post_meta( $stb_niveau->ID, 'stb_materiel', true );
		?>
		<h2><?php echo esc_html( get_the_title( $stb_niveau ) ); ?></h2>
		<div class="stb-encart">
			<?php echo wp_kses_post( wpautop( get_the_content( null, false, $stb_niveau ) ) ); ?>
			<table class="stb-tableau">
				<tbody>
					<?php if ( '' !== $stb_duree ) : ?>
						<tr><th scope="row"><?php esc_html_e( 'Durée', 'stellbags' ); ?></th><td><?php echo esc_html( $stb_duree ); ?></td></tr>
					<?php endif; ?>
					<?php if ( $stb_tarif > 0 ) : ?>
						<tr><th scope="row"><?php esc_html_e( 'Tarif', 'stellbags' ); ?></th>
							<td><?php echo esc_html( number_format( $stb_tarif, 0, ',', "\xc2\xa0" ) . "\xc2\xa0" . 'FCFA' ); ?></td></tr>
					<?php endif; ?>
					<?php if ( '' !== $stb_materiel ) : ?>
						<tr><th scope="row"><?php esc_html_e( 'Matériel fourni', 'stellbags' ); ?></th><td><?php echo esc_html( $stb_materiel ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	<?php endforeach; ?>

	<?php
	/*
	 * Les dates ne sont pas annoncées sur la page : c'est un choix de la cliente
	 * (19/12/2026). Le texte de la page invite à écrire sur WhatsApp. Ce bloc ne
	 * s'affiche donc que si des sessions ont été publiées dans l'administration.
	 */
	?>
	<?php if ( $stb_sessions ) : ?>
		<h2><?php esc_html_e( 'Prochaines dates', 'stellbags' ); ?></h2>
		<table class="stb-tableau">
			<tbody>
				<?php foreach ( $stb_sessions as $stb_session ) : ?>
					<?php
					$stb_date   = (string) get_post_meta( $stb_session->ID, 'stb_date_debut', true );
					$stb_lie    = (int) get_post_meta( $stb_session->ID, 'stb_formation_id', true );
					$stb_lisible = $stb_date ? wp_date( get_option( 'date_format' ), strtotime( $stb_date . ' 12:00:00' ) ) : '';
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $stb_lisible ); ?></th>
						<td><?php echo esc_html( $stb_lie ? get_the_title( $stb_lie ) : get_the_title( $stb_session ) ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<a class="stb-btn stb-btn--plein" href="#inscription"><?php esc_html_e( 'S\'inscrire', 'stellbags' ); ?></a>
	<?php else : ?>
		<p>
			<a class="stb-btn stb-btn--whatsapp" href="<?php echo stellbags_lien_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
				<?php stellbags_icone_whatsapp(); ?>
				<?php esc_html_e( 'Écrire sur WhatsApp', 'stellbags' ); ?>
			</a>
		</p>
	<?php endif; ?>
</section>

<section class="stb-section stb-conteneur" id="inscription">
	<h2><?php esc_html_e( "Formulaire d'inscription", 'stellbags' ); ?></h2>
	<p class="stb-form__aide"><?php esc_html_e( 'L\'inscription transmet une demande : elle ne réserve pas de place et n\'encaisse rien.', 'stellbags' ); ?></p>
	<?php get_template_part( 'gabarits/formulaire-inscription' ); ?>
</section>
<?php
get_footer();
