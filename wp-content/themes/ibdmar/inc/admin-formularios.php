<?php
/**
 * Apoio aos formulários do Administrativo.
 *
 * Por enquanto, o tratamento de sessão expirada. Antes, um nonce vencido
 * terminava em wp_die( 'Sessão expirada, tente novamente.' ): uma página
 * branca, sem menu, sem caminho de volta — e "tente novamente" era
 * impossível de cumprir, porque o botão voltar do navegador traz o
 * formulário recarregado do banco, sem o que a pessoa tinha digitado.
 *
 * Agora a pessoa volta para o próprio formulário com uma explicação. O que
 * ela digitou é recuperado no navegador, pelo rascunho local que
 * assets/js/admin-form-guard.js mantém — deliberadamente NÃO pelo conteúdo
 * do POST: ele não passou pela verificação de nonce, então é conteúdo não
 * confiável, e devolvê-lo preenchido na tela seguinte permitiria plantar
 * conteúdo no formulário de outra pessoa.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Devolve a pessoa ao formulário quando o nonce não confere.
 *
 * Nenhuma alteração é feita: a ação simplesmente não acontece.
 *
 * @param string $url_formulario URL da tela de formulário de origem.
 */
function ibdmar_admin_sessao_expirada( $url_formulario ) {
	wp_safe_redirect( add_query_arg( 'ibdmar_erro', 'sessao', $url_formulario ) );
	exit;
}

/**
 * post_id enviado no formulário, para montar a URL de volta.
 *
 * Vem de um POST que não passou na verificação de nonce, então serve só
 * para navegação: absint() garante que é um número e wp_safe_redirect()
 * garante que o destino é deste site.
 *
 * @param string $campo Nome do campo ('post_id' ou 'evento_id').
 * @return int
 */
function ibdmar_admin_post_id_bruto( $campo = 'post_id' ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- valor usado só para montar a URL de retorno.
	return isset( $_POST[ $campo ] ) ? absint( $_POST[ $campo ] ) : 0;
}

/**
 * Imprime o aviso de sessão expirada, quando for o caso.
 *
 * Substitui a mensagem de erro genérica da tela: "Confira o título e tente
 * novamente" seria mentira aqui — o título estava certo, o que venceu foi a
 * sessão.
 *
 * @return bool true se imprimiu (a tela deve pular as outras mensagens de erro).
 */
function ibdmar_admin_aviso_sessao_expirada() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- só decide qual mensagem mostrar.
	if ( ! isset( $_GET['ibdmar_erro'] ) || 'sessao' !== $_GET['ibdmar_erro'] ) {
		return false;
	}

	printf(
		'<div class="ibdmar-admin__notice ibdmar-admin__notice--warning" role="alert">%s</div>',
		esc_html__( 'Sua sessão expirou antes de salvar e nada foi gravado. Se aparecer aqui embaixo o botão "Restaurar o que eu havia digitado", use-o para trazer o texto de volta e salve outra vez.', 'ibdmar' )
	);

	return true;
}

/**
 * Categorias de uma taxonomia agrupadas por idioma, para o <select> dos
 * formulários do painel (2026-11-01, pedido do Ranyer).
 *
 * O problema que isso resolve: a lista era um get_terms() com
 * `'lang' => ''` (todos os idiomas) jogado num <select> plano, em ordem
 * alfabética. Na prática saíam as ~36 categorias dos 4 idiomas misturadas
 * numa coluna só — "¡Al Mar!", "À l'Agenda", "Academic Radar", "Ao Mar!",
 * "Between Lines and Waves"… — com três "Institucional" seguidos (pt, es e
 * o do francês) sem nada que dissesse qual era qual. Escolher a categoria
 * certa dependia de adivinhar o idioma pelo acento da palavra, e marcar uma
 * de outro idioma não dá erro nenhum: a notícia só some dos filtros daquela
 * editoria.
 *
 * Agora cada idioma é um <optgroup> com o nome do idioma no cabeçalho, o
 * idioma da própria notícia vem primeiro (é o que a pessoa quer em 99% dos
 * casos) e, dentro de cada grupo, os nomes saem em ordem alfabética do
 * idioma (pt-BR ordena "Área" junto de "Agenda", o que `ORDER BY` do MySQL
 * não faz).
 *
 * Sem o Polylang ativo, ou se nenhum termo tiver idioma, devolve um único
 * grupo sem rótulo — ou seja, o <select> plano de antes.
 *
 * @param string $taxonomy       Taxonomia ('categoria_noticia', ...).
 * @param string $idioma_primeiro Slug do idioma que vem primeiro ('pt', 'en', ...), ou ''.
 * @return array[] Lista de array( 'rotulo' => string, 'termos' => WP_Term[] ).
 */
