<?php
/**
 * Supports du thème, menu, et création des pages obligatoires à l'activation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Déclare ce que le thème sait faire.
 */
function stellbags_setup() {
	load_theme_textdomain( 'stellbags', STELLBAGS_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );

	register_nav_menus(
		array(
			'principal' => __( 'Menu principal (les six rubriques)', 'stellbags' ),
			'pied'      => __( 'Pied de page', 'stellbags' ),
		)
	);
}
add_action( 'after_setup_theme', 'stellbags_setup' );

/**
 * Les pages du site, avec le gabarit qui leur correspond.
 * Le nom du fichier de gabarit dépend du slug : page-sur-mesure.php pour sur-mesure.
 * Changer un slug ici casse les liens partagés : voir la question Q1 des spécifications.
 */
function stellbags_pages_obligatoires() {
	return array(
		'accueil'             => __( 'Accueil', 'stellbags' ),
		'sur-mesure'          => __( 'Sur mesure', 'stellbags' ),
		'formation'           => __( 'Formations au perlage', 'stellbags' ),
		'realisations'        => __( 'Réalisations', 'stellbags' ),
		'atelier'             => __( "L'atelier", 'stellbags' ),
		'contact'             => __( 'Contact', 'stellbags' ),
		'mentions-legales'    => __( 'Mentions légales', 'stellbags' ),
		'donnees-personnelles'=> __( 'Données personnelles', 'stellbags' ),
	);
}

/**
 * Le contenu de départ d'une page, quand il est déjà connu et validé par la cliente.
 * Renvoie une chaîne vide pour les pages dont le texte reste à fournir.
 *
 * CONTENU RÉEL, fourni et validé par la cliente le 19/12/2026 : « L'atelier »
 * (version courte, ne pas revenir à la version longue de la veille) et
 * « Formations au perlage », « Sur mesure » et « Réalisations ». Ce n'est pas du texte de
 * démonstration : ne pas le réécrire. Le texte parle au nom de l'atelier (« nous »).
 * Les dates de formation ne figurent pas sur la page : c'est volontaire.
 */
function stellbags_contenu_page( $slug ) {
	if ( 'atelier' === $slug ) {
		return stellbags_blocs(
			array(
				array( 'p', "STELLBAGS est un atelier de perlage fondé à Yaoundé en 2026, né d'une passion devenue savoir-faire." ),
				array( 'p', "Chaque sac, chaque pièce de mariée, chaque accessoire est monté à la main, perle après perle. Pas de production en série : des pièces uniques." ),
				array( 'p', "Nous créons sur mesure, et nous transmettons ce métier à travers nos formations au perlage." ),
			)
		);
	}

	if ( 'formation' === $slug ) {
		return stellbags_blocs(
			array(
				array( 'p', "L'atelier ouvre ses portes à celles qui veulent apprendre le perlage, débutantes comprises. Vous repartez avec vos créations et une technique en main." ),
				array( 'h2', 'Ce que vous apprendrez' ),
				array( 'p', "Les bases du montage, le choix des perles et des fils, les finitions. Au fil de la formation, vous réalisez deux sacs complets, que vous emportez à la fin. L'apprentissage des porte-clés est offert en complément." ),
				array( 'h2', 'En pratique' ),
				array(
					'ul',
					array(
						'Durée : un mois, soit 49 heures de pratique',
						"Format : en présentiel à l'atelier de Yaoundé, en ligne, ou dans votre ville. Nous nous déplaçons partout au Cameroun pour les formations de groupe et celles organisées par une association.",
						'Groupe : 15 personnes maximum, pour que chacune soit suivie',
					),
				),
				array( 'h2', 'Tarif' ),
				array(
					'ul',
					array(
						"Inscription : 5\u{a0}000\u{a0}FCFA, à régler pour réserver sa place",
						"Formation : 70\u{a0}000\u{a0}FCFA, matériel compris, payable en deux fois",
						"40\u{a0}000\u{a0}FCFA à l'inscription, puis 30\u{a0}000\u{a0}FCFA dans la première semaine de formation",
						"Soit 75\u{a0}000\u{a0}FCFA au total, inscription comprise",
					),
				),
				array( 'p', "Le tarif est le même en présentiel et en ligne." ),
				array( 'p', "Pour une formation en ligne, le matériel est préparé une semaine avant le début : vous nous envoyez la part du tarif qui correspond au matériel, nous l'achetons pour vous, puis nous vous l'expédions ou nous convenons d'un point de rencontre. Rien à payer en plus : le matériel est déjà compris dans les 70\u{a0}000\u{a0}FCFA." ),
				array( 'h2', 'Comment se passe la formation en ligne' ),
				array( 'p', "Les séances se font en appel vidéo ou en appel WhatsApp, seule ou en petit groupe, 15 personnes au maximum. Nous vous montrons la technique, vous repartez avec un travail à faire, et nous nous retrouvons quelques jours plus tard. Entre deux séances, vous pouvez nous écrire dès que vous bloquez : nous débloquons ensemble." ),
				array( 'h2', 'Associations et groupes' ),
				// Version B, choisie par Dakris le 20/12/2026. Texte de l'équipe, pas de la
				// cliente : à faire valider par Stella.
				array( 'p', "Les associations et les groupes peuvent réunir jusqu'à 50 personnes, contre 15 pour une formation ordinaire. Cela vaut aussi pour une formation financée par un don. Nous construisons le programme avec vous." ),
				array(
					'ul',
					array(
						"<strong>Nombre</strong> : jusqu'à 50 participantes",
						"<strong>Lieu</strong> : chez vous, partout au Cameroun, ou à l'atelier de Yaoundé",
						"<strong>Déplacement</strong> : quand c'est vous qui organisez, le déplacement, le logement et les repas sont à votre charge ; nous en convenons ensemble",
					),
				),
				array( 'p', "Écrivez-nous pour en parler." ),
				array( 'h2', "S'inscrire" ),
				array( 'p', "Écrivez-nous sur WhatsApp pour connaître les prochaines dates et réserver votre place." ),
			)
		);
	}

	if ( 'sur-mesure' === $slug ) {
		return stellbags_blocs(
			array(
				array( 'p', "Vous avez une idée en tête, une tenue à assortir, une occasion à honorer ? Nous créons la pièce qui vous ressemble." ),
				array( 'h2', "Comment ça se passe" ),
				array(
					'ol',
					array(
						"Vous nous écrivez sur WhatsApp avec votre idée, et une photo si vous en avez une.",
						"Nous vous proposons un modèle, ou nous partons du vôtre, et nous vous donnons le prix.",
						"Vous versez un tiers du prix, et la réalisation commence.",
						"Le reste se règle progressivement, jusqu'à la livraison.",
						"Votre pièce est prête en deux à trois semaines.",
					),
				),
				array( 'h2', 'Ce que nous réalisons sur commande' ),
				array( 'p', "Sacs en perles et sacs de cérémonie, mais aussi des porte-clés en série pour vos événements : mariages, baptêmes, cadeaux d'entreprise." ),
				array( 'h2', 'Prix' ),
				array( 'p', "À partir de 15\u{a0}000\u{a0}FCFA pour un sac en perles, selon la taille et les matériaux. Les commandes de porte-clés pour événement sont chiffrées selon la quantité. Le prix exact vous est donné avant de commencer, sans engagement." ),
				array( 'h2', 'Commander' ),
				array( 'p', "Écrivez-nous sur WhatsApp pour nous parler de votre projet." ),
			)
		);
	}

	if ( 'realisations' === $slug ) {
		return stellbags_blocs(
			array(
				// Texte remplacé le 20/12/2026 par celui que Dakris a dicté. Cette page est une
				// galerie d'inspiration, pas un album de pièces vendues : le « Mais » du second
				// paragraphe répondait à la phrase retirée, il est tombé avec elle.
				array( 'p', "Voici ce qui sort de l'atelier : sacs femme, sacs enfant et homme, porte-clés et accessoires, commandes spéciales. Les articles sont réalisés après confirmation de la commande." ),
				array( 'p', "Chacune peut en inspirer une autre. Dites-nous ce qui vous plaît, nous créons la vôtre." ),
			)
		);
	}

	return '';
}

