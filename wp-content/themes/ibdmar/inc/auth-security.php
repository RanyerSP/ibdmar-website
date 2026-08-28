<?php
/**
 * Reforço de segurança do login/cadastro (Ranyer, 2026-08-26).
 *
 * O login continua sendo o do WordPress (wp_signon / wp_authenticate) — este
 * arquivo NÃO substitui o motor de autenticação, só adiciona camadas em cima
 * dele, via hooks, para valer tanto no login público (/entrar/), quanto no
 * admin (/administrativo/) e no próprio wp-login.php:
 *
 *   1. Validação real de CPF (dígitos verificadores) no cadastro.
 *   2. Força mínima de senha no cadastro.
 *   3. Anti força-bruta: bloqueio temporário por IP após N tentativas.
 *   4. Confirmação de e-mail: conta nasce inativa e só loga após confirmar.
 *
 * Funções ficam prefixadas com ibdmar_ e são chamadas pelos templates
 * (page-cadastro.php) e por hooks registrados no fim do arquivo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================================
 * 1. VALIDAÇÃO DE CPF
 * ========================================================================= */

/**
 * Valida um CPF pelos dígitos verificadores. Aceita com ou sem máscara.
 * Retorna true só se for um CPF matematicamente válido.
 */
function ibdmar_validar_cpf( $cpf ) {
	$cpf = preg_replace( '/\D/', '', (string) $cpf );

	if ( strlen( $cpf ) !== 11 ) {
		return false;
	}

	// Rejeita sequências repetidas (000..., 111..., etc.) — passam na conta
	// mas nunca são CPFs reais.
	if ( preg_match( '/^(\d)\1{10}$/', $cpf ) ) {
		return false;
	}

	for ( $t = 9; $t < 11; $t++ ) {
		$soma = 0;
		for ( $i = 0; $i < $t; $i++ ) {
			$soma += (int) $cpf[ $i ] * ( ( $t + 1 ) - $i );
		}
		$digito = ( ( $soma * 10 ) % 11 ) % 10;
		if ( (int) $cpf[ $t ] !== $digito ) {
			return false;
		}
	}

	return true;
}

/**
 * Normaliza o CPF para o formato só-dígitos, para gravar sempre igual.
 */
function ibdmar_normalizar_cpf( $cpf ) {
	return preg_replace( '/\D/', '', (string) $cpf );
}

/* =========================================================================
 * 2. FORÇA DE SENHA
 * ========================================================================= */

/**
 * Regra mínima de senha no cadastro público. Devolve string de erro
 * (traduzida) ou '' se a senha passa. Mínimo: 8 caracteres, com letra e
 * número. Mantém simples de propósito — sem exigir símbolo, para não travar
 * associados menos técnicos; o comprimento é o que mais importa.
 */
function ibdmar_validar_forca_senha( $senha ) {
	if ( strlen( $senha ) < 8 ) {
		return __( 'A senha precisa ter pelo menos 8 caracteres.', 'ibdmar' );
	}
	if ( ! preg_match( '/[A-Za-z]/', $senha ) || ! preg_match( '/\d/', $senha ) ) {
		return __( 'A senha precisa conter letras e números.', 'ibdmar' );
	}
	return '';
}

/* =========================================================================
 * 3. ANTI FORÇA-BRUTA (por IP, via transient)
 * ========================================================================= */

const IBDMAR_LOGIN_MAX_TENTATIVAS = 5;      // tentativas antes do bloqueio
const IBDMAR_LOGIN_JANELA         = 900;    // 15 min de contagem/bloqueio

/**
 * IP do cliente, considerando proxy da Hostinger. Só para chave de rate-limit
 * (não é usado para autorizar nada), então um cabeçalho forjado no máximo
 * atrapalha o próprio atacante.
 */
function ibdmar_client_ip() {
	$candidatos = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' );
	foreach ( $candidatos as $chave ) {
		if ( ! empty( $_SERVER[ $chave ] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER[ $chave ] ) );
			$ip = trim( explode( ',', $ip )[0] );
			if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
				return $ip;
			}
		}
	}
	return 'desconhecido';
}

function ibdmar_login_transient_key( $ip = null ) {
	$ip = $ip ? $ip : ibdmar_client_ip();
	return 'ibdmar_login_fail_' . md5( $ip );
}

/**
 * Está bloqueado agora? (tentativas >= limite dentro da janela)
 */
function ibdmar_login_bloqueado() {
	$tentativas = (int) get_transient( ibdmar_login_transient_key() );
	return $tentativas >= IBDMAR_LOGIN_MAX_TENTATIVAS;
}

/**
 * Registra uma falha de login e renova a janela.
 */
function ibdmar_registrar_falha_login() {
	$key        = ibdmar_login_transient_key();
	$tentativas = (int) get_transient( $key ) + 1;
	set_transient( $key, $tentativas, IBDMAR_LOGIN_JANELA );
}

/**
 * Limpa o contador (chamar após login bem-sucedido).
 */
function ibdmar_limpar_falhas_login() {
	delete_transient( ibdmar_login_transient_key() );
}

/**
 * Gancho no funil de autenticação do WP: barra ANTES de checar a senha
 * quando o IP está bloqueado. Vale para wp_signon (nossas telas) e para o
 * wp-login.php padrão. Prioridade 30 para rodar depois das checagens básicas
 * do core (usuário/senha vazios).
 */
