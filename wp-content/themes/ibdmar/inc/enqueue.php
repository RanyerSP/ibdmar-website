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
	);

	// Painel Administrativo (page-admin-login.php/page-admin-dashboard.php) é
	// um shell próprio, sem header.php/footer.php do site público — carrega
	// só tokens/base + o CSS dele mesmo, sem nav.js/newsletter.js.
	// page-login.php NÃO entra aqui (mudou 2026-08-15, alinhando com o Figma
	// real node 460:305): usa o chrome público normal, mesmo padrão das
	// outras páginas internas — ver o bloco $ibdmar_subpage_templates abaixo.
	if ( is_page_template( array( 'page-admin-login.php', 'page-admin-dashboard.php', 'page-admin-noticias.php', 'page-admin-noticia-form.php', 'page-admin-publicacoes.php', 'page-admin-publicacao-form.php', 'page-admin-podcast.php', 'page-admin-podcast-form.php', 'page-admin-eventos.php', 'page-admin-evento-form.php', 'page-admin-rede.php', 'page-admin-rede-form.php', 'page-admin-associados.php', 'page-admin-associado-form.php', 'page-admin-mensagens.php', 'page-admin-mensagem-form.php', 'page-admin-institucional.php', 'page-admin-institucional-form.php' ) ) ) {
		$css_files['ibdmar-administrativo'] = '/assets/css/administrativo.css';
		$last_handle = null;
		foreach ( $css_files as $handle => $path ) {
			wp_enqueue_style( $handle, get_template_directory_uri() . $path, $last_handle ? array( $last_handle ) : array(), ibdmar_asset_version( $path ) );
			$last_handle = $handle;
		}
		return;
	}

	$css_files['ibdmar-header'] = '/assets/css/header.css';
	$css_files['ibdmar-footer'] = '/assets/css/footer.css';
	$css_files['ibdmar-cookie-consent'] = '/assets/css/cookie-consent.css';

	if ( is_front_page() || is_page_template( 'page-noticias.php' ) || is_singular( 'noticia' ) ) {
		// home.css também define o card de notícia (.ibdmar-card-noticia*),
		// reaproveitado na listagem de Notícias e nas "relacionadas" do artigo.
		$css_files['ibdmar-home'] = '/assets/css/home.css';
	}

	$ibdmar_subpage_templates = array( 'page-instituto.php', 'page-estatuto.php', 'page-parceiros.php', 'page-noticias.php', 'page-rede.php', 'page-associados.php', 'page-livros.php', 'page-podcast.php', 'page-login.php', 'page-legal.php', 'page-cadastro.php', 'page-minha-area.php', 'page-esqueci-senha.php', 'page-nova-senha.php' );
	if ( is_page_template( $ibdmar_subpage_templates ) || is_post_type_archive( 'evento' ) || is_singular( array( 'evento', 'memorial' ) ) ) {
		// subpage-hero.php (breadcrumb + título sobre foto) é usado pelas
		// páginas de listagem e pela Galeria do Evento — mas não pelas telas
		// de artigo/livro/episódio individuais (breadcrumb simples, sem foto).
		$css_files['ibdmar-subpage'] = '/assets/css/subpage.css';
	}

	if ( is_page_template( 'page-noticias.php' ) || is_singular( 'noticia' ) ) {
		$css_files['ibdmar-noticias'] = '/assets/css/noticias.css';
	}

	if ( is_page_template( array( 'page-livros.php', 'page-podcast.php' ) ) || is_singular( 'publicacao' ) ) {
		$css_files['ibdmar-publicacoes'] = '/assets/css/publicacoes.css';
	}

	if ( is_post_type_archive( 'evento' ) || is_singular( 'evento' ) ) {
		$css_files['ibdmar-eventos'] = '/assets/css/eventos.css';
	}

	if ( is_page_template( 'page-rede.php' ) ) {
		$css_files['ibdmar-rede'] = '/assets/css/rede.css';
	}

	if ( is_page_template( 'page-associados.php' ) ) {
		$css_files['ibdmar-associados'] = '/assets/css/associados.css';
	}

	if ( is_page_template( 'page-estatuto.php' ) ) {
		$css_files['ibdmar-estatuto'] = '/assets/css/estatuto.css';
	}

	if ( is_singular( 'memorial' ) ) {
		$css_files['ibdmar-memorial'] = '/assets/css/memorial.css';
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

	wp_enqueue_script(
		'ibdmar-cookie-consent',
		get_template_directory_uri() . '/assets/js/cookie-consent.js',
		array(),
		ibdmar_asset_version( '/assets/js/cookie-consent.js' ),
		true
	);

	// Newsletter — envia pro endpoint real do backend (POST /ibdmar/v1/newsletter,
	// mu-plugin do Marcelo). Ver ibdmar-project memory.
	wp_enqueue_script(
		'ibdmar-newsletter',
		get_template_directory_uri() . '/assets/js/newsletter.js',
		array(),
		ibdmar_asset_version( '/assets/js/newsletter.js' ),
		true
	);
	wp_localize_script(
		'ibdmar-newsletter',
		'ibdmarNewsletter',
		array(
			'endpoint'  => esc_url_raw( rest_url( 'ibdmar/v1/newsletter' ) ),
			'lang'      => function_exists( 'pll_current_language' ) ? pll_current_language() : 'pt',
			'sending'   => __( 'Enviando…', 'ibdmar' ),
			'success'   => __( 'Inscrição confirmada! Obrigado.', 'ibdmar' ),
			'duplicate' => __( 'Este e-mail já está inscrito.', 'ibdmar' ),
			'error'     => __( 'Não foi possível concluir a inscrição. Tente novamente.', 'ibdmar' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ibdmar_enqueue_assets' );
