<?php
/**
 * Painel "Auditoria de Tradução" (Ferramentas > Auditoria de Tradução).
 *
 * O Polylang nunca traduz conteúdo sozinho: cada idioma é um post separado,
 * ligado manualmente. Sempre que alguém cadastra conteúdo novo só em PT,
 * ele fica sem versão EN/ES/FR até alguém criar essa versão pela própria
 * tela do Polylang no editor do post (ícone "+" ao lado de cada idioma).
 * Esta tela só lista onde isso ainda não foi feito — não corrige nada
 * sozinha. Ver ibdmar-project memory (2026-08-16) para o contexto completo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', 'ibdmar_register_translation_audit_page' );

function ibdmar_register_translation_audit_page() {
	add_management_page(
		__( 'Auditoria de Tradução', 'ibdmar' ),
		__( 'Auditoria de Tradução', 'ibdmar' ),
		'edit_others_posts',
		'ibdmar-translation-audit',
		'ibdmar_render_translation_audit_page'
	);
}

/**
 * Varre todo post_type marcado como traduzível no Polylang (a mesma lista
 * usada em inc/polylang-integration.php + 'post'/'page' nativos) e devolve,
 * pra cada post publicado no idioma padrão, quais idiomas ainda não têm
 * uma versão traduzida ligada via pll_get_post().
 */
function ibdmar_get_missing_translations() {
	if ( ! function_exists( 'pll_languages_list' ) || ! function_exists( 'pll_get_post' ) ) {
		return null;
	}

	$default_lang = function_exists( 'pll_default_language' ) ? pll_default_language() : '';
	$all_langs    = pll_languages_list();

	if ( ! $default_lang || empty( $all_langs ) ) {
		return array();
	}

	$target_langs = array_values( array_diff( $all_langs, array( $default_lang ) ) );

	$post_types = get_post_types( array( 'public' => true ), 'names' );
	unset( $post_types['attachment'] );

	$rows = array();

	foreach ( $post_types as $post_type ) {
		if ( function_exists( 'pll_is_translated_post_type' ) && ! pll_is_translated_post_type( $post_type ) ) {
			continue;
		}

		$posts = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'lang'           => $default_lang,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		foreach ( $posts as $post_id ) {
			$missing = array();

			foreach ( $target_langs as $lang ) {
				if ( ! pll_get_post( $post_id, $lang ) ) {
					$missing[] = $lang;
				}
			}

			if ( $missing ) {
				$post_type_obj = get_post_type_object( $post_type );
				$rows[]        = array(
					'post_type_label' => $post_type_obj ? $post_type_obj->labels->singular_name : $post_type,
					'post_id'         => $post_id,
					'title'           => get_the_title( $post_id ) ?: __( '(sem título)', 'ibdmar' ),
					'missing'         => $missing,
					'edit_link'       => get_edit_post_link( $post_id, '' ),
				);
			}
		}
	}

	return $rows;
}

function ibdmar_render_translation_audit_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		return;
	}

	$rows = ibdmar_get_missing_translations();
	$lang_names = array();

	if ( function_exists( 'pll_languages_list' ) ) {
		$slugs = pll_languages_list();
		$names = pll_languages_list( array( 'fields' => 'name' ) );
		$lang_names = array_combine( $slugs, $names );
	}

	echo '<div class="wrap">';
	echo '<h1>' . esc_html__( 'Auditoria de Tradução', 'ibdmar' ) . '</h1>';
	echo '<p>' . esc_html__( 'O Polylang não traduz conteúdo automaticamente — cada idioma é uma versão separada, criada à mão. Esta lista mostra o que já foi publicado em português mas ainda não tem versão em algum outro idioma.', 'ibdmar' ) . '</p>';
	echo '<p>' . esc_html__( 'Para corrigir: abra o item pelo link "Editar" e use o ícone "+" ao lado do idioma que falta, na caixa de idiomas do Polylang.', 'ibdmar' ) . '</p>';

	if ( null === $rows ) {
		echo '<p><strong>' . esc_html__( 'Polylang não está ativo neste site — não há como auditar traduções.', 'ibdmar' ) . '</strong></p>';
		echo '</div>';
		return;
	}

	if ( empty( $rows ) ) {
		echo '<p>' . esc_html__( 'Nada pendente — todo conteúdo publicado tem versão em todos os idiomas.', 'ibdmar' ) . '</p>';
		ibdmar_render_traducao_automatica_extra();
		echo '</div>';
		return;
	}

	echo '<p>' . sprintf(
		/* translators: %d = number of items missing at least one translation */
		esc_html( _n( '%d item com tradução pendente.', '%d itens com tradução pendente.', count( $rows ), 'ibdmar' ) ),
		count( $rows )
	) . '</p>';

	echo '<table class="widefat striped">';
	echo '<thead><tr>';
	echo '<th>' . esc_html__( 'Tipo', 'ibdmar' ) . '</th>';
	echo '<th>' . esc_html__( 'Título (PT)', 'ibdmar' ) . '</th>';
	echo '<th>' . esc_html__( 'Faltando em', 'ibdmar' ) . '</th>';
	echo '<th>' . esc_html__( 'Ação', 'ibdmar' ) . '</th>';
	echo '</tr></thead><tbody>';

	foreach ( $rows as $row ) {
		$missing_labels = array_map(
			function ( $lang ) use ( $lang_names ) {
				return isset( $lang_names[ $lang ] ) ? $lang_names[ $lang ] : $lang;
			},
			$row['missing']
		);

		echo '<tr>';
		echo '<td>' . esc_html( $row['post_type_label'] ) . '</td>';
		echo '<td>' . esc_html( $row['title'] ) . '</td>';
		echo '<td>' . esc_html( implode( ', ', $missing_labels ) ) . '</td>';
		echo '<td>' . ( $row['edit_link'] ? '<a href="' . esc_url( $row['edit_link'] ) . '">' . esc_html__( 'Editar', 'ibdmar' ) . '</a>' : '—' ) . '</td>';
		echo '</tr>';
	}

	echo '</tbody></table>';
	ibdmar_render_traducao_automatica_extra();
	echo '</div>';
}

