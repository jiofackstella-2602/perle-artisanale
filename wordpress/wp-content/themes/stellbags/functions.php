<?php
/**
 * Point d'entrée du thème STELLBAGS.
 * Ce fichier ne contient aucune logique : il ne fait que charger les fichiers de inc/.
 * Règle posée par docs/architecture.md section 2.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STELLBAGS_VERSION', '0.1.0' );
define( 'STELLBAGS_DIR', get_template_directory() );

require_once STELLBAGS_DIR . '/inc/setup.php';
require_once STELLBAGS_DIR . '/inc/assets.php';
require_once STELLBAGS_DIR . '/inc/images.php';
require_once STELLBAGS_DIR . '/inc/post-types.php';
require_once STELLBAGS_DIR . '/inc/taxonomies.php';
require_once STELLBAGS_DIR . '/inc/meta-produit.php';
require_once STELLBAGS_DIR . '/inc/meta-formation.php';
require_once STELLBAGS_DIR . '/inc/meta-realisation.php';
require_once STELLBAGS_DIR . '/inc/reglages.php';
require_once STELLBAGS_DIR . '/inc/roles.php';
require_once STELLBAGS_DIR . '/inc/requetes.php';
require_once STELLBAGS_DIR . '/inc/whatsapp.php';
require_once STELLBAGS_DIR . '/inc/affichage.php';
require_once STELLBAGS_DIR . '/inc/seo.php';
require_once STELLBAGS_DIR . '/inc/mail.php';
require_once STELLBAGS_DIR . '/inc/formulaires.php';
