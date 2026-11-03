<?php
/**
 * Custom Post Types e taxonomias — Sprint 5 (Páginas internas).
 *
 * "Notícias" usava o post_type nativo 'post' até 2026-08-12; trocado pro CPT
 * real 'noticia' do backend do Marcelo (mu-plugin ibdmar-cpts.php) — ver
 * ibdmar-project memory. A taxonomia 'categoria_noticia' também não é mais
 * registrada aqui pelo mesmo motivo (colidia com o registro dele, preso ao
 * CPT 'noticia'). CPTs abaixo são só para conteúdo que o backend do Marcelo
 * ainda não cobre.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_register_post_types() {

	// 'evento' NÃO é registrado aqui — o CPT real vem do mu-plugin do Marcelo
	// (wp-content/mu-plugins/ibdmar-cpts.php, backend headless). Registrar de
	// novo aqui colidia (dois register_post_type('evento', ...) com campos
	// diferentes brigando por prioridade no hook 'init'). Decisão 2026-08-12,
	// ver ibdmar-project memory — o tema agora só consome esse CPT, não o dona.

	// 'livro'/'episodio' NÃO são registrados aqui desde 2026-08-15 — unificados
	// no CPT real 'publicacao' do mu-plugin do Marcelo (+ taxonomia
	// 'tipo_publicacao': Livro/Podcast/Revista). O tema consome via
	// page-livros.php/page-podcast.php + single-publicacao.php. Ver
	// ibdmar-project memory.

	// 'membro_rede' NÃO é registrado aqui — a pedido do Ranyer (2026-08-12),
	// foi adicionado ao mu-plugin do Marcelo (mesmo padrão do 'evento'/
	// 'diretoria'/etc.), então o tema só consome, não é mais dono. Ver
	// ibdmar-project memory.

	// 'memorial' também NÃO é registrado aqui (removido 2026-08-16) — achado
	// durante a auditoria de tradução: essa entrada tinha ficado esquecida
	// quando 'evento'/'livro'/'membro_rede' foram migrados pro mu-plugin do
	// Marcelo em 2026-08-12. Como os dois `register_post_type('memorial', ...)`
	// disparavam no hook 'init', o do tema (sem 'editor' nos supports, sem
	// show_in_rest) sobrescrevia o do mu-plugin por rodar depois — na prática
	// isso tirava o campo de conteúdo da tela de edição dos Memoriais no
	// wp-admin e derrubava a exposição via REST. Ver ibdmar-project memory.

	// Abaixo: CPTs criados 2026-08-12 pra substituir campos "repeater" que
	// não são editáveis sem ACF PRO (nenhum ambiente tem) — mesmo padrão que
	// o Marcelo já usa no backend real (um post por item repetível, em vez
	// de uma lista dentro de um campo). Ver ibdmar-project memory.

	register_post_type(
		'conselho_fiscal',
		array(
			'labels'       => array(
				'name'          => __( 'Conselho Fiscal', 'ibdmar' ),
				'singular_name' => __( 'Membro do Conselho Fiscal', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Membro do Conselho Fiscal', 'ibdmar' ),
				'edit_item'     => __( 'Editar Membro do Conselho Fiscal', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-groups',
			'has_archive'  => false,
			// 'thumbnail' adicionado 2026-08-28 (pedido do Ranyer/equipe do
			// Instituto: Conselho Fiscal passa a mostrar foto de cada
			// membro, igual à Diretoria — antes só tinha 'title').
			'supports'     => array( 'title', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'apoio_permanente',
		array(
			'labels'       => array(
				'name'          => __( 'Apoios Permanentes', 'ibdmar' ),
				'singular_name' => __( 'Apoio Permanente', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Apoio', 'ibdmar' ),
				'edit_item'     => __( 'Editar Apoio', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-star-filled',
			'has_archive'  => false,
			'supports'     => array( 'title', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	// 'parceiro' criado 2026-09-05 a pedido da Letícia (Instituto) — nova
	// página /parceiros/, mesmo padrão dos CPTs de lista simples acima
	// (título + capa + campos ACF próprios), gerenciável pela tela
	// Institucional já existente (inc/admin-institucional.php).
	register_post_type(
		'parceiro',
		array(
			'labels'       => array(
				'name'          => __( 'Parceiros', 'ibdmar' ),
				'singular_name' => __( 'Parceiro', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Parceiro', 'ibdmar' ),
				'edit_item'     => __( 'Editar Parceiro', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-networking',
			'has_archive'  => false,
			'supports'     => array( 'title', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'evento_documento',
		array(
			'labels'       => array(
				'name'          => __( 'Documentos de Evento', 'ibdmar' ),
				'singular_name' => __( 'Documento de Evento', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Documento', 'ibdmar' ),
				'edit_item'     => __( 'Editar Documento', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-media-document',
			'has_archive'  => false,
			'supports'     => array( 'title' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'evento_colaboracao',
		array(
			'labels'       => array(
				'name'          => __( 'Colaborações de Evento', 'ibdmar' ),
				'singular_name' => __( 'Colaboração de Evento', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Colaboração', 'ibdmar' ),
				'edit_item'     => __( 'Editar Colaboração', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-networking',
			'has_archive'  => false,
			'supports'     => array( 'title', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'comunicado',
		array(
			'labels'       => array(
				'name'          => __( 'Comunicados', 'ibdmar' ),
				'singular_name' => __( 'Comunicado', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Comunicado', 'ibdmar' ),
				'edit_item'     => __( 'Editar Comunicado', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-megaphone',
			'has_archive'  => false,
			'supports'     => array( 'title' ),
			'show_in_rest' => true,
		)
	);

	// Mensagens do formulário "Fale Conosco" (page-instituto.php) — CPT privado,
	// alimenta o painel Administrativo (2026-08-15, reabertura do node 686:68
	// do Figma a pedido do Ranyer). Sem archive/URL pública — só gerenciado
	// via wp-admin ou o dashboard custom.
	register_post_type(
		'mensagem_contato',
		array(
			'labels'       => array(
				'name'          => __( 'Mensagens de Contato', 'ibdmar' ),
				'singular_name' => __( 'Mensagem de Contato', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Mensagem', 'ibdmar' ),
				'edit_item'     => __( 'Editar Mensagem', 'ibdmar' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'menu_icon'    => 'dashicons-email-alt',
			'has_archive'  => false,
			'supports'     => array( 'title' ),
			'show_in_rest' => false,
			// 2026-10-02: ver o bloco equivalente no CPT 'associado'
			// (wp-content/mu-plugins/ibdmar-cpts.php). Mensagens do Fale
			// Conosco têm nome, e-mail e o texto que a pessoa escreveu; só
			// nascem pelo formulário público (inc/contact-form.php), nunca
			// pelo wp-admin. 'edit_posts' => 'edit_others_posts' (2026-10-03):
			// menu e lista só para Editor e Administrador, como no painel;
			// antes Colaborador e Autor viam a lista com nome e assunto.
			'capabilities' => array(
				'create_posts' => 'do_not_allow',
				'edit_posts'   => 'edit_others_posts',
			),
			'map_meta_cap' => true,
		)
	);
}
add_action( 'init', 'ibdmar_register_post_types' );

/**
 * 2026-10-21 (SEO): o sitemap nativo do WP (wp-sitemap.xml) lista todo post
 * type público — inclusive os CPTs "de lista" e companheiros que só existem
 * para alimentar outra página (Conselho Fiscal, Apoios, Parceiros,
 * Documentos/Colaborações de Evento, Comunicados, Diretoria, Vídeos,
 * Benefícios, Portarias, Áreas de Atuação, Membros da Rede). Nenhum deles
 * tem template próprio: a URL individual cai no single.php genérico, uma
 * página quase vazia que o Google indexava como conteúdo fino.
 * Fica no sitemap só o que tem página de verdade — Notícias, Eventos,
 * Publicações, Memoriais (single-*.php próprios), Páginas e o post nativo
 * (single.php é o template dele). Lista de PERMITIDOS, não de excluídos: um
 * CPT novo só entra no sitemap quando ganhar template e for incluído aqui.
 * Não mexe em publicly_queryable: isso mudaria/derrubaria URLs existentes.
 */
