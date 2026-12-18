<?php
/**
 * Formulaire de devis. Champs : spécifications 5.4.
 * Libellé au-dessus du champ, erreur sous le champ et en texte, jamais
 * seulement en rouge (charte 5).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$stb_resultat = stellbags_resultat( 'devis' );
$stb_erreurs  = $stb_resultat['erreurs'] ?? array();
$stb_saisies  = ( 'erreur' === ( $stb_resultat['etat'] ?? '' ) ) ? stellbags_saisies() : array();
$stb_valeur   = fn( $cle, $defaut = '' ) => $stb_saisies[ $cle ] ?? $defaut;
$stb_erreur   = function ( $cle ) use ( $stb_erreurs ) {
	if ( empty( $stb_erreurs[ $cle ] ) ) {
		return;
	}
	printf( '<p class="stb-form__erreur" id="erreur-%s">%s</p>', esc_attr( $cle ), esc_html( $stb_erreurs[ $cle ] ) );
};
$stb_classe   = fn( $cle ) => empty( $stb_erreurs[ $cle ] ) ? 'stb-champ' : 'stb-champ stb-champ--erreur';
?>

<?php if ( 'ok' === ( $stb_resultat['etat'] ?? '' ) ) : ?>
	<div class="stb-message stb-message--ok" role="status">
		<p><?php echo esc_html( stellbags_texte( 'T3' ) ); ?></p>
	</div>
<?php endif; ?>

<?php if ( 'echec' === ( $stb_resultat['etat'] ?? '' ) ) : ?>
	<div class="stb-message stb-message--ko" role="alert">
		<p>
			<?php echo esc_html( stellbags_texte( 'T5' ) ); ?>
			<a href="<?php echo stellbags_lien_whatsapp(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>"><?php esc_html_e( 'Écrire sur WhatsApp', 'stellbags' ); ?></a>
		</p>
	</div>
<?php endif; ?>

<?php if ( 'ok' !== ( $stb_resultat['etat'] ?? '' ) ) : ?>
<form class="stb-form" method="post" action="#devis" enctype="multipart/form-data" novalidate>
	<?php stellbags_champs_caches( 'devis' ); ?>

	<p class="stb-form__aide"><?php esc_html_e( 'Les champs suivis d\'une étoile sont obligatoires.', 'stellbags' ); ?></p>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="devis-nom"><?php esc_html_e( 'Votre nom', 'stellbags' ); ?> <span class="stb-form__obligatoire" aria-hidden="true">*</span></label>
		<input class="<?php echo esc_attr( $stb_classe( 'nom' ) ); ?>" type="text" id="devis-nom" name="nom" maxlength="100" required autocomplete="name"
		       value="<?php echo esc_attr( $stb_valeur( 'nom' ) ); ?>">
		<?php $stb_erreur( 'nom' ); ?>
	</div>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="devis-tel"><?php esc_html_e( 'Téléphone WhatsApp', 'stellbags' ); ?> <span class="stb-form__obligatoire" aria-hidden="true">*</span></label>
		<input class="<?php echo esc_attr( $stb_classe( 'telephone' ) ); ?>" type="tel" id="devis-tel" name="telephone" required autocomplete="tel"
		       aria-describedby="aide-tel" value="<?php echo esc_attr( $stb_valeur( 'telephone' ) ); ?>">
		<p class="stb-form__aide" id="aide-tel"><?php esc_html_e( 'Entre 8 et 15 chiffres. Les numéros étrangers sont acceptés.', 'stellbags' ); ?></p>
		<?php $stb_erreur( 'telephone' ); ?>
	</div>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="devis-type"><?php esc_html_e( 'Type de création', 'stellbags' ); ?> <span class="stb-form__obligatoire" aria-hidden="true">*</span></label>
		<select class="<?php echo esc_attr( $stb_classe( 'type' ) ); ?>" id="devis-type" name="type" required>
			<option value=""><?php esc_html_e( 'Choisissez', 'stellbags' ); ?></option>
			<?php foreach ( stellbags_categories() as $stb_nom => $stb_slug ) : ?>
				<option value="<?php echo esc_attr( $stb_slug ); ?>" <?php selected( $stb_valeur( 'type' ), $stb_slug ); ?>><?php echo esc_html( $stb_nom ); ?></option>
			<?php endforeach; ?>
			<option value="autre" <?php selected( $stb_valeur( 'type' ), 'autre' ); ?>><?php esc_html_e( 'Autre', 'stellbags' ); ?></option>
		</select>
		<?php $stb_erreur( 'type' ); ?>
	</div>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="devis-couleurs"><?php esc_html_e( 'Couleurs souhaitées', 'stellbags' ); ?></label>
		<input class="stb-champ" type="text" id="devis-couleurs" name="couleurs" maxlength="200" value="<?php echo esc_attr( $stb_valeur( 'couleurs' ) ); ?>">
	</div>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="devis-quantite"><?php esc_html_e( 'Quantité', 'stellbags' ); ?> <span class="stb-form__obligatoire" aria-hidden="true">*</span></label>
		<input class="<?php echo esc_attr( $stb_classe( 'quantite' ) ); ?>" type="number" id="devis-quantite" name="quantite" min="1" step="1" required
		       value="<?php echo esc_attr( $stb_valeur( 'quantite', 1 ) ); ?>">
		<?php $stb_erreur( 'quantite' ); ?>
	</div>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="devis-date"><?php esc_html_e( "Date de l'événement", 'stellbags' ); ?></label>
		<input class="<?php echo esc_attr( $stb_classe( 'date' ) ); ?>" type="date" id="devis-date" name="date" value="<?php echo esc_attr( $stb_valeur( 'date' ) ); ?>">
		<?php $stb_erreur( 'date' ); ?>
	</div>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="devis-photo"><?php esc_html_e( "Photo d'inspiration", 'stellbags' ); ?></label>
		<input class="<?php echo esc_attr( $stb_classe( 'photo' ) ); ?>" type="file" id="devis-photo" name="photo"
		       accept="image/jpeg,image/png,image/webp" aria-describedby="aide-photo">
		<p class="stb-form__aide" id="aide-photo"><?php esc_html_e( 'Une image JPEG, PNG ou WebP, 8 Mo au maximum.', 'stellbags' ); ?></p>
		<?php $stb_erreur( 'photo' ); ?>
	</div>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="devis-message"><?php esc_html_e( 'Votre projet', 'stellbags' ); ?> <span class="stb-form__obligatoire" aria-hidden="true">*</span></label>
		<textarea class="<?php echo esc_attr( $stb_classe( 'message' ) ); ?>" id="devis-message" name="message" maxlength="2000" required><?php echo esc_textarea( $stb_valeur( 'message' ) ); ?></textarea>
		<?php $stb_erreur( 'message' ); ?>
	</div>

	<button class="stb-btn stb-btn--plein" type="submit"><?php esc_html_e( 'Envoyer ma demande', 'stellbags' ); ?></button>

	<p class="stb-mention-donnees">
		<?php echo esc_html( stellbags_texte( 'T8' ) ); ?>
		<a href="<?php echo esc_url( stellbags_lien_page( 'donnees-personnelles' ) ); ?>"><?php esc_html_e( 'En savoir plus', 'stellbags' ); ?></a>.
	</p>
</form>
<?php endif; ?>
