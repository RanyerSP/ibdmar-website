<?php
/**
 * Custom Post Types e taxonomias — Sprint 5 (Páginas internas).
 *
 * "Notícias" usa o post_type nativo 'post' (não um CPT) — já era assim desde
 * o Sprint 4, e o Figma [110:2] não pede nada que 'post' não ofereça
 * (título, corpo, autor, data, imagem destacada); só a taxonomia de
 * categorias é nova. CPTs abaixo são só para conteúdo que 'post'/'page' não
 * cobrem bem: registros repetíveis com campos próprios.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_register_post_types() {

	register_post_type(
		'evento',
		array(
			'labels'       => array(
				'name'          => __( 'Eventos', 'ibdmar' ),
				'singular_name' => __( 'Evento', 'ibdmar' ),
				'add_new_item'  => __( 'Adicionar Congresso/Evento', 'ibdmar' ),
				'edit_item'     => __( 'Editar Evento', 'ibdmar' ),
			),
			'public'       => true,
			'menu_icon'    => 'dashicons-calendar-alt',
			'has_archive'  => false,
			'rewrite'      => array( 'slug' => 'eventos' ),
			'supports'     => array( 'title', 'editor', 'thumbnail' ),
			'show_in_rest' => true,
		)
	);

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
			'has_archive'  => false,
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
			'has_archive'  => false,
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

function ibdmar_register_taxonomies() {

	register_taxonomy(
		'categoria_noticia',
		'post',
		array(
			'labels'       => array(
				'name'          => __( 'Categorias de Notícia', 'ibdmar' ),
				'singular_name' => __( 'Categoria de Notícia', 'ibdmar' ),
			),
			'public'       => true,
			'hierarchical' => false,
			'rewrite'      => array( 'slug' => 'categoria-noticia' ),
			'show_in_rest' => true,
		)
	);
}
add_action( 'init', 'ibdmar_register_taxonomies' );
