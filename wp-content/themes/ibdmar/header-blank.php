<?php
/**
 * Shell mínimo (sem header.php do site público) para o painel Administrativo
 * — Figma node 686:68 não mostra nav/rodapé do site nas telas de Login e
 * Dashboard, é uma aplicação separada dentro do mesmo WordPress.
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
	<meta name="robots" content="noindex, nofollow">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
