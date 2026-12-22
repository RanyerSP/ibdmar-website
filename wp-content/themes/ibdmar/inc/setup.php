<?php
/**
 * Configuração básica do tema: theme supports, menus e tamanhos de imagem.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );

	register_nav_menus(
		array(
			'primary' => __( 'Menu Principal', 'ibdmar' ),
			'footer'  => __( 'Menu do Rodapé', 'ibdmar' ),
		)
	);

	// 'ibdmar-card' (464x180) e 'ibdmar-card-wide' (728x360) saíram em
	// 2026-09-28: eram cortados (crop=true) e as imagens de conteúdo agora
	// passam pela moldura de imagem inteira (inc/moldura.php), com os
	// tamanhos padrão do WP, sem corte, via srcset.
	//
	// 2026-09-17: capas de Livro (.ibdmar-book-card__media) usavam 'medium'
	// (300px no lado maior) — menor que a caixa exibida, esticado por
	// object-fit:cover. Tamanho dedicado em 2x (nítido em tela retina),
	// 2:3 (mesma proporção real das capas, ver publicacoes.css) em vez do
	// 680x600 anterior, que achatava a capa demais.
	// Largura 670 (não 680): a capa mais estreita das 8 reais de hoje tem só
	// 679px de origem — 680 ficava 1px acima disso e o WP pulava esse
	// tamanho pra essa capa em vez de gerar (sem upscale por padrão).
	//
	// (2026-10-27) O recorte 'ibdmar-book-cover' (670x1005, crop) saiu. Sendo
	// o único tamanho 2:3 exato, ele nunca tinha outro tamanho com a mesma
	// proporção para formar um srcset: o Catálogo baixava o mesmo PNG pesado
	// em qualquer tela. page-livros.php passou a usar os tamanhos sem corte,
	// com srcset e sizes (o enquadramento 3:4 é do CSS). No lugar dele, um
	// tamanho sem corte de 400px de largura (altura livre): o card tem 342px
	// no computador, e entre o 'medium' (212px numa capa 2:3) e o 'large'
	// (724px) não havia nada. Vale para toda imagem enviada daqui em diante
	// (entra no srcset de qualquer uma); para as capas que já existiam, o
	// pós-deploy gera o tamanho (migração 'capas-livros-tamanhos', em
	// inc/pos-deploy.php).
	add_image_size( 'ibdmar-400', 400, 0, false );
}
add_action( 'after_setup_theme', 'ibdmar_setup' );

/**
 * 2026-09-09 (pedido do Ranyer): Título do Site/Slogan (Configurações > Geral)
 * estavam com "homologacaoibdmar" — sobra de quando o banco foi sincronizado
 * de/para homolog (ver [[ibdmar_process_rules]], recipe de sync Local<->
 * homolog de 2026-08-29). Em vez de corrigir só a linha do banco (o que
 * exigiria SSH+wp-cli escrevendo direto no banco de produção — ação
 * bloqueada pelo classificador de permissão do Claude Code, e por bom
 * motivo: escrita direta em banco de produção não passa por git diff nem
 * tem revert fácil), o valor é fixado aqui no código via
 * pre_option_blogname/blogdescription. Vantagens: sobe pelo mesmo pipeline
 * git+rsync já aprovado, fica idêntico em Local/homolog/produção sem
 * depender de sync manual de banco, e não corre o risco de "esquecer de
 * trocar" de novo no próximo ambiente.
 * Trade-off avisado ao Ranyer: o campo em Configurações > Geral continua
 * existindo e "salva" normalmente no wp-admin, mas o valor ali passa a ser
 * cosmético — o que aparece no site sempre vem deste filtro, não do banco.
 * Se um dia quiserem voltar a editar pelo wp-admin, é só remover este bloco.
 */
add_filter(
	'pre_option_blogname',
	function () {
		return 'IBDMAR | BILOS';
	}
);
// Desde 2026-10-09 passa pela tradução do tema: o título da aba na página
// inicial ("IBDMAR | BILOS – <descrição>") saía em português nos quatro
// idiomas. O texto do tema só é carregado no gancho 'wp' (ver
// ibdmar_load_textdomain(), abaixo); antes dele, e na API, sai em português.
add_filter(
	'pre_option_blogdescription',
	function () {
		return __( 'Instituto Brasileiro de Direito do Mar', 'ibdmar' );
	}
);

/**
 * Loaded on 'wp' (not 'after_setup_theme'/'init') on purpose: Polylang only
 * finalizes which language the current URL maps to once the main query has
 * been parsed, which happens later than theme setup/init. Loading the
 * textdomain any earlier reads get_locale() before Polylang has switched it,
 * so it silently loads (or fails to load) the wrong/default locale for the
 * whole request. Confirmed empirically — 'init' was still too early.
 */
