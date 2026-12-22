<?php
/**
 * Template Name: Login
 *
 * Login único para associado e administrativo, 2026-08-15 — o botão
 * "Associado" da barra utilitária (header.php) apontava para "#" até agora;
 * Ranyer pediu que já apontasse para uma tela de login real, valendo tanto
 * para associado quanto para admin (decisão registrada em memória: login
 * único, staff vai pro Painel Administrativo, o resto vai pra Associados).
 *
 * Reconstruído no mesmo dia para bater com o Figma real — node 460:305
 * "Associados · Login" (grupo 147:2), não a tela do Administrativo. Achado
 * numa revisão pedida pelo Ranyer: a primeira versão tinha reaproveitado o
 * visual do Administrativo (shell em branco, sem header/footer) em vez de
 * puxar esse node. Este arquivo usa o chrome público normal (header/footer +
 * subpage-hero, mesmo padrão de Instituto/Estatuto/Associados) e o texto do
 * cartão vem direto do Figma ("Acesse sua conta" / "Entre com seu e-mail e
 * senha cadastrados." / "Ainda não é associado? Associe-se").
 *
 * Autentica contra usuários reais do WordPress (wp_signon), sem a exigência
 * de equipe que page-admin-login.php tem — aqui qualquer login válido
 * é aceito. Destino pós-login em 3 ramos (Ranyer, 2026-08-22 — antes só
 * tinha 2, "Minha Área" não existia): (a) staff (ibdmar_pode_usar_painel()) → Painel
 * Administrativo; (b) tem um post 'associado' vinculado → Minha Área;
 * (c) logado mas sem associado vinculado → Cadastro, pra completar o
 * registro.
 *
 * page-admin-login.php continua existindo e funcionando do jeito que está
 * (acesso direto via /administrativo/) — esta tela não o substitui, só
 * cobre o caminho público que faltava.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_associado_url = ibdmar_nav_translated_url( 'associados', '/associados/' );
$ibdmar_cadastro_url  = ibdmar_nav_translated_url( 'cadastro', '/cadastro/' );

// ibdmar_post_login_redirect_url() mora em inc/associado.php — page-cadastro.php
// também precisa dela, e um template de página só carrega o dele próprio.

if ( is_user_logged_in() ) {
	wp_safe_redirect( ibdmar_post_login_redirect_url( get_current_user_id() ) );
	exit;
}

$ibdmar_login_erro = '';

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['ibdmar_login_nonce'] ) ) {
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_login_nonce'] ) ), 'ibdmar_login' ) ) {
		$ibdmar_login_erro = __( 'Sessão expirada, tente novamente.', 'ibdmar' );
	} else {
		// "Lembrar de mim" (2026-10-08): marcado, a sessão vale 14 dias;
		// desmarcado, que é o padrão, acaba quando o navegador fecha (no máximo
		// 2 dias). Até então era sempre lembrar, sem a pessoa escolher, inclusive
		// em computador compartilhado.
		$creds = array(
			'user_login'    => isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '',
			'user_password' => isset( $_POST['senha'] ) ? wp_unslash( $_POST['senha'] ) : '',
			'remember'      => ! empty( $_POST['lembrar'] ),
		);
		$user = wp_signon( $creds, is_ssl() );

		if ( is_wp_error( $user ) ) {
			// Bloqueio por tentativas e e-mail não confirmado têm mensagem
			// própria (inc/auth-security.php); os demais casos ficam no
			// genérico para não revelar se o e-mail existe ou não.
			$ibdmar_codigos_proprios = array( 'ibdmar_rate_limited', 'ibdmar_email_nao_verificado' );
			if ( array_intersect( $ibdmar_codigos_proprios, $user->get_error_codes() ) ) {
				$ibdmar_login_erro = $user->get_error_message();
			} else {
				$ibdmar_login_erro = __( 'E-mail ou senha incorretos.', 'ibdmar' );
			}
		} else {
			wp_safe_redirect( ibdmar_post_login_redirect_url( $user->ID ) );
			exit;
		}
	}
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Login', 'ibdmar' ),
		'parent' => array(
			'label' => __( 'Associados', 'ibdmar' ),
			'url'   => $ibdmar_associado_url,
		),
	)
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-login-card">
			<h2 class="ibdmar-login-card__title"><?php esc_html_e( 'Acesse sua conta', 'ibdmar' ); ?></h2>
			<p class="ibdmar-login-card__subtitle"><?php esc_html_e( 'Entre com seu e-mail e senha cadastrados.', 'ibdmar' ); ?></p>

			<?php
			// Avisos vindos do fluxo de confirmação de e-mail (parâmetros de URL).
			//
			// Desde 2026-10-21 o cadastro não pede senha: a pessoa cria a dela
			// depois de abrir o link do e-mail, que leva a /nova-senha/ (ver
			// ibdmar_processar_verificacao_email(), em inc/auth-security.php).
			// Os textos daqui dizem isso. ibdmar_verificado=1 só aparece se o
			// link confirmou o e-mail mas a chave da senha não pôde ser gerada;
			// o caminho para criar a senha é então o "Esqueci minha senha".
			// ibdmar_verificado=0 (link inválido, vencido ou já usado) também
			// manda para lá: conta nova não tem senha com que "tentar entrar
			// para reenviar", e a redefinição confirma o e-mail
			// (ibdmar_confirmar_email_pela_redefinicao()).
			$ibdmar_aviso = '';
			if ( isset( $_GET['ibdmar_cadastro'] ) && 'confirmar-email' === $_GET['ibdmar_cadastro'] ) {
				$ibdmar_aviso = __( 'Conta criada! Enviamos um link para o seu e-mail. Abra-o para confirmar o endereço e criar a senha da sua conta.', 'ibdmar' );
			} elseif ( isset( $_GET['ibdmar_verificado'] ) && '1' === $_GET['ibdmar_verificado'] ) {
				$ibdmar_aviso = __( 'E-mail confirmado! Para criar sua senha, use "Esqueci minha senha" com o e-mail do cadastro.', 'ibdmar' );
			}
			$ibdmar_verif_falhou = isset( $_GET['ibdmar_verificado'] ) && '0' === $_GET['ibdmar_verificado'];
			?>

			<?php if ( $ibdmar_aviso ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--success"><?php echo esc_html( $ibdmar_aviso ); ?></p>
			<?php endif; ?>

			<?php if ( $ibdmar_verif_falhou ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--error" role="alert"><?php esc_html_e( 'Link de confirmação inválido, vencido ou já usado. Para criar sua senha, use "Esqueci minha senha" com o e-mail do cadastro.', 'ibdmar' ); ?></p>
			<?php endif; ?>

			<?php if ( $ibdmar_login_erro ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--error" role="alert"><?php echo esc_html( $ibdmar_login_erro ); ?></p>
			<?php endif; ?>

			<form class="ibdmar-login-card__form" method="post" action="">
				<?php wp_nonce_field( 'ibdmar_login', 'ibdmar_login_nonce' ); ?>
				<?php
				/*
				 * 2026-09-24: o campo aceita e-mail ou nome de usuário (vai pra
				 * user_login do wp_signon), por isso continua type="text" — mas
				 * abre o teclado de e-mail (inputmode), sem maiúscula automática
				 * nem corretor, e com autocomplete username/current-password o
				 * gerenciador de senhas do celular preenche os dois campos.
				 */
				?>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-login-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
					<input type="text" id="ibdmar-login-email" name="email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="<?php echo esc_attr_x( 'seu@email.com', 'placeholder de e-mail', 'ibdmar' ); ?>" required<?php echo ( $ibdmar_login_erro || $ibdmar_verif_falhou ) ? '' : ' autofocus'; ?>>
				</div>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-login-senha"><?php esc_html_e( 'Senha', 'ibdmar' ); ?></label>
					<div class="ibdmar-login-card__password-wrap">
						<input type="password" id="ibdmar-login-senha" name="senha" autocomplete="current-password" placeholder="********" required>
						<button type="button" class="ibdmar-login-card__password-toggle" aria-label="<?php esc_attr_e( 'Mostrar senha', 'ibdmar' ); ?>" aria-pressed="false">
							<?php echo ibdmar_icon( 'eye', array( 'size' => 18 ) ); ?>
						</button>
					</div>
				</div>
				<div class="ibdmar-login-card__options">
					<label class="ibdmar-login-card__remember">
						<input type="checkbox" name="lembrar" value="1">
						<?php esc_html_e( 'Lembrar de mim', 'ibdmar' ); ?>
					</label>
					<a class="ibdmar-login-card__forgot" href="<?php echo esc_url( ibdmar_nav_translated_url( 'esqueci-senha', '/esqueci-senha/' ) ); ?>"><?php esc_html_e( 'Esqueci minha senha', 'ibdmar' ); ?></a>
				</div>
				<button type="submit" class="ibdmar-btn ibdmar-btn--primary ibdmar-login-card__submit"><?php esc_html_e( 'Entrar', 'ibdmar' ); ?></button>
			</form>

			<p class="ibdmar-login-card__signup">
				<?php esc_html_e( 'Ainda não é associado?', 'ibdmar' ); ?>
				<a href="<?php echo esc_url( $ibdmar_cadastro_url ); ?>"><?php esc_html_e( 'Cadastre-se', 'ibdmar' ); ?></a>
			</p>
		</div>
	</div>
</section>

<script>
( function () {
	var toggle = document.querySelector( '.ibdmar-login-card__password-toggle' );
	var input = document.getElementById( 'ibdmar-login-senha' );
	if ( ! toggle || ! input ) {
		return;
	}
	var eyeIcon = <?php echo wp_json_encode( ibdmar_icon( 'eye', array( 'size' => 18 ) ) ); ?>;
	var eyeOffIcon = <?php echo wp_json_encode( ibdmar_icon( 'eye-off', array( 'size' => 18 ) ) ); ?>;
	toggle.addEventListener( 'click', function () {
		var showing = input.type === 'text';
		input.type = showing ? 'password' : 'text';
		toggle.innerHTML = showing ? eyeIcon : eyeOffIcon;
		toggle.setAttribute( 'aria-pressed', showing ? 'false' : 'true' );
	} );
} )();
</script>
<?php
get_footer();
