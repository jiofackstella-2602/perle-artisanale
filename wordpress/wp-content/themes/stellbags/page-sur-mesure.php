<?php
/**
 * Sur mesure : texte de la cliente, puis formulaire de devis.
 * Aucun moyen de payer n'est proposé sur le site (US-40).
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
	<?php
	/*
	 * Les étapes de la commande, ce qui est réalisé sur commande et les prix sont
	 * dans le texte de la page depuis le 19/12/2026 : la cliente les a fournis.
	 * Ils ne sont plus écrits en dur ici, sinon ils s'afficheraient deux fois.
	 * L'ancienne section « Commandes en gros et cadeaux » (#commandes-en-gros)
	 * disparaît pour la même raison : le paragraphe « Ce que nous réalisons sur
	 * commande » la remplace.
	 */
	?>
	<a class="stb-btn stb-btn--plein" href="#devis"><?php esc_html_e( 'Demander un devis', 'stellbags' ); ?></a>
	<p class="stb-form__aide"><?php esc_html_e( 'Aucun paiement ne se fait sur ce site : les versements se règlent directement avec l\'atelier.', 'stellbags' ); ?></p>
</section>

<section class="stb-section stb-conteneur" id="devis">
	<h2><?php esc_html_e( 'Demander un devis', 'stellbags' ); ?></h2>
	<?php get_template_part( 'gabarits/formulaire-devis' ); ?>
</section>
<?php
get_footer();
