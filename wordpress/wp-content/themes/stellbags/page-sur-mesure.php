<?php
/**
 * Sur mesure : étapes, commandes en gros, formulaire de devis.
 * Aucun moyen de payer l'acompte n'est proposé sur le site (US-40).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
?>
<section class="stb-section stb-conteneur">
	<h1><?php the_title(); ?></h1>
	<?php
	while ( have_posts() ) :
		the_post();
		the_content();
	endwhile;
	?>
	<a class="stb-btn stb-btn--plein" href="#devis"><?php esc_html_e( 'Demander un devis', 'stellbags' ); ?></a>

	<h2><?php esc_html_e( 'Comment se passe une commande', 'stellbags' ); ?></h2>
	<ol class="stb-etapes">
		<li><strong><?php esc_html_e( 'Votre idée.', 'stellbags' ); ?></strong> <?php esc_html_e( 'Vous nous décrivez ce que vous voulez, avec une photo d\'inspiration si vous en avez une.', 'stellbags' ); ?></li>
		<li><strong><?php esc_html_e( 'Le devis.', 'stellbags' ); ?></strong> <?php esc_html_e( 'Nous vous répondons sur WhatsApp avec un prix et un délai.', 'stellbags' ); ?></li>
		<li><strong><?php esc_html_e( 'L\'acompte.', 'stellbags' ); ?></strong> <?php esc_html_e( 'Vous versez un acompte pour lancer la fabrication.', 'stellbags' ); ?></li>
		<li><strong><?php esc_html_e( 'La fabrication.', 'stellbags' ); ?></strong> <?php esc_html_e( 'La pièce est montée à la main à l\'atelier.', 'stellbags' ); ?></li>
		<li><strong><?php esc_html_e( 'La livraison.', 'stellbags' ); ?></strong> <?php esc_html_e( 'Vous récupérez votre création ou nous vous l\'expédions.', 'stellbags' ); ?></li>
	</ol>
	<p class="stb-form__aide"><?php esc_html_e( 'Aucun paiement ne se fait sur ce site : l\'acompte se règle directement avec l\'atelier.', 'stellbags' ); ?></p>
</section>

<section class="stb-section stb-conteneur" id="commandes-en-gros">
	<div class="stb-encart">
		<h2><?php esc_html_e( 'Commandes en gros et cadeaux', 'stellbags' ); ?></h2>
		<p><?php esc_html_e( 'Porte-clés et petits cadeaux en quantité pour un mariage, un séminaire ou une entreprise.', 'stellbags' ); ?></p>
		<a class="stb-btn" href="#devis"><?php esc_html_e( 'Demander un devis', 'stellbags' ); ?></a>
	</div>
</section>

<section class="stb-section stb-conteneur" id="devis">
	<h2><?php esc_html_e( 'Demander un devis', 'stellbags' ); ?></h2>
	<?php get_template_part( 'gabarits/formulaire-devis' ); ?>
</section>
<?php
get_footer();
