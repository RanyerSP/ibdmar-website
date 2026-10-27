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
	$e_noticias = 'page-noticias.php' === get_page_template_slug( $post )
		|| ( '' === get_page_template_slug( $post ) && 'noticias' === $post->post_name );
	if ( ! $e_noticias ) {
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
