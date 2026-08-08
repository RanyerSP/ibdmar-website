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

require IBDMAR_THEME_DIR . '/inc/setup.php';
require IBDMAR_THEME_DIR . '/inc/enqueue.php';