add_filter( 'wp_sitemaps_post_types', 'ibdmar_sitemap_tipos_com_pagina' );
function ibdmar_sitemap_tipos_com_pagina( $post_types ) {
	$permitidos = array( 'page', 'post', 'noticia', 'evento', 'publicacao', 'memorial' );
	return array_intersect_key( $post_types, array_flip( $permitidos ) );
}

/**
 * Para onde vai cada URL de CPT sem template próprio (2026-10-21).
 *
 * Tirar esses CPTs do sitemap (acima) não bastava: as URLs individuais já
 * estavam indexadas, aparecem na busca interna e em link antigo, e abriam
 * no single.php genérico, feito para o post nativo — trilha "Início ›
 * Notícias", "Notícias relacionadas" com posts do tipo 'post' e sem o CSS do
 * artigo. Os arquivos com has_archive (/noticia/, /publicacao/, /video/,
 * /portaria/) e os de taxonomia caíam no index.php, que imprimia o texto
 * inteiro de cada post, um atrás do outro. Agora cada um leva (301) para a
 * página que mostra aquele conteúdo de verdade.
 *
 * Cada item é [slug da página em português, âncora]; slug vazio é a Home.
 * As âncoras são as que existem nos templates: #diretoria e
 * #conselho-fiscal em page-instituto.php, #historia-missao (a seção logo
 * acima da "Nossa Missão", onde ficam os pilares/Áreas de Atuação) e
 * #videos em template-parts/sections/videos-home.php. Apoios Permanentes,
 * Estatuto, Parceiros, Associados e Rede não têm âncora própria: vão para o
 * topo da página.
 * Fora daqui, de propósito: 'evento_documento'/'evento_colaboracao' (vão
 * para o próprio evento, ver ibdmar_cpt_destino_item_evento()) e quem tem
 * template (noticia, evento, publicacao e memorial em single-*.php;
 * archive-evento.php).
 *
 * @param string $contexto 'individual' ou 'arquivo'.
 * @return array<string, array{0: string, 1: string}>
 */
