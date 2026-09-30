<?php
/**
 * O que o site mostra para quem está de fora (2026-09-30).
 *
 * Achados da varredura de segurança feita no homolog depois do merge do PR
 * #22. Tudo aqui é configuração do WordPress por ganchos; nada muda o visual
 * das páginas.
 *
 *   1. Usuários: a lista da API, as páginas de autor, o atalho ?author=N, o
 *      sitemap de usuários e o oEmbed mostravam o identificador de quem
 *      publica. Nas contas criadas com e-mail esse identificador é o próprio
 *      e-mail (/author/fulanogmail-com/), e o login do site aceita e-mail: na
 *      prática, entregava o login de quem administra o site.
 *   2. XML-RPC desligado.
 *   3. Cabeçalhos HTTP de segurança.
 *   4. Páginas privadas (painel, Minha Área, Nova Senha) fora do sitemap e dos
 *      buscadores.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================================
 * 1. USUÁRIOS
 * ========================================================================= */

/**
 * Lista de usuários da API (/wp-json/wp/v2/users e /users/<id>) só para quem
 * está logado. O editor de blocos do wp-admin continua funcionando: ele faz as
 * chamadas já autenticado.
 */
add_filter( 'rest_endpoints', 'ibdmar_esconder_usuarios_da_api' );
function ibdmar_esconder_usuarios_da_api( $rotas ) {
	if ( is_user_logged_in() ) {
		return $rotas;
	}
	foreach ( array_keys( $rotas ) as $rota ) {
		if ( 0 === strpos( $rota, '/wp/v2/users' ) ) {
			unset( $rotas[ $rota ] );
		}
	}
	return $rotas;
}

/**
 * Páginas de autor (/author/…, em qualquer idioma) e o atalho ?author=N levam
 * para a home. O tema não linka página de autor em lugar nenhum
 * (single-noticia.php só mostra o nome). Prioridade 1: antes do
 * redirect_canonical() do WordPress, que transformaria ?author=1 em
 * /author/<identificador>/ e revelaria o identificador.
 */
add_action( 'template_redirect', 'ibdmar_desativar_paginas_de_autor', 1 );
function ibdmar_desativar_paginas_de_autor() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- só decide o redirecionamento.
	if ( is_author() || isset( $_GET['author'] ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}
}

/** Sem o sitemap de usuários (wp-sitemap-users-1.xml). */
add_filter( 'wp_sitemaps_add_provider', 'ibdmar_sitemap_sem_usuarios', 10, 2 );
function ibdmar_sitemap_sem_usuarios( $provedor, $nome ) {
	return 'users' === $nome ? false : $provedor;
}

/** oEmbed (prévia de link em outros sites) sem o nome e o endereço do autor. */
add_filter( 'oembed_response_data', 'ibdmar_oembed_sem_autor' );
function ibdmar_oembed_sem_autor( $dados ) {
	unset( $dados['author_name'], $dados['author_url'] );
	return $dados;
}

/* =========================================================================
 * 2. XML-RPC
 * ========================================================================= */

/**
 * Desligado. O projeto não usa XML-RPC (nem Jetpack). Com a lista de métodos
 * vazia, o system.multicall, que permite testar centenas de senhas numa
 * requisição só, não tem o que chamar. O app do WordPress para celular
 * dependeria dele: se um dia precisarem, é só tirar este bloco.
 */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
remove_action( 'wp_head', 'rsd_link' );

add_filter( 'wp_headers', 'ibdmar_sem_cabecalho_pingback' );
function ibdmar_sem_cabecalho_pingback( $cabecalhos ) {
	unset( $cabecalhos['X-Pingback'] );
	return $cabecalhos;
}

/* =========================================================================
 * 3. CABEÇALHOS HTTP
 * ========================================================================= */

/**
 * - X-Frame-Options e frame-ancestors: nenhuma página do site pode ser aberta
 *   dentro de outro site. As telas de login (/entrar/ e /administrativo/)
 *   podiam ser embutidas numa página falsa para enganar quem digita a senha.
 *   O próprio site continua podendo (prévia do Personalizar no wp-admin).
 * - X-Content-Type-Options: o navegador não tenta adivinhar o tipo do arquivo.
 * - Referrer-Policy: links para outros sites não levam o endereço completo da
 *   página de origem.
 * - Strict-Transport-Security: depois da primeira visita, o navegador só
 *   acessa por HTTPS, por um ano. Vale só para este endereço (sem
 *   includeSubDomains, que afetaria outros subdomínios do ibdmar.org).
 * - Sem X-Powered-By, que mostrava a versão do PHP.
 *
 * send_headers só roda nas páginas do site; o wp-admin e o wp-login.php já
 * mandam X-Frame-Options pelo próprio WordPress.
 */
add_action( 'send_headers', 'ibdmar_cabecalhos_de_seguranca' );
function ibdmar_cabecalhos_de_seguranca() {
	if ( headers_sent() ) {
		return;
	}
	header_remove( 'X-Powered-By' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( "Content-Security-Policy: frame-ancestors 'self'", false );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
}

/** Sem a versão do WordPress no HTML (meta generator) e nos feeds. */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/* =========================================================================
 * 4. PÁGINAS PRIVADAS FORA DO SITEMAP E DOS BUSCADORES
 * ========================================================================= */

/**
 * Modelos de página que não vão para o sitemap: todo o painel
 * (page-admin-*.php), a Minha Área e a Nova Senha (que recebe a chave de
 * redefinição de senha na URL).
 */
function ibdmar_modelos_privados() {
	static $modelos = null;
	if ( null === $modelos ) {
		$modelos   = array_map( 'basename', glob( get_template_directory() . '/page-admin-*.php' ) ?: array() );
		$modelos[] = 'page-minha-area.php';
		$modelos[] = 'page-nova-senha.php';
	}
	return $modelos;
}

/**
 * IDs das páginas com esses modelos, em todos os idiomas.
 */
function ibdmar_ids_paginas_privadas() {
	static $ids = null;
	if ( null === $ids ) {
		$ids = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'lang'        => '',
				'meta_query'  => array(
					array(
						'key'     => '_wp_page_template',
						'value'   => ibdmar_modelos_privados(),
						'compare' => 'IN',
					),
				),
			)
		);
	}
	return $ids;
}

add_filter( 'wp_sitemaps_posts_query_args', 'ibdmar_sitemap_sem_paginas_privadas', 10, 2 );
function ibdmar_sitemap_sem_paginas_privadas( $args, $post_type ) {
	if ( 'page' !== $post_type ) {
		return $args;
	}
	$args['post__not_in'] = array_merge(
		isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(),
		ibdmar_ids_paginas_privadas()
	);
	return $args;
}

/**
 * noindex na Minha Área e na Nova Senha. As telas do painel já têm
 * <meta name="robots" content="noindex, nofollow"> fixo em header-blank.php.
 */
add_filter( 'wp_robots', 'ibdmar_noindex_paginas_privadas' );
function ibdmar_noindex_paginas_privadas( $robots ) {
	if ( is_page_template( array( 'page-minha-area.php', 'page-nova-senha.php' ) ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}
