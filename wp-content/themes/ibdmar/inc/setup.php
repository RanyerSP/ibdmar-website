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
	add_image_size( 'ibdmar-book-cover', 670, 1005, true );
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
