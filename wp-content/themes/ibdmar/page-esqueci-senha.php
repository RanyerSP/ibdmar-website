<?php
/**
 * Template Name: Esqueci a Senha
 *
 * Pedido do Ranyer 2026-09-02, depois de perguntar sobre a segurança do
 * login e se dava pra evitar cair na tela nativa do WordPress: até agora o
 * link "Esqueci minha senha" (em page-login.php e page-admin-login.php)
 * apontava pra wp_lostpassword_url(), que manda pro wp-login.php cru — a
 * única parte do fluxo de login que ainda escapava do site.
 *
 * Não reinventa a segurança: usa a mesma função nativa do WP
 * (retrieve_password(), wp-includes/user.php) que o wp-login.php chama por
 * baixo dos panos — só troca a casca visual e o link que vai por e-mail
 * (via o filtro 'retrieve_password_message', ver inc/auth-security.php)
 * pra apontar pra page-nova-senha.php em vez de wp-login.php?action=rp.
 *
 * Mensagem de sucesso é sempre a mesma, exista ou não o e-mail — evita
 * confirmar pra quem tenta adivinhar e-mails cadastrados (mesmo padrão já
 * usado no login: "E-mail ou senha incorretos" genérico).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_entrar_url = ibdmar_nav_translated_url( 'entrar', '/entrar/' );

if ( is_user_logged_in() ) {
	wp_safe_redirect( ibdmar_post_login_redirect_url( get_current_user_id() ) );
	exit;
}

$ibdmar_erro    = '';
$ibdmar_enviado = false;

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['ibdmar_esqueci_nonce'] ) ) {
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_esqueci_nonce'] ) ), 'ibdmar_esqueci_senha' ) ) {
		$ibdmar_erro = __( 'Sessão expirada, tente novamente.', 'ibdmar' );
	} else {
		$ibdmar_login_ou_email = isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '';

		if ( '' === $ibdmar_login_ou_email ) {
			$ibdmar_erro = __( 'Informe seu e-mail.', 'ibdmar' );
		} else {
			// retrieve_password() é a mesma função que o wp-login.php nativo usa —
			// valida o usuário, gera a chave de redefinição e dispara o e-mail
			// (conteúdo customizado via o filtro retrieve_password_message, em
			// inc/auth-security.php). Erros específicos (e-mail não encontrado)
			// não são revelados na tela — a mensagem de sucesso é sempre a mesma.
			//
			// Até 5 pedidos por hora a partir do mesmo IP (seção 3 de
			// inc/auth-security.php): sem limite, dava para encher a caixa de
			// alguém de e-mails de redefinição. Passado o limite, a tela mostra
			// a mesma mensagem, só não envia.
			if ( ! ibdmar_limite_atingido( 'esqueci_senha', 5 ) ) {
				ibdmar_limite_registrar( 'esqueci_senha', HOUR_IN_SECONDS );
				retrieve_password( $ibdmar_login_ou_email );
			}
			$ibdmar_enviado = true;
		}
	}
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Esqueci a Senha', 'ibdmar' ),
		'parent' => array(
			'label' => __( 'Login', 'ibdmar' ),
			'url'   => $ibdmar_entrar_url,
		),
	)
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-login-card">
			<h2 class="ibdmar-login-card__title"><?php esc_html_e( 'Redefinir senha', 'ibdmar' ); ?></h2>
			<p class="ibdmar-login-card__subtitle"><?php esc_html_e( 'Informe o e-mail cadastrado — enviaremos um link para você criar uma nova senha.', 'ibdmar' ); ?></p>

			<?php if ( $ibdmar_enviado ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--success"><?php esc_html_e( 'Se esse e-mail estiver cadastrado, enviamos um link de redefinição para ele. Confira sua caixa de entrada.', 'ibdmar' ); ?></p>
			<?php endif; ?>

			<?php if ( $ibdmar_erro ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--error" role="alert"><?php echo esc_html( $ibdmar_erro ); ?></p>
			<?php endif; ?>

			<?php if ( ! $ibdmar_enviado ) : ?>
				<form class="ibdmar-login-card__form" method="post" action="">
					<?php wp_nonce_field( 'ibdmar_esqueci_senha', 'ibdmar_esqueci_nonce' ); ?>
					<div class="ibdmar-footer__field">
						<label for="ibdmar-esqueci-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-esqueci-email" name="email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="<?php echo esc_attr_x( 'seu@email.com', 'placeholder de e-mail', 'ibdmar' ); ?>" required<?php echo $ibdmar_erro ? '' : ' autofocus'; ?>>
					</div>
					<button type="submit" class="ibdmar-btn ibdmar-btn--primary ibdmar-login-card__submit"><?php esc_html_e( 'Enviar link', 'ibdmar' ); ?></button>
				</form>
			<?php endif; ?>

			<p class="ibdmar-login-card__signup">
				<a href="<?php echo esc_url( $ibdmar_entrar_url ); ?>">← <?php esc_html_e( 'Voltar para o login', 'ibdmar' ); ?></a>
			</p>
		</div>
	</div>
</section>

<?php
get_footer();
