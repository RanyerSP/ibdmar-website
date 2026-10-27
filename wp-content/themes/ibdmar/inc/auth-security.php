<?php
/**
 * Reforço de segurança do login/cadastro (Ranyer, 2026-08-26).
 *
 * O login continua sendo o do WordPress (wp_signon / wp_authenticate) — este
 * arquivo NÃO substitui o motor de autenticação, só adiciona camadas em cima
 * dele, via hooks, para valer tanto no login público (/entrar/), quanto no
 * admin (/administrativo/) e no próprio wp-login.php:
 *
 *   0. Quem é equipe (acesso ao Painel Administrativo).
 *   1. Validação real de CPF (dígitos verificadores) no cadastro.
 *   2. Força mínima de senha (na criação da senha depois de confirmar o
 *      e-mail e em toda troca de senha; desde 2026-10-21 o cadastro não pede
 *      senha).
 *   3. Limite de tentativas por IP (login, e também os formulários públicos)
 *      e campo-armadilha contra robôs.
 *   4. Confirmação de e-mail: conta nasce inativa, sem senha conhecida, e o
 *      link de confirmação leva à criação da senha (2026-10-21).
 *   5. "Esqueci a senha" com a cara do site (page-esqueci-senha.php +
 *      page-nova-senha.php) em vez do wp-login.php nativo, e redireciona
 *      quem cair lá por acidente pra tela certa do site.
 *
 * Funções ficam prefixadas com ibdmar_ e são chamadas pelos templates
 * (page-cadastro.php, page-esqueci-senha.php, page-nova-senha.php) e por
 * hooks registrados no fim do arquivo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================================
 * 0. QUEM É EQUIPE
 * ========================================================================= */

/**
 * Pode usar o Painel Administrativo (/administrativo/)?
 *
 * Até 2026-09-29 a checagem era 'edit_posts', capacidade que o WordPress dá
 * também a Colaborador e Autor. Pelo painel, esses papéis conseguiam publicar
 * sem revisão, editar e excluir conteúdo de outras pessoas, enviar arquivos
 * (Colaborador não tem 'upload_files') e ver CPF e telefone de associados e
 * as mensagens de contato — mais do que o próprio papel deles permite no
 * wp-admin. 'edit_others_posts' é a capacidade de Editor e Administrador.
 *
 * Fonte única: handlers (inc/admin-*.php), telas do painel, login do
 * painel e o destino pós-login (inc/associado.php) chamam esta função. Se
 * alguém da equipe for Autor e precisar do painel, a troca é só aqui.
 *
 * @param int|null $user_id Usuário a checar. Padrão: o usuário logado.
 * @return bool
 */
function ibdmar_pode_usar_painel( $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
	return $user_id && user_can( $user_id, 'edit_others_posts' );
}

/**
 * Pode usar o wp-admin nativo, a lista de usuários da API e senha de
 * aplicativo? Colaborador para cima ('edit_posts'): são os papéis que
 * escrevem conteúdo no WordPress. Associado (Assinante) não.
 *
 * Usada em inc/protecao-site.php (seção 5 e lista de usuários da API).
 *
 * @param int|null $user_id Usuário a checar. Padrão: o usuário logado.
 * @return bool
 */
function ibdmar_usa_wp_admin( $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;
	return $user_id && user_can( $user_id, 'edit_posts' );
}

/**
 * Tela do painel aberta sem login (ou com uma conta sem acesso): manda para
 * o login do painel guardando o endereço pedido em redirect_to, e o login
 * volta para ele (page-admin-login.php).
 *
 * Até 2026-10-03 cada tela mandava para /administrativo/ sem o destino, e o
 * login sempre abria o Dashboard. O link do aviso de mensagem nova do Fale
 * Conosco (/administrativo/mensagens/formulario/?post_id=N) perdia a
 * mensagem no caminho.
 *
 * Vale para toda página com modelo page-admin-*.php, menos o próprio login.
 * Roda antes do modelo; a checagem que cada modelo faz no topo continua lá.
 */
add_action( 'template_redirect', 'ibdmar_painel_exigir_login', 1 );
function ibdmar_painel_exigir_login() {
	if ( ! is_page() ) {
		return;
	}

	$modelo = (string) get_page_template_slug( get_queried_object_id() );

	if ( 0 !== strpos( $modelo, 'page-admin-' ) || 'page-admin-login.php' === $modelo || ibdmar_pode_usar_painel() ) {
		return;
	}

	$pedido = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validado em ibdmar_painel_destino().

	wp_safe_redirect( ibdmar_painel_login_url( $pedido ) );
	exit;
}

/**
 * Endereço do login do painel; com $destino válido, leva
 * ?redirect_to=/administrativo/...
 *
 * @param string $destino Endereço para depois do login.
 * @return string
 */
function ibdmar_painel_login_url( $destino = '' ) {
	$url     = home_url( '/administrativo/' );
	$destino = ibdmar_painel_destino( $destino );

	if ( '' === $destino ) {
		return $url;
	}

	// Na URL vai só o caminho, mais curto e legível que o endereço inteiro.
	$partes  = wp_parse_url( $destino );
	$caminho = $partes['path'] . ( isset( $partes['query'] ) ? '?' . $partes['query'] : '' );

	return add_query_arg( 'redirect_to', rawurlencode( $caminho ), $url );
}

