<?php
/**
 * En-tête commun. Structure et classes reprises de maquettes/ : ne pas les changer
 * sans reporter dans les maquettes, qui servent de référence visuelle.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class( stellbags_classe_page() ); ?>>
<?php wp_body_open(); ?>

<a class="stb-evitement" href="#contenu"><?php esc_html_e( 'Aller au contenu', 'stellbags' ); ?></a>

<header class="stb-entete">
	<div class="stb-conteneur stb-entete__barre">
		<a class="stb-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
		<details class="stb-menu">
			<summary class="stb-menu__bouton" aria-label="<?php esc_attr_e( 'Ouvrir le menu', 'stellbags' ); ?>">☰</summary>
			<nav aria-label="<?php esc_attr_e( 'Menu principal', 'stellbags' ); ?>">
				<ul class="stb-menu__liste">
					<?php stellbags_menu_principal(); ?>
				</ul>
			</nav>
		</details>
	</div>
</header>

<main id="contenu">
