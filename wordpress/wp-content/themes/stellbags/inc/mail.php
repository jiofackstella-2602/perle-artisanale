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
 * Durées avant le retour de wp_mail (le ménage du jeton et de la photo se
 * fait juste après), avec 15 s, port 587, « tls », un seul hôte ; détail dans
 * docs/architecture.md, section 10.1 :
 *   - serveur injoignable ou qui ignore les paquets : environ 15 s ;
 *   - connexion acceptée, aucun accueil : environ 15 s ;
 *   - accueil reçu, puis silence : environ 60 s (4 × le délai : EHLO, HELO,
 *     STARTTLS, QUIT) ; environ 45 s (3 × le délai) avec « ssl », port 465.
 *     C'est ce cas qui fixe la règle de réglage ci-dessous ;
 *   - serveur muet après le contenu du message : environ 30 s, puis jusqu'à
 *     15 s de plus pour la fermeture (QUIT) en fin de script, après le ménage ;
 *   - serveur lent à chaque étape, juste sous la limite (théorique) : 15 s
 *     de connexion + 9 ou 10 réponses × 15 s (AUTH en 2 ou 3 échanges)
 *     + 30 s pour la fin du message + 15 s de fermeture, soit environ 195 à
 *     210 s, hors DNS et TLS. Ce n'est pas un plafond (voir ci-dessous).
 *     PHPMailer n'a pas de plafond global : ce cumul ne peut pas être réduit
 *     d'ici sans réduire le délai lui-même.
 * Au-delà de ces chiffres : une réponse EHLO sur plusieurs lignes peut durer
 * environ 2 × le délai ; une ligne de réponse commencée puis interrompue une
 * fois ajoute jusqu'à un délai de plus (lecture bornée par Timeout après
 * l'attente bornée par Timelimit) ; une ligne envoyée au compte-gouttes
 * (octet par octet) n'est pas bornée (À VÉRIFIER ; serveur défaillant ou
 * hostile seulement).
 *
 * Règle de réglage (docs/architecture.md, 10.1 et 10.2) : 4 × le délai doit
 * rester nettement sous le délai de l'hébergeur, c'est-à-dire celui du
 * serveur web ou de PHP-FPM (request_terminate_timeout ou équivalent), et non
 * max_execution_time : sous Linux, PHP ne compte pas l'attente réseau dans
 * max_execution_time, et si le délai dépasse cette limite, PHPMailer la
 * relève lui-même pendant la connexion (hors Windows). Exemple : un
 * hébergeur qui coupe à 60 s ne laisse aucune marge avec 15 s ; il faudrait
 * 10 s au plus. Si le processus PHP est tué pendant l'envoi, aucune fonction
 * d'arrêt ne s'exécute : le jeton du formulaire n'est pas remis en état et
 * la photo du devis reste dans stb-temp/. Si l'hébergeur coupe seulement la
 * connexion de la visiteuse (504) sans tuer PHP, le ménage normal a lieu à
 * la fin de l'envoi. Lequel des deux s'applique : À VÉRIFIER (Q-A2). Valeur
 * réelle À COMPLÉTER quand le délai de l'hébergeur sera connu (Q-A2) ; valeur
 * par défaut, 15 ou 10 s : question ouverte (Q-A14).
 * Un serveur qui retarde volontairement son accueil de plus que ce délai
 * (« greet delay », rare sur le port 587 authentifié) ferait échouer tous les
 * envois : à contrôler au premier test réel.
 *
 * Contrepartie (B-31) : un serveur lent mais fonctionnel échoue désormais là
 * où il passait avec 300 s. Une réponse plus lente que le délai, ou que
 * 2 × le délai pour la fin du message (par exemple analyse d'une photo de
 * 8 Mo jointe), donne un échec (T5). Si le serveur a déjà pris le message,
 * l'e-mail part quand même : T5 est affiché à tort, le jeton est libéré, et
 * un nouvel essai de la visiteuse envoie un doublon. Jamais de perte.
 * Le choix du délai est donc un arbitrage : la règle de réglage ci-dessus
 * (B-29) le tire vers le bas, B-31 vers le haut. Mesure par T-22 ; valeur par
 * défaut : question ouverte (Q-A14). Détail dans docs/architecture.md, 10.1.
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
	 * connexion ; 0 ferait en plus échouer chaque réponse (attente nulle,
	 * réponse lue vide), donc tout envoi.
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