/**
 * Valida o destino depois do login do painel. Devolve o endereço completo,
 * ou '' se ele não servir.
 *
 * Só serve endereço deste site cujo caminho começa com /administrativo/.
 * wp_validate_redirect() barra outro domínio (inclusive //outro.com e
 * esquemas como javascript:); a regra do caminho impede que o login do
 * painel vire um redirecionador para qualquer página do site, e um ".."
 * no caminho é recusado porque o navegador o resolveria para fora de
 * /administrativo/.
 *
 * O próprio /administrativo/ (a tela de login) não serve: depois de entrar,
 * o destino padrão é o Dashboard.
 *
 * @param string $destino Caminho (/administrativo/...) ou endereço completo.
 * @return string
 */
function ibdmar_painel_destino( $destino ) {
	if ( ! is_string( $destino ) ) {
		return '';
	}

	$destino = trim( $destino );

	if ( '' === $destino ) {
		return '';
	}

	$site = wp_parse_url( home_url( '/' ) );

	// Caminho relativo à raiz vira endereço completo neste site. "//" no
	// começo não é caminho: é outro domínio sem o esquema.
	if ( '/' === $destino[0] && 0 !== strpos( $destino, '//' ) ) {
		$destino = $site['scheme'] . '://' . $site['host'] . ( isset( $site['port'] ) ? ':' . $site['port'] : '' ) . $destino;
	}

	$destino = wp_validate_redirect( $destino, '' );
	$partes  = '' === $destino ? false : wp_parse_url( $destino );

	if ( ! $partes || empty( $partes['host'] ) || strtolower( $partes['host'] ) !== strtolower( $site['host'] ) ) {
		return '';
	}

	if ( ( isset( $partes['port'] ) ? (int) $partes['port'] : 0 ) !== ( isset( $site['port'] ) ? (int) $site['port'] : 0 ) ) {
		return '';
	}

	$base    = (string) wp_parse_url( home_url( '/administrativo/' ), PHP_URL_PATH );
	$caminho = isset( $partes['path'] ) ? $partes['path'] : '';

	if ( 0 !== strpos( $caminho, $base ) || $caminho === $base ) {
		return '';
	}

	if ( preg_match( '#(^|/)\.\.?(/|$)#', rawurldecode( $caminho ) ) ) {
		return '';
	}

	return $destino;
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

/**
 * Formata o CPF para exibição (000.000.000-00). O banco guarda só dígitos
 * (ver ibdmar_normalizar_cpf()); a máscara é aplicada só na hora de mostrar
 * — Minha Área e formulário do painel. Adicionado 2026-09-24.
 *
 * Aceita valor com ou sem máscara, então também padroniza na tela os CPFs
 * antigos salvos pelo painel antes da normalização (que gravava como fosse
 * digitado). Se não tiver 11 dígitos, devolve o valor original sem mexer,
 * pra não esconder um dado estranho de quem está revisando.
 */
function ibdmar_formatar_cpf( $cpf ) {
	$digitos = ibdmar_normalizar_cpf( $cpf );
	if ( strlen( $digitos ) !== 11 ) {
		return trim( (string) $cpf );
	}
	return substr( $digitos, 0, 3 ) . '.' . substr( $digitos, 3, 3 ) . '.' . substr( $digitos, 6, 3 ) . '-' . substr( $digitos, 9, 2 );
}

/* =========================================================================
 * 2. FORÇA DE SENHA
 * ========================================================================= */

/**
 * Regra mínima de senha. Devolve string de erro (traduzida) ou '' se a senha
 * passa. Mínimo: 8 caracteres, com letra e número. Mantém simples de
 * propósito — sem exigir símbolo, para não travar associados menos técnicos;
 * o comprimento é o que mais importa.
 *
 * Onde vale (2026-10-21): page-nova-senha.php (a senha nova do "Esqueci a
 * senha" e a primeira senha, criada depois de confirmar o e-mail) e a troca
 * nativa do WordPress (ibdmar_forca_senha_reset_nativo(), no fim deste
 * arquivo). Até 2026-10-21 valia também no cadastro, que pedia a senha; ele
 * deixou de pedir (ver ibdmar_processar_verificacao_email()).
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
 * 3. LIMITE DE TENTATIVAS POR IP (via transient) E CAMPO-ARMADILHA
 * ========================================================================= */

/**
 * IP de quem fez a requisição — só para as chaves dos limites de tentativa,
 * nunca para autorizar nada.
 *
 * Só REMOTE_ADDR. Na Hostinger ele já chega com o IP real do visitante: o
 * servidor confia no CDN (hcdn) e aplica o endereço repassado antes do PHP
 * rodar ("Hostinger CDN: Visitor IP addresses in logs and analytics", na
 * central de ajuda da Hostinger). Até 2026-09-29 esta função lia antes os
 * cabeçalhos CF-Connecting-IP e X-Forwarded-For (o primeiro valor), que quem
 * faz a requisição escreve como quiser: o CDN só acrescenta o IP real no FIM
 * do X-Forwarded-For, e o servidor de origem também responde direto, sem
 * passar pelo CDN. Trocando o cabeçalho a cada tentativa, um atacante ganhava
 * um contador novo a cada vez; mandando o IP de outra pessoa, bloqueava o
 * login dela.
 */
function ibdmar_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : 'desconhecido';
}

/**
 * Chave do contador de uma ação para o IP atual. $sufixo separa contadores
 * dentro da mesma ação (ex.: uma conta específica no login).
 */
function ibdmar_limite_chave( $acao, $sufixo = '' ) {
	return 'ibdmar_lim_' . $acao . '_' . md5( ibdmar_limite_ip() . '|' . $sufixo );
}