add_filter( 'authenticate', 'ibdmar_authenticate_rate_limit', 30, 1 );
function ibdmar_authenticate_rate_limit( $user ) {
	if ( ibdmar_login_bloqueado() ) {
		return new WP_Error(
			'ibdmar_rate_limited',
			__( 'Muitas tentativas de login. Aguarde alguns minutos e tente novamente.', 'ibdmar' )
		);
	}
	return $user;
}

// Conta cada falha (evento nativo do WP, disparado por qualquer login errado).
add_action( 'wp_login_failed', 'ibdmar_registrar_falha_login' );

// Zera o contador quando alguém entra de verdade.
add_action( 'wp_login', 'ibdmar_limpar_falhas_login' );

/* =========================================================================
 * 4. CONFIRMAÇÃO DE E-MAIL
 * ========================================================================= */

const IBDMAR_META_EMAIL_OK    = 'ibdmar_email_verificado';
const IBDMAR_META_EMAIL_TOKEN = 'ibdmar_email_token';

/**
 * Marca um usuário recém-criado como não-verificado e envia o e-mail de
 * confirmação com um link contendo um token. Chamar logo após wp_insert_user
 * no cadastro público.
 */
function ibdmar_iniciar_verificacao_email( $user_id ) {
	$token = wp_generate_password( 32, false );
	update_user_meta( $user_id, IBDMAR_META_EMAIL_OK, 0 );
	update_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN, wp_hash( $token ) );

	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return;
	}

	$link = add_query_arg(
		array(
			'ibdmar_verificar' => rawurlencode( $token ),
			'uid'              => $user_id,
		),
		home_url( '/entrar/' )
	);

	$assunto = __( 'Confirme seu e-mail — IBDMAR', 'ibdmar' );
	$corpo   = sprintf(
		/* translators: %s: link de confirmação */
		__( "Olá,\n\nPara ativar sua conta no IBDMAR, confirme seu e-mail clicando no link abaixo:\n\n%s\n\nSe você não fez este cadastro, ignore esta mensagem.", 'ibdmar' ),
		esc_url_raw( $link )
	);

	wp_mail( $user->user_email, $assunto, $corpo );
}

/**
 * O usuário já confirmou o e-mail? Staff (edit_posts) é dispensado — contas
 * internas são criadas pela equipe no wp-admin, não pelo cadastro público.
 */
function ibdmar_email_verificado( $user_id ) {
	if ( user_can( $user_id, 'edit_posts' ) ) {
		return true;
	}
	// Contas antigas, anteriores a este recurso, não têm a meta: trata como
	// verificadas para não trancar ninguém que já usava o site.
	$meta = get_user_meta( $user_id, IBDMAR_META_EMAIL_OK, true );
	if ( '' === $meta ) {
		return true;
	}
	return '1' === (string) $meta || 1 === (int) $meta;
}

/**
 * Barra o login de quem ainda não confirmou o e-mail. Roda no filtro
 * wp_authenticate_user, já com o objeto de usuário resolvido e a senha certa.
 */
add_filter( 'wp_authenticate_user', 'ibdmar_bloquear_email_nao_verificado', 10, 1 );
function ibdmar_bloquear_email_nao_verificado( $user ) {
	if ( is_wp_error( $user ) ) {
		return $user;
	}
	if ( ! ibdmar_email_verificado( $user->ID ) ) {
		// Reenvia o link, mas no máximo uma vez a cada 5 min por usuário, para
		// uma sequência de tentativas não disparar uma enxurrada de e-mails.
		$throttle = 'ibdmar_reenvio_' . $user->ID;
		if ( ! get_transient( $throttle ) ) {
			ibdmar_iniciar_verificacao_email( $user->ID );
			set_transient( $throttle, 1, 5 * MINUTE_IN_SECONDS );
		}
		return new WP_Error(
			'ibdmar_email_nao_verificado',
			__( 'Confirme seu e-mail antes de entrar. Reenviamos o link para sua caixa de entrada.', 'ibdmar' )
		);
	}
	return $user;
}

/**
 * Processa o clique no link de confirmação (?ibdmar_verificar=token&uid=ID).
 * Registrado no init para pegar o parâmetro em qualquer página (o link aponta
 * para /entrar/, mas a checagem é independente do template).
 */
add_action( 'init', 'ibdmar_processar_verificacao_email' );
function ibdmar_processar_verificacao_email() {
	if ( empty( $_GET['ibdmar_verificar'] ) || empty( $_GET['uid'] ) ) {
		return;
	}

	$uid   = absint( $_GET['uid'] );
	$token = sanitize_text_field( wp_unslash( $_GET['ibdmar_verificar'] ) );
	$hash  = get_user_meta( $uid, IBDMAR_META_EMAIL_TOKEN, true );

	if ( $hash && hash_equals( $hash, wp_hash( $token ) ) ) {
		update_user_meta( $uid, IBDMAR_META_EMAIL_OK, 1 );
		delete_user_meta( $uid, IBDMAR_META_EMAIL_TOKEN );
		wp_safe_redirect( add_query_arg( 'ibdmar_verificado', '1', home_url( '/entrar/' ) ) );
		exit;
	}

	wp_safe_redirect( add_query_arg( 'ibdmar_verificado', '0', home_url( '/entrar/' ) ) );
	exit;
}
