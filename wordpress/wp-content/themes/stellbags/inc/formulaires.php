<?php
/**
 * Les deux formulaires : devis et inscription à la formation.
 * Envoi par e-mail uniquement, aucune donnée conservée sur le site (Q9).
 * Protection anti-robot sans effort pour la visiteuse (RG-24) : champ caché
 * et délai minimal, ni énigme ni case à cocher.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Durée minimale, en secondes, entre l'affichage et l'envoi. */
const STELLBAGS_DELAI_MINIMAL = 3;

/** Taille maximale de la photo d'inspiration : 8 Mo (spécifications 5.4). */
const STELLBAGS_TAILLE_MAX = 8388608;

/** Résultat du dernier envoi, pour que le gabarit sache quoi afficher. */
function stellbags_resultat( $genre = null, $valeur = null ) {
	static $resultats = array();
	if ( null !== $valeur ) {
		$resultats[ $genre ] = $valeur;
	}
	if ( null === $genre ) {
		return $resultats;
	}
	return $resultats[ $genre ] ?? null;
}

/** Les valeurs saisies, pour les réafficher après une erreur. */
function stellbags_saisies( $valeurs = null ) {
	static $saisies = array();
	if ( null !== $valeurs ) {
		$saisies = $valeurs;
	}
	return $saisies;
}

/**
 * Signature de l'instant d'affichage, pour qu'il ne puisse pas être falsifié
 * (un robot ne peut pas se fabriquer un instant ancien pour passer le délai).
 * wp_hash() s'appuie sur les clés secrètes de wp-config.php : rien dans le dépôt.
 */
function stellbags_signer_instant( $genre, $instant ) {
	return wp_hash( 'stellbags_instant|' . $genre . '|' . (int) $instant );
}

/** Les champs cachés communs aux deux formulaires. */
function stellbags_champs_caches( $genre ) {
	/*
	 * Instant d'affichage. Si le formulaire est réaffiché après un envoi humain
	 * déjà contrôlé (erreur de saisie, échec d'envoi), on réémet l'instant
	 * d'origine et non un nouveau : sinon une visiteuse qui corrige un champ et
	 * renvoie en moins de STELLBAGS_DELAI_MINIMAL secondes serait prise pour un
	 * robot et verrait une confirmation sans qu'aucun e-mail parte (B-1).
	 */
	$resultat = stellbags_resultat( $genre );
	$instant  = ( is_array( $resultat ) && ! empty( $resultat['instant'] ) ) ? (int) $resultat['instant'] : time();

	wp_nonce_field( 'stellbags_' . $genre, 'stellbags_' . $genre . '_nonce' );
	printf( '<input type="hidden" name="stellbags_genre" value="%s">', esc_attr( $genre ) );
	printf( '<input type="hidden" name="stellbags_instant" value="%d">', (int) $instant );
	printf( '<input type="hidden" name="stellbags_signature" value="%s">', esc_attr( stellbags_signer_instant( $genre, $instant ) ) );
	// Jeton à usage unique (US-42) : un deuxième envoi du même jeton avec la même
	// saisie est contrôlé mais n'envoie pas de second e-mail.
	printf( '<input type="hidden" name="stellbags_jeton" value="%s">', esc_attr( wp_generate_password( 20, false ) ) );
	echo '<p class="stb-pot-de-miel" aria-hidden="true"><label for="stb-site-' . esc_attr( $genre ) . '">' .
		esc_html__( 'Ne pas remplir', 'stellbags' ) . '</label>' .
		'<input type="text" id="stb-site-' . esc_attr( $genre ) . '" name="stellbags_site" tabindex="-1" autocomplete="off"></p>';
}

/**
 * Empreinte de la saisie, mémorisée avec le jeton à usage unique (R-1).
 *
 * Un jeton n'est « déjà vu » que si la saisie est identique à celle qui l'a
 * consommé : un double appui ou un F5 renvoie exactement les mêmes champs et
 * n'envoie pas de second e-mail. Une visiteuse qui revient en arrière après
 * une confirmation, corrige son numéro et renvoie le formulaire d'origine
 * (même jeton) envoie une saisie différente : c'est une nouvelle demande, qui
 * part réellement (S14), au lieu d'une confirmation sans e-mail.
 *
 * Seuls les champs visibles du formulaire entrent dans l'empreinte, nettoyés
 * comme dans stellbags_traiter_devis() et stellbags_traiter_inscription().
 * Les champs techniques (nonce, instant, signature, jeton) n'y entrent pas.
 * L'empreinte n'est jamais affichée ni envoyée : seul son condensé md5 est
 * conservé, une heure au plus, dans le transient du jeton.
 *
 * Appelée uniquement par stellbags_traiter_formulaires(), après vérification
 * du nonce.
 *
 * @param string $genre 'devis' ou 'inscription'.
 * @return string Condensé de 32 caractères hexadécimaux.
 */