/**
 * O "IP" que conta para os limites de tentativa (2026-10-21).
 *
 * IPv4 entra inteiro. IPv6 entra só pela rede /64 (os primeiros 64 bits):
 * cada conexão doméstica ou servidor recebe um bloco /64 inteiro, e quem o
 * tem escolhe à vontade qualquer um dos 2^64 endereços dele. Até 2026-10-21 o
 * endereço IPv6 completo entrava na chave, e trocar o fim do endereço a cada
 * tentativa dava um contador novo a cada vez — o mesmo efeito do cabeçalho
 * forjado que ibdmar_client_ip() deixou de ler em 2026-09-29.
 *
 * Endereço IPv4 escrito como IPv6 (::ffff:1.2.3.4, comum em servidor que
 * escuta nos dois protocolos) volta a ser o IPv4, senão ele e o mesmo IP
 * escrito do jeito normal teriam contadores separados.
 *
 * Só para os limites. O registro de consentimento (inc/consentimento.php)
 * continua gravando o endereço inteiro de ibdmar_client_ip().
 */
function ibdmar_limite_ip() {
	$ip = ibdmar_client_ip();

	if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return $ip;
	}

	$binario = inet_pton( $ip );
	if ( false === $binario || 16 !== strlen( $binario ) ) {
		return $ip;
	}

	// ::ffff:a.b.c.d — os 12 primeiros bytes são 0…0 ffff.
	if ( str_repeat( "\0", 10 ) . "\xff\xff" === substr( $binario, 0, 12 ) ) {
		return (string) inet_ntop( substr( $binario, 12 ) );
	}

	return inet_ntop( substr( $binario, 0, 8 ) . str_repeat( "\0", 8 ) ) . '/64';
}

/**
 * O IP atual já chegou a $maximo tentativas desta ação dentro da janela?
 */
function ibdmar_limite_atingido( $acao, $maximo, $sufixo = '' ) {
	return (int) get_transient( ibdmar_limite_chave( $acao, $sufixo ) ) >= $maximo;
}

/**
 * Conta uma tentativa. A janela recomeça a cada tentativa: o bloqueio só
 * termina depois de $janela segundos sem nenhuma nova.
 */
function ibdmar_limite_registrar( $acao, $janela, $sufixo = '' ) {
	$chave = ibdmar_limite_chave( $acao, $sufixo );
	set_transient( $chave, (int) get_transient( $chave ) + 1, $janela );
}

function ibdmar_limite_zerar( $acao, $sufixo = '' ) {
	delete_transient( ibdmar_limite_chave( $acao, $sufixo ) );
}

/**
 * Campo-armadilha dos formulários públicos (Fale Conosco, Cadastro): gente
 * não vê nem preenche; robô que enche todo campo do formulário, sim. Fica
 * fora da tela (display:none alguns robôs reconhecem), fora da tabulação e
 * escondido do leitor de tela.
 */
function ibdmar_campo_armadilha() {
	echo '<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;">'
		. '<label for="ibdmar-hp">Deixe este campo em branco</label>'
		. '<input type="text" id="ibdmar-hp" name="ibdmar_hp" value="" tabindex="-1" autocomplete="off">'
		. '</div>';
}

/**
 * O campo-armadilha veio preenchido?
 */
function ibdmar_armadilha_acionada() {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- só confere se o campo-armadilha veio preenchido; quem chama já verificou o nonce.
	return ! empty( $_POST['ibdmar_hp'] );
}

/*
 * Login: dois contadores, os dois precisam estar abaixo do limite.
 *
 *   - por conta (IP + usuário digitado): 5 erros → aquela conta fica
 *     bloqueada para este IP; o login certo zera este contador;
 *   - por IP (qualquer conta): 20 erros → o IP inteiro fica bloqueado; o
 *     login certo NÃO zera este. Até 2026-09-29 havia um contador só, por IP,
 *     zerado a cada login certo — e como o cadastro é aberto, bastava criar
 *     uma conta própria e entrar nela a cada 4 erros para ter tentativas
 *     infinitas contra qualquer outra conta.
 *
 * 20 por IP (e não 5) para que erros de digitação de várias pessoas atrás do
 * mesmo IP (a rede do escritório) não bloqueiem todo mundo.
 */
const IBDMAR_LOGIN_MAX_POR_CONTA = 5;
const IBDMAR_LOGIN_MAX_POR_IP    = 20;
const IBDMAR_LOGIN_JANELA        = 900; // 15 min de contagem/bloqueio

function ibdmar_login_conta_normalizada( $username ) {
	return strtolower( trim( (string) $username ) );
}

/**
 * Gancho no funil de autenticação do WP: barra quando o IP ou a conta estão
 * bloqueados. Vale para wp_signon (nossas telas), wp-login.php e XML-RPC.
 * Prioridade 30: roda depois da checagem de usuário/senha do core, então
 * durante o bloqueio a resposta é a mesma com a senha certa ou errada.
 */
add_filter( 'authenticate', 'ibdmar_authenticate_rate_limit', 30, 2 );
function ibdmar_authenticate_rate_limit( $user, $username = '' ) {
	$conta = ibdmar_login_conta_normalizada( $username );

	if (
		ibdmar_limite_atingido( 'login', IBDMAR_LOGIN_MAX_POR_IP ) ||
		( '' !== $conta && ibdmar_limite_atingido( 'login', IBDMAR_LOGIN_MAX_POR_CONTA, $conta ) )
	) {
		return new WP_Error(
			'ibdmar_rate_limited',
			__( 'Muitas tentativas de login. Aguarde alguns minutos e tente novamente.', 'ibdmar' )
		);
	}
	return $user;
}