function ibdmar_load_textdomain() {
	load_theme_textdomain( 'ibdmar', get_template_directory() . '/languages' );
}
add_action( 'wp', 'ibdmar_load_textdomain' );

/**
 * 2026-10-21 (SEO): /noticias/page/2/, /page/3/... tinham <link
 * rel="canonical"> apontando pra /noticias/ — o canônico do WP para páginas
 * só conta a paginação interna do conteúdo (<!--nextpage-->, var 'page') e a
 * de comentários, não a 'paged' que a listagem de page-noticias.php usa
 * (paginate_links() gera /page/N/, que a regra de reescrita das páginas
 * converte em 'paged'). Resultado: o Google tratava cada página da listagem
 * como cópia da primeira e podia deixar de seguir as notícias mais antigas.
 * Aqui a página N > 1 passa a ser canônica de si mesma.
 * Reconhece o modelo atribuído (inclui as traduções do Polylang, que têm
 * slug próprio) e, por garantia, a página de slug 'noticias' sem modelo
 * (a hierarquia do WP também a abre com page-noticias.php).
 */
add_filter( 'get_canonical_url', 'ibdmar_canonical_paginacao_noticias', 10, 2 );
function ibdmar_canonical_paginacao_noticias( $url, $post ) {
	if ( ! $url || ! ( $post instanceof WP_Post ) || 'page' !== $post->post_type ) {
		return $url;
	}
	// Só na própria requisição da listagem — get_canonical_url também roda
	// para outros posts (ex.: og:url, REST), onde 'paged' não se aplica.
	if ( ! is_page( $post->ID ) ) {
		return $url;
	}
	if ( ! ibdmar_e_pagina_noticias( $post ) ) {
		return $url;
	}
	$paged = (int) get_query_var( 'paged' );
	if ( $paged < 2 ) {
		return $url;
	}
	// Separa uma eventual query string pra pôr /page/N/ no caminho, não nela.
	$partes = explode( '?', $url, 2 );
	$url    = user_trailingslashit( trailingslashit( $partes[0] ) . 'page/' . $paged, 'paged' );
	return isset( $partes[1] ) ? $url . '?' . $partes[1] : $url;
}

/**
 * A página da listagem de notícias: o modelo page-noticias.php (inclui as
 * traduções do Polylang, que têm slug próprio) ou, por garantia, a página de
 * slug 'noticias' sem modelo, que a hierarquia do WP também abre com ele.
 */
function ibdmar_e_pagina_noticias( $post ) {
	return $post instanceof WP_Post
		&& 'page' === $post->post_type
		&& ( 'page-noticias.php' === get_page_template_slug( $post )
			|| ( '' === get_page_template_slug( $post ) && 'noticias' === $post->post_name ) );
}

/** Categoria escolhida nos chips da listagem de notícias ('' = todas). */
function ibdmar_noticias_categoria_ativa() {
	return isset( $_GET['categoria_noticia'] ) ? sanitize_title( wp_unslash( $_GET['categoria_noticia'] ) ) : '';
}

/** Página da listagem pedida: /page/N/ ou, nos links antigos, ?pagina=N. */
function ibdmar_noticias_pagina_atual() {
	$paged = (int) get_query_var( 'paged' );
	if ( ! $paged && isset( $_GET['pagina'] ) ) {
		$paged = absint( $_GET['pagina'] );
	}
	return max( 1, $paged );
}

/**
 * A consulta da listagem de notícias (6 por página, filtro por categoria),
 * feita uma vez por requisição: ibdmar_noticias_pagina_inexistente() a usa
 * antes de escolher o modelo, e page-noticias.php reaproveita o resultado.
 */
function ibdmar_noticias_query() {
	static $query = null;

	if ( null === $query ) {
		$args = array(
			'post_type'           => 'noticia',
			'posts_per_page'      => 6,
			'paged'               => ibdmar_noticias_pagina_atual(),
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
		);

		$categoria = ibdmar_noticias_categoria_ativa();
		if ( $categoria ) {
			$args['tax_query'] = array(
				array(
					'taxonomy' => 'categoria_noticia',
					'field'    => 'slug',
					'terms'    => $categoria,
				),
			);
		}

		$query = new WP_Query( $args );
	}

	return $query;
}

