<?php
/**
 * Helpers reais pro fluxo Cadastro → Minha Área (Ranyer, 2026-08-22 — antes
 * fora de escopo, ver ibdmar-project memory). O CPT 'associado' é do
 * mu-plugin do Marcelo; usamos só via API pública (get_posts/get_field),
 * nunca registramos ele aqui.
 *
 * Mapeamento de status (o Figma pede 4 estados — Ativa/Em análise/
 * Pendente/Inativa — mas o campo real 'status_pagamento' só tem 2:
 * adimplente/inadimplente. Cobrimos o eixo que falta com o post_status
 * nativo do WP, sem alterar o campo do Marcelo):
 *   pending                              -> Em análise
 *   publish + status_pagamento=adimplente -> Ativa
 *   publish + status_pagamento=inadimplente -> Pendente
 *   qualquer outro (draft/trash/etc.)     -> Inativa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_get_associado_post( $user_id ) {
	if ( ! $user_id ) {
		return null;
	}

	$posts = get_posts(
		array(
			'post_type'      => 'associado',
			'post_status'    => array( 'publish', 'pending', 'draft' ),
			'posts_per_page' => 1,
			'meta_key'       => 'usuario_vinculado',
			'meta_value'     => $user_id,
		)
	);

	return ! empty( $posts ) ? $posts[0] : null;
}

/**
 * Decide o destino pós-login real de um usuário (staff / associado com
 * cadastro / logado sem cadastro). Fica aqui (não em page-login.php) porque
 * page-cadastro.php também precisa dela pro próprio redirect de "já logado"
 * — WordPress só carrega UM template de página por requisição, então uma
 * função definida dentro de outro arquivo de template nunca existiria nesse
 * contexto (bug real encontrado e corrigido em 2026-08-22 ao testar o fluxo
 * ponta a ponta: "Call to undefined function" ao acessar /cadastro/).
 *
 * "Staff" é quem pode usar o painel (ibdmar_pode_usar_painel(), em
 * inc/auth-security.php) — a mesma regra que as telas do painel checam, senão
 * alguém mandado pra lá seria devolvido pro login.
 */
function ibdmar_post_login_redirect_url( $user_id ) {
	if ( ibdmar_pode_usar_painel( $user_id ) ) {
		return home_url( '/administrativo/painel/' );
	}
	if ( ibdmar_get_associado_post( $user_id ) ) {
		return ibdmar_nav_translated_url( 'minha-area', '/minha-area/' );
	}
	return ibdmar_nav_translated_url( 'cadastro', '/cadastro/' );
}

function ibdmar_associado_status_badge( $associado_post ) {
	if ( ! $associado_post ) {
		return array( 'label' => '', 'class' => '' );
	}

	if ( 'pending' === $associado_post->post_status ) {
		return array( 'label' => __( 'Em análise', 'ibdmar' ), 'class' => 'em-analise' );
	}

	if ( 'publish' === $associado_post->post_status ) {
		$status_pagamento = function_exists( 'get_field' ) ? get_field( 'status_pagamento', $associado_post->ID ) : '';
		if ( 'adimplente' === $status_pagamento ) {
			return array( 'label' => __( 'Ativa', 'ibdmar' ), 'class' => 'ativa' );
		}
		return array( 'label' => __( 'Pendente', 'ibdmar' ), 'class' => 'pendente' );
	}

	return array( 'label' => __( 'Inativa', 'ibdmar' ), 'class' => 'inativa' );
}

/**
 * Nacionalidade do associado (2026-10-09, decisão do IBDMar): o CPF é
 * obrigatório só para brasileiros. Quem marca "Outra" no cadastro pode deixar
 * o CPF em branco; se preencher, ele é conferido como o de qualquer pessoa.
 * Fica no campo ACF 'nacionalidade' do associado (mu-plugin). Quem se
 * cadastrou antes, quando todo mundo precisava de CPF, conta como brasileiro.
 */
function ibdmar_nacionalidades() {
	return array(
		'brasileira'  => __( 'Brasileira', 'ibdmar' ),
		'estrangeira' => __( 'Outra', 'ibdmar' ),
	);
}

function ibdmar_nacionalidade_do_associado( $associado_id ) {
	$valor = function_exists( 'get_field' ) ? get_field( 'nacionalidade', $associado_id ) : '';
	return 'estrangeira' === $valor ? 'estrangeira' : 'brasileira';
}