/**
 * Conta cada falha (evento nativo do WP, disparado por qualquer login
 * errado). Não conta: tentativa já barrada pelo limite (senão quem insiste
 * durante o bloqueio o prorroga sem fim) e e-mail não confirmado (só chega
 * aqui com a senha certa — ver seção 4 —, então não é sinal de força bruta).
 */
add_action( 'wp_login_failed', 'ibdmar_registrar_falha_login', 10, 2 );
function ibdmar_registrar_falha_login( $username, $error = null ) {
	if ( is_wp_error( $error ) && array_intersect( array( 'ibdmar_rate_limited', 'ibdmar_email_nao_verificado' ), $error->get_error_codes() ) ) {
		return;
	}

	ibdmar_limite_registrar( 'login', IBDMAR_LOGIN_JANELA );

	$conta = ibdmar_login_conta_normalizada( $username );
	if ( '' !== $conta ) {
		ibdmar_limite_registrar( 'login', IBDMAR_LOGIN_JANELA, $conta );
	}
}

/**
 * Login certo zera só o contador daquela conta (pelo nome de usuário e pelo
 * e-mail, que a tela também aceita). O contador do IP segue até expirar.
 */
add_action( 'wp_login', 'ibdmar_limpar_falhas_login', 10, 2 );
function ibdmar_limpar_falhas_login( $user_login, $user = null ) {
	ibdmar_limite_zerar( 'login', ibdmar_login_conta_normalizada( $user_login ) );
	if ( $user instanceof WP_User ) {
		ibdmar_limite_zerar( 'login', ibdmar_login_conta_normalizada( $user->user_email ) );
	}
}

/* =========================================================================
 * 4. CONFIRMAÇÃO DE E-MAIL
 * ========================================================================= */

const IBDMAR_META_EMAIL_OK    = 'ibdmar_email_verificado';
const IBDMAR_META_EMAIL_TOKEN = 'ibdmar_email_token';

/**
 * Quando o link de confirmação foi gerado (timestamp Unix) e quando o e-mail
 * foi confirmado (timestamp Unix) — 2026-10-21. A segunda serve à exportação
 * dos próprios dados (inc/privacidade.php): é o momento a partir do qual a
 * conta provou ser de quem lê aquela caixa de e-mail.
 */
const IBDMAR_META_EMAIL_TOKEN_EM = 'ibdmar_email_token_em';
const IBDMAR_META_EMAIL_OK_EM    = 'ibdmar_email_verificado_em';

/**
 * Validade do link de confirmação (2026-10-21). Antes ele valia para sempre.
 * Como o cadastro é aberto e a senha era escolhida por quem cadastra, alguém
 * podia criar uma conta com o e-mail de outra pessoa e esperar ela clicar,
 * talvez meses depois, num link que nunca pediu ("pré-apropriação" da
 * conta). 48 horas cobrem quem demora a abrir o e-mail.
 *
 * Desde 2026-10-21 o cadastro também não pede mais senha, e o clique no link
 * troca a senha da conta e leva à criação de uma nova
 * (ibdmar_processar_verificacao_email()): mesmo com o link no prazo, quem
 * cadastrou o e-mail de outra pessoa não fica com senha nenhuma. Quem perder
 * o prazo pede um link pelo "Esqueci minha senha", que também confirma o
 * e-mail (ibdmar_confirmar_email_pela_redefinicao()). Conta de antes disso,
 * com senha escolhida no cadastro, ainda recebe um link novo ao tentar
 * entrar (ibdmar_bloquear_email_nao_verificado()).
 */
const IBDMAR_EMAIL_TOKEN_VALIDADE = 2 * DAY_IN_SECONDS;

/**
 * Intervalo mínimo entre dois e-mails de confirmação para a mesma conta.
 * Conta também o e-mail do próprio cadastro: sem isso, a primeira tentativa
 * de login logo depois de se cadastrar gerava um link novo e invalidava o
 * que tinha acabado de chegar.
 */
const IBDMAR_EMAIL_REENVIO_INTERVALO = 900; // 15 min

/**
 * Marca um usuário recém-criado como não-verificado e envia o e-mail de
 * confirmação com um link contendo um token. Chamar logo após wp_insert_user
 * no cadastro público.
 *
 * O texto do e-mail diz que o link leva à criação da senha (2026-10-21): o
 * cadastro não pede mais senha, e é no clique que a pessoa cria a dela (ver
 * ibdmar_processar_verificacao_email()). Vale também para o reenvio a uma
 * conta antiga, criada com senha: o clique troca essa senha do mesmo jeito.
 */
function ibdmar_iniciar_verificacao_email( $user_id ) {
	$token = wp_generate_password( 32, false );
	update_user_meta( $user_id, IBDMAR_META_EMAIL_OK, 0 );
	update_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN, wp_hash( $token ) );
	update_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN_EM, time() );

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
		/* translators: 1: link de confirmação, 2: validade do link, em horas */
		__( "Olá,\n\nPara ativar sua conta no IBDMAR, abra o link abaixo. Ele confirma este endereço de e-mail e leva à tela onde você cria a senha da sua conta:\n\n%1\$s\n\nO link vale por %2\$d horas.\n\nSe você não fez este cadastro, ignore esta mensagem.", 'ibdmar' ),
		esc_url_raw( $link ),
		(int) floor( IBDMAR_EMAIL_TOKEN_VALIDADE / HOUR_IN_SECONDS )
	);

	wp_mail( $user->user_email, $assunto, $corpo );
	set_transient( 'ibdmar_reenvio_' . $user_id, 1, IBDMAR_EMAIL_REENVIO_INTERVALO );
}

