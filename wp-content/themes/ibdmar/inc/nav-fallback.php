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

/**
 * 2026-10-21: mesma ideia de ibdmar_nav_translated_url(), mas para um post de
 * um CPT (ex.: os dois Memoriais, CPT 'memorial', traduzível pelo Polylang —
 * ver inc/polylang-integration.php). $slug é o slug do post em português;
 * get_page_by_path() aceita qualquer post type hierárquico ou não e não passa
 * pelo filtro de idioma do Polylang, então acha o original PT em qualquer
 * idioma. Sem tradução, cai na permalink do original; sem o post, no caminho
 * fixo informado.
 */
function ibdmar_nav_translated_post_url( $post_type, $slug, $fallback_path ) {
	$original = get_page_by_path( $slug, OBJECT, $post_type );
	if ( ! $original ) {
		return home_url( $fallback_path );
	}
	$id = $original->ID;
	if ( function_exists( 'pll_get_post' ) ) {
		$translated_id = pll_get_post( $original->ID );
		if ( $translated_id && 'publish' === get_post_status( $translated_id ) ) {
			$id = $translated_id;
		}
	}
	$url = get_permalink( $id );
	return $url ? $url : home_url( $fallback_path );
}

/**
 * Same idea as ibdmar_nav_translated_url(), but for a taxonomy filter link
 * (?{taxonomy}={term slug}) — resolves both the listing page and the term
 * to the current language's translation via Polylang, falling back to the
 * PT page/term slug when either doesn't have one yet.
 */
/**
 * Tira do submenu de Notícias as editorias sem nenhuma notícia publicada no
 * idioma da página (2026-10-26). Item sem a chave 'categoria' (ex.: "Todas
 * as notícias") fica sempre. A contagem é a do termo no idioma (o Polylang
 * tem um termo por idioma); sem o termo traduzido, vale o do português.
 *
 * @param array $itens Itens do submenu.
 * @return array
 */
function ibdmar_nav_so_categorias_com_noticias( $itens ) {
	return array_values(
		array_filter(
			$itens,
			function ( $item ) {
				if ( empty( $item['categoria'] ) ) {
					return true;
				}
				$termos = get_terms(
					array(
						'taxonomy'   => 'categoria_noticia',
						'slug'       => $item['categoria'],
						'hide_empty' => false,
						'lang'       => '',
					)
				);
				if ( empty( $termos ) || is_wp_error( $termos ) ) {
					return false;
				}
				$termo = $termos[0];
				if ( function_exists( 'pll_get_term' ) ) {
					$no_idioma = pll_get_term( $termo->term_id );
					$termo     = $no_idioma ? get_term( $no_idioma, 'categoria_noticia' ) : $termo;
				}
				return $termo && ! is_wp_error( $termo ) && $termo->count > 0;
			}
		)
	);
}

