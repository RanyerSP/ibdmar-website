<?php
/**
 * Handlers de Associados — fila de aprovação (page-admin-associado-form.php
 * / page-admin-associados.php). Mesmo padrão nonce+admin-post.php das
 * outras seções. CPT real 'associado' do backend do Marcelo — só edita
 * cadastros já criados pelo fluxo público /cadastro/ (page-cadastro.php),
 * não cria novos do zero: um associado sempre precisa de um usuário WP
 * vinculado (campo 'usuario_vinculado'), que só o próprio cadastro público
 * cria. Mapeamento de status real em inc/associado.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_admin_associado_save_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;

	if ( ! $ibdmar_post_id || 'associado' !== get_post_type( $ibdmar_post_id ) || ! isset( $_POST['ibdmar_admin_associado_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_associado_nonce'] ) ), 'ibdmar_admin_associado_save_' . $ibdmar_post_id ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/associados/formulario/?post_id=' . ibdmar_admin_post_id_bruto() ) );
	}

	$ibdmar_nome       = isset( $_POST['nome'] ) ? sanitize_text_field( wp_unslash( $_POST['nome'] ) ) : '';
	// (2026-10-21) 'draft' = Inativa (mapeamento em inc/associado.php). Antes
	// qualquer valor que não fosse 'publish' virava 'pending', então um
	// cadastro inativo voltava para "Em análise" ao ser salvo. Valor
	// desconhecido mantém o status atual em vez de rebaixar o cadastro.
	$ibdmar_situacao_post = isset( $_POST['situacao'] ) ? sanitize_key( wp_unslash( $_POST['situacao'] ) ) : '';
	$ibdmar_situacao      = in_array( $ibdmar_situacao_post, array( 'publish', 'pending', 'draft' ), true ) ? $ibdmar_situacao_post : get_post_status( $ibdmar_post_id );
	$ibdmar_categoria  = isset( $_POST['categoria_associado'] ) ? sanitize_text_field( wp_unslash( $_POST['categoria_associado'] ) ) : '';
	$ibdmar_pagamento  = isset( $_POST['status_pagamento'] ) && 'adimplente' === $_POST['status_pagamento'] ? 'adimplente' : 'inadimplente';
	$ibdmar_cpf        = isset( $_POST['cpf'] ) ? sanitize_text_field( wp_unslash( $_POST['cpf'] ) ) : '';
	$ibdmar_telefone   = isset( $_POST['telefone'] ) ? sanitize_text_field( wp_unslash( $_POST['telefone'] ) ) : '';
	$ibdmar_numero     = isset( $_POST['numero_associado'] ) ? sanitize_text_field( wp_unslash( $_POST['numero_associado'] ) ) : '';
	$ibdmar_desde      = isset( $_POST['associado_desde'] ) ? sanitize_text_field( wp_unslash( $_POST['associado_desde'] ) ) : '';
	$ibdmar_anuidade   = isset( $_POST['anuidade_validade'] ) ? sanitize_text_field( wp_unslash( $_POST['anuidade_validade'] ) ) : '';

	if ( '' === $ibdmar_nome ) {
		wp_safe_redirect( home_url( '/administrativo/associados/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
		exit;
	}

	// 2026-09-24: CPF editado pelo painel segue a mesma regra do Cadastro do
	// site (page-cadastro.php) — valida os dígitos verificadores e grava só
	// os números. Antes era gravado exatamente como digitado (com ou sem
	// pontos/traço), misturando formatos. Vazio continua permitido: nem todo
	// associado antigo tem CPF registrado.
	if ( '' !== $ibdmar_cpf ) {
		if ( ! ibdmar_validar_cpf( $ibdmar_cpf ) ) {
			wp_safe_redirect( home_url( '/administrativo/associados/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=cpf' ) );
			exit;
		}
		$ibdmar_cpf = ibdmar_normalizar_cpf( $ibdmar_cpf );
	}

	// (2026-11-01) Telefone pela mesma regra do Cadastro e da Minha Área
	// (ibdmar_telefone_valido(), em inc/privacidade.php). Até aqui o painel
	// gravava o campo como viesse, letras inclusive. Vazio continua
	// permitido: nem todo associado antigo tem telefone registrado.
	$ibdmar_telefone = trim( $ibdmar_telefone );
	if ( '' !== $ibdmar_telefone && ! ibdmar_telefone_valido( $ibdmar_telefone ) ) {
		wp_safe_redirect( home_url( '/administrativo/associados/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=telefone' ) );
		exit;
	}

	$ibdmar_atualizado = wp_update_post(
		array(
			'ID'          => $ibdmar_post_id,
			'post_title'  => $ibdmar_nome,
			'post_status' => $ibdmar_situacao,
		),
		true
	);

	// (2026-10-21) Antes um erro aqui seguia para "salvo com sucesso".
	if ( is_wp_error( $ibdmar_atualizado ) ) {
		wp_safe_redirect( home_url( '/administrativo/associados/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
		exit;
	}

	if ( function_exists( 'update_field' ) ) {
		update_field( 'categoria_associado', $ibdmar_categoria, $ibdmar_post_id );
		update_field( 'status_pagamento', $ibdmar_pagamento, $ibdmar_post_id );
		update_field( 'cpf', $ibdmar_cpf, $ibdmar_post_id );
		// Só quando o campo veio: um formulário aberto antes da mudança de
		// 2026-10-09 não tem o seletor e não deve apagar o que está gravado.
		if ( isset( $_POST['nacionalidade'] ) && array_key_exists( $_POST['nacionalidade'], ibdmar_nacionalidades() ) ) {
			update_field( 'nacionalidade', sanitize_key( $_POST['nacionalidade'] ), $ibdmar_post_id );
		}
		update_field( 'telefone', $ibdmar_telefone, $ibdmar_post_id );
		update_field( 'numero_associado', $ibdmar_numero, $ibdmar_post_id );
		update_field( 'associado_desde', str_replace( '-', '', $ibdmar_desde ), $ibdmar_post_id );
		update_field( 'anuidade_validade', str_replace( '-', '', $ibdmar_anuidade ), $ibdmar_post_id );
	}

	if ( ! empty( $_FILES['comprovante']['name'] ) ) {
		// Pasta privada + nome imprevisível: ver inc/comprovante.php.
		$ibdmar_comprovante_id = ibdmar_comprovante_enviar( 'comprovante', $ibdmar_post_id, __( 'o comprovante', 'ibdmar' ) );
		if ( $ibdmar_comprovante_id && function_exists( 'update_field' ) ) {
			update_field( 'comprovante', $ibdmar_comprovante_id, $ibdmar_post_id );
		}
	}

	wp_safe_redirect( home_url( '/administrativo/associados/?ibdmar_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_associado_save', 'ibdmar_admin_associado_save_handler' );

function ibdmar_admin_associado_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

	if ( ! $ibdmar_post_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_associado_delete_' . $ibdmar_post_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( 'associado' === get_post_type( $ibdmar_post_id ) ) {
		wp_trash_post( $ibdmar_post_id );
	}

	wp_safe_redirect( home_url( '/administrativo/associados/?ibdmar_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_associado_delete', 'ibdmar_admin_associado_delete_handler' );
