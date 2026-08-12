<?php
/**
 * Fallback do menu principal — usado só enquanto não existe um menu WP
 * atribuído ao local 'primary' (Aparência > Menus). Estrutura extraída do
 * Figma (node 284:3 Header/Global + dropdowns documentados nas páginas
 * Instituto/Publicações/Eventos). Itens cuja página/CPT ainda não existe
 * (Sprint 5 em andamento) continuam apontando para "#" — não inventar URL;
 * trocar para a URL real assim que cada página for criada (todos os itens
 * do menu principal e do dropdown do Instituto, incluindo Estatuto e os
 * dois Memoriais, já estão linkados — 2026-08-11).
 *
 * Notícias, Associados e Rede aparecem como link direto aqui: o Figma mostra
 * chevron de dropdown em Notícias e Associados, mas nenhuma página fornece o
 * conteúdo desses submenus (Associados·Minha Área foi adiado para fase
 * futura). Pendência a confirmar com o Ranyer antes do Sprint 5.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves a nav URL to the current language's translated page when one
 * exists via Polylang, falling back to the PT page otherwise. $slug is the
 * PT page's slug (translations aren't necessarily at the same slug, Polylang
 * tracks that via the translation group, not the path). Content translation
 * happens page by page (Sprint 6) — most pages don't have one yet, so the PT
 * fallback is the common case for now, not an error state.
 */
function ibdmar_nav_translated_url( $slug, $fallback_path, $anchor = '' ) {
	$url = home_url( $fallback_path );

	if ( function_exists( 'pll_get_post' ) ) {
		$default_lang_page = get_page_by_path( $slug );
		if ( $default_lang_page ) {
			$translated_id = pll_get_post( $default_lang_page->ID );
			if ( $translated_id ) {
				$url = get_permalink( $translated_id );
			}
		}
	}

	return $anchor ? $url . '#' . $anchor : $url;
}