function ibdmar_nav_translated_term_url( $taxonomy, $pt_term_slug, $page_slug, $page_fallback_path ) {
	$base       = ibdmar_nav_translated_url( $page_slug, $page_fallback_path );
	$term_slug  = $pt_term_slug;

	if ( function_exists( 'pll_get_term' ) ) {
		// Polylang auto-scopes any 'slug' term lookup to the current language
		// (src/crud-terms.php adjust_query_lang()) — without 'lang' => '' this
		// silently returns nothing for the PT slug while viewing a non-PT URL,
		// since the PT term isn't "in" the current language. Confirmed by
		// reading Polylang's own source after this returned the wrong (PT)
		// slug in a real browser test.
		$pt_terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'slug'       => $pt_term_slug,
				'hide_empty' => false,
				'lang'       => '',
			)
		);
		$pt_term = ! empty( $pt_terms ) && ! is_wp_error( $pt_terms ) ? $pt_terms[0] : null;
		if ( $pt_term ) {
			$translated_term_id = pll_get_term( $pt_term->term_id );
			if ( $translated_term_id ) {
				$translated_term = get_term( $translated_term_id, $taxonomy );
				if ( $translated_term && ! is_wp_error( $translated_term ) ) {
					$term_slug = $translated_term->slug;
				}
			}
		}
	}

	return add_query_arg( $taxonomy, $term_slug, $base );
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
				array( 'label' => __( 'Parceiros', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'parceiros', '/parceiros/' ) ),
				array( 'label' => __( 'Estatuto, Portarias e Comunicados', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'estatuto', '/estatuto/' ) ),
				// 2026-10-21: Memoriais pela tradução do post (eram caminhos PT fixos).
				array( 'label' => __( 'Marotta Rangel Memorial', 'ibdmar' ), 'url' => ibdmar_nav_translated_post_url( 'memorial', 'marotta-rangel-memorial', '/memorial/marotta-rangel-memorial/' ) ),
				array( 'label' => __( 'Fábio Hazin Memorial', 'ibdmar' ), 'url' => ibdmar_nav_translated_post_url( 'memorial', 'fabio-hazin-memorial', '/memorial/fabio-hazin-memorial/' ) ),
			),
		),
		array(
			'label'    => __( 'Notícias', 'ibdmar' ),
			'url'      => ibdmar_nav_translated_url( 'noticias', '/noticias/' ),
			// Estrutura real do dropdown "Ver por editoria" (node 287:716) —
			// achada só agora ao puxar o node de Notícias a fundo; resolve a
			// dúvida que ficava aberta desde o Sprint 2 sobre esse item.
			// Editorias sem nenhuma notícia saem do submenu (2026-10-26), como
			// os chips de page-noticias.php: levavam a uma lista vazia.
			'children' => ibdmar_nav_so_categorias_com_noticias( array(
				array( 'label' => __( 'Todas as notícias', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'noticias', '/noticias/' ) ),
				array( 'label' => __( 'Radar Acadêmico', 'ibdmar' ), 'url' => ibdmar_nav_translated_term_url( 'categoria_noticia', 'radar-academico', 'noticias', '/noticias/' ), 'categoria' => 'radar-academico' ),
				array( 'label' => __( 'Panorama Internacional', 'ibdmar' ), 'url' => ibdmar_nav_translated_term_url( 'categoria_noticia', 'panorama-internacional', 'noticias', '/noticias/' ), 'categoria' => 'panorama-internacional' ),
				array( 'label' => __( 'Panorama Nacional', 'ibdmar' ), 'url' => ibdmar_nav_translated_term_url( 'categoria_noticia', 'panorama-nacional', 'noticias', '/noticias/' ), 'categoria' => 'panorama-nacional' ),
				array( 'label' => __( 'Institucional', 'ibdmar' ), 'url' => ibdmar_nav_translated_term_url( 'categoria_noticia', 'institucional', 'noticias', '/noticias/' ), 'categoria' => 'institucional' ),
				array( 'label' => __( 'E o Mar com Isso?', 'ibdmar' ), 'url' => ibdmar_nav_translated_term_url( 'categoria_noticia', 'e-o-mar-com-isso', 'noticias', '/noticias/' ), 'categoria' => 'e-o-mar-com-isso' ),
				array( 'label' => __( 'Na Agenda', 'ibdmar' ), 'url' => ibdmar_nav_translated_term_url( 'categoria_noticia', 'na-agenda', 'noticias', '/noticias/' ), 'categoria' => 'na-agenda' ),
				array( 'label' => __( 'Entre Linhas e Ondas', 'ibdmar' ), 'url' => ibdmar_nav_translated_term_url( 'categoria_noticia', 'entre-linhas-e-ondas', 'noticias', '/noticias/' ), 'categoria' => 'entre-linhas-e-ondas' ),
				array( 'label' => __( 'Oceano de Oportunidades', 'ibdmar' ), 'url' => ibdmar_nav_translated_term_url( 'categoria_noticia', 'oceano-de-oportunidades', 'noticias', '/noticias/' ), 'categoria' => 'oceano-de-oportunidades' ),
			) ),
		),
		array(
			'label'    => __( 'Publicações', 'ibdmar' ),
			'url'      => ibdmar_nav_translated_url( 'livros', '/livros/' ),
			// Livros/Podcast vêm do CPT real 'publicacao' (backend do Marcelo),
			// filtrado por tipo_publicacao — ver page-livros.php/page-podcast.php;
			// Vídeos vem do CPT 'video' (page-videos.php). "Revista LACJLOS" é
			// link externo pro site da Dom Helder — URL real confirmada por
			// Ranyer 2026-08-22, nunca vai ter página própria.
			//
			// (2026-11-01, pedido do Ranyer) O submenu era uma lista corrida de
			// 3 itens, onde "Revista LACJLOS" — que leva para fora do site —
			// ficava indistinguível das páginas internas. Agora os itens são
			// separados em dois grupos com cabeçalho ("Para ler" / "Para ver e
			// ouvir"), nessa ordem, e o link externo fica no fim do grupo a que
			// pertence, já marcado por 'external' (abre em nova aba). O grupo é
			// só um rótulo: cada item continua sendo um link normal.
			'children' => array(
				array( 'grupo' => __( 'Para ler', 'ibdmar' ) ),
				array( 'label' => __( 'Livros', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'livros', '/livros/' ) ),
				array( 'label' => __( 'Revista LACJLOS', 'ibdmar' ), 'url' => IBDMAR_LACJLOS_URL, 'external' => true ),
				array( 'grupo' => __( 'Para ver e ouvir', 'ibdmar' ) ),
				array( 'label' => __( 'Podcast Ao Mar!', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'podcast', '/podcast/' ) ),
				// "Vídeos" só aparece depois que a Página com o template
				// page-videos.php existir e estiver publicada
				// (ibdmar_cpt_url_destino() devolve '' até lá). Sem essa
				// conferência, um deploy do tema antes de criar a Página
				// poria no menu um item que leva a 404.
				array( 'label' => __( 'Vídeos', 'ibdmar' ), 'url' => ibdmar_cpt_url_destino( 'videos' ) ),
			),
		),
		array(
			'label'    => __( 'Eventos', 'ibdmar' ),
			'url'      => get_post_type_archive_link( 'evento' ) ? get_post_type_archive_link( 'evento' ) : '#',
			'children' => array(
				// O item "Galeria" que o Figma (305:705) listava aqui foi
				// removido a pedido do Ranyer (2026-08-23) — a galeria só
				// existe mesmo dentro da página de um congresso específico,
				// não como página própria; "Congressos" já leva pra lá.
				array( 'label' => __( 'Congressos', 'ibdmar' ), 'url' => get_post_type_archive_link( 'evento' ) ? get_post_type_archive_link( 'evento' ) : '#' ),
			),
		),
		array(
			// O Figma mostra chevron de dropdown em "Associados" (284:489) com 3
			// itens (Benefícios e Associação / Login·Minha Área / Cadastro) — os
			// 3 já são reais desde 2026-08-22 (Minha Área/Cadastro reabriram o
			// escopo que tinha ficado de fora, a pedido do Ranyer).
			'label'    => __( 'Associados', 'ibdmar' ),
			'url'      => ibdmar_nav_translated_url( 'associados', '/associados/' ),
			'children' => array(
				array( 'label' => __( 'Benefícios e Associação', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'associados', '/associados/' ) ),
				array( 'label' => __( 'Login', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'entrar', '/entrar/' ) ),
				array( 'label' => __( 'Cadastro', 'ibdmar' ), 'url' => ibdmar_nav_translated_url( 'cadastro', '/cadastro/' ) ),
			),
		),
		/* "Rede" escondida do menu a pedido do Ranyer (2026-09-02) — temporário,
		   pra usar de novo no futuro. Não apagar: só descomentar quando
		   quiser trazer de volta. A página /rede/ em si (post ID 24 em
		   homolog) foi despublicada (draft) junto, no mesmo pedido — ver
		   ibdmar-project memory. */
		// array(
		// 	'label'    => __( 'Rede', 'ibdmar' ),
		// 	'url'      => ibdmar_nav_translated_url( 'rede', '/rede/' ),
		// 	'children' => array(),
		// ),
	);
}

