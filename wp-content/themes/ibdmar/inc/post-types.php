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

	register_post_type(
		'livro',
		array(
			'labels'       => array(
				'name'          => __( 'Livros', 'ibdmar' ),
				'singular_name' => __( 'Livro', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Livro', 'ibdmar' ),
				'edit_item'     => __( 'Editar Livro', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-book',
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'livros' ),
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'episodio',
		array(
			'labels'       => array(
				'name'          => __( 'Episódios do Podcast', 'ibdmar' ),
				'singular_name' => __( 'Episódio', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Episódio', 'ibdmar' ),
				'edit_item'     => __( 'Editar Episódio', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-microphone',
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'podcast' ),
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'membro_rede',
		array(
			'labels'       => array(
				'name'          => __( 'Membros da Rede', 'ibdmar' ),
				'singular_name' => __( 'Membro da Rede', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Membro da Rede', 'ibdmar' ),
				'edit_item'     => __( 'Editar Membro da Rede', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-networking',
			'has_archive'  => false,
			'rewrite'      => array( 'slug' => 'rede' ),
			'supports'     => array( 'title', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'memorial',
		array(
			'labels'       => array(
				'name'          => __( 'Memoriais', 'ibdmar' ),
				'singular_name' => __( 'Memorial', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Memorial', 'ibdmar' ),
				'edit_item'     => __( 'Editar Memorial', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-groups',
			'has_archive'  => false,
			'rewrite'      => array( 'slug' => 'memorial' ),
			'supports'     => array( 'title', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);
}
add_action( 'init', 'ibdmar_register_post_types' );
