<?php
/**
 * Filtres par catégorie et par couleur.
 * Formulaire en méthode GET : une vue filtrée a sa propre adresse, et tout
 * fonctionne JavaScript désactivé (US-21).
 * Les deux champs portent le nom de la variable de leur taxonomie, si bien que
 * WordPress combine les deux critères tout seul.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$stb_terme_categorie  = stellbags_terme_courant( 'categorie-produit' );
$stb_terme_couleur    = stellbags_terme_courant( 'couleur' );
$stb_categorie_active = $stb_terme_categorie ? $stb_terme_categorie->slug : '';
$stb_couleur_active   = $stb_terme_couleur ? $stb_terme_couleur->slug : '';
$stb_couleurs         = stellbags_couleurs_du_filtre();
?>
<form class="stb-filtres" method="get" action="<?php echo esc_url( stellbags_lien_catalogue() ); ?>">
	<p class="stb-filtres__libelle"><?php esc_html_e( 'Filtrer les créations', 'stellbags' ); ?></p>

	<?php if ( $stb_categorie_active || $stb_couleur_active ) : ?>
		<ul class="stb-puces">
			<?php if ( $stb_categorie_active ) : ?>
				<?php $stb_terme = $stb_terme_categorie; ?>
				<?php if ( $stb_terme ) : ?>
					<li class="stb-puce">
						<?php printf( esc_html__( 'Catégorie : %s', 'stellbags' ), esc_html( $stb_terme->name ) ); ?>
						<a class="stb-puce__retirer"
						   href="<?php echo esc_url( $stb_couleur_active ? add_query_arg( 'couleur', $stb_couleur_active, stellbags_lien_catalogue() ) : stellbags_lien_catalogue() ); ?>"
						   aria-label="<?php esc_attr_e( 'Retirer le filtre catégorie', 'stellbags' ); ?>">✕</a>
					</li>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( $stb_couleur_active ) : ?>
				<?php $stb_terme_c = $stb_terme_couleur; ?>
				<?php if ( $stb_terme_c ) : ?>
					<li class="stb-puce">
						<?php printf( esc_html__( 'Couleur : %s', 'stellbags' ), esc_html( $stb_terme_c->name ) ); ?>
						<a class="stb-puce__retirer"
						   href="<?php echo esc_url( $stb_categorie_active ? get_term_link( $stb_categorie_active, 'categorie-produit' ) : stellbags_lien_catalogue() ); ?>"
						   aria-label="<?php esc_attr_e( 'Retirer le filtre couleur', 'stellbags' ); ?>">✕</a>
					</li>
				<?php endif; ?>
			<?php endif; ?>
		</ul>
	<?php endif; ?>

	<div class="stb-filtres__ligne">
		<label class="stb-filtres__libelle" for="stb-categorie"><?php esc_html_e( 'Catégorie', 'stellbags' ); ?></label>
		<select class="stb-champ" id="stb-categorie" name="categorie">
			<option value=""><?php esc_html_e( 'Toutes les catégories', 'stellbags' ); ?></option>
			<?php foreach ( stellbags_categories() as $stb_nom => $stb_slug ) : ?>
				<option value="<?php echo esc_attr( $stb_slug ); ?>" <?php selected( $stb_categorie_active, $stb_slug ); ?>>
					<?php echo esc_html( $stb_nom ); ?>
				</option>
			<?php endforeach; ?>
		</select>
	</div>

	<?php if ( $stb_couleurs ) : ?>
		<div class="stb-filtres__ligne">
			<label class="stb-filtres__libelle" for="stb-couleur"><?php esc_html_e( 'Couleur', 'stellbags' ); ?></label>
			<select class="stb-champ" id="stb-couleur" name="couleur">
				<option value=""><?php esc_html_e( 'Toutes les couleurs', 'stellbags' ); ?></option>
				<?php foreach ( $stb_couleurs as $stb_couleur ) : ?>
					<option value="<?php echo esc_attr( $stb_couleur->slug ); ?>" <?php selected( $stb_couleur_active, $stb_couleur->slug ); ?>>
						<?php echo esc_html( $stb_couleur->name ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
	<?php endif; ?>

	<div class="stb-filtres__ligne">
		<button class="stb-btn stb-btn--plein" type="submit"><?php esc_html_e( 'Afficher', 'stellbags' ); ?></button>
	</div>
</form>