/**
 * Limpa um submenu antes de desenhar (2026-11-01):
 *  - tira o item cuja URL ficou vazia (página de destino ainda não criada ou
 *    não publicada — ver ibdmar_cpt_url_destino() em inc/post-types.php);
 *  - tira o cabeçalho de grupo que ficou sem nenhum item embaixo dele, e
 *    também o único cabeçalho que sobraria num submenu de um grupo só.
 *
 * @param array $children Itens do submenu.
 * @return array
 */
function ibdmar_nav_fallback_limpar_submenu( $children ) {
	$ibdmar_com_url = array();
	foreach ( $children as $ibdmar_child ) {
		if ( ! empty( $ibdmar_child['grupo'] ) || ( isset( $ibdmar_child['url'] ) && '' !== $ibdmar_child['url'] ) ) {
			$ibdmar_com_url[] = $ibdmar_child;
		}
	}

	$ibdmar_limpo = array();
	$ibdmar_total = count( $ibdmar_com_url );
	for ( $i = 0; $i < $ibdmar_total; $i++ ) {
		if ( empty( $ibdmar_com_url[ $i ]['grupo'] ) ) {
			$ibdmar_limpo[] = $ibdmar_com_url[ $i ];
			continue;
		}
		// Cabeçalho: só entra se o próximo item for um link, não outro
		// cabeçalho nem o fim da lista.
		if ( isset( $ibdmar_com_url[ $i + 1 ] ) && empty( $ibdmar_com_url[ $i + 1 ]['grupo'] ) ) {
			$ibdmar_limpo[] = $ibdmar_com_url[ $i ];
		}
	}

	// Um cabeçalho sozinho não separa nada de nada: sai.
	$ibdmar_cabecalhos = 0;
	foreach ( $ibdmar_limpo as $ibdmar_item ) {
		$ibdmar_cabecalhos += empty( $ibdmar_item['grupo'] ) ? 0 : 1;
	}
	if ( 1 === $ibdmar_cabecalhos ) {
		$ibdmar_limpo = array_values(
			array_filter(
				$ibdmar_limpo,
				function ( $item ) {
					return empty( $item['grupo'] );
				}
			)
		);
	}

	return $ibdmar_limpo;
}