function ibdmar_nav_fallback_items() {
	return array(
		array(
			'label'    => __( 'Instituto', 'ibdmar' ),
			'url'      => ibdmar_nav_translated_url( 'instituto', '/instituto/' ),
			'children' => array(
				array( 'label' => __( 'Quem Somos', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'instituto', '/instituto/', 'quem-somos' ) ),
				array( 'label' => __( 'História e Missão', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'instituto', '/instituto/', 'historia-missao' ) ),
				array( 'label' => __( 'Diretoria e Membros', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'instituto', '/instituto/', 'diretoria' ) ),
				array( 'label' => __( 'Fale Conosco', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'instituto', '/instituto/', 'fale-conosco' ) ),
				array( 'label' => __( 'Estatuto, Portarias e Comunicados', 'ibdmar' ), 'url' => home_url( '/estatuto/' ) ),
				array( 'label' => __( 'Marotta Rangel Memorial', 'ibdmar' ), 'url' => home_url( '/memorial/marotta-rangel-memorial/' ) ),
				array( 'label' => __( 'Fábio Hazin Memorial', 'ibdmar' ), 'url' => home_url( '/memorial/fabio-hazin-memorial/' ) ),
			),
		),
		array(
			'label'    => __( 'Notícias', 'ibdmar' ),
			'url'      => home_url( '/noticias/' ),
			// Estrutura real do dropdown "Ver por editoria" (node 287:716) —
			// achada só agora ao puxar o node de Notícias a fundo; resolve a
			// dúvida que ficava aberta desde o Sprint 2 sobre esse item.
			'children' => array(
				array( 'label' => __( 'Todas as notícias', 'ibdmar' ), 'url' => home_url( '/noticias/' ) ),
				array( 'label' => __( 'Radar Acadêmico', 'ibdmar' ), 'url' => home_url( '/noticias/?categoria_noticia=radar-academico' ) ),
				array( 'label' => __( 'Panorama Internacional', 'ibdmar' ), 'url' => home_url( '/noticias/?categoria_noticia=panorama-internacional' ) ),
				array( 'label' => __( 'Panorama Nacional', 'ibdmar' ), 'url' => home_url( '/noticias/?categoria_noticia=panorama-nacional' ) ),
				array( 'label' => __( 'Institucional', 'ibdmar' ), 'url' => home_url( '/noticias/?categoria_noticia=institucional' ) ),
				array( 'label' => __( 'E o Mar com Isso?', 'ibdmar' ), 'url' => home_url( '/noticias/?categoria_noticia=e-o-mar-com-isso' ) ),
				array( 'label' => __( 'Na Agenda', 'ibdmar' ), 'url' => home_url( '/noticias/?categoria_noticia=na-agenda' ) ),
				array( 'label' => __( 'Entre Linhas e Ondas', 'ibdmar' ), 'url' => home_url( '/noticias/?categoria_noticia=entre-linhas-e-ondas' ) ),
				array( 'label' => __( 'Oceano de Oportunidades', 'ibdmar' ), 'url' => home_url( '/noticias/?categoria_noticia=oceano-de-oportunidades' ) ),
			),
		),
		array(
			'label'    => __( 'Publicações', 'ibdmar' ),
			'url'      => get_post_type_archive_link( 'livro' ) ? get_post_type_archive_link( 'livro' ) : '#',
			'children' => array(
				array( 'label' => __( 'Livros', 'ibdmar' ), 'url' => get_post_type_archive_link( 'livro' ) ? get_post_type_archive_link( 'livro' ) : '#' ),
				array( 'label' => __( 'Podcast Ao Mar!', 'ibdmar' ), 'url' => get_post_type_archive_link( 'episodio' ) ? get_post_type_archive_link( 'episodio' ) : '#' ),
			),
		),
		array(
			'label'    => __( 'Eventos', 'ibdmar' ),
			'url'      => get_post_type_archive_link( 'evento' ) ? get_post_type_archive_link( 'evento' ) : '#',
			'children' => array(
				array( 'label' => __( 'Congressos', 'ibdmar' ), 'url' => get_post_type_archive_link( 'evento' ) ? get_post_type_archive_link( 'evento' ) : '#' ),
				// O Figma (305:705) lista "Galeria" como item separado, mas só
				// desenhou a galeria DE UM evento específico (129:2), não uma
				// página de galerias gerais — aponta pro mesmo arquivo por ora.
				array( 'label' => __( 'Galeria', 'ibdmar' ), 'url' => get_post_type_archive_link( 'evento' ) ? get_post_type_archive_link( 'evento' ) : '#' ),
			),
		),
		array(
			// O Figma mostra chevron de dropdown em "Associados" (284:489), mas o
			// único submenu documentado ("Minha Área") foi adiado para fase futura
			// (área logada/pagamento de anuidade) — sem chevron aqui até existir
			// conteúdo real de submenu, pra não simular um dropdown vazio.
			'label'    => __( 'Associados', 'ibdmar' ),
			'url'      => home_url( '/associados/' ),
			'children' => array(),
		),
		array(
			'label'    => __( 'Rede', 'ibdmar' ),
			'url'      => home_url( '/rede/' ),
			'children' => array(),
		),
	);
}

function ibdmar_nav_fallback_render_items( $items ) {
	foreach ( $items as $item ) {
		$has_children = ! empty( $item['children'] );
		$li_classes   = 'ibdmar-nav__item' . ( $has_children ? ' ibdmar-nav__item--has-children' : '' );
		$link_atts    = $has_children ? ' aria-haspopup="true" aria-expanded="false"' : '';

		echo '<li class="' . esc_attr( $li_classes ) . '">';
		echo '<a href="' . esc_url( $item['url'] ) . '" class="ibdmar-nav__link"' . $link_atts . '>';
		echo '<span class="ibdmar-nav__label">' . esc_html( $item['label'] ) . '</span>';
		if ( $has_children ) {
			echo ibdmar_icon( 'chevron-down', array( 'class' => 'ibdmar-nav__chevron', 'size' => 13 ) );
		}
		echo '</a>';

		if ( $has_children ) {
			echo '<ul class="ibdmar-nav__submenu">';
			foreach ( $item['children'] as $child ) {
				echo '<li class="ibdmar-nav__item ibdmar-nav__subitem">';
				echo '<a href="' . esc_url( $child['url'] ) . '" class="ibdmar-nav__sublink">';
				echo '<span class="ibdmar-nav__label">' . esc_html( $child['label'] ) . '</span>';
				echo '</a>';
				echo '</li>';
			}
			echo '</ul>';
		}
		echo '</li>';
	}
}

function ibdmar_nav_fallback() {
	echo '<ul id="ibdmar-primary-menu" class="ibdmar-nav__list">';
	ibdmar_nav_fallback_render_items( ibdmar_nav_fallback_items() );
	echo '</ul>';
}
