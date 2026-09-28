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