function stellbags_empreinte_saisie( $genre ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- nonce vérifié par l'appelant.
	$champs = array( 'genre' => $genre );

	if ( 'devis' === $genre ) {
		$textes  = array( 'nom', 'telephone', 'type', 'couleurs', 'date' );
		$entiers = array( 'quantite' );
	} else {
		$textes  = array( 'nom', 'telephone' );
		$entiers = array( 'niveau', 'session' );
	}

	foreach ( $textes as $nom_champ ) {
		$champs[ $nom_champ ] = isset( $_POST[ $nom_champ ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nom_champ ] ) ) : '';
	}
	foreach ( $entiers as $nom_champ ) {
		$champs[ $nom_champ ] = isset( $_POST[ $nom_champ ] ) ? absint( $_POST[ $nom_champ ] ) : 0;
	}
	$champs['message'] = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

	// Photo du devis : nom et taille suffisent à distinguer un autre fichier.
	// $_FILES n'est pas « slashé » par WordPress : pas de wp_unslash ici.
	if ( 'devis' === $genre && isset( $_FILES['photo']['name'] ) && is_string( $_FILES['photo']['name'] ) && '' !== $_FILES['photo']['name'] ) {
		$taille          = isset( $_FILES['photo']['size'] ) ? absint( $_FILES['photo']['size'] ) : 0;
		$champs['photo'] = sanitize_file_name( $_FILES['photo']['name'] ) . '|' . $taille;
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	return md5( serialize( $champs ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- condensé seulement, jamais désérialisé.
}

/**
 * Remet le jeton dans l'état où la requête l'a trouvé (R-1).
 * - jeton neuf ($precedente faux) : il est supprimé ;
 * - jeton qui portait une autre saisie : l'empreinte précédente est remise.
 * Utilisée par stellbags_traiter_formulaires() et par le filet d'arrêt (R-4).
 *
 * @param string       $cle        Nom du transient du jeton.
 * @param string|false $precedente Empreinte trouvée avant l'enregistrement, ou faux.
 */
function stellbags_remettre_jeton( $cle, $precedente ) {
	if ( false === $precedente ) {
		delete_transient( $cle );
	} else {
		set_transient( $cle, $precedente, HOUR_IN_SECONDS );
	}
}

/**
 * Filet de sécurité de l'envoi (R-4).
 *
 * Si PHP s'arrête sur une erreur fatale pendant le traitement d'un formulaire
 * (délai d'exécution dépassé pendant l'envoi, mémoire épuisée par la pièce
 * jointe…), le code qui suit l'envoi ne s'exécute pas. La fonction d'arrêt
 * stellbags_filet_envoi_arret() fait alors ce qu'il aurait fait : remise en
 * état du jeton et suppression de la photo de stb-temp/ (Q9, RG-23).
 *
 * Le filet est armé dès que la requête a enregistré le jeton ou déposé une
 * photo, et désarmé IMMÉDIATEMENT après le retour de wp_mail, quel que soit le
 * résultat : un e-mail parti ne peut donc jamais voir son jeton libéré par le
 * filet. Il est remis à zéro à la fin de stellbags_traiter_formulaires().
 *
 * Limite : une requête tuée par le serveur (et non arrêtée par PHP) n'exécute
 * aucune fonction d'arrêt. Seul le délai SMTP (stellbags_smtp) protège ce cas.
 *
 * @param array|null $modif Clés à changer : 'arme' (bool), 'cle' (string),
 *                          'precedente' (string|false), 'fichier' (string).
 * @return array État courant du filet.
 */
function stellbags_filet_envoi( $modif = null ) {
	static $filet      = array(
		'arme'       => false,
		'cle'        => '',
		'precedente' => false,
		'fichier'    => '',
	);
	static $enregistre = false;

	if ( is_array( $modif ) ) {
		$filet = array_merge( $filet, array_intersect_key( $modif, $filet ) );
		// Fonction d'arrêt enregistrée une seule fois par requête, au premier armement.
		if ( $filet['arme'] && ! $enregistre ) {
			register_shutdown_function( 'stellbags_filet_envoi_arret' );
			$enregistre = true;
		}
	}
	return $filet;
}

/**
 * Fonction d'arrêt du filet (R-4). N'agit que si le filet est encore armé,
 * c'est-à-dire si le traitement n'est pas allé jusqu'au retour de wp_mail ou
 * jusqu'à la fin de stellbags_traiter_formulaires(). N'affiche jamais rien.
 */
function stellbags_filet_envoi_arret() {
	$filet = stellbags_filet_envoi();
	if ( ! $filet['arme'] ) {
		return;
	}
	// Une seule exécution, même si cette fonction était rappelée.
	stellbags_filet_envoi( array( 'arme' => false ) );

	try {
		if ( '' !== $filet['fichier'] && file_exists( $filet['fichier'] ) ) {
			wp_delete_file( $filet['fichier'] );
		}
		if ( '' !== $filet['cle'] ) {
			stellbags_remettre_jeton( $filet['cle'], $filet['precedente'] );
		}
	} catch ( Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		// Rien à afficher ni à faire de plus : la page est déjà en erreur.
		unset( $e );
	}
}

/**
 * Traite l'envoi, avant tout affichage.
 */
function stellbags_traiter_formulaires() {
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		return;
	}
	if ( ! isset( $_POST['stellbags_genre'] ) ) {
		return;
	}

	$genre = sanitize_key( wp_unslash( $_POST['stellbags_genre'] ) );
	if ( ! in_array( $genre, array( 'devis', 'inscription' ), true ) ) {
		return;
	}

	$cle_nonce = 'stellbags_' . $genre . '_nonce';
	if ( ! isset( $_POST[ $cle_nonce ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST[ $cle_nonce ] ) ), 'stellbags_' . $genre ) ) {
		stellbags_resultat( $genre, array( 'etat' => 'echec' ) );
		return;
	}

	// Pot de miel : seul un robot remplit ce champ. On fait comme si tout allait bien.
	if ( ! empty( $_POST['stellbags_site'] ) ) {
		stellbags_resultat( $genre, array( 'etat' => 'ok' ) );
		return;
	}

	// L'instant d'affichage doit porter la signature du site.
	$instant   = isset( $_POST['stellbags_instant'] ) ? absint( $_POST['stellbags_instant'] ) : 0;
	$signature = isset( $_POST['stellbags_signature'] ) ? sanitize_text_field( wp_unslash( $_POST['stellbags_signature'] ) ) : '';
	if ( ! $instant || '' === $signature || ! hash_equals( stellbags_signer_instant( $genre, $instant ), $signature ) ) {
		// Instant absent ou falsifié : on le dit (texte d'échec, comme pour un
		// nonce refusé) plutôt que d'afficher une confirmation sans e-mail.
		// Cas humain possible : une page ouverte avant la mise en ligne de cette
		// correction ; la visiteuse retrouve un formulaire neuf et le numéro WhatsApp.
		stellbags_resultat( $genre, array( 'etat' => 'echec' ) );
		return;
	}

	// Délai minimal : un formulaire envoyé moins de trois secondes après son
	// premier affichage n'est pas humain. On fait comme si tout allait bien.
	// Un réaffichage après erreur garde l'instant d'origine (voir
	// stellbags_champs_caches) : la correction rapide d'un champ passe donc.
	if ( ( time() - $instant ) < STELLBAGS_DELAI_MINIMAL ) {
		stellbags_resultat( $genre, array( 'etat' => 'ok' ) );
		return;
	}

	/*
	 * Jeton à usage unique (US-42). Le transient du jeton contient l'empreinte
	 * de la saisie qui l'a consommé (stellbags_empreinte_saisie).
	 *
	 * - Même jeton et même saisie : double appui ou renvoi par F5. La saisie est
	 *   quand même contrôlée, pour que la visiteuse voie ses erreurs s'il y en
	 *   a, mais aucun e-mail ne part.
	 * - Même jeton, saisie différente : retour arrière puis correction d'un
	 *   formulaire déjà confirmé (S14). C'est une nouvelle demande, traitée
	 *   normalement.
	 *
	 * Le jeton ne reste consommé que si un e-mail est réellement parti : voir
	 * la libération après le traitement (R-1).
	 */
	$jeton      = isset( $_POST['stellbags_jeton'] ) ? sanitize_text_field( wp_unslash( $_POST['stellbags_jeton'] ) ) : '';
	$cle        = '';
	$deja_vu    = false;
	$precedente = false;
	if ( '' !== $jeton ) {
		$cle        = 'stellbags_jeton_' . md5( $jeton );
		$empreinte  = stellbags_empreinte_saisie( $genre );
		$precedente = get_transient( $cle ); // Faux si le jeton n'a jamais servi (ou a expiré).
		if ( false !== $precedente && $precedente === $empreinte ) {
			$deja_vu = true;
		} else {
			set_transient( $cle, $empreinte, HOUR_IN_SECONDS );
			// R-4 : si PHP s'arrête avant la remise ci-dessous, le filet la fera.
			stellbags_filet_envoi(
				array(
					'arme'       => true,
					'cle'        => $cle,
					'precedente' => $precedente,
				)
			);
		}
	}

	if ( 'devis' === $genre ) {
		stellbags_traiter_devis( ! $deja_vu );
	} else {
		stellbags_traiter_inscription( ! $deja_vu );
	}

	$resultat = stellbags_resultat( $genre );

	/*
	 * R-1 : le jeton ne reste consommé que si un e-mail est réellement parti.
	 * Pour une requête qui a elle-même enregistré le jeton (! $deja_vu), l'état
	 * « ok » ne peut venir que d'un envoi réussi : le pot de miel et le délai
	 * minimal rendent « ok » plus haut, avant l'enregistrement du jeton. Tout
	 * autre état (« erreur » de saisie, « echec » d'envoi, résultat absent)
	 * signifie qu'aucun e-mail n'est parti : on remet le jeton dans l'état où
	 * on l'a trouvé.
	 *   - jeton neuf : il est supprimé, donc un retour arrière puis un renvoi
	 *     corrigé (S13) ou un F5 après un échec (T-7) partent réellement ;
	 *   - jeton qui portait une autre saisie (S14 en erreur) : l'empreinte de
	 *     la demande déjà envoyée est remise, pour que son F5 reste sans e-mail.
	 * Une requête qui a trouvé le jeton déjà vu n'y touche jamais : elle ne
	 * peut pas libérer le jeton de la requête qui l'a enregistré (double appui).
	 */
	if ( ! $deja_vu && $cle && 'ok' !== ( is_array( $resultat ) ? ( $resultat['etat'] ?? '' ) : '' ) ) {
		stellbags_remettre_jeton( $cle, $precedente );
	}

	// Traitement terminé normalement : le filet d'arrêt (R-4) n'a plus rien à faire.
	stellbags_filet_envoi(
		array(
			'arme'       => false,
			'cle'        => '',
			'precedente' => false,
			'fichier'    => '',
		)
	);

	if ( is_array( $resultat ) ) {
		// Instant d'origine, déjà contrôlé, à réémettre si le formulaire est réaffiché.
		$resultat['instant'] = $instant;
		stellbags_resultat( $genre, $resultat );
	}
}
add_action( 'template_redirect', 'stellbags_traiter_formulaires' );

