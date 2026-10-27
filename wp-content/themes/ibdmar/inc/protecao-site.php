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
 *
 * Revisão de 2026-10-02, com login de associado no homolog: a lista de
 * usuários da API passa a ser só da equipe, o autor some dos feeds, o
 * X-Powered-By sai também da API e do wp-admin, Esqueci a Senha sai do
 * sitemap e o associado deixa de entrar no wp-admin (seção 5, que também
 * tira dele a barra preta do WordPress no topo do site).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================================
 * 1. USUÁRIOS
 * ========================================================================= */

/**
 * Lista de usuários da API (/wp-json/wp/v2/users e /users/<id>) só para quem
 * usa o wp-admin (ibdmar_usa_wp_admin(), em inc/auth-security.php). O editor
 * de blocos continua funcionando: ele faz as chamadas já autenticado.
 *
 * Até 2026-10-02 bastava estar logado, e qualquer associado enxergava na
 * lista o identificador de quem publica (dois deles derivados do e-mail). O
 * /users/me, com os dados da própria conta, continua para todo mundo logado —
 * mas só para LER (2026-10-04). Com o POST liberado, o associado trocava pela
 * API o próprio e-mail sem confirmar o endereço novo (a marca de e-mail
 * verificado continuava valendo), a senha sem passar pela regra de força
 * (ibdmar_validar_forca_senha()) e o nome, que o site diz que só a equipe
 * muda. Era a mesma porta que o PR #24 fechou no Perfil do wp-admin. Nada do
 * tema grava pelo /users/me; e-mail e senha mudam pelas telas do site.
 *
 * Mídia (/wp/v2/media e /media/<id>), 2026-10-21: também só para quem usa o
 * wp-admin. A lista da API mostra, para qualquer conta logada, todo anexo
 * cujo post de origem está publicado — inclusive o comprovante de pagamento
 * de um cadastro de associado aprovado (nome do arquivo, que costuma trazer o
 * nome de quem pagou, e o endereço dele) — e, para qualquer visitante, os
 * PDFs dos livros, que são benefício de associado (ver
 * ibdmar_livro_pdf_download() em inc/associado.php). Nada do tema usa essa
 * rota fora do editor de blocos e da janela de Mídia do wp-admin; o painel
 * (/administrativo/) envia arquivos por admin-post.php. Os comprovantes
 * também ficam fora da rota para quem a usa sem ser da equipe do painel
 * (ibdmar_comprovante_fora_da_api(), em inc/comprovante.php).
 */
add_filter( 'rest_endpoints', 'ibdmar_esconder_usuarios_da_api' );
function ibdmar_esconder_usuarios_da_api( $rotas ) {
	if ( ibdmar_usa_wp_admin() ) {
		return $rotas;
	}
	foreach ( array_keys( $rotas ) as $rota ) {
		// API de abilities do núcleo (/wp-abilities/v1): lista e executa
		// "abilities" para qualquer usuário com 'read'. É o mesmo caminho que
		// o servidor MCP oferece (ver ibdmar_mcp_so_equipe() abaixo) e nada do
		// tema a usa: some para quem não usa o wp-admin (2026-10-04).
		if ( 0 === strpos( $rota, '/wp-abilities/' ) ) {
			unset( $rotas[ $rota ] );
			continue;
		}
		if ( 0 === strpos( $rota, '/wp/v2/media' ) ) {
			unset( $rotas[ $rota ] );
			continue;
		}
		if ( 0 !== strpos( $rota, '/wp/v2/users' ) ) {
			continue;
		}
		if ( '/wp/v2/users/me' === $rota && is_user_logged_in() ) {
			$rotas[ $rota ] = ibdmar_rota_so_leitura( $rotas[ $rota ] );
			continue;
		}
		unset( $rotas[ $rota ] );
	}
	return $rotas;
}

/**
 * O endereço do PDF do livro sai da API de publicações (/wp/v2/publicacao)
 * para quem não usa o wp-admin (2026-10-21). O grupo de campos do ACF da
 * Publicação está na REST (show_in_rest no mu-plugin), e o campo
 * 'arquivo_pdf' entregava a qualquer visitante o arquivo que a página Livros
 * só mostra a associado com anuidade em dia. O editor de blocos (quem usa o
 * wp-admin) continua vendo o campo.
 *
 * @param WP_REST_Response $resposta Resposta da publicação.
 * @return WP_REST_Response
 */