/**
 * Página da listagem além da última (2026-12-22, revisão do site):
 * /noticias/page/99/ respondia 200 com "Nenhuma notícia encontrada nesta
 * categoria", e cada número inventado virava uma página "válida" e fina para
 * os buscadores. Agora dá 404. A página 1 continua 200 mesmo vazia (categoria
 * ainda sem notícia, idioma sem tradução).
 *
 * Em template_redirect, antes de o WP escolher o modelo: com o set_404() ele
 * já abre o 404.php.
 */
add_action( 'template_redirect', 'ibdmar_noticias_pagina_inexistente', 1 );
function ibdmar_noticias_pagina_inexistente() {
	if ( ! is_page() || ! ibdmar_e_pagina_noticias( get_queried_object() ) ) {
		return;
	}

	$pagina = ibdmar_noticias_pagina_atual();
	if ( $pagina < 2 || $pagina <= (int) ibdmar_noticias_query()->max_num_pages ) {
		return;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}

/**
 * Data de publicação de notícia/post por extenso, no formato do idioma
 * (2026-12-22, revisão do site).
 *
 * get_the_date() usa o date_format do site, um só para todos os idiomas: em
 * homolog é 'F j, Y' e saía "outubro 1, 2026" em português, espanhol e
 * francês. O formato aqui é traduzível, como o dos eventos (single-evento.php):
 * em pt "1 de outubro de 2026", en "October 1, 2026", fr "1 octobre 2026".
 *
 * @param int|WP_Post|null $post Post; o atual se vazio.
 * @return string Data já no idioma; vazio se o post não existir.
 */
function ibdmar_data_publicacao( $post = null ) {
	$ibdmar_ts = get_post_timestamp( $post );
	if ( ! $ibdmar_ts ) {
		return '';
	}
	/* translators: formato da data de publicação de notícia, nas letras de date() do PHP ('\' antes de cada letra literal). Ex. em pt: 1 de outubro de 2026. */
	return wp_date( _x( 'j \d\e F \d\e Y', 'formato de data de notícia', 'ibdmar' ), $ibdmar_ts );
}

/**
 * Descrição (meta description e og:description) das páginas montadas pelo
 * modelo, sem texto no editor (2026-12-22, revisão do site).
 *
 * O header.php usa excerpt → ACF 'resumo' → texto do editor. Instituto, Rede,
 * Estatuto, Livros, Podcast, Vídeos, Parceiros, Associados e os eventos têm o
 * editor vazio (o texto vem de campos ACF ou do próprio modelo) e saíam todos
 * com a descrição genérica do instituto. Aqui sai o texto de abertura de cada
 * uma; as frases do modelo são as mesmas da página, já traduzidas nos .po.
 * Evento: título · período · local, que dispensam tradução.
 *
 * @param WP_Post|null $post Conteúdo consultado; null fora de conteúdo único.
 * @return string Texto sem HTML; '' para cair na descrição genérica.
 */
function ibdmar_meta_descricao_modelo( $post ) {
	$ibdmar_acf = function_exists( 'get_field' );

	if ( is_post_type_archive( 'evento' ) ) {
		return __( 'Congressos e eventos do IBDMAR sobre o Direito do Mar: programação, documentos e fotos de cada edição.', 'ibdmar' );
	}
	if ( ! $post instanceof WP_Post ) {
		return '';
	}

	if ( 'evento' === $post->post_type ) {
		$ibdmar_partes = array( get_the_title( $post ) );
		if ( $ibdmar_acf && function_exists( 'ibdmar_evento_periodo' ) ) {
			$ibdmar_partes[] = ibdmar_evento_periodo( (string) get_field( 'data_inicio', $post->ID ), (string) get_field( 'data_fim', $post->ID ) );
		}
		if ( $ibdmar_acf ) {
			$ibdmar_partes[] = (string) get_field( 'local', $post->ID );
		}
		return implode( ' · ', array_filter( array_map( 'trim', $ibdmar_partes ) ) );
	}

	if ( 'page' !== $post->post_type ) {
		return '';
	}

	// Texto de abertura vindo de campo ACF da própria página.
	$ibdmar_campos = array(
		'page-instituto.php' => 'quem_somos_texto',
		'page-rede.php'      => 'sobre_rede_texto',
		'page-estatuto.php'  => 'estatuto_intro_texto',
	);
	// Frase de abertura escrita no modelo (a mesma da página).
	$ibdmar_frases = array(
		'page-livros.php'     => __( 'Obras publicadas e apoiadas pelo IBDMAR sobre o Direito do Mar e temas correlatos.', 'ibdmar' ),
		'page-podcast.php'    => __( 'Conversas sobre o Direito do Mar, os oceanos e a Amazônia Azul com pesquisadores e convidados especiais.', 'ibdmar' ),
		'page-videos.php'     => __( 'Palestras, debates e aulas abertas do IBDMAR, publicados no canal do Instituto no YouTube.', 'ibdmar' ),
		'page-parceiros.php'  => __( 'Instituições, empresas e organizações que colaboram com o IBDMAR na produção e difusão do Direito do Mar.', 'ibdmar' ),
		'page-associados.php' => __( 'Associe-se ao IBDMAR: conheça os benefícios e como fazer parte do instituto.', 'ibdmar' ),
	);

	$ibdmar_modelo = get_page_template_slug( $post );
	if ( isset( $ibdmar_campos[ $ibdmar_modelo ] ) && $ibdmar_acf ) {
		return (string) get_field( $ibdmar_campos[ $ibdmar_modelo ], $post->ID );
	}
	return isset( $ibdmar_frases[ $ibdmar_modelo ] ) ? $ibdmar_frases[ $ibdmar_modelo ] : '';
}

/**
 * Sem "adivinhar" endereço em 404 (2026-12-22, revisão do site).
 *
 * Num 404, o redirect_canonical() do WordPress procura um post cujo slug
 * COMECE com o fim do endereço e manda para lá com 301. Aqui isso levava
 * /eventos/ para o benefício de associado "Eventos" (e dali para
 * /associados/), /memorial/ para a versão francesa de um dos memoriais e
 * /instit/ para o painel /administrativo/institucional/. Endereço errado
 * passa a dar 404. Os redirecionamentos que valem estão escritos: links do
 * Drupal (mu-plugin, ibdmar_redirecionar_links_drupal), CPTs sem página
 * (inc/post-types.php), slugs trocados (wp_old_slug_redirect, do WP) e o
 * /eventos/ abaixo.
 */
add_filter( 'do_redirect_guess_404_permalink', '__return_false' );

/**
 * /eventos/ (no plural, como o título da página) → arquivo de eventos, que
 * fica em /evento/. Também com o prefixo de idioma (/en/eventos/...).
 * Prioridade 5, como os links do Drupal: antes do redirect_canonical (10).
 */
add_action( 'template_redirect', 'ibdmar_redirecionar_eventos_plural', 5 );
function ibdmar_redirecionar_eventos_plural() {
	if ( ! is_404() ) {
		return;
	}

	$caminho = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
	if ( ! preg_match( '#^/(?:[a-z]{2}/)?eventos/?$#', $caminho ) ) {
		return;
	}

	$destino = get_post_type_archive_link( 'evento' );
	if ( $destino ) {
		wp_safe_redirect( $destino, 301, 'IBDMAR' );
		exit;
	}
}

/**
 * Título do arquivo de eventos traduzido (2026-10-26). O rótulo do tipo vem
 * do mu-plugin em português, e /en/evento/, /es/evento/ e /fr/evento/ saíam
 * com <title> e og:title "Eventos". A frase já está nos .po do tema.
 */
add_filter( 'post_type_archive_title', 'ibdmar_titulo_arquivo_evento', 10, 2 );
function ibdmar_titulo_arquivo_evento( $titulo, $post_type ) {
	return 'evento' === $post_type ? __( 'Eventos', 'ibdmar' ) : $titulo;
}

/**
 * Canonical da página inicial e do arquivo de eventos (2026-10-26). O
 * WordPress só põe <link rel="canonical"> em post e página; a Home de cada
 * idioma e /evento/ (com ?ano_evento= ou não) ficavam sem nenhum.
 */
add_action( 'wp_head', 'ibdmar_canonical_home_e_eventos', 5 );
function ibdmar_canonical_home_e_eventos() {
	if ( is_singular() || is_paged() ) {
		return;
	}
	if ( is_front_page() ) {
		$url = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
	} elseif ( is_post_type_archive( 'evento' ) ) {
		$url = get_post_type_archive_link( 'evento' );
	} else {
		return;
	}
	if ( $url ) {
		echo '<link rel="canonical" href="' . esc_url( $url ) . '" />' . "\n";
	}
}

/**
 * O feed principal (/feed/), anunciado em toda página pelo
 * automatic-feed-links, só olhava o tipo 'post', que o site não usa: saía
 * vazio. Passa a trazer as notícias (2026-10-26).
 */
add_action( 'pre_get_posts', 'ibdmar_feed_com_noticias' );
function ibdmar_feed_com_noticias( $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_feed() ) {
		return;
	}
	if ( $query->is_singular() || $query->is_post_type_archive() || $query->is_tax() || $query->is_category() || $query->is_tag() || $query->is_author() || $query->is_search() || $query->is_comment_feed() ) {
		return;
	}
	$query->set( 'post_type', array( 'post', 'noticia' ) );
}