/**
 * Transforme une liste de blocs simples en contenu d'éditeur WordPress.
 * Ces textes ne passent pas par __() : ce n'est pas de l'interface, c'est le
 * contenu de la cliente, qu'elle modifie ensuite dans l'administration.
 * Chaque entrée est array( type, texte ) : p, h2, ou ul / ol avec un tableau de lignes.
 * Le texte est écrit tel que la cliente l'a fourni : on ne fait que l'habiller.
 */
function stellbags_blocs( $blocs ) {
	$sortie = array();

	foreach ( $blocs as $bloc ) {
		list( $type, $contenu ) = $bloc;

		if ( 'ul' === $type || 'ol' === $type ) {
			$lignes = '';
			foreach ( $contenu as $ligne ) {
				$lignes .= "<!-- wp:list-item -->\n<li>" . $ligne . "</li>\n<!-- /wp:list-item -->\n";
			}
			$ouverture = ( 'ol' === $type ) ? '<!-- wp:list {"ordered":true} -->' . "\n" . '<ol>' : '<!-- wp:list -->' . "\n" . '<ul>';
			$fermeture = ( 'ol' === $type ) ? '</ol>' . "\n" . '<!-- /wp:list -->' : '</ul>' . "\n" . '<!-- /wp:list -->';
			$sortie[]  = $ouverture . "\n" . $lignes . $fermeture;
			continue;
		}

		$texte = $contenu;

		if ( 'h2' === $type ) {
			$sortie[] = "<!-- wp:heading -->\n<h2>" . $texte . "</h2>\n<!-- /wp:heading -->";
			continue;
		}

		$sortie[] = "<!-- wp:paragraph -->\n<p>" . $texte . "</p>\n<!-- /wp:paragraph -->";
	}

	return implode( "\n\n", $sortie );
}

/**
 * À l'activation du thème : crée les pages manquantes, règle l'accueil,
 * crée les quatre catégories, le rôle gérante, et régénère les adresses.
 */
function stellbags_activation() {
	foreach ( stellbags_pages_obligatoires() as $slug => $titre ) {
		$contenu = stellbags_contenu_page( $slug );
		$page    = get_page_by_path( $slug );

		if ( $page ) {
			// La page existe déjà. On n'écrase jamais un texte saisi dans l'administration :
			// on ne remplit que si elle est restée vide.
			if ( '' !== $contenu && '' === trim( (string) $page->post_content ) ) {
				wp_update_post(
					array(
						'ID'           => $page->ID,
						'post_content' => $contenu,
					)
				);
			}
			continue;
		}

		wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_name'    => $slug,
				'post_title'   => $titre,
				'post_status'  => 'publish',
				'post_content' => $contenu,
			)
		);
	}

	$accueil = get_page_by_path( 'accueil' );
	if ( $accueil ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $accueil->ID );
	}

	stellbags_creer_categories();
	stellbags_creer_role_gerante();

	// Les CPT et taxonomies viennent d'être déclarés : il faut réécrire les adresses.
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'stellbags_activation' );