function ibdmar_admin_termos_por_idioma( $taxonomy, $idioma_primeiro = '' ) {
	$termos = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			// Todos os idiomas: o painel edita notícia de qualquer um deles,
			// e o Polylang filtraria pelo idioma da tela (sempre o do
			// administrativo, não o da notícia).
			'lang'       => '',
		)
	);

	if ( empty( $termos ) || is_wp_error( $termos ) ) {
		return array();
	}

	if ( ! function_exists( 'pll_get_term_language' ) ) {
		return array( array( 'rotulo' => '', 'termos' => $termos ) );
	}

	// Nome de cada idioma como o Polylang o mostra ("Português", "English"…).
	$ibdmar_nomes = array();
	if ( function_exists( 'pll_languages_list' ) ) {
		$ibdmar_slugs       = (array) pll_languages_list( array( 'fields' => 'slug' ) );
		$ibdmar_nomes_lista = (array) pll_languages_list( array( 'fields' => 'name' ) );
		// As duas listas vêm do mesmo Polylang e têm o mesmo tamanho; a
		// conferência é só para array_combine() não lançar ValueError (PHP 8)
		// e derrubar a tela do formulário se um dia deixarem de ter.
		if ( count( $ibdmar_slugs ) === count( $ibdmar_nomes_lista ) ) {
			$ibdmar_nomes = array_combine( $ibdmar_slugs, $ibdmar_nomes_lista );
		}
	}

	$ibdmar_grupos = array();
	foreach ( $termos as $ibdmar_termo ) {
		$ibdmar_idioma = (string) pll_get_term_language( $ibdmar_termo->term_id );
		$ibdmar_grupos[ $ibdmar_idioma ][] = $ibdmar_termo;
	}

	// Nenhum termo tem idioma (Polylang ativo, taxonomia não traduzível):
	// volta a ser uma lista só, sem cabeçalho de grupo.
	if ( array_keys( $ibdmar_grupos ) === array( '' ) ) {
		return array( array( 'rotulo' => '', 'termos' => $termos ) );
	}

	// Idioma da notícia primeiro; os outros na ordem do Polylang; o grupo
	// sem idioma (termo antigo, criado antes do Polylang) por último.
	$ibdmar_ordem = array();
	if ( $idioma_primeiro && isset( $ibdmar_grupos[ $idioma_primeiro ] ) ) {
		$ibdmar_ordem[] = $idioma_primeiro;
	}
	foreach ( array_keys( $ibdmar_nomes ) as $ibdmar_slug ) {
		if ( isset( $ibdmar_grupos[ $ibdmar_slug ] ) && ! in_array( $ibdmar_slug, $ibdmar_ordem, true ) ) {
			$ibdmar_ordem[] = $ibdmar_slug;
		}
	}
	foreach ( array_keys( $ibdmar_grupos ) as $ibdmar_slug ) {
		if ( ! in_array( $ibdmar_slug, $ibdmar_ordem, true ) ) {
			$ibdmar_ordem[] = $ibdmar_slug;
		}
	}

	$ibdmar_lista = array();
	foreach ( $ibdmar_ordem as $ibdmar_slug ) {
		$ibdmar_do_grupo = $ibdmar_grupos[ $ibdmar_slug ];
		// Ordem alfabética do idioma: Collator quando a extensão intl existe
		// no servidor, strcoll() como segunda opção (a Hostinger tem as duas,
		// mas o Local/Flywheel nem sempre traz a intl).
		if ( class_exists( 'Collator' ) ) {
			$ibdmar_collator = new Collator( $ibdmar_slug ? $ibdmar_slug : 'pt_BR' );
			usort(
				$ibdmar_do_grupo,
				function ( $a, $b ) use ( $ibdmar_collator ) {
					return (int) $ibdmar_collator->compare( $a->name, $b->name );
				}
			);
		} else {
			usort(
				$ibdmar_do_grupo,
				function ( $a, $b ) {
					return strcasecmp( remove_accents( $a->name ), remove_accents( $b->name ) );
				}
			);
		}

		$ibdmar_lista[] = array(
			'rotulo' => isset( $ibdmar_nomes[ $ibdmar_slug ] ) ? $ibdmar_nomes[ $ibdmar_slug ] : ( $ibdmar_slug ? strtoupper( $ibdmar_slug ) : __( 'Sem idioma definido', 'ibdmar' ) ),
			'termos' => $ibdmar_do_grupo,
		);
	}

	return $ibdmar_lista;
}
