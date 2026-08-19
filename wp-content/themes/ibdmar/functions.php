<?php
/**
 * Bootstrap do tema IBDMAR.
 * Não colocar lógica aqui — apenas os requires dos arquivos em /inc.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IBDMAR_THEME_DIR', get_template_directory() );
define( 'IBDMAR_THEME_URI', get_template_directory_uri() );

require IBDMAR_THEME_DIR . '/inc/polylang-integration.php';
require IBDMAR_THEME_DIR . '/inc/setup.php';
require IBDMAR_THEME_DIR . '/inc/enqueue.php';
require IBDMAR_THEME_DIR . '/inc/icons.php';
require IBDMAR_THEME_DIR . '/inc/class-ibdmar-nav-walker.php';
require IBDMAR_THEME_DIR . '/inc/nav-fallback.php';
require IBDMAR_THEME_DIR . '/inc/post-types.php';
require IBDMAR_THEME_DIR . '/inc/acf-fields.php';
require IBDMAR_THEME_DIR . '/inc/contact-form.php';
require IBDMAR_THEME_DIR . '/inc/translation-audit.php';
require IBDMAR_THEME_DIR . '/inc/admin-noticias.php';