/**
 * Alguém tentou se cadastrar com um e-mail que já tem conta (2026-10-21).
 *
 * A tela do cadastro responde igual a um cadastro novo ("confira seu
 * e-mail"), para não confirmar a quem testa endereços quais têm conta; antes
 * ela dizia "Já existe uma conta com este e-mail". Quem é dono do endereço
 * recebe, no lugar do link de confirmação, este aviso com o caminho para
 * recuperar a senha — que é o que a pessoa costuma querer quando tenta se
 * cadastrar de novo.
 *
 * No máximo um aviso a cada IBDMAR_EMAIL_REENVIO_INTERVALO por conta, para o
 * formulário não virar um jeito de encher a caixa de alguém (o limite por IP
 * do cadastro continua valendo antes disto).
 *
 * @param WP_User $user Dono do e-mail.
 */
function ibdmar_avisar_cadastro_repetido( $user ) {
	if ( ! $user instanceof WP_User || ! is_email( $user->user_email ) ) {
		return;
	}

	$chave = 'ibdmar_aviso_cadastro_' . $user->ID;
	if ( get_transient( $chave ) ) {
		return;
	}
	set_transient( $chave, 1, IBDMAR_EMAIL_REENVIO_INTERVALO );

	$assunto = __( 'Tentativa de cadastro com seu e-mail — IBDMAR', 'ibdmar' );
	$corpo   = sprintf(
		/* translators: %s: link da tela "Esqueci a senha" */
		__( "Olá,\n\nAlguém tentou criar uma conta no IBDMAR com este endereço de e-mail, que já tem uma conta. Nenhuma conta nova foi criada.\n\nSe foi você, não precisa se cadastrar de novo: entre com sua senha. Se não lembra dela, peça uma nova pelo link abaixo:\n\n%s\n\nSe não foi você, ignore esta mensagem — sua conta continua como está.", 'ibdmar' ),
		esc_url_raw( home_url( '/esqueci-senha/' ) )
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
 * Barra o login de quem ainda não confirmou o e-mail.
 *
 * Conta criada pelo cadastro desde 2026-10-21 nasce com uma senha aleatória
 * que ninguém conhece (page-cadastro.php), então aqui só chega, com a senha
 * certa, conta de antes disso, em que a senha foi escolhida no cadastro. Para
 * ela continua valendo o reenvio do link abaixo.
 *
 * Atenção: o filtro wp_authenticate_user roda ANTES de o WordPress conferir
 * a senha (em wp_authenticate_username_password() e
 * wp_authenticate_email_password()). Até 2026-09-29 este código supunha o
 * contrário; resultado: com qualquer senha, a tela dizia "Confirme seu
 * e-mail" — revelando que aquele e-mail tem conta — e disparava o reenvio
 * do link. Agora, com a senha errada, o usuário volta intocado e o próprio
 * WordPress recusa com o erro de senha incorreta (a tela mostra a mensagem
 * genérica).
 */
add_filter( 'wp_authenticate_user', 'ibdmar_bloquear_email_nao_verificado', 10, 2 );
function ibdmar_bloquear_email_nao_verificado( $user, $password = '' ) {
	if ( is_wp_error( $user ) || ibdmar_email_verificado( $user->ID ) ) {
		return $user;
	}

	if ( ! wp_check_password( $password, $user->user_pass, $user->ID ) ) {
		return $user;
	}

	// Reenvia o link, mas no máximo uma vez a cada IBDMAR_EMAIL_REENVIO_INTERVALO
	// por conta, para uma sequência de tentativas não virar uma enxurrada de
	// e-mails (o transient é gravado por ibdmar_iniciar_verificacao_email()).
	if ( ! get_transient( 'ibdmar_reenvio_' . $user->ID ) ) {
		ibdmar_iniciar_verificacao_email( $user->ID );
	}
	return new WP_Error(
		'ibdmar_email_nao_verificado',
		__( 'Confirme seu e-mail antes de entrar. Reenviamos o link para sua caixa de entrada.', 'ibdmar' )
	);
}

/**
 * Processa o clique no link de confirmação (?ibdmar_verificar=token&uid=ID).
 * Registrado no init para pegar o parâmetro em qualquer página (o link aponta
 * para /entrar/, mas a checagem é independente do template).
 *
 * Desde 2026-10-21 o clique também troca a senha e leva à criação de uma
 * nova. O ataque que isso fecha ("pré-apropriação" da conta): alguém cadastra
 * o e-mail de outra pessoa com uma senha que ele conhece; a dona do e-mail
 * recebe o link, clica achando que é dela, e a conta fica confirmada com a
 * senha de quem cadastrou, que entra quando quiser. O cadastro deixou de
 * pedir senha (a conta nasce com uma aleatória), e aqui, no momento em que a
 * dona do e-mail prova que o lê:
 *
 *   1. o e-mail é marcado como confirmado;
 *   2. a senha da conta vira outra aleatória (wp_set_password()), para valer
 *      também para conta de antes de 2026-10-21, criada com a senha de quem
 *      cadastrou;
 *   3. toda sessão aberta da conta cai;
 *   4. sai uma chave de redefinição de senha, a mesma do "Esqueci a senha"
 *      (get_password_reset_key()), e a pessoa vai para /nova-senha/ com ela,
 *      onde cria a senha que vai usar. ibdmar_confirmado=1 só muda o texto
 *      daquela tela.
 *
 * Se a chave não puder ser gerada, a pessoa vai para /entrar/ com o aviso de
 * usar o "Esqueci minha senha", que leva à mesma tela.
 */
add_action( 'init', 'ibdmar_processar_verificacao_email' );
function ibdmar_processar_verificacao_email() {
	if ( empty( $_GET['ibdmar_verificar'] ) || empty( $_GET['uid'] ) ) {
		return;
	}

	$uid   = absint( $_GET['uid'] );
	$token = sanitize_text_field( wp_unslash( $_GET['ibdmar_verificar'] ) );
	$hash  = get_user_meta( $uid, IBDMAR_META_EMAIL_TOKEN, true );
	$user  = $uid ? get_userdata( $uid ) : false;

	if ( $user && $hash && hash_equals( $hash, wp_hash( $token ) ) && ibdmar_token_email_no_prazo( $uid ) ) {
		// O link vale até a senha ser criada (ou até vencer), não um clique só,
		// e abrir o link ainda não confirma o e-mail (2026-10-21): o antivírus
		// do e-mail costuma abrir os links antes da pessoa. Com uso único ela
		// chegaria num link "já usado"; confirmando no simples abrir, a conta
		// ficaria "confirmada" sem ninguém ter agido. Cada clique troca a
		// senha por uma aleatória e gera uma chave nova (a do clique anterior
		// deixa de valer); o e-mail fica confirmado, e o link deixa de valer,
		// quando a senha é criada em /nova-senha/
		// (ibdmar_confirmar_email_pela_redefinicao()) — quem cria a senha
		// com a chave que veio do link provou que lê aquela caixa.

		// wp_set_password() também apaga a chave de redefinição que a conta
		// tivesse (user_activation_key): a chave nova sai depois.
		wp_set_password( wp_generate_password( 32, true, true ), $uid );

		// Derruba toda sessão aberta da conta antes da confirmação (2026-10-21).
		// Pelo login do site não há nenhuma (conta não confirmada não entra),
		// mas a regra não deve depender de todo caminho de login do WordPress
		// passar por ibdmar_bloquear_email_nao_verificado(): o que valia antes
		// de a dona do e-mail confirmar não segue valendo depois.
		if ( class_exists( 'WP_Session_Tokens' ) ) {
			WP_Session_Tokens::get_instance( $uid )->destroy_all();
		}

		$chave = get_password_reset_key( get_userdata( $uid ) );

		if ( is_wp_error( $chave ) ) {
			wp_safe_redirect( add_query_arg( 'ibdmar_verificado', '1', ibdmar_nav_translated_url( 'entrar', '/entrar/' ) ) );
			exit;
		}

		// Mesmos parâmetros do link do e-mail de "Esqueci a senha"
		// (ibdmar_retrieve_password_message()), que page-nova-senha.php lê.
		wp_safe_redirect(
			add_query_arg(
				array(
					'key'               => rawurlencode( $chave ),
					'login'             => rawurlencode( $user->user_login ),
					'ibdmar_confirmado' => '1',
				),
				ibdmar_nav_translated_url( 'nova-senha', '/nova-senha/' )
			)
		);
		exit;
	}

	wp_safe_redirect( add_query_arg( 'ibdmar_verificado', '0', ibdmar_nav_translated_url( 'entrar', '/entrar/' ) ) );
	exit;
}

/**
 * E-mail da conta trocado (pela equipe, no wp-admin): o link de confirmação
 * que foi para o endereço antigo deixa de valer (2026-10-21). Desde que o link
 * leva a criar a senha, ele vale como uma chave da conta; deixado vivo, quem
 * lê a caixa antiga (um endereço digitado errado no cadastro, que a equipe
 * corrigiu) criaria a senha da conta. Conta ainda sem confirmação recebe um
 * link novo, no endereço novo.
 *
 * @param int     $user_id  Conta.
 * @param WP_User $anterior Dados de antes da troca.
 */
add_action( 'profile_update', 'ibdmar_email_trocado_invalida_link', 10, 2 );
function ibdmar_email_trocado_invalida_link( $user_id, $anterior ) {
	$atual = get_userdata( $user_id );

	if ( ! $atual || ! $anterior instanceof WP_User || strtolower( $atual->user_email ) === strtolower( $anterior->user_email ) ) {
		return;
	}
	if ( ! get_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN, true ) ) {
		return;
	}

	delete_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN );
	delete_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN_EM );

	if ( '1' !== (string) get_user_meta( $user_id, IBDMAR_META_EMAIL_OK, true ) ) {
		ibdmar_iniciar_verificacao_email( $user_id );
	}
}

