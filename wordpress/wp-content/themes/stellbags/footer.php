<?php
/**
 * Pied de page commun, et bouton WhatsApp flottant.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
</main>

<footer class="stb-pied">
	<div class="stb-conteneur stb-pied__colonnes">
		<div>
			<h2 class="stb-pied__nom"><?php bloginfo( 'name' ); ?></h2>
			<p>
				<?php esc_html_e( 'Atelier de perlage à Yaoundé.', 'stellbags' ); ?><br>
				<?php echo esc_html( stellbags_reglage( 'stb_devise' ) ); ?>
			</p>
		</div>
		<div>
			<?php
			$reseaux = array(
				'stb_facebook'  => __( 'Facebook', 'stellbags' ),
				'stb_instagram' => __( 'Instagram', 'stellbags' ),
				'stb_tiktok'    => __( 'TikTok', 'stellbags' ),
			);
			$presents = array_filter( $reseaux, fn( $cle ) => '' !== stellbags_reglage( $cle ), ARRAY_FILTER_USE_KEY );
			?>
			<?php if ( $presents ) : ?>
				<h2><?php esc_html_e( 'Nous suivre', 'stellbags' ); ?></h2>
				<ul>
					<?php foreach ( $presents as $cle => $nom ) : ?>
						<li><a href="<?php echo esc_url( stellbags_reglage( $cle ) ); ?>" rel="noopener"><?php echo esc_html( $nom ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php // Un réseau sans adresse n'affiche aucun lien : jamais de lien vide (US-03). ?>
		</div>
		<div>
			<h2><?php esc_html_e( 'Informations', 'stellbags' ); ?></h2>
			<ul>
				<li><a href="<?php echo stellbags_lien_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- déjà échappé. ?>">
					<?php echo esc_html( stellbags_numero_lisible() ); ?></a></li>
				<?php if ( is_email( stellbags_email_reception() ) ) : ?>
					<li><a href="mailto:<?php echo esc_attr( stellbags_email_reception() ); ?>"><?php echo esc_html( stellbags_email_reception() ); ?></a></li>
				<?php endif; ?>
				<li><a href="<?php echo esc_url( stellbags_lien_page( 'mentions-legales' ) ); ?>"><?php esc_html_e( 'Mentions légales', 'stellbags' ); ?></a></li>
				<li><a href="<?php echo esc_url( stellbags_lien_page( 'donnees-personnelles' ) ); ?>"><?php esc_html_e( 'Données personnelles', 'stellbags' ); ?></a></li>
			</ul>
		</div>
	</div>
</footer>

<a class="stb-flottant" href="<?php echo stellbags_lien_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- déjà échappé. ?>"
   aria-label="<?php esc_attr_e( 'Écrire à STELLBAGS sur WhatsApp', 'stellbags' ); ?>">
	<?php stellbags_icone_whatsapp( 28 ); ?>
</a>

<?php wp_footer(); ?>
</body>
</html>