add_filter( 'rest_prepare_publicacao', 'ibdmar_publicacao_sem_pdf_na_api' );
function ibdmar_publicacao_sem_pdf_na_api( $resposta ) {
	if ( ibdmar_usa_wp_admin() || ! $resposta instanceof WP_REST_Response ) {
		return $resposta;
	}
	$dados = $resposta->get_data();
	if ( isset( $dados['acf'] ) && is_array( $dados['acf'] ) && array_key_exists( 'arquivo_pdf', $dados['acf'] ) ) {
		unset( $dados['acf']['arquivo_pdf'] );
		$resposta->set_data( $dados );
	}
	return $resposta;
}

/**
 * Tira de uma rota da REST os métodos que gravam (POST, PUT, PATCH, DELETE),
 * deixando só GET e HEAD. No filtro rest_endpoints os métodos ainda vêm crus:
 * string ("POST, PUT, PATCH") ou array, com os nomes como valores ou como
 * chaves.
 */
function ibdmar_rota_so_leitura( $manipuladores ) {
	if ( ! is_array( $manipuladores ) ) {
		return $manipuladores;
	}
	foreach ( $manipuladores as $chave => $manipulador ) {
		if ( ! is_int( $chave ) || ! is_array( $manipulador ) ) {
			continue; // 'schema' e afins.
		}
		$metodos = isset( $manipulador['methods'] ) ? $manipulador['methods'] : 'GET';
		if ( is_string( $metodos ) ) {
			$metodos = explode( ',', $metodos );
		} elseif ( is_array( $metodos ) && ! wp_is_numeric_array( $metodos ) ) {
			$metodos = array_keys( array_filter( $metodos ) );
		}
		$metodos = array_map( 'strtoupper', array_map( 'trim', (array) $metodos ) );
		if ( array_diff( $metodos, array( 'GET', 'HEAD' ) ) ) {
			unset( $manipuladores[ $chave ] );
		}
	}
	return $manipuladores;
}

/**
 * Servidor MCP do WordPress (/wp-json/mcp/mcp-adapter-default-server, do
 * plugin MCP Adapter, que vem com o assistente de IA da Hostinger): por
 * padrão aceita qualquer usuário logado com 'read' — associado incluído. O
 * que ele executa depende de cada "ability", e as do núcleo pedem
 * administrador, mas é uma porta que associado nenhum usa. Fica só para a
 * equipe que usa o painel (mesma regra de ibdmar_pode_usar_painel()).
 */