/**
 * Posts publicados automaticamente por ibdmar_traduzir_ao_publicar() no
 * mu-plugin (ver wp-mu-plugin/ibdmar-cpts.php) — marcados com a meta
 * `_ibdmar_auto_traduzido`. Não aparecem na tabela acima (já têm tradução),
 * mas ficam listados aqui pra revisão espontânea, sem bloquear a publicação.
 */
function ibdmar_get_traduzidos_automaticamente( $limite = 50 ) {
	return get_posts(
		array(
			'post_type'      => 'any',
			'post_status'    => 'publish',
			'posts_per_page' => $limite,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'meta_key'       => '_ibdmar_auto_traduzido',
			'meta_value'     => '1',
		)
	);
}

/**
 * Posts onde a tradução automática falhou (erro na chamada à API MyMemory,
 * que substituiu o DeepL em 2026-09-13) — meta `_ibdmar_traducao_pendente`
 * guarda os idiomas que ficaram faltando (ex.: "en, fr"). O mu-plugin tenta
 * de novo sozinho uma vez por dia; "Traduzir agora" tenta na hora.
 */
function ibdmar_get_traducoes_pendentes() {
	global $wpdb;

	$post_ids = $wpdb->get_col(
		"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_ibdmar_traducao_pendente'"
	);

	$rows = array();
	foreach ( $post_ids as $post_id ) {
		$rows[] = array(
			'title'     => get_the_title( $post_id ) ?: __( '(sem título)', 'ibdmar' ),
			'idioma'    => get_post_meta( $post_id, '_ibdmar_traducao_pendente', true ),
			'edit_link' => get_edit_post_link( $post_id, '' ),
		);
	}

	return $rows;
}

function ibdmar_render_traducao_automatica_extra() {
	$pendentes = ibdmar_get_traducoes_pendentes();

	if ( $pendentes ) {
		echo '<h2>' . esc_html__( 'Falhas de tradução automática', 'ibdmar' ) . '</h2>';
		echo '<p>' . esc_html__( 'A tradução automática (MyMemory) falhou pra estes itens — o post original foi publicado normalmente, só a versão traduzida não foi criada. A causa mais comum é a cota diária da MyMemory: o site tenta de novo sozinho uma vez por dia. Para não esperar, use "Traduzir agora"; o motivo de cada falha fica em Ferramentas → Log de Tradução.', 'ibdmar' ) . '</p>';
		echo '<table class="widefat striped">';
		echo '<thead><tr><th>' . esc_html__( 'Título', 'ibdmar' ) . '</th><th>' . esc_html__( 'Idioma faltando', 'ibdmar' ) . '</th><th>' . esc_html__( 'Ação', 'ibdmar' ) . '</th></tr></thead><tbody>';
		foreach ( $pendentes as $item ) {
			echo '<tr>';
			echo '<td>' . esc_html( $item['title'] ) . '</td>';
			echo '<td>' . esc_html( $item['idioma'] ) . '</td>';
			echo '<td>' . ( $item['edit_link'] ? '<a href="' . esc_url( $item['edit_link'] ) . '">' . esc_html__( 'Editar', 'ibdmar' ) . '</a>' : '—' ) . '</td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	$auto_traduzidos = ibdmar_get_traduzidos_automaticamente();

	if ( $auto_traduzidos ) {
		echo '<h2>' . esc_html__( 'Traduzido automaticamente (MyMemory)', 'ibdmar' ) . '</h2>';
		echo '<p>' . esc_html__( 'Publicados direto ao ar pela tradução automática ao publicar o original em português — não bloqueiam nada, mas vale uma revisão espontânea de qualidade.', 'ibdmar' ) . '</p>';
		echo '<table class="widefat striped">';
		echo '<thead><tr><th>' . esc_html__( 'Tipo', 'ibdmar' ) . '</th><th>' . esc_html__( 'Título', 'ibdmar' ) . '</th><th>' . esc_html__( 'Idioma', 'ibdmar' ) . '</th><th>' . esc_html__( 'Ação', 'ibdmar' ) . '</th></tr></thead><tbody>';
		foreach ( $auto_traduzidos as $post ) {
			$post_type_obj = get_post_type_object( $post->post_type );
			echo '<tr>';
			echo '<td>' . esc_html( $post_type_obj ? $post_type_obj->labels->singular_name : $post->post_type ) . '</td>';
			echo '<td>' . esc_html( get_the_title( $post ) ) . '</td>';
			echo '<td>' . esc_html( function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $post->ID ) : '' ) . '</td>';
			echo '<td><a href="' . esc_url( get_edit_post_link( $post->ID, '' ) ) . '">' . esc_html__( 'Editar', 'ibdmar' ) . '</a></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}
}
