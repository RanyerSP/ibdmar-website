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