add_filter( 'mcp_adapter_default_transport_permission_user_capability', 'ibdmar_mcp_so_equipe' );
function ibdmar_mcp_so_equipe() {
	return 'edit_others_posts';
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

/**
 * Nos feeds (/feed/ e os dos tipos de conteúdo), o autor aparece como o nome
 * do site. O <dc:creator> mostrava o nome de exibição da conta, que é o
 * próprio login quando ninguém o troca ("tiagozanella").
 */
add_filter( 'the_author', 'ibdmar_feed_sem_autor' );
function ibdmar_feed_sem_autor( $autor ) {
	return is_feed() ? get_bloginfo( 'name' ) : $autor;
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
 * - Sem X-Powered-By, que mostrava a versão do PHP (ver também
 *   ibdmar_sem_x_powered_by(), abaixo).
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

/**
 * X-Powered-By sai em toda requisição que passa pelo WordPress, não só nas
 * páginas: a API (/wp-json/), o wp-admin, o admin-ajax.php e o wp-login.php
 * não rodam send_headers, e até 2026-10-02 mostravam "PHP/8.3.33". O PHP põe
 * esse cabeçalho ao começar a requisição; no init ainda não saiu nada.
 */
add_action( 'init', 'ibdmar_sem_x_powered_by', 0 );
function ibdmar_sem_x_powered_by() {
	if ( ! headers_sent() ) {
		header_remove( 'X-Powered-By' );
	}
}

/** Sem a versão do WordPress no HTML (meta generator) e nos feeds. */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/**
 * Páginas com formulário fora de qualquer cache de página (2026-10-09).
 * Login, cadastro, esqueci a senha, nova senha, Minha Área, painel e a página
 * Instituto (Fale Conosco) levam um token (nonce) que vale no máximo 24 horas.
 * Guardada num cache, uma cópia velha entregaria um token vencido, e o
 * formulário falharia para quem a recebesse. Estas páginas pedem para não
 * ser guardadas (nocache_headers); as outras podem ser, e é o cache que
 * segura os picos de acesso (no teste de 09/10, sem cache, 13% das respostas
 * a 20 pedidos por segundo foram "Erro de banco de dados").
 * O modelo vem de get_page_template(), que segue a mesma escolha que o
 * WordPress faz para mostrar a página (modelo escolhido ou page-{slug}.php),
 * e vale para as versões nos outros idiomas, que usam o mesmo modelo.
 *
 * Três avisos, para qualquer cache: os cabeçalhos no-cache/no-store
 * (nocache_headers, para CDN e navegador), a constante DONOTCACHEPAGE (que
 * os plugins de cache de página respeitam, inclusive o LiteSpeed Cache que a
 * Hostinger oferece) e a ação própria do LiteSpeed Cache, se ele estiver
 * instalado. Sem o plugin, a ação não faz nada.
 */
add_action( 'template_redirect', 'ibdmar_formularios_fora_do_cache', 0 );
function ibdmar_formularios_fora_do_cache() {
	if ( ! is_page() || headers_sent() ) {
		return;
	}
	$modelo         = basename( (string) get_page_template() );
	$com_formulario = array( 'page-login.php', 'page-cadastro.php', 'page-esqueci-senha.php', 'page-nova-senha.php', 'page-minha-area.php', 'page-instituto.php' );
	if ( in_array( $modelo, $com_formulario, true ) || 0 === strpos( $modelo, 'page-admin-' ) ) {
		nocache_headers();
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'ibdmar: página com formulário' );
	}
}

/* =========================================================================
 * 4. PÁGINAS PRIVADAS FORA DO SITEMAP E DOS BUSCADORES
 * ========================================================================= */

/**
 * Modelos de página que não vão para o sitemap: todo o painel
 * (page-admin-*.php), a Minha Área, a Nova Senha (que recebe a chave de
 * redefinição de senha na URL) e, desde 2026-10-02, a Esqueci a Senha (tela
 * de serviço, sem conteúdo para buscador).
 */
function ibdmar_modelos_privados() {
	static $modelos = null;
	if ( null === $modelos ) {
		$modelos   = array_map( 'basename', glob( get_template_directory() . '/page-admin-*.php' ) ?: array() );
		$modelos[] = 'page-minha-area.php';
		$modelos[] = 'page-nova-senha.php';
		$modelos[] = 'page-esqueci-senha.php';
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
 * noindex na Minha Área, na Nova Senha e na Esqueci a Senha. As telas do
 * painel já têm <meta name="robots" content="noindex, nofollow"> fixo em
 * header-blank.php.
 */
add_filter( 'wp_robots', 'ibdmar_noindex_paginas_privadas' );
function ibdmar_noindex_paginas_privadas( $robots ) {
	if ( is_page_template( array( 'page-minha-area.php', 'page-nova-senha.php', 'page-esqueci-senha.php' ) ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
	}
	return $robots;
}

/* =========================================================================
 * 5. ASSOCIADO FORA DO WP-ADMIN
 * ========================================================================= */

/**
 * Até 2026-10-02 o associado (papel Assinante) logado entrava no wp-admin
 * nativo: abria o Painel do WordPress e o Perfil, onde trocava nome, e-mail e
 * senha por fora das telas do site (sem a regra de senha do cadastro e sem
 * atualizar o cadastro de associado) e criava senha de aplicativo. Agora o
 * wp-admin é de quem escreve conteúdo (ibdmar_usa_wp_admin(), em
 * inc/auth-security.php); o associado é levado para a Minha Área.
 *
 * admin-ajax.php e admin-post.php continuam abertos: os formulários do site
 * (Contato, Newsletter, handlers do painel) postam para lá, e cada handler
 * confere a própria permissão.
 */
add_action( 'admin_init', 'ibdmar_tirar_associado_do_wp_admin', 1 );
function ibdmar_tirar_associado_do_wp_admin() {
	global $pagenow;

	if ( wp_doing_ajax() || 'admin-post.php' === $pagenow || ! is_user_logged_in() || ibdmar_usa_wp_admin() ) {
		return;
	}
	wp_safe_redirect( ibdmar_post_login_redirect_url( get_current_user_id() ) );
	exit;
}

/** Sem a barra preta do WordPress no topo do site para quem não usa o wp-admin. */
add_filter( 'show_admin_bar', 'ibdmar_barra_so_para_quem_usa_wp_admin' );
function ibdmar_barra_so_para_quem_usa_wp_admin( $mostrar ) {
	return $mostrar && ibdmar_usa_wp_admin();
}

/**
 * Senha de aplicativo (acesso à API sem passar pela tela de login) só para
 * quem usa o wp-admin. Vale também para uma que já exista numa conta de
 * associado: o WordPress recusa o acesso com ela.
 */
add_filter( 'wp_is_application_passwords_available_for_user', 'ibdmar_senha_de_aplicativo_so_equipe', 10, 2 );
function ibdmar_senha_de_aplicativo_so_equipe( $disponivel, $user ) {
	return $disponivel && $user instanceof WP_User && ibdmar_usa_wp_admin( $user->ID );
}
