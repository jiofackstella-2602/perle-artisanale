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
 * STELLBAGS_SMTP_DELAI (R-4, R-5) : délai SMTP en secondes. Sans cette
 * constante, 15 secondes ; au moins 1 seconde. Il est appliqué à deux
 * réglages de PHPMailer :
 *   - PHPMailer::$Timeout : ouverture de la connexion, et lecture d'une ligne
 *     de réponse déjà commencée ;
 *   - SMTP::$Timelimit : attente de chaque réponse du serveur (accueil, EHLO,
 *     STARTTLS, AUTH, MAIL, RCPT, DATA, QUIT). PHPMailer double lui-même
 *     cette valeur, le temps d'une seule commande, pour la réponse finale
 *     après le contenu du message (« DATA END ») : 30 s avec 15 s.
 * Ce que ce délai ne borne pas : la résolution DNS de l'hôte (résolveur du
 * serveur), la négociation TLS après STARTTLS (À VÉRIFIER : PHPMailer ne la
 * règle pas lui-même) et l'écriture du message sur le réseau.
 *
 * Pire cas, avec 15 s (devis avec photo, port 587, STARTTLS, un seul hôte) :
 *   - serveur injoignable ou qui ignore les paquets : environ 15 s ;
 *   - serveur qui accepte la connexion puis se tait : environ 15 s ;
 *   - serveur muet après le contenu du message : environ 30 s, puis jusqu'à
 *     15 s de plus pour la fermeture (QUIT) en fin de requête ;
 *   - serveur lent à chaque étape, juste sous la limite (théorique) : 15 s
 *     de connexion + 9 à 11 réponses × 15 s + 30 s pour la fin du message
 *     + 15 s de fermeture, soit environ 195 à 225 s, hors DNS et TLS.
 *     PHPMailer n'a pas de plafond global : ce cumul ne peut pas être réduit
 *     d'ici sans réduire le délai lui-même.
 * Une ligne de réponse commencée puis interrompue peut ajouter jusqu'à un
 * délai de plus à une étape (lecture bornée par Timeout après l'attente
 * bornée par Timelimit).
 *
 * Contrainte de réglage : sous Linux, PHP ne compte pas l'attente réseau dans
 * max_execution_time ; si le délai dépasse cette limite, PHPMailer la relève
 * lui-même pendant la connexion. La vraie limite est le délai du serveur web
 * ou de PHP-FPM (request_terminate_timeout ou équivalent) : s'il interrompt
 * la requête pendant l'envoi, aucune fonction d'arrêt ne s'exécute, le jeton
 * du formulaire n'est pas remis en état et la photo du devis reste dans
 * stb-temp/. Le pire cas réaliste ci-dessus (environ 45 s) doit donc rester
 * sous ce délai de l'hébergeur. Valeur réelle À COMPLÉTER quand ce délai sera
 * connu (Q-A2).
 * Un serveur qui retarde volontairement son accueil de plus que ce délai
 * (« greet delay », rare sur le port 587 authentifié) ferait échouer tous les
 * envois : à contrôler au premier test réel.
 *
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
	 * Délai SMTP (R-4, R-5), calculé une seule fois. Au moins 1 seconde : une
	 * valeur nulle ou négative dans wp-config.php ferait échouer toute
	 * connexion (et 0 lèverait la limite de l'attente des réponses).
	 *
	 * Timeout (PHPMailer, public, 300 s par défaut) : connexion et lecture
	 * d'une ligne commencée. Recopié dans l'instance SMTP par smtpConnect().
	 *
	 * Timelimit (SMTP, public, 300 s par défaut) : attente de chaque réponse,
	 * doublée par PHPMailer pour la fin du message puis remise à notre valeur.
	 * getSMTPInstance() (public) rend l'instance SMTP que smtpConnect()
	 * utilisera ensuite pour l'envoi (elle la crée si besoin, et smtpConnect()
	 * ne la remplace pas) ; PHPMailer ne réécrit jamais Timelimit en dehors de
	 * ce doublement temporaire. Vérifié dans PHPMailer 6.8.1, 6.9.2 et 7.4.1 ;
	 * version installée chez l'hébergeur À VÉRIFIER (Q-A2).
	 * Le crochet phpmailer_init est appelé avant chaque envoi : le réglage est
	 * donc réappliqué à chaque e-mail.
	 */
	$delai = defined( 'STELLBAGS_SMTP_DELAI' ) ? max( 1, (int) STELLBAGS_SMTP_DELAI ) : 15;

	$phpmailer->Timeout                      = $delai;
	$phpmailer->getSMTPInstance()->Timelimit = $delai;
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