/**
 * Grava a conta como de e-mail confirmado e descarta o link de confirmação
 * pendente (2026-10-21; antes isto ficava dentro de
 * ibdmar_processar_verificacao_email()).
 *
 * @param int $user_id Conta.
 */
function ibdmar_marcar_email_verificado( $user_id ) {
	update_user_meta( $user_id, IBDMAR_META_EMAIL_OK, 1 );
	update_user_meta( $user_id, IBDMAR_META_EMAIL_OK_EM, time() );
	delete_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN );
	delete_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN_EM );
}

/**
 * Senha redefinida pelo link do "Esqueci a senha": o e-mail fica confirmado
 * (2026-10-21). Chamada por page-nova-senha.php depois de reset_password().
 *
 * A chave chegou por e-mail àquele endereço, então quem a usou lê a caixa
 * dele — a mesma prova que o link de confirmação dá. É o caminho de volta da
 * dona de um e-mail que alguém cadastrou antes dela e nunca confirmou: pede
 * senha nova, cria a dela, e a conta passa a ser dela (a senha de quem
 * cadastrou deixa de valer na troca).
 *
 * Só mexe em conta com a marca explícita de "não confirmado". Conta sem a
 * marca (anterior à confirmação de e-mail, ou criada pela equipe) já conta
 * como confirmada, e gravar agora a hora da confirmação mudaria a data a
 * partir da qual a exportação dos dados olha os registros dela
 * (ibdmar_privacidade_conta_desde(), em inc/privacidade.php).
 *
 * @param int $user_id Conta.
 */
