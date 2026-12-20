<?php
/**
 * Page « Réglages → STELLBAGS ».
 * Chaque information se modifie à un seul endroit et change partout : US-104.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function stellbags_reglages() {
	return array(
		'stb_whatsapp'  => array( 'libelle' => __( 'Numéro WhatsApp', 'stellbags' ),  'defaut' => '237681701156', 'type' => 'text', 'aide' => __( 'Au format international, sans espace ni +. Exemple : 237681701156.', 'stellbags' ) ),
		'stb_telephone' => array( 'libelle' => __( "Numéro d'appel", 'stellbags' ),   'defaut' => '',             'type' => 'text' ),
		'stb_email'     => array( 'libelle' => __( 'E-mail de réception', 'stellbags' ), 'defaut' => '',         'type' => 'email', 'aide' => __( 'Les demandes de devis et les inscriptions arrivent à cette adresse.', 'stellbags' ) ),
		'stb_facebook'  => array( 'libelle' => __( 'Facebook', 'stellbags' ),         'defaut' => '',             'type' => 'url', 'aide' => __( 'Laissez vide pour ne pas afficher le lien.', 'stellbags' ) ),
		'stb_instagram' => array( 'libelle' => __( 'Instagram', 'stellbags' ),        'defaut' => '',             'type' => 'url' ),
		'stb_tiktok'    => array( 'libelle' => __( 'TikTok', 'stellbags' ),           'defaut' => '',             'type' => 'url' ),
		'stb_horaires'  => array( 'libelle' => __( 'Horaires', 'stellbags' ),         'defaut' => '',             'type' => 'zone' ),
		'stb_quartier'  => array( 'libelle' => __( 'Ville et quartier', 'stellbags' ),'defaut' => 'Yaoundé',      'type' => 'text' ),
		'stb_carte_url' => array( 'libelle' => __( 'Lien Google Maps', 'stellbags' ), 'defaut' => '',             'type' => 'url' ),
		'stb_accroche'  => array( 'libelle' => __( "Phrase d'accroche", 'stellbags' ),'defaut' => "L'art du perlage, au service de votre style !", 'type' => 'text' ),
		'stb_devise'    => array(
			'libelle' => __( 'Devise', 'stellbags' ),
			'defaut'  => 'Créativité – Élégance – Savoir-faire',
			'type'    => 'text',
			'aide'    => __( "S'écrit en cercle autour du logo, sur la page d'accueil. Restez sous une quarantaine de caractères : au-delà, le texte ferait le tour complet et se chevaucherait.", 'stellbags' ),
		),
		'stb_bienvenue' => array(
			'libelle' => __( "Message d'accueil", 'stellbags' ),
			'defaut'  => "Chez STELLBAGS, chaque pièce naît d'un geste patient. Les perles sont choisies une à une, puis assemblées à la main, dans notre atelier de Yaoundé.\n\nAucune création ne ressemble à une autre, et la vôtre peut être pensée pour vous seule. Parcourez la collection, puis écrivez-nous.",
			'type'    => 'zone',
			'aide'    => __( "S'affiche en haut de la page d'accueil, à côté de la photo. Laissez vide pour ne rien afficher. Une ligne vide sépare deux paragraphes.", 'stellbags' ),
		),
	);
}

/** Lit un réglage, avec sa valeur par défaut. */
function stellbags_reglage( $cle ) {
	$definis = stellbags_reglages();
	if ( ! isset( $definis[ $cle ] ) ) {
		return '';
	}
	return (string) get_option( $cle, $definis[ $cle ]['defaut'] );
}

function stellbags_enregistrer_reglages() {
	foreach ( stellbags_reglages() as $cle => $reglage ) {
		$nettoyage = 'sanitize_text_field';
		if ( 'url' === $reglage['type'] ) {
			$nettoyage = 'esc_url_raw';
		} elseif ( 'email' === $reglage['type'] ) {
			$nettoyage = 'sanitize_email';
		} elseif ( 'zone' === $reglage['type'] ) {
			$nettoyage = 'sanitize_textarea_field';
		}
		register_setting(
			'stellbags_reglages',
			$cle,
			array(
				'type'              => 'string',
				'default'           => $reglage['defaut'],
				'sanitize_callback' => $nettoyage,
			)
		);
	}
}
add_action( 'admin_init', 'stellbags_enregistrer_reglages' );

function stellbags_menu_reglages() {
	add_options_page(
		__( 'Réglages STELLBAGS', 'stellbags' ),
		__( 'STELLBAGS', 'stellbags' ),
		'manage_stellbags',
		'stellbags',
		'stellbags_page_reglages'
	);
}
add_action( 'admin_menu', 'stellbags_menu_reglages' );

function stellbags_page_reglages() {
	if ( ! current_user_can( 'manage_stellbags' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Réglages STELLBAGS', 'stellbags' ); ?></h1>
		<p><?php esc_html_e( 'Ces informations apparaissent sur tout le site. Les modifier ici les change partout.', 'stellbags' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'stellbags_reglages' ); ?>
			<table class="form-table" role="presentation">
				<tbody>
				<?php foreach ( stellbags_reglages() as $cle => $reglage ) : ?>
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( $cle ); ?>"><?php echo esc_html( $reglage['libelle'] ); ?></label></th>
						<td>
							<?php if ( 'zone' === $reglage['type'] ) : ?>
								<textarea id="<?php echo esc_attr( $cle ); ?>" name="<?php echo esc_attr( $cle ); ?>" rows="3" class="large-text"><?php echo esc_textarea( stellbags_reglage( $cle ) ); ?></textarea>
							<?php else : ?>
								<input type="<?php echo esc_attr( 'url' === $reglage['type'] ? 'url' : ( 'email' === $reglage['type'] ? 'email' : 'text' ) ); ?>"
								       id="<?php echo esc_attr( $cle ); ?>" name="<?php echo esc_attr( $cle ); ?>"
								       value="<?php echo esc_attr( stellbags_reglage( $cle ) ); ?>" class="regular-text">
							<?php endif; ?>
							<?php if ( ! empty( $reglage['aide'] ) ) : ?>
								<p class="description"><?php echo esc_html( $reglage['aide'] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button( __( 'Enregistrer', 'stellbags' ) ); ?>
		</form>
	</div>
	<?php
}

/** L'adresse de réception des formulaires, avec repli sur l'e-mail du site. */
function stellbags_email_reception() {
	$email = stellbags_reglage( 'stb_email' );
	return is_email( $email ) ? $email : get_option( 'admin_email' );
}
