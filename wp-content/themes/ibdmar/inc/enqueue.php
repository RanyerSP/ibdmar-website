<?php
/**
 * Carregamento de CSS e JS do tema.
 * Cache-busting via filemtime() em vez de string de versão manual.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_asset_version( $relative_path ) {
	$file = get_template_directory() . $relative_path;
	return file_exists( $file ) ? filemtime( $file ) : '0.1.0';
}

function ibdmar_enqueue_assets() {
	$css_files = array(
		'ibdmar-tokens' => '/assets/css/tokens.css',
		'ibdmar-base'   => '/assets/css/base.css',
		'ibdmar-header' => '/assets/css/header.css',
		'ibdmar-footer' => '/assets/css/footer.css',
	);

	if ( is_front_page() ) {
		$css_files['ibdmar-home'] = '/assets/css/home.css';
	}

	if ( is_page_template( array( 'page-instituto.php', 'page-estatuto.php', 'page-memorial.php' ) ) ) {
		$css_files['ibdmar-subpage'] = '/assets/css/subpage.css';
	}

	$last_handle = null;
	foreach ( $css_files as $handle => $path ) {
		wp_enqueue_style(
			$handle,
			get_template_directory_uri() . $path,
			$last_handle ? array( $last_handle ) : array(),
			ibdmar_asset_version( $path )
		);
		$last_handle = $handle;
	}

	wp_enqueue_script(
		'ibdmar-nav',
		get_template_directory_uri() . '/assets/js/nav.js',
		array(),
		ibdmar_asset_version( '/assets/js/nav.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'ibdmar_enqueue_assets' );