function ibdmar_confirmar_email_pela_redefinicao( $user_id ) {
	// Senha criada: o link de confirmação, que valia até aqui (ver
	// ibdmar_processar_verificacao_email()), deixa de valer.
	delete_user_meta( (int) $user_id, IBDMAR_META_EMAIL_TOKEN );
	delete_user_meta( (int) $user_id, IBDMAR_META_EMAIL_TOKEN_EM );

	$meta = get_user_meta( (int) $user_id, IBDMAR_META_EMAIL_OK, true );

	if ( '' === $meta || '1' === (string) $meta ) {
		return;
	}

	ibdmar_marcar_email_verificado( (int) $user_id );
}

/**
 * O link de confirmação desta conta ainda está no prazo
 * (IBDMAR_EMAIL_TOKEN_VALIDADE)?
 *
 * Link gerado antes de 2026-10-21 não tem a hora gravada. Nesse caso conta a
 * data de criação da conta: o link é sempre mais novo que a conta, então se
 * a conta tem menos de 48 horas, o link também tem. Conta mais velha que
 * isso, com link sem hora, cai como expirado — quem ainda não confirmou
 * recebe um link novo (este com hora) ao tentar entrar, ou cria a senha pelo
 * "Esqueci minha senha", que é o que a tela de login sugere desde 2026-10-21
 * (conta criada a partir daí não tem senha com que tentar entrar).
 *
 * @param int $user_id Conta.
 * @return bool
 */
function ibdmar_token_email_no_prazo( $user_id ) {
	$gerado_em = (int) get_user_meta( $user_id, IBDMAR_META_EMAIL_TOKEN_EM, true );

	if ( ! $gerado_em ) {
		$user      = get_userdata( $user_id );
		$gerado_em = $user ? (int) strtotime( $user->user_registered . ' UTC' ) : 0;
	}

	return $gerado_em && ( time() - $gerado_em ) <= IBDMAR_EMAIL_TOKEN_VALIDADE;
}

/* =========================================================================
 * 5. LOGIN SÓ PELO SITE — sem cair no wp-login.php nativo (Ranyer, 2026-09-02)
 * ========================================================================= */

/**
 * O e-mail de "esqueci a senha" (disparado por retrieve_password(), chamada
 * por page-esqueci-senha.php) por padrão manda um link pro wp-login.php cru
 * (?action=rp). Troca só o link — a geração da chave e toda a validação
 * continuam sendo 100% do WP (check_password_reset_key() em
 * page-nova-senha.php confere a mesma chave normalmente).
 */
add_filter( 'retrieve_password_message', 'ibdmar_retrieve_password_message', 10, 4 );
function ibdmar_retrieve_password_message( $message, $key, $user_login, $user_data ) {
	$link = add_query_arg(
		array(
			'key'   => rawurlencode( $key ),
			'login' => rawurlencode( $user_login ),
		),
		// Na tela do idioma de quem pediu (2026-10-21), como o link de
		// confirmação do cadastro; antes ia sempre para a tela em português.
		ibdmar_nav_translated_url( 'nova-senha', '/nova-senha/' )
	);

	return sprintf(
		/* translators: 1: nome do site, 2: link de redefinição de senha */
		__( "Alguém pediu a redefinição de senha da sua conta em %1\$s.\n\nSe foi você, clique no link abaixo para escolher uma senha nova:\n\n%2\$s\n\nSe você não pediu isso, ignore este e-mail — sua senha continua a mesma.", 'ibdmar' ),
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		esc_url_raw( $link )
	);
}

/**
 * Assunto do mesmo e-mail no padrão dos outros do site ("… — IBDMAR") e no
 * idioma do tema (2026-10-21). O do WordPress ("[IBDMAR | BILOS] Password
 * Reset") depende do pacote de idioma do núcleo e não acompanhava o resto.
 */
add_filter( 'retrieve_password_title', 'ibdmar_retrieve_password_title' );
function ibdmar_retrieve_password_title() {
	return __( 'Redefinição de senha — IBDMAR', 'ibdmar' );
}

/**
 * Quem cai no wp-login.php (direto, por link antigo, ou pelo redirect
 * automático do WP ao tentar /wp-admin/ sem sessão) é mandado pra tela com
 * a cara do site em vez de ver a tela crua do WordPress.
 *
 * Só intercepta a tela de login "normal" (sem action, ou action=login), o
 * cadastro nativo (action=register), o pedido de "esqueci a senha"
 * (action=lostpassword) e, desde 2026-10-21, a troca de senha com a chave do
 * e-mail (?action=rp/resetpass, que vai para /nova-senha/ com a mesma chave)
 * — logout (wp_logout_url(), usado no header/sidebar) e o popup de
 * reautenticação em pleno uso do wp-admin (?interim-login=1) continuam
 * intocados. Não afeta
 * admin-post.php/admin-ajax.php — são arquivos totalmente separados do
 * wp-login.php, os formulários do tema que postam pra lá (Contato,
 * Newsletter, todos os handlers do Administrativo) nunca passam por este
 * hook.
 */