function ibdmar_nav_fallback_render_items( $items ) {
	foreach ( $items as $item ) {
		if ( ! empty( $item['children'] ) ) {
			$item['children'] = ibdmar_nav_fallback_limpar_submenu( $item['children'] );
		}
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
				// Cabeçalho de grupo (2026-11-01): entrada sem 'url', só com
				// 'grupo'. Sai como um <li> de texto, não como link — é um
				// rótulo, e virar link levaria a lugar nenhum.
				if ( ! empty( $child['grupo'] ) ) {
					echo '<li class="ibdmar-nav__subgroup">' . esc_html( $child['grupo'] ) . '</li>';
					continue;
				}
				$child_external = ! empty( $child['external'] );
				$child_atts     = $child_external ? ' target="_blank" rel="noopener"' : '';
				echo '<li class="ibdmar-nav__item ibdmar-nav__subitem">';
				echo '<a href="' . esc_url( $child['url'] ) . '" class="ibdmar-nav__sublink"' . $child_atts . '>';
				echo '<span class="ibdmar-nav__label">' . esc_html( $child['label'] ) . '</span>';
				// Marca de link que sai do site, para quem só vê o menu (o
				// target="_blank" acima não aparece em lugar nenhum). O título
				// vai no <span> para o leitor de tela anunciar junto.
				if ( $child_external ) {
					echo '<span class="ibdmar-nav__externo">' . esc_html__( '(site externo)', 'ibdmar' ) . '</span>';
				}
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

/**
 * Enquanto a página Rede Internacional está em rascunho (ver comentário
 * acima, 2026-09-02), o WordPress tenta "ajudar" quem acessa /rede/ direto
 * redirecionando pro post "Rede" do CPT beneficio_associado (ID 36 — um
 * benefício de Associado sem nenhuma relação, mesma slug por coincidência).
 * Achado testando o próprio esconder-a-página; o Ranyer preferiu 404 normal
 * a cair em conteúdo errado. Cancela só esse redirecionamento específico —
 * remover este filtro junto quando a página voltar a ser publicada.
 */
add_filter(
	'redirect_canonical',
	function ( $redirect_url, $requested_url ) {
		$path = untrailingslashit( (string) wp_parse_url( $requested_url, PHP_URL_PATH ) );
		if ( '/rede' === $path ) {
			return false;
		}
		return $redirect_url;
	},
	10,
	2
);