function ibdmar_cpt_destinos( $contexto ) {
	if ( 'arquivo' === $contexto ) {
		return array(
			'noticia'    => array( 'noticias', '' ),
			// "Publicações" do menu abre em Livros (ver inc/nav-fallback.php).
			'publicacao' => array( 'livros', '' ),
			// (2026-11-01) Era array( '', 'videos' ), o carrossel da Home.
			// Agora existe tela própria (page-videos.php); ibdmar_videos_url()
			// cuida do caso de a Página ainda não existir.
			'video'      => array( 'videos', '' ),
			'portaria'   => array( 'estatuto', '' ),
		);
	}
	return array(
		'diretoria'           => array( 'instituto', 'diretoria' ),
		'conselho_fiscal'     => array( 'instituto', 'conselho-fiscal' ),
		'area_atuacao'        => array( 'instituto', 'missao' ),
		'apoio_permanente'    => array( 'instituto', 'apoios-permanentes' ),
		'parceiro'            => array( 'parceiros', '' ),
		'beneficio_associado' => array( 'associados', '' ),
		'membro_rede'         => array( 'rede', '' ),
		'portaria'            => array( 'estatuto', '' ),
		'comunicado'          => array( 'estatuto', '' ),
		'video'               => array( 'videos', '' ),
	);
}

/**
 * Onde os vídeos aparecem hoje (2026-11-01): a tela /videos/
 * (page-videos.php). Enquanto a Página do WordPress com esse template não
 * existe ou não está publicada, cai no carrossel de Vídeos da Home
 * (/#videos), que é o destino de antes — assim um deploy do tema sem a
 * Página criada não transforma os vídeos em 404.
 *
 * @return string
 */
function ibdmar_videos_url() {
	$url = ibdmar_cpt_url_destino( 'videos' );
	return $url ? $url : ibdmar_cpt_url_destino( '', 'videos' );
}

/**
 * URL de destino no idioma atual: a página de slug $slug em português (ou a
 * Home, com $slug vazio), traduzida por ibdmar_nav_translated_url().
 *
 * Volta '' quando a página não existe ou não está publicada — ex.: a Rede,
 * em rascunho em homolog desde 2026-09-02 (ver inc/nav-fallback.php). Sem
 * essa conferência, get_page_by_path() acha o rascunho e o redirecionamento
 * ia para um ?page_id= que dá 404 para o público. Tradução que existe mas
 * não está publicada cai na página em português.
 *
 * @param string $slug   Slug da página em português; '' = Home.
 * @param string $ancora Âncora sem '#', ou ''.
 * @return string
 */