add_action( 'login_init', 'ibdmar_redireciona_login_nativo' );
function ibdmar_redireciona_login_nativo() {
	$acao = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : 'login';

	// "Esqueci a senha" nativo (retrievepassword é o nome antigo da mesma
	// ação). Até 2026-10-02 continuava aberto: respondia "não existe uma conta
	// com este nome de usuário ou endereço de e-mail", o que confirma quais
	// e-mails têm conta, e não tinha o limite de pedidos por IP. A tela do site
	// (page-esqueci-senha.php) faz o mesmo pedido com mensagem única e limite.
	// Vale também para quem está logado (qualquer associado podia testar
	// e-mails por aqui); o redirecionamento descarta um POST feito direto.
	if ( in_array( $acao, array( 'lostpassword', 'retrievepassword' ), true ) ) {
		wp_safe_redirect( home_url( '/esqueci-senha/' ) );
		exit;
	}

	// Troca de senha nativa (?action=rp e o envio dela, resetpass), 2026-10-21.
	// Até aqui ficava de pé para links antigos, mas aceitava qualquer senha: a
	// regra de ibdmar_validar_forca_senha() só existe na tela do site. Vai para
	// /nova-senha/ com a mesma chave e o mesmo login (os nomes que
	// page-nova-senha.php lê, e que o e-mail de ibdmar_retrieve_password_message()
	// já manda), e a chave continua sendo conferida pelo WordPress lá.
	// Quem abre ?action=rp&key=…&login=… recebe do WordPress um cookie com a
	// chave e é mandado para a URL sem ela; daí o cookie como segunda fonte.
	// Sem chave nenhuma, /nova-senha/ mostra "link inválido" e o caminho para
	// pedir outro. O gancho validate_password_reset (abaixo) segura a regra
	// se algo chegar ao formulário nativo por outro caminho.
	if ( in_array( $acao, array( 'rp', 'resetpass' ), true ) ) {
		$chave = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['key'] ) ) : '';
		$login = isset( $_REQUEST['login'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['login'] ) ) : '';

		$cookie = 'wp-resetpass-' . COOKIEHASH;
		if ( ( '' === $chave || '' === $login ) && isset( $_COOKIE[ $cookie ] ) && 0 < strpos( wp_unslash( $_COOKIE[ $cookie ] ), ':' ) ) {
			list( $login, $chave ) = explode( ':', sanitize_text_field( wp_unslash( $_COOKIE[ $cookie ] ) ), 2 );
		}

		$destino = home_url( '/nova-senha/' );
		if ( '' !== $chave && '' !== $login ) {
			$destino = add_query_arg(
				array(
					'key'   => rawurlencode( $chave ),
					'login' => rawurlencode( $login ),
				),
				$destino
			);
		}

		wp_safe_redirect( $destino );
		exit;
	}

	if ( is_user_logged_in() || ! empty( $_REQUEST['interim-login'] ) ) {
		return;
	}

	// Cadastro nativo (só existe com "Qualquer pessoa pode se registrar"
	// ligado em Configurações > Geral): criaria uma conta sem a confirmação
	// de e-mail da seção 4 — conta sem a marca de verificação é tratada como
	// antiga, já verificada — e sem o cadastro de associado. O único
	// cadastro do site é /cadastro/.
	if ( 'register' === $acao ) {
		wp_safe_redirect( home_url( '/cadastro/' ) );
		exit;
	}

	if ( 'login' !== $acao ) {
		return;
	}

	// redirect_to aponta pro wp-admin (dashboard nativo em si, ou uma das
	// telas que a sidebar do Administrativo ainda usa direto — Mídia,
	// Usuários, Configurações) sempre que o WP tentou levar alguém pra lá
	// sem sessão (auth_redirect()) — cenário só de staff, então manda pra
	// tela de login própria do Administrativo em vez da genérica.
	$redirect_to = isset( $_REQUEST['redirect_to'] ) ? wp_unslash( $_REQUEST['redirect_to'] ) : '';
	$destino     = ( false !== strpos( $redirect_to, '/wp-admin/' ) )
		? home_url( '/administrativo/' )
		: home_url( '/entrar/' );

	wp_safe_redirect( $destino );
	exit;
}

/**
 * Regra de força de senha também na troca de senha nativa do WordPress
 * (2026-10-21). O wp-login.php?action=rp/resetpass já é mandado para
 * /nova-senha/ (acima); isto é a rede de segurança se o formulário nativo
 * for alcançado mesmo assim (outro plugin, outra rota). O WordPress dispara
 * este gancho também ao só abrir a tela, sem senha no pedido — aí não há o
 * que conferir.
 *
 * @param WP_Error         $erros Erros da troca de senha.
 * @param WP_User|WP_Error $user  Conta dona da chave.
 */
add_action( 'validate_password_reset', 'ibdmar_forca_senha_reset_nativo', 10, 2 );
function ibdmar_forca_senha_reset_nativo( $erros, $user ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- quem confere o pedido é o wp-login.php (chave de redefinição); aqui só a regra da senha.
	if ( ! $erros instanceof WP_Error || ! isset( $_POST['pass1'] ) || '' === $_POST['pass1'] ) {
		return;
	}

	$erro = ibdmar_validar_forca_senha( wp_unslash( $_POST['pass1'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing -- senha não é sanitizada (mudaria o valor); idem.
	if ( '' !== $erro ) {
		$erros->add( 'ibdmar_senha_fraca', $erro );
	}
}
