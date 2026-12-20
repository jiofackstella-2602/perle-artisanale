<?php
/**
 * L'accueil. Ordre des blocs : spécifications 4.2.
 * Le bloc « avis clientes » est absent : il est en niveau 2 (Q10).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();

$stb_accueil_id = get_queried_object_id();
$stb_nouveautes = stellbags_produits( 4 );
?>
<section class="stb-ouverture">
	<?php
	// La grande photo d'ouverture est l'image mise en avant de la page Accueil.
	if ( has_post_thumbnail( $stb_accueil_id ) ) {
		echo stellbags_photo_principale( $stb_accueil_id, 'stb-ouverture', 'stb-ouverture__photo', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
	<div class="stb-conteneur stb-ouverture__texte">
		<?php
		// Le logo complet de la cliente s'il a été déposé dans img/ du thème,
		// sinon le logo simplifié. Dans les deux cas le nom du site reste le
		// texte de remplacement, donc le titre de la page garde son sens.
		$stb_logo = stellbags_logo_complet() ? stellbags_logo_complet() : stellbags_logo_marque();
		?>
		<?php
		// Logo et devise forment un seul bloc : la devise court en cercle autour du
		// logo. Le texte est courbé sur un chemin SVG, sans JavaScript. Le chemin part
		// du bas et tourne dans le sens des aiguilles, donc le milieu du texte tombe en
		// haut du cercle. Une devise longue tournerait jusqu'à se chevaucher : l'aide du
		// réglage le dit.
		$stb_devise = stellbags_reglage( 'stb_devise' );
		?>
		<div class="stb-marque">
			<?php if ( '' !== $stb_devise ) : ?>
				<svg class="stb-cercle" viewBox="0 0 200 200" role="img" aria-label="<?php echo esc_attr( $stb_devise ); ?>">
					<defs>
						<path id="stb-anneau" d="M 100,186 a 86,86 0 1,1 0,-172 a 86,86 0 1,1 0,172"></path>
					</defs>
					<text text-anchor="middle"><textPath href="#stb-anneau" startOffset="50%"><?php echo esc_html( $stb_devise ); ?></textPath></text>
				</svg>
			<?php endif; ?>
			<h1>
				<img class="stb-ouverture__logo" src="<?php echo esc_url( $stb_logo ); ?>"
				     alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
			</h1>
		</div>
		<?php // Le slogan est écrit en HTML par-dessus la photo, jamais incrusté dedans (charte 3.3). ?>
		<?php if ( '' !== stellbags_reglage( 'stb_accroche' ) ) : ?>
			<p class="stb-accroche"><?php echo esc_html( stellbags_reglage( 'stb_accroche' ) ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== trim( stellbags_reglage( 'stb_bienvenue' ) ) ) : ?>
			<h2><?php esc_html_e( 'Un savoir-faire, perle après perle', 'stellbags' ); ?></h2>
			<?php
			// Le texte est échappé avant wpautop, qui ne fait qu'ajouter les <p>.
			echo wpautop( esc_html( stellbags_reglage( 'stb_bienvenue' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
		<?php endif; ?>
		<a class="stb-btn stb-btn--plein" href="<?php echo esc_url( stellbags_lien_catalogue() ); ?>"><?php esc_html_e( 'Voir les créations', 'stellbags' ); ?></a>
	</div>
</section>

<section class="stb-section stb-conteneur">
	<h2><?php esc_html_e( 'Nos quatre gammes', 'stellbags' ); ?></h2>
	<ul class="stb-liste-gammes">
		<?php foreach ( stellbags_categories() as $stb_nom => $stb_slug ) : ?>
			<?php
			$stb_terme = get_term_by( 'slug', $stb_slug, 'categorie-produit' );
			if ( ! $stb_terme ) {
				continue;
			}
			// Visuel de la gamme : le produit visible le plus récent de la catégorie.
			$stb_exemples = stellbags_produits( 1, $stb_slug );
			?>
			<li>
				<a class="stb-gamme" href="<?php echo esc_url( get_term_link( $stb_terme ) ); ?>">
					<?php
					if ( $stb_exemples ) {
						echo stellbags_photo_principale( $stb_exemples[0]->ID, 'stb-carte', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					} else {
						printf( '<img src="%s" width="640" height="800" alt="" loading="lazy">', esc_url( stellbags_image_remplacement() ) );
					}
					?>
					<p class="stb-gamme__nom"><?php echo esc_html( $stb_terme->name ); ?></p>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</section>

<?php // Sans produit visible, le bloc entier disparaît, titre compris (US-12). ?>
<?php if ( $stb_nouveautes ) : ?>
	<section class="stb-section stb-conteneur">
		<h2><?php esc_html_e( 'Dernières nouveautés', 'stellbags' ); ?></h2>
		<ul class="stb-grille">
			<?php foreach ( $stb_nouveautes as $stb_produit ) : ?>
				<?php get_template_part( 'gabarits/carte-produit', null, array( 'post_id' => $stb_produit->ID ) ); ?>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>

<section class="stb-section stb-conteneur">
	<div class="stb-encart">
		<h2><?php esc_html_e( 'Apprendre le perlage', 'stellbags' ); ?></h2>
		<?php if ( '' !== trim( (string) get_the_content( null, false, $stb_accueil_id ) ) ) : ?>
			<?php echo wp_kses_post( wpautop( get_the_content( null, false, $stb_accueil_id ) ) ); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'Formations en initiation et en perfectionnement, à Yaoundé.', 'stellbags' ); ?></p>
		<?php endif; ?>
		<a class="stb-btn" href="<?php echo esc_url( stellbags_lien_page( 'formation' ) ); ?>"><?php esc_html_e( 'Voir la formation', 'stellbags' ); ?></a>
	</div>
</section>

<section class="stb-section stb-conteneur">
	<h2><?php esc_html_e( 'Une question ?', 'stellbags' ); ?></h2>
	<p><?php esc_html_e( 'Écrivez-nous directement sur WhatsApp.', 'stellbags' ); ?></p>
	<a class="stb-btn stb-btn--whatsapp" href="<?php echo stellbags_lien_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>">
		<?php stellbags_icone_whatsapp(); ?>
		<?php esc_html_e( 'Écrire sur WhatsApp', 'stellbags' ); ?>
	</a>
</section>
<?php
get_footer();
