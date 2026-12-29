<?php defined( 'ABSPATH' ) || exit; ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header class="kopf wrap">
	<a class="logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( get_template_directory_uri() . '/assets/img/logo-lang.svg' ); ?>" alt="SEHENSWERT" width="320" height="40"></a>
	<nav aria-label="Hauptmenü">
		<?php wp_nav_menu( array( 'theme_location' => 'haupt', 'container' => false, 'fallback_cb' => false ) ); ?>
	</nav>
</header>
<main id="inhalt">
