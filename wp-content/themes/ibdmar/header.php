<?php
/**
 * Header do tema.
 * Shell mínimo por enquanto — o header fiel ao Figma (barra utilitária,
 * seletor de idioma, nav com dropdowns) entra no Sprint 2.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#ibdmar-content"><?php esc_html_e( 'Pular para o conteúdo', 'ibdmar' ); ?></a>

<header class="ibdmar-header ibdmar-container" role="banner">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
</header>

<main id="ibdmar-content" role="main">
