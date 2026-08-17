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
	echo '</div>';
}
