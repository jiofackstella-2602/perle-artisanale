<?php
/**
 * Formulaire d'inscription à la formation.
 * Champs provisoires, à valider par la cliente (Q8).
 * La confirmation ne promet pas de place réservée et n'encaisse rien (US-51).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$stb_resultat = stellbags_resultat( 'inscription' );
$stb_erreurs  = $stb_resultat['erreurs'] ?? array();
$stb_saisies  = ( 'erreur' === ( $stb_resultat['etat'] ?? '' ) ) ? stellbags_saisies() : array();
$stb_valeur   = fn( $cle, $defaut = '' ) => $stb_saisies[ $cle ] ?? $defaut;
$stb_erreur   = function ( $cle ) use ( $stb_erreurs ) {
	if ( empty( $stb_erreurs[ $cle ] ) ) {
		return;
	}
	printf( '<p class="stb-form__erreur">%s</p>', esc_html( $stb_erreurs[ $cle ] ) );
};
$stb_classe   = fn( $cle ) => empty( $stb_erreurs[ $cle ] ) ? 'stb-champ' : 'stb-champ stb-champ--erreur';

$stb_niveaux  = get_posts( array( 'post_type' => 'formation', 'posts_per_page' => -1, 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
$stb_sessions = stellbags_sessions_a_venir();
?>

<?php if ( 'ok' === ( $stb_resultat['etat'] ?? '' ) ) : ?>
	<div class="stb-message stb-message--ok" role="status">
		<p><?php echo esc_html( stellbags_texte( 'T4' ) ); ?></p>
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
<form class="stb-form" method="post" action="#inscription" novalidate>
	<?php stellbags_champs_caches( 'inscription' ); ?>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="insc-nom"><?php esc_html_e( 'Votre nom', 'stellbags' ); ?> <span class="stb-form__obligatoire" aria-hidden="true">*</span></label>
		<input class="<?php echo esc_attr( $stb_classe( 'nom' ) ); ?>" type="text" id="insc-nom" name="nom" maxlength="100" required autocomplete="name"
		       value="<?php echo esc_attr( $stb_valeur( 'nom' ) ); ?>">
		<?php $stb_erreur( 'nom' ); ?>
	</div>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="insc-tel"><?php esc_html_e( 'Téléphone WhatsApp', 'stellbags' ); ?> <span class="stb-form__obligatoire" aria-hidden="true">*</span></label>
		<input class="<?php echo esc_attr( $stb_classe( 'telephone' ) ); ?>" type="tel" id="insc-tel" name="telephone" required autocomplete="tel"
		       value="<?php echo esc_attr( $stb_valeur( 'telephone' ) ); ?>">
		<?php $stb_erreur( 'telephone' ); ?>
	</div>

	<?php
	/*
	 * L'atelier ne propose pour l'instant qu'une seule formation (19/12/2026) :
	 * demander un niveau n'aurait pas de sens. Le choix n'apparaît qu'à partir de
	 * deux niveaux publiés. Avec un seul, il part en champ caché ; avec aucun,
	 * le formulaire se passe de ce champ.
	 */
	?>
	<?php if ( count( $stb_niveaux ) > 1 ) : ?>
		<div class="stb-form__groupe">
			<label class="stb-form__libelle" for="insc-niveau"><?php esc_html_e( 'Niveau souhaité', 'stellbags' ); ?> <span class="stb-form__obligatoire" aria-hidden="true">*</span></label>
			<select class="<?php echo esc_attr( $stb_classe( 'niveau' ) ); ?>" id="insc-niveau" name="niveau" required>
				<option value=""><?php esc_html_e( 'Choisissez', 'stellbags' ); ?></option>
				<?php foreach ( $stb_niveaux as $stb_niveau ) : ?>
					<option value="<?php echo esc_attr( $stb_niveau->ID ); ?>" <?php selected( (int) $stb_valeur( 'niveau' ), $stb_niveau->ID ); ?>>
						<?php echo esc_html( get_the_title( $stb_niveau ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?php $stb_erreur( 'niveau' ); ?>
		</div>
	<?php elseif ( 1 === count( $stb_niveaux ) ) : ?>
		<input type="hidden" name="niveau" value="<?php echo esc_attr( $stb_niveaux[0]->ID ); ?>">
	<?php endif; ?>

	<?php /* Pas de dates annoncées, donc pas de session à choisir : le champ n'apparaît que si des sessions sont publiées. */ ?>
	<?php if ( $stb_sessions ) : ?>
		<div class="stb-form__groupe">
			<label class="stb-form__libelle" for="insc-session"><?php esc_html_e( 'Session souhaitée', 'stellbags' ); ?></label>
			<select class="stb-champ" id="insc-session" name="session">
				<option value="0"><?php esc_html_e( 'Pas encore décidé', 'stellbags' ); ?></option>
				<?php foreach ( $stb_sessions as $stb_session ) : ?>
					<option value="<?php echo esc_attr( $stb_session->ID ); ?>" <?php selected( (int) $stb_valeur( 'session' ), $stb_session->ID ); ?>>
						<?php echo esc_html( get_the_title( $stb_session ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
	<?php endif; ?>

	<div class="stb-form__groupe">
		<label class="stb-form__libelle" for="insc-message"><?php esc_html_e( 'Message', 'stellbags' ); ?></label>
		<textarea class="<?php echo esc_attr( $stb_classe( 'message' ) ); ?>" id="insc-message" name="message" maxlength="2000"><?php echo esc_textarea( $stb_valeur( 'message' ) ); ?></textarea>
		<?php $stb_erreur( 'message' ); ?>
	</div>

	<button class="stb-btn stb-btn--plein" type="submit"><?php esc_html_e( "Envoyer ma demande d'inscription", 'stellbags' ); ?></button>

	<p class="stb-mention-donnees">
		<?php echo esc_html( stellbags_texte( 'T8' ) ); ?>
		<a href="<?php echo esc_url( stellbags_lien_page( 'donnees-personnelles' ) ); ?>"><?php esc_html_e( 'En savoir plus', 'stellbags' ); ?></a>.
	</p>
</form>
<?php endif; ?>
