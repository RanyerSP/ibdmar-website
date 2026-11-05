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

/**
 * Preload das 2 fontes usadas em toda página (subconjunto latin, estilo
 * normal) — sem isso o navegador só descobre que precisa delas depois de
 * baixar e ler o fonts.css, e o texto troca de Arial pra fonte certa mais
 * tarde (efeito de "pulo" visível no celular). As demais variações (itálico,
 * latin-ext) continuam sob demanda. Ver assets/css/fonts.css.
 */
function ibdmar_preload_fonts() {
	foreach ( array( 'open-sans-latin-wght-normal', 'montserrat-latin-wght-normal' ) as $ibdmar_font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_template_directory_uri() . '/assets/fonts/' . $ibdmar_font . '.woff2' )
		);
	}
}
add_action( 'wp_head', 'ibdmar_preload_fonts', 1 );

function ibdmar_enqueue_assets() {
	$css_files = array(
		'ibdmar-fonts'  => '/assets/css/fonts.css',
		'ibdmar-tokens' => '/assets/css/tokens.css',
		'ibdmar-base'   => '/assets/css/base.css',
		// Moldura de imagem inteira (inc/moldura.php): usada no site e na
		// pré-visualização de upload do painel, por isso fica na lista comum.
		'ibdmar-moldura' => '/assets/css/moldura.css',
	);

	// Painel Administrativo (page-admin-login.php/page-admin-dashboard.php) é
	// um shell próprio, sem header.php/footer.php do site público — carrega
	// só tokens/base + o CSS dele mesmo, sem nav.js/newsletter.js.
	// page-login.php NÃO entra aqui (mudou 2026-08-15, alinhando com o Figma
	// real node 460:305): usa o chrome público normal, mesmo padrão das
	// outras páginas internas — ver o bloco $ibdmar_subpage_templates abaixo.
	if ( is_page_template( array( 'page-admin-login.php', 'page-admin-dashboard.php', 'page-admin-noticias.php', 'page-admin-noticia-form.php', 'page-admin-publicacoes.php', 'page-admin-publicacao-form.php', 'page-admin-podcast.php', 'page-admin-podcast-form.php', 'page-admin-eventos.php', 'page-admin-evento-form.php', 'page-admin-rede.php', 'page-admin-rede-form.php', 'page-admin-associados.php', 'page-admin-associado-form.php', 'page-admin-mensagens.php', 'page-admin-mensagem-form.php', 'page-admin-institucional.php', 'page-admin-institucional-form.php', 'page-admin-newsletter.php' ) ) ) {
		$css_files['ibdmar-administrativo'] = '/assets/css/administrativo.css';
		$last_handle = null;
		foreach ( $css_files as $handle => $path ) {
			wp_enqueue_style( $handle, get_template_directory_uri() . $path, $last_handle ? array( $last_handle ) : array(), ibdmar_asset_version( $path ) );
			$last_handle = $handle;
		}

		// Pré-visualização da imagem escolhida nos formulários (capa, avatar,
		// logo, galeria…). Só nas telas de formulário — as listagens não têm
		// campo de arquivo. Ver assets/js/admin-upload-preview.js.
		$ibdmar_admin_form_templates = array(
			'page-admin-noticia-form.php',
			'page-admin-publicacao-form.php',
			'page-admin-podcast-form.php',
			'page-admin-evento-form.php',
			'page-admin-rede-form.php',
			'page-admin-associado-form.php',
			'page-admin-institucional-form.php',
		);
		// Guarda o que foi digitado enquanto a pessoa preenche e avisa
		// antes de sair sem salvar. Ver assets/js/admin-form-guard.js.
		// (2026-10-21) Carregado também nas listagens (e no detalhe de
		// Mensagem), mas lá só em modo 'somenteLimpar': o salvamento bem
		// sucedido costuma cair na lista, e é ali que o rascunho do
		// formulário recém-salvo precisa ser apagado. Nesse modo o script
		// não vigia formulário nem avisa ao sair.
		$ibdmar_admin_guard_formulario = is_page_template( $ibdmar_admin_form_templates );
		if ( ! is_page_template( 'page-admin-login.php' ) ) {
			wp_enqueue_script(
				'ibdmar-admin-form-guard',
				get_template_directory_uri() . '/assets/js/admin-form-guard.js',
				array(),
				ibdmar_asset_version( '/assets/js/admin-form-guard.js' ),
				true
			);
			wp_localize_script(
				'ibdmar-admin-form-guard',
				'ibdmarFormGuard',
				array(
					'somenteLimpar' => $ibdmar_admin_guard_formulario ? '' : '1',
					'aviso'     => __( 'Você tem alterações nesta tela que não chegaram a ser salvas', 'ibdmar' ),
					'restaurar' => __( 'Restaurar o que eu havia digitado', 'ibdmar' ),
					'descartar' => __( 'Descartar', 'ibdmar' ),
					'agora'     => __( 'agora há pouco', 'ibdmar' ),
					/* translators: %s: número de minutos. */
					'minutos'   => __( 'há %s minutos', 'ibdmar' ),
					/* translators: %s: número de horas. */
					'horas'     => __( 'há %s horas', 'ibdmar' ),
					/* translators: %s: número de dias. */
					'dias'      => __( 'há %s dias', 'ibdmar' ),
				)
			);
		}

		// (2026-11-01) Máscaras de CPF e telefone no formulário de Associado —
		// o único do painel com esses dois campos. Ver
		// assets/js/form-mascaras.js.
		if ( is_page_template( 'page-admin-associado-form.php' ) ) {
			wp_enqueue_script(
				'ibdmar-form-mascaras',
				get_template_directory_uri() . '/assets/js/form-mascaras.js',
				array(),
				ibdmar_asset_version( '/assets/js/form-mascaras.js' ),
				true
			);
		}

		if ( $ibdmar_admin_guard_formulario ) {
			wp_enqueue_script(
				'ibdmar-admin-upload-preview',
				get_template_directory_uri() . '/assets/js/admin-upload-preview.js',
				array(),
				ibdmar_asset_version( '/assets/js/admin-upload-preview.js' ),
				true
			);
			wp_localize_script(
				'ibdmar-admin-upload-preview',
				'ibdmarUploadPreview',
				array(
					// Teto real deste servidor: o JS avisa antes de enviar, em
					// vez de o arquivo sumir em silêncio no upload.
					'maxUpload'       => wp_max_upload_size(),
					// Teto do envio inteiro (soma dos arquivos): acima dele o
					// PHP descarta o formulário e a tela fica em branco
					// (2026-10-21).
					'postMax'         => wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) ),
					/* translators: 1: soma dos arquivos escolhidos, 2: limite do servidor por envio. */
					'avisoEnvio'      => __( 'Os arquivos escolhidos somam %s e o servidor aceita no máximo %s por envio. Envie menos arquivos de cada vez ou reduza as imagens.', 'ibdmar' ),
					'novaImagem'      => __( 'Nova imagem — ainda não salva', 'ibdmar' ),
					'novasImagens'    => __( 'Novas imagens — ainda não salvas', 'ibdmar' ),
					'arquivos'        => __( 'arquivos', 'ibdmar' ),
					'selecionado'     => __( 'Arquivo escolhido (ainda não salvo)', 'ibdmar' ),
					'removida'        => __( 'Seleção cancelada. A imagem salva foi mantida.', 'ibdmar' ),
					'verInteira'      => __( 'Ver imagem inteira', 'ibdmar' ),
					'verRecorte'      => __( 'Ver só o recorte', 'ibdmar' ),
					'naoImagem'       => __( 'Esse arquivo não é uma imagem. Envie JPG, PNG ou WebP.', 'ibdmar' ),
					'algunsRecusados' => __( 'Alguns arquivos foram ignorados por não serem imagens.', 'ibdmar' ),
					'avisoOk'         => __( 'Tamanho e proporção adequados para este espaço.', 'ibdmar' ),
					'avisoPequena'    => __( 'A imagem tem %s e o site precisa de pelo menos %s — vai sair borrada.', 'ibdmar' ),
					'avisoCorte'      => __( 'O recorte do site vai descartar cerca de %s da imagem. Confira em "Ver imagem inteira" se nada importante sai.', 'ibdmar' ),
					'avisoMenor'      => __( 'A imagem tem só %s. Para não ficar borrada, o site vai mostrá-la menor que o espaço, centralizada. Para ocupar o espaço todo, envie pelo menos %s.', 'ibdmar' ),
					'avisoSuave'      => __( 'A imagem tem %s: fica nítida em computador, mas um pouco suave em celular. Ideal: %s ou maior.', 'ibdmar' ),
					'avisoOkInteira'  => __( 'Boa resolução para este espaço. A imagem aparece inteira, sem cortes.', 'ibdmar' ),
					'avisoPeso'       => __( 'O arquivo tem %s. Acima de 2 MB a página fica lenta no celular.', 'ibdmar' ),
					'avisoTeto'       => __( 'O arquivo tem %s e o servidor aceita no máximo %s. Reduza a imagem antes de salvar — do jeito que está, ela não será enviada.', 'ibdmar' ),
				)
			);
		}
		return;
	}

	$css_files['ibdmar-header'] = '/assets/css/header.css';
	$css_files['ibdmar-footer'] = '/assets/css/footer.css';
	$css_files['ibdmar-cookie-consent'] = '/assets/css/cookie-consent.css';

	// (2026-10-21) Telas que caem nos templates genéricos: single.php (post
	// nativo, anexo e, para a equipe, rascunho de CPT sem single-*.php) usa o
	// mesmo layout de artigo de single-noticia.php e saía sem CSS nenhum,
	// porque noticias.css só carregava para o CPT 'noticia'; a listagem do
	// index.php (busca, arquivos do post nativo) usa a seção/título das
	// subpáginas e a paginação de Notícias.
	$ibdmar_single_generico = is_single() && ! is_singular( array( 'noticia', 'evento', 'memorial', 'publicacao' ) );
	$ibdmar_lista_generica  = ! is_singular() && ! is_front_page() && ! is_404() && ! is_post_type_archive( 'evento' );

	if ( is_front_page() || is_page_template( array( 'page-noticias.php', 'page-videos.php' ) ) || is_singular( 'noticia' ) || $ibdmar_single_generico ) {
		// home.css também define o card de notícia (.ibdmar-card-noticia*),
		// reaproveitado na listagem de Notícias e nas "relacionadas" do artigo,
		// e o card de vídeo (.ibdmar-video-card*), reaproveitado pela tela de
		// Vídeos (page-videos.php, 2026-11-01).
		$css_files['ibdmar-home'] = '/assets/css/home.css';
	}

	$ibdmar_subpage_templates = array( 'page-instituto.php', 'page-estatuto.php', 'page-parceiros.php', 'page-noticias.php', 'page-rede.php', 'page-associados.php', 'page-livros.php', 'page-podcast.php', 'page-videos.php', 'page-login.php', 'page-legal.php', 'page-cadastro.php', 'page-minha-area.php', 'page-esqueci-senha.php', 'page-nova-senha.php' );
	// 2026-10-21: is_404() — 404.php usa o mesmo hero/seção das subpáginas.
	if ( is_page_template( $ibdmar_subpage_templates ) || is_post_type_archive( 'evento' ) || is_singular( array( 'evento', 'memorial' ) ) || is_404() || $ibdmar_lista_generica ) {
		// subpage-hero.php (breadcrumb + título sobre foto) é usado pelas
		// páginas de listagem e pela Galeria do Evento — mas não pelas telas
		// de artigo/livro/episódio individuais (breadcrumb simples, sem foto).
		$css_files['ibdmar-subpage'] = '/assets/css/subpage.css';
	}

	if ( is_page_template( 'page-noticias.php' ) || is_singular( 'noticia' ) || $ibdmar_single_generico || $ibdmar_lista_generica ) {
		$css_files['ibdmar-noticias'] = '/assets/css/noticias.css';
	}

	if ( is_page_template( array( 'page-livros.php', 'page-podcast.php', 'page-videos.php' ) ) || is_singular( 'publicacao' ) ) {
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

	// Mapa do rodapé: só cria o iframe do Google Maps depois do aceite de
	// cookies ou do clique em "Ver mapa" (LGPD). Ver assets/js/mapa.js.
	wp_enqueue_script(
		'ibdmar-mapa',
		get_template_directory_uri() . '/assets/js/mapa.js',
		array(),
		ibdmar_asset_version( '/assets/js/mapa.js' ),
		true
	);

	// (2026-11-05) Lupa da galeria — só na página de um congresso, que é a
	// única tela com a grade de fotos. Ver assets/js/galeria.js.
	if ( is_singular( 'evento' ) ) {
		wp_enqueue_script(
			'ibdmar-galeria',
			get_template_directory_uri() . '/assets/js/galeria.js',
			array(),
			ibdmar_asset_version( '/assets/js/galeria.js' ),
			true
		);
		wp_localize_script(
			'ibdmar-galeria',
			'ibdmarGaleria',
			array(
				'galeria'  => __( 'Galeria de fotos', 'ibdmar' ),
				'fechar'   => __( 'Fechar', 'ibdmar' ),
				'anterior' => __( 'Foto anterior', 'ibdmar' ),
				'proxima'  => __( 'Próxima foto', 'ibdmar' ),
			)
		);
	}

	// (2026-11-01) Máscaras de CPF e telefone — só nas duas telas que têm
	// esses campos. Ver assets/js/form-mascaras.js.
	if ( is_page_template( array( 'page-cadastro.php', 'page-minha-area.php' ) ) ) {
		wp_enqueue_script(
			'ibdmar-form-mascaras',
			get_template_directory_uri() . '/assets/js/form-mascaras.js',
			array(),
			ibdmar_asset_version( '/assets/js/form-mascaras.js' ),
			true
		);
	}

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
			// (2026-10-21) Confirmação em duas etapas (double opt-in): o
			// endpoint só cria a inscrição pendente e manda um e-mail com o
			// link de confirmação. "Inscrição confirmada!" aqui dizia que já
			// estava tudo certo, e quem não abrisse o e-mail nunca entraria
			// na lista. O aviso de confirmada/link vencido, depois do clique
			// no e-mail, fica em front-page.php.
			'success'   => __( 'Quase lá! Enviamos um link para o seu e-mail. Clique nele para confirmar a inscrição — se não encontrar a mensagem, confira a caixa de spam.', 'ibdmar' ),
			'error'     => __( 'Não foi possível concluir a inscrição. Tente novamente.', 'ibdmar' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ibdmar_enqueue_assets' );

/**
 * Atributo style dos heroes com foto de fundo (Home e páginas internas).
 *
 * Define --ibdmar-hero-bg (foto original, usada no tablet/desktop) e, quando
 * existe, --ibdmar-hero-bg-mobile: versão "<nome>-mobile.webp" da mesma
 * foto, recortada no centro e bem mais leve (ex.: Home 2,4 MB → ~190 KB),
 * usada abaixo de 768px (ver home.css e subpage.css). Adicionado 2026-09-23:
 * antes o celular baixava a foto panorâmica inteira (até 3840px de largura)
 * pra mostrar só uma fatia do meio dela.
 *
 * Sem a versão -mobile.webp o celular volta a usar a original (continua
 * funcionando, só mais pesado).
 *
 * Define também --ibdmar-hero-bg-set (adicionado 2026-09-29): o MESMO recorte
 * do desktop em WebP, quando existe um "<nome>.webp" ao lado do JPG. WebP
 * comprime foto bem melhor que JPEG na mesma qualidade visual (Home:
 * 2,4 MB → 1,5 MB; Notícias 1,1 MB → 731 KB; Rede 561 KB → 300 KB), e o
 * home.css/subpage.css só usam essa variável dentro de um @supports — quem
 * não suporta image-set() continua recebendo o JPG da linha de cima.
 * O valor cai no próprio JPG quando não há WebP (ex.: subpage-hero-eventos,
 * cujo WebP ficou MAIOR que o JPEG e por isso não foi gerado), pra a
 * variável nunca ficar indefinida dentro do @supports.
 *
 * E --ibdmar-hero-bg-desktop (adicionado 2026-09-29): "<nome>-desktop.webp",
 * a mesma foto reduzida para 1920px de largura. Existia um buraco entre as
 * duas pontas: abaixo de 768px o celular recebia a versão leve, mas de 768px
 * pra cima TODO MUNDO baixava o arquivo de 3000–3840px, inclusive um
 * notebook comum de 1366 ou 1920px, que não tem como mostrar aquilo.
 * 1920px cobre a maioria das telas de trabalho e pesa bem menos (Home
 * 1,5 MB → 381 KB; Notícias 731 KB → 291 KB). Quem tem tela maior ou
 * retina continua recebendo o arquivo grande — ver a media query em
 * home.css/subpage.css, que é onde essa escolha acontece.
 *
 * Ao trocar uma foto de hero, gerar as TRÊS versões junto: "<nome>.webp"
 * (mesmas dimensões), "<nome>-desktop.webp" (1920px de largura) e
 * "<nome>-mobile.webp" — todas em qualidade 88.
 *
 * @param string $image Nome do arquivo em assets/images/ (ex.: 'hero-home.jpg').
 * @return string Valor pronto pra style="", já escapado.
 */
function ibdmar_hero_bg_style( $image ) {
	$dir = get_template_directory() . '/assets/images/';
	$uri = IBDMAR_THEME_URI . '/assets/images/';

	$original = sprintf( "url('%s')", esc_url( $uri . $image ) );
	$style    = sprintf( '--ibdmar-hero-bg: %s;', $original );

	$mobile = preg_replace( '/\.(jpe?g|png)$/i', '-mobile.webp', $image );
	if ( $mobile !== $image && file_exists( $dir . $mobile ) ) {
		$style .= sprintf( " --ibdmar-hero-bg-mobile: url('%s');", esc_url( $uri . $mobile ) );
	}

	$webp = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $image );
	if ( $webp !== $image && file_exists( $dir . $webp ) ) {
		$style .= sprintf(
			" --ibdmar-hero-bg-set: image-set(url('%s') type('image/webp'), %s type('image/jpeg'));",
			esc_url( $uri . $webp ),
			$original
		);
	} else {
		$style .= sprintf( ' --ibdmar-hero-bg-set: %s;', $original );
	}

	// Sem o arquivo de 1920px a variável fica indefinida de propósito: o
	// var() do CSS cai sozinho no --ibdmar-hero-bg-set (foto grande), que é
	// o comportamento de antes. Nada quebra, só não economiza.
	$desktop = preg_replace( '/\.(jpe?g|png)$/i', '-desktop.webp', $image );
	if ( $desktop !== $image && file_exists( $dir . $desktop ) ) {
		$style .= sprintf(
			" --ibdmar-hero-bg-desktop: image-set(url('%s') type('image/webp'), %s type('image/jpeg'));",
			esc_url( $uri . $desktop ),
			$original
		);
	}

	return esc_attr( $style );
}

/**
 * 2026-10-21 (performance/LCP): na Home, o maior elemento da primeira tela
 * é a foto do hero — e ela é fundo de CSS (--ibdmar-hero-bg*, ver
 * ibdmar_hero_bg_style() acima), que o navegador só descobre depois de
 * baixar e aplicar home.css. Um <link rel="preload"> no <head> adianta esse
 * download para o início da página.
 *
 * Um preload por variante, cada um com o MESMO media query que home.css usa
 * para escolher a foto — o navegador só baixa a que casa com a tela atual
 * (preload com media que não casa é ignorado):
 *  - até 767px: "<nome>-mobile.webp";
 *  - 768–1920px em tela comum, ou 768–960px em qualquer densidade:
 *    "<nome>-desktop.webp" (1920px);
 *  - o resto (tela maior, ou retina acima de 960px): "<nome>.webp".
 * Só entra a variante cujo arquivo existe (mesma regra do PHP que monta as
 * variáveis). Safari 14–16 entende WebP mas não o image-set() com type() —
 * lá o CSS usa o JPG e o preload do WebP (desktop) sai desperdiçado; o
 * mobile não tem esse problema (home.css usa o -mobile.webp direto).
 * Ao trocar o media query em home.css, trocar aqui junto.
 */
add_action( 'wp_head', 'ibdmar_preload_hero_home', 1 );
function ibdmar_preload_hero_home() {
	if ( ! is_front_page() ) {
		return;
	}
	$dir   = get_template_directory() . '/assets/images/';
	$uri   = IBDMAR_THEME_URI . '/assets/images/';
	$image = 'hero-home.jpg'; // o mesmo de template-parts/sections/hero-home.php

	$variantes = array(
		array(
			'file'  => preg_replace( '/\.(jpe?g|png)$/i', '-mobile.webp', $image ),
			'media' => '(max-width: 767px)',
		),
		array(
			'file'  => preg_replace( '/\.(jpe?g|png)$/i', '-desktop.webp', $image ),
			'media' => '(min-width: 768px) and (max-width: 1920px) and (max-resolution: 1.5dppx), (min-width: 768px) and (max-width: 960px)',
		),
		array(
			'file'  => preg_replace( '/\.(jpe?g|png)$/i', '.webp', $image ),
			'media' => '(min-width: 1921px), (min-width: 961px) and (min-resolution: 1.51dppx)',
		),
	);

	foreach ( $variantes as $variante ) {
		if ( ! file_exists( $dir . $variante['file'] ) ) {
			continue;
		}
		printf(
			'<link rel="preload" as="image" type="image/webp" href="%1$s" media="%2$s" fetchpriority="high">' . "\n",
			esc_url( $uri . $variante['file'] ),
			esc_attr( $variante['media'] )
		);
	}
}

/**
 * Hostinger Reach só depois do aceite de cookies (2026-10-27, LGPD).
 *
 * O plugin Hostinger Reach (e-mail marketing da Hostinger, instalado pelo
 * painel da hospedagem) põe em toda página o
 * https://cdn-reach.hostinger.com/js/embed.js (handle
 * 'hostinger-reach-embed', visto no HTML do homolog em 27/10), carregado
 * antes de qualquer escolha no banner de cookies. É script de terceiro de
 * marketing, e o site nem precisa dele: a newsletter é a do próprio tema
 * (assets/js/newsletter.js, endpoint ibdmar/v1/newsletter do mu-plugin).
 *
 * A tag sai SEMPRE do HTML, e quem a recoloca é o cookie-consent.js, no
 * navegador, só com o aceite completo (ibdmar_cookie_consent=accepted) — o
 * mesmo caminho do mapa do rodapé (mapa.js). Decidir no PHP pelo cookie não
 * serve: com o cache de página (LiteSpeed, ver a migração 'litespeed-cache'
 * em inc/pos-deploy.php e ibdmar_formularios_fora_do_cache()), a página
 * gerada para quem aceitou seria entregue, com o script, a quem não aceitou.
 *
 * Três pontos, do mais cedo ao último recurso: wp_enqueue_scripts com
 * prioridade 100 (depois do plugin, que enfileira na 10), wp_print_scripts e
 * wp_print_footer_scripts (para um enfileiramento tardio, antes de cada
 * impressão) e o script_loader_tag, que apaga a tag se ela ainda chegar a
 * ser impressa. O dns-prefetch do domínio sai junto.
 *
 * Se uma versão futura do plugin passar a depender de configuração inline
 * (<script id="hostinger-reach-embed-js-extra">), ela sai junto com a tag;
 * hoje não existe.
 */
const IBDMAR_REACH_HANDLE = 'hostinger-reach-embed';

add_action( 'wp_enqueue_scripts', 'ibdmar_reach_so_com_aceite', 100 );
add_action( 'wp_print_scripts', 'ibdmar_reach_so_com_aceite', 100 );
add_action( 'wp_print_footer_scripts', 'ibdmar_reach_so_com_aceite', 1 );

/**
 * Tira o script do Reach da fila e o entrega ao cookie-consent.js.
 */
function ibdmar_reach_so_com_aceite() {
	static $entregue = false;

	if ( is_admin() ) {
		return;
	}
	$scripts = wp_scripts();
	if ( ! isset( $scripts->registered[ IBDMAR_REACH_HANDLE ] ) ) {
		return;
	}

	$src = (string) $scripts->registered[ IBDMAR_REACH_HANDLE ]->src;
	wp_dequeue_script( IBDMAR_REACH_HANDLE );
	wp_deregister_script( IBDMAR_REACH_HANDLE );

	// Uma vez por página, e só se o banner de cookies estiver na fila (sem
	// ele, ninguém carregaria o script depois do aceite).
	if ( $entregue || '' === $src || ! wp_script_is( 'ibdmar-cookie-consent', 'enqueued' ) || wp_script_is( 'ibdmar-cookie-consent', 'done' ) ) {
		return;
	}
	$entregue = true;
	wp_add_inline_script(
		'ibdmar-cookie-consent',
		'window.ibdmarScriptsAposAceite = ' . wp_json_encode(
			array(
				array(
					'id'  => IBDMAR_REACH_HANDLE . '-js',
					'src' => esc_url_raw( $src ),
				),
			)
		) . ';',
		'before'
	);
}

add_filter( 'script_loader_tag', 'ibdmar_reach_tag_fora', 10, 2 );

/**
 * Último recurso: a tag do Reach não sai, mesmo enfileirada depois de tudo.
 *
 * @param string $tag    HTML da tag.
 * @param string $handle Handle do script.
 * @return string
 */
function ibdmar_reach_tag_fora( $tag, $handle ) {
	return ( IBDMAR_REACH_HANDLE === $handle && ! is_admin() ) ? '' : $tag;
}

add_filter( 'wp_resource_hints', 'ibdmar_reach_sem_dns_prefetch', 10, 2 );

/**
 * Sem o dns-prefetch/preconnect do domínio do Reach: o navegador consultaria
 * o domínio da Hostinger antes do aceite, mesmo sem baixar o script.
 *
 * @param array  $urls          Endereços do tipo de dica.
 * @param string $relation_type dns-prefetch, preconnect...
 * @return array
 */
function ibdmar_reach_sem_dns_prefetch( $urls, $relation_type ) {
	if ( is_admin() || ! in_array( $relation_type, array( 'dns-prefetch', 'preconnect' ), true ) ) {
		return $urls;
	}
	return array_values(
		array_filter(
			$urls,
			function ( $url ) {
				$href = is_array( $url ) ? (string) ( $url['href'] ?? '' ) : (string) $url;
				return false === strpos( $href, 'cdn-reach.hostinger.com' );
			}
		)
	);
}