function ibdmar_cpt_url_destino( $slug, $ancora = '' ) {
	if ( '' === $slug ) {
		$url = function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
		return $ancora ? $url . '#' . $ancora : $url;
	}

	$pagina = get_page_by_path( $slug );
	if ( ! $pagina || 'publish' !== $pagina->post_status ) {
		return '';
	}
	if ( function_exists( 'pll_get_post' ) ) {
		$traducao = pll_get_post( $pagina->ID );
		if ( $traducao && 'publish' !== get_post_status( $traducao ) ) {
			$url = get_permalink( $pagina );
			return $ancora ? $url . '#' . $ancora : $url;
		}
	}
	return ibdmar_nav_translated_url( $slug, '/' . $slug . '/', $ancora );
}

/**
 * Documento/colaboração de evento → a página do evento a que pertence (o
 * campo ACF 'evento' guarda o ID do evento ORIGINAL em português, inclusive
 * nas traduções dos itens — ver ibdmar_evento_itens() em single-evento.php),
 * na versão do idioma atual quando ela está publicada. Sem evento publicado,
 * a lista de Eventos.
 *
 * @param WP_Post $item Post 'evento_documento' ou 'evento_colaboracao'.
 * @return string
 */
function ibdmar_cpt_destino_item_evento( $item ) {
	$evento_id = (int) get_post_meta( $item->ID, 'evento', true );
	if ( $evento_id && 'evento' === get_post_type( $evento_id ) && 'publish' === get_post_status( $evento_id ) ) {
		if ( function_exists( 'pll_get_post' ) ) {
			$traducao = (int) pll_get_post( $evento_id );
			if ( $traducao && 'publish' === get_post_status( $traducao ) ) {
				$evento_id = $traducao;
			}
		}
		return (string) get_permalink( $evento_id );
	}
	return (string) get_post_type_archive_link( 'evento' );
}

/**
 * Destino da página individual de um post de CPT sem template.
 * Também usado pela trilha do single.php, que a equipe ainda vê ao abrir um
 * rascunho desses tipos (2026-10-21).
 *
 * @param WP_Post $post Post.
 * @return string|null URL ('' se a página de destino não está publicada);
 *                     null se o tipo tem página própria ou não é tratado aqui.
 */
function ibdmar_cpt_destino_post( $post ) {
	if ( in_array( $post->post_type, array( 'evento_documento', 'evento_colaboracao' ), true ) ) {
		return ibdmar_cpt_destino_item_evento( $post );
	}
	if ( 'video' === $post->post_type ) {
		return ibdmar_videos_url();
	}
	$mapa = ibdmar_cpt_destinos( 'individual' );
	if ( ! isset( $mapa[ $post->post_type ] ) ) {
		return null;
	}
	return ibdmar_cpt_url_destino( $mapa[ $post->post_type ][0], $mapa[ $post->post_type ][1] );
}

/**
 * Destino de um arquivo de taxonomia (que também caía no index.php): a
 * categoria de notícia vira o filtro da página Notícias (o mesmo
 * ?categoria_noticia= dos chips e do menu); o tipo Podcast vai para a página
 * Podcast, os outros tipos de publicação para Livros; tipo de vídeo, para os
 * Vídeos da Home. O termo da URL já está no idioma dela.
 *
 * @param WP_Term $termo Termo do arquivo pedido.
 * @return string|null null quando a taxonomia não é tratada aqui.
 */
function ibdmar_cpt_destino_termo( $termo ) {
	switch ( $termo->taxonomy ) {
		case 'categoria_noticia':
			$base = ibdmar_cpt_url_destino( 'noticias' );
			return $base ? add_query_arg( 'categoria_noticia', $termo->slug, $base ) : '';

		case 'tipo_publicacao':
			$termo_pt = $termo;
			if ( function_exists( 'pll_get_term' ) && function_exists( 'pll_default_language' ) ) {
				$termo_pt_id = pll_get_term( $termo->term_id, pll_default_language() );
				$termo_pt    = $termo_pt_id ? get_term( $termo_pt_id, 'tipo_publicacao' ) : $termo;
			}
			$e_podcast = $termo_pt instanceof WP_Term && 'podcast' === $termo_pt->slug;
			return ibdmar_cpt_url_destino( $e_podcast ? 'podcast' : 'livros' );

		case 'tipo_video':
			return ibdmar_videos_url();
	}
	return null;
}

