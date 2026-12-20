<?php
/**
 * Filtre par catégorie.
 * Formulaire en méthode GET : une vue filtrée a sa propre adresse, et tout
 * fonctionne JavaScript désactivé (US-21).
 * Le champ porte le nom de la variable de sa taxonomie, si bien que WordPress
 * applique le critère tout seul.
 * Le filtre par couleur a été retiré le 20/12/2026 à la demande de Dakris, avec
 * la taxonomie « couleur » elle-même : ne pas le réintroduire sans le lui demander.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$stb_terme_categorie  = stellbags_terme_courant( 'categorie-produit' );
$stb_categorie_active = $stb_terme_categorie ? $stb_terme_categorie->slug : '';
?>
<form class="stb-filtres" method="get" action="<?php echo esc_url( stellbags_lien_catalogue() ); ?>">
	<p class="stb-filtres__libelle"><?php esc_html_e( 'Filtrer les créations', 'stellbags' ); ?></p>

	<?php if ( $stb_categorie_active && $stb_terme_categorie ) : ?>
		<ul class="stb-puces">
			<li class="stb-puce">
				<?php printf( esc_html__( 'Catégorie : %s', 'stellbags' ), esc_html( $stb_terme_categorie->name ) ); ?>
				<a class="stb-puce__retirer"
				   href="<?php echo esc_url( stellbags_lien_catalogue() ); ?>"
				   aria-label="<?php esc_attr_e( 'Retirer le filtre catégorie', 'stellbags' ); ?>">✕</a>
			</li>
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

	<div class="stb-filtres__ligne">
		<button class="stb-btn stb-btn--plein" type="submit"><?php esc_html_e( 'Afficher', 'stellbags' ); ?></button>
	</div>
</form>