/** Contrôle commun du nom et du téléphone. */
function stellbags_valider_contact( &$erreurs, &$valeurs ) {
	$nom = isset( $_POST['nom'] ) ? sanitize_text_field( wp_unslash( $_POST['nom'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['nom'] = $nom;
	if ( '' === $nom ) {
		$erreurs['nom'] = __( 'Merci d\'indiquer votre nom.', 'stellbags' );
	} elseif ( mb_strlen( $nom ) > 100 ) {
		$erreurs['nom'] = __( 'Votre nom ne doit pas dépasser 100 caractères.', 'stellbags' );
	}

	$tel = isset( $_POST['telephone'] ) ? sanitize_text_field( wp_unslash( $_POST['telephone'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['telephone'] = $tel;
	$chiffres = preg_replace( '/\D/', '', $tel );
	if ( '' === $tel ) {
		$erreurs['telephone'] = __( 'Merci d\'indiquer un numéro WhatsApp.', 'stellbags' );
	} elseif ( strlen( $chiffres ) < 8 || strlen( $chiffres ) > 15 ) {
		$erreurs['telephone'] = __( 'Le numéro doit contenir entre 8 et 15 chiffres.', 'stellbags' );
	}

	return array( $nom, $tel );
}

/**
 * Formulaire de devis.
 *
 * @param bool $envoyer Faux pour un jeton déjà vu (double appui, F5) : la
 *                      saisie est contrôlée mais aucun e-mail ne part.
 */
function stellbags_traiter_devis( $envoyer = true ) {
	$erreurs = array();
	$valeurs = array();

	list( $nom, $tel ) = stellbags_valider_contact( $erreurs, $valeurs );

	$categories = array_values( stellbags_categories() );
	$type       = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['type'] = $type;
	if ( ! in_array( $type, array_merge( $categories, array( 'autre' ) ), true ) ) {
		$erreurs['type'] = __( 'Merci de choisir un type de création.', 'stellbags' );
	}

	$couleurs = isset( $_POST['couleurs'] ) ? sanitize_text_field( wp_unslash( $_POST['couleurs'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['couleurs'] = mb_substr( $couleurs, 0, 200 );

	$quantite = isset( $_POST['quantite'] ) ? absint( $_POST['quantite'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['quantite'] = $quantite;
	if ( $quantite < 1 ) {
		$erreurs['quantite'] = __( 'La quantité doit être de 1 au minimum.', 'stellbags' );
	}

	$date = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['date'] = $date;
	if ( '' !== $date ) {
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			$erreurs['date'] = __( 'Date invalide.', 'stellbags' );
		} elseif ( $date < current_time( 'Y-m-d' ) ) {
			$erreurs['date'] = __( 'La date de votre événement est déjà passée.', 'stellbags' );
		}
	}

	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['message'] = $message;
	if ( '' === $message ) {
		$erreurs['message'] = __( 'Merci de décrire votre projet.', 'stellbags' );
	} elseif ( mb_strlen( $message ) > 2000 ) {
		$erreurs['message'] = __( 'Votre message ne doit pas dépasser 2 000 caractères.', 'stellbags' );
	}

	// La photo n'est contrôlée que s'il n'y a pas déjà d'erreur ailleurs :
	// inutile de déposer un fichier qu'on va jeter.
	$fichier = '';
	if ( ! $erreurs && ! empty( $_FILES['photo']['name'] ) ) {
		$fichier = stellbags_recevoir_photo( $erreurs );
		if ( $fichier ) {
			// R-4 : photo supprimée par le filet si PHP s'arrête avant la suppression normale.
			stellbags_filet_envoi(
				array(
					'arme'    => true,
					'fichier' => $fichier,
				)
			);
		}
	}

	if ( $erreurs ) {
		stellbags_saisies( $valeurs );
		stellbags_resultat( 'devis', array( 'etat' => 'erreur', 'erreurs' => $erreurs ) );
		return;
	}

	$lignes = array(
		__( 'Nom', 'stellbags' )                => $nom,
		__( 'Téléphone WhatsApp', 'stellbags' ) => $tel,
		__( 'Type de création', 'stellbags' )   => $type,
		__( 'Couleurs', 'stellbags' )           => $valeurs['couleurs'],
		__( 'Quantité', 'stellbags' )           => (string) $quantite,
		__( "Date de l'événement", 'stellbags' ) => $date,
		__( 'Projet', 'stellbags' )             => $message,
	);

	// Double appui : le premier envoi, identique, est déjà parti ou en cours.
	$envoye = $envoyer ? stellbags_envoyer_demande( 'devis', $nom, $lignes, $fichier ) : true;

	// R-4 : wp_mail a rendu la main. Filet désarmé tout de suite, pour qu'un
	// e-mail parti ne voie jamais son jeton libéré ; la suite fait le ménage.
	stellbags_filet_envoi( array( 'arme' => false ) );

	// La photo est jointe puis supprimée : aucune demande n'est conservée (Q9).
	if ( $fichier && file_exists( $fichier ) ) {
		wp_delete_file( $fichier );
	}

	if ( $envoye ) {
		stellbags_resultat( 'devis', array( 'etat' => 'ok' ) );
	} else {
		stellbags_saisies( $valeurs );
		stellbags_resultat( 'devis', array( 'etat' => 'echec' ) );
	}
}

/**
 * Formulaire d'inscription à la formation.
 *
 * @param bool $envoyer Faux pour un jeton déjà vu (double appui, F5) : la
 *                      saisie est contrôlée mais aucun e-mail ne part.
 */
function stellbags_traiter_inscription( $envoyer = true ) {
	$erreurs = array();
	$valeurs = array();

	list( $nom, $tel ) = stellbags_valider_contact( $erreurs, $valeurs );

	/*
	 * Le niveau n'est demandé que si l'atelier publie plusieurs formations.
	 * Avec une seule formation, le gabarit l'envoie en champ caché ; avec aucune,
	 * il n'y a rien à choisir et le champ est absent. La vérification suit la
	 * même règle, sinon le formulaire serait refusé sans que la visiteuse
	 * comprenne pourquoi.
	 */
	$niveaux_publies = (int) wp_count_posts( 'formation' )->publish;

	$niveau = isset( $_POST['niveau'] ) ? absint( $_POST['niveau'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['niveau'] = $niveau;
	if ( $niveau && 'formation' !== get_post_type( $niveau ) ) {
		$niveau = 0;
	}
	if ( ! $niveau && $niveaux_publies > 1 ) {
		$erreurs['niveau'] = __( 'Merci de choisir un niveau.', 'stellbags' );
	}

	$session = isset( $_POST['session'] ) ? absint( $_POST['session'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['session'] = $session;
	if ( $session && 'session' !== get_post_type( $session ) ) {
		$session = 0;
	}

	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$valeurs['message'] = $message;
	if ( mb_strlen( $message ) > 2000 ) {
		$erreurs['message'] = __( 'Votre message ne doit pas dépasser 2 000 caractères.', 'stellbags' );
	}

	if ( $erreurs ) {
		stellbags_saisies( $valeurs );
		stellbags_resultat( 'inscription', array( 'etat' => 'erreur', 'erreurs' => $erreurs ) );
		return;
	}

	$lignes = array(
		__( 'Nom', 'stellbags' )                => $nom,
		__( 'Téléphone WhatsApp', 'stellbags' ) => $tel,
		__( 'Message', 'stellbags' )            => $message,
	);

	// E-mail en texte brut : titre sans entité HTML (B-2).
	if ( $niveau ) {
		$lignes[ __( 'Niveau souhaité', 'stellbags' ) ] = stellbags_titre_brut( $niveau );
	}
	if ( $session ) {
		$lignes[ __( 'Session souhaitée', 'stellbags' ) ] = stellbags_titre_brut( $session );
	}

	// Double appui : le premier envoi, identique, est déjà parti ou en cours.
	$envoye = ! $envoyer || stellbags_envoyer_demande( 'inscription', $nom, $lignes );

	// R-4 : wp_mail a rendu la main. Filet désarmé tout de suite (voir devis).
	stellbags_filet_envoi( array( 'arme' => false ) );

	if ( $envoye ) {
		stellbags_resultat( 'inscription', array( 'etat' => 'ok' ) );
	} else {
		stellbags_saisies( $valeurs );
		stellbags_resultat( 'inscription', array( 'etat' => 'echec' ) );
	}
}

/**
 * Reçoit la photo d'inspiration dans un dossier temporaire.
 * Le type réel du fichier est vérifié, pas seulement son extension.
 */
function stellbags_recevoir_photo( &$erreurs ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';

	$fichier = $_FILES['photo']; // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( ! empty( $fichier['error'] ) ) {
		$erreurs['photo'] = __( "La photo n'a pas pu être envoyée. Réessayez.", 'stellbags' );
		return '';
	}
	if ( (int) $fichier['size'] > STELLBAGS_TAILLE_MAX ) {
		$erreurs['photo'] = __( 'La photo ne doit pas dépasser 8 Mo.', 'stellbags' );
		return '';
	}

	$controle = wp_check_filetype_and_ext( $fichier['tmp_name'], $fichier['name'] );
	$acceptes = array( 'image/jpeg', 'image/png', 'image/webp' );
	if ( empty( $controle['type'] ) || ! in_array( $controle['type'], $acceptes, true ) ) {
		$erreurs['photo'] = __( 'La photo doit être au format JPEG, PNG ou WebP.', 'stellbags' );
		return '';
	}

	add_filter( 'upload_dir', 'stellbags_dossier_temporaire' );
	$depose = wp_handle_upload(
		$fichier,
		array(
			'test_form' => false,
			'mimes'     => array( 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp' ),
		)
	);
	remove_filter( 'upload_dir', 'stellbags_dossier_temporaire' );

	if ( isset( $depose['error'] ) || empty( $depose['file'] ) ) {
		$erreurs['photo'] = __( "La photo n'a pas pu être envoyée. Réessayez.", 'stellbags' );
		return '';
	}

	return $depose['file'];
}

/** Dossier temporaire des photos d'inspiration, vidé après chaque envoi. */
function stellbags_dossier_temporaire( $dossiers ) {
	$dossiers['subdir'] = '/stb-temp';
	$dossiers['path']   = $dossiers['basedir'] . $dossiers['subdir'];
	$dossiers['url']    = $dossiers['baseurl'] . $dossiers['subdir'];
	return $dossiers;
}
