<?php
/**
 * Envoi des e-mails.
 * Sur un hébergement mutualisé, un message envoyé par le serveur part souvent
 * en indésirable. Le réglage SMTP ci-dessous évite une extension de plus.
 * Les identifiants restent HORS du dépôt : ils se déclarent dans wp-config.php
 * (règle 7 de CLAUDE.md). Sans ces constantes, WordPress envoie comme d'habitude.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * À déclarer dans wp-config.php, jamais ici :
 *   define( 'STELLBAGS_SMTP_HOTE', 'smtp.exemple.net' );
 *   define( 'STELLBAGS_SMTP_PORT', 587 );
 *   define( 'STELLBAGS_SMTP_UTILISATEUR', 'contact@exemple.net' );
 *   define( 'STELLBAGS_SMTP_MOTDEPASSE', '…' );
 *   define( 'STELLBAGS_SMTP_CHIFFREMENT', 'tls' );
 *   define( 'STELLBAGS_SMTP_DELAI', 15 ); // facultatif, en secondes
 *
 * STELLBAGS_SMTP_DELAI (R-4) : temps d'attente maximal de chaque échange avec
 * le serveur SMTP (connexion, puis chaque réponse attendue). Sans cette
 * constante, 15 secondes. Il doit rester nettement inférieur au délai
 * d'exécution accordé par l'hébergeur à une requête : sinon PHP peut être
 * arrêté pendant l'envoi, avant que le jeton du formulaire soit remis en état
 * et que la photo du devis soit supprimée. Valeur réelle À COMPLÉTER quand ce
 * délai de l'hébergeur sera connu (Q-A2).
 * Ce délai ne s'applique qu'à l'envoi par SMTP : sans STELLBAGS_SMTP_HOTE,
 * WordPress passe par la fonction mail() de PHP, que ce réglage ne borne pas.
 */
function stellbags_smtp( $phpmailer ) {
	if ( ! defined( 'STELLBAGS_SMTP_HOTE' ) || ! defined( 'STELLBAGS_SMTP_UTILISATEUR' ) || ! defined( 'STELLBAGS_SMTP_MOTDEPASSE' ) ) {
		return;
	}
	$phpmailer->isSMTP();
	$phpmailer->Host       = STELLBAGS_SMTP_HOTE;
	$phpmailer->Port       = defined( 'STELLBAGS_SMTP_PORT' ) ? (int) STELLBAGS_SMTP_PORT : 587;
	$phpmailer->SMTPAuth   = true;
	$phpmailer->Username   = STELLBAGS_SMTP_UTILISATEUR;
	$phpmailer->Password   = STELLBAGS_SMTP_MOTDEPASSE;
	$phpmailer->SMTPSecure = defined( 'STELLBAGS_SMTP_CHIFFREMENT' ) ? STELLBAGS_SMTP_CHIFFREMENT : 'tls';
	$phpmailer->From       = STELLBAGS_SMTP_UTILISATEUR;
	$phpmailer->FromName   = 'STELLBAGS';
	$phpmailer->CharSet    = 'UTF-8';

	/*
	 * Délai d'attente SMTP (R-4). Propriété publique Timeout de PHPMailer, en
	 * secondes ; sa valeur par défaut (300 s) est À VÉRIFIER dans
	 * wp-includes/PHPMailer/PHPMailer.php. Au moins 1 seconde : une valeur
	 * nulle ou négative dans wp-config.php ferait échouer toute connexion.
	 */
	$phpmailer->Timeout = defined( 'STELLBAGS_SMTP_DELAI' ) ? max( 1, (int) STELLBAGS_SMTP_DELAI ) : 15;
}
add_action( 'phpmailer_init', 'stellbags_smtp' );

/**
 * Envoie une demande à l'atelier.
 * L'objet distingue un devis d'une inscription et contient le nom (RG-21).
 *
 * @param string $genre       'devis' ou 'inscription'.
 * @param string $nom         Nom de la personne.
 * @param array  $lignes      Libellé => valeur.
 * @param string $piece_jointe Chemin d'un fichier à joindre, ou chaîne vide.
 * @return bool Vrai si l'e-mail est parti.
 */
function stellbags_envoyer_demande( $genre, $nom, $lignes, $piece_jointe = '' ) {
	$objets = array(
		'devis'       => __( 'Demande de devis', 'stellbags' ),
		'inscription' => __( 'Demande d\'inscription à la formation', 'stellbags' ),
	);
	$objet = sprintf( '[STELLBAGS] %s — %s', $objets[ $genre ] ?? $genre, $nom );

	$corps = '';
	foreach ( $lignes as $libelle => $valeur ) {
		if ( '' === (string) $valeur ) {
			continue;
		}
		$corps .= $libelle . " : " . $valeur . "\n";
	}
	$corps .= "\n" . sprintf(
		/* translators: %s : adresse du site. */
		__( 'Demande envoyée depuis %s', 'stellbags' ),
		home_url( '/' )
	) . "\n";

	$entetes = array( 'Content-Type: text/plain; charset=UTF-8' );

	$pieces = array();
	if ( $piece_jointe && file_exists( $piece_jointe ) ) {
		$pieces[] = $piece_jointe;
	}

	return wp_mail( stellbags_email_reception(), $objet, $corps, $entetes, $pieces );
}