/**
 * Redirecionamento 301 dos CPTs sem template (ver ibdmar_cpt_destinos()).
 *
 * Fica de fora: wp-admin, feeds (/noticia/feed/ continua sendo o feed),
 * REST, embed, busca (/?s=x&post_type=noticia também conta como arquivo do
 * tipo, e a busca se perderia), pré-visualização (is_preview) e post não
 * publicado — quem é
 * da equipe e abre um rascunho/agendado/privado logado continua vendo a
 * página para revisar. Prioridade 2: antes do redirect_canonical() (10),
 * para não encadear dois redirecionamentos.
 * Destino que não existe (página não publicada) dá 404 em vez de manter a
 * página fina: o conteúdo daquele tipo não está à mostra em lugar nenhum.
 */
add_action( 'template_redirect', 'ibdmar_redirecionar_cpts_sem_pagina', 2 );
function ibdmar_redirecionar_cpts_sem_pagina() {
	if ( is_admin() || is_feed() || is_search() || is_preview() || is_embed() || is_robots() || is_trackback() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	$destino = null;

	if ( is_singular() ) {
		$post = get_queried_object();
		if ( ! ( $post instanceof WP_Post ) || 'publish' !== $post->post_status ) {
			return;
		}
		$destino = ibdmar_cpt_destino_post( $post );
	} elseif ( is_post_type_archive() ) {
		$tipo = get_query_var( 'post_type' );
		$tipo = is_array( $tipo ) ? reset( $tipo ) : $tipo;
		$mapa = ibdmar_cpt_destinos( 'arquivo' );
		if ( 'video' === $tipo ) {
			$destino = ibdmar_videos_url();
		} elseif ( is_string( $tipo ) && isset( $mapa[ $tipo ] ) ) {
			$destino = ibdmar_cpt_url_destino( $mapa[ $tipo ][0], $mapa[ $tipo ][1] );
		}
	} elseif ( is_tax( array( 'categoria_noticia', 'tipo_publicacao', 'tipo_video' ) ) ) {
		$termo = get_queried_object();
		if ( $termo instanceof WP_Term ) {
			$destino = ibdmar_cpt_destino_termo( $termo );
		}
	}

	if ( null === $destino ) {
		return;
	}

	if ( '' === $destino ) {
		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		// Sem isto o redirect_canonical() tenta "adivinhar" a URL pelo slug
		// (redirect_guess_404_permalink) e acha o mesmo post de novo.
		remove_action( 'template_redirect', 'redirect_canonical' );
		return;
	}

	wp_safe_redirect( $destino, 301, 'IBDMAR' );
	exit;
}

/**
 * Ordena posts pelo campo 'ordem' (menor primeiro); quem não tem 'ordem'
 * vai para o fim, por título (2026-10-21).
 *
 * Substitui 'meta_key' => 'ordem' + 'orderby' => 'meta_value_num' nas
 * consultas: com meta_key, o WP_Query só devolve posts que TÊM o campo, e
 * um registro criado fora do painel (importação, WP-CLI, REST) sumia do
 * site e da própria lista do painel, onde nem dava para achá-lo e
 * corrigir. As listas são curtas (posts_per_page -1), então ordenar aqui
 * não pesa.
 *
 * @param WP_Post[] $posts Posts a ordenar.
 * @return WP_Post[]
 */
function ibdmar_ordenar_por_ordem( $posts ) {
	usort(
		$posts,
		function ( $a, $b ) {
			$ordem_a = get_post_meta( $a->ID, 'ordem', true );
			$ordem_b = get_post_meta( $b->ID, 'ordem', true );
			$tem_a   = '' !== $ordem_a && null !== $ordem_a;
			$tem_b   = '' !== $ordem_b && null !== $ordem_b;

			if ( $tem_a !== $tem_b ) {
				return $tem_a ? -1 : 1;
			}
			if ( $tem_a && (float) $ordem_a !== (float) $ordem_b ) {
				return (float) $ordem_a < (float) $ordem_b ? -1 : 1;
			}
			return strcasecmp( $a->post_title, $b->post_title );
		}
	);
	return $posts;
}
