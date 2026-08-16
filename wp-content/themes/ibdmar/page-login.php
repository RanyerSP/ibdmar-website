<?php
/**
 * Template Name: Login
 *
 * Tela de login única para associado e administrativo, 2026-08-15 — o botão
 * "Associado" da barra utilitária (header.php) apontava para "#" até agora;
 * Ranyer pediu que já apontasse para uma tela de login real, valendo tanto
 * para associado quanto para admin (ver decisão registrada em memória).
 *
 * Autentica contra usuários reais do WordPress (wp_signon), sem a exigência
 * de 'edit_posts' que page-admin-login.php tem — aqui qualquer login válido
 * é aceito. Depois do login, o destino é decidido pela capacidade real da
 * conta: quem tem 'edit_posts' (staff) vai para o Painel Administrativo,
 * quem não tem vai para a página de Associados (a "Minha Área" logada ainda
 * não existe — fase futura, ver decisão de 2026-08-08 nº 4).
 *
 * page-admin-login.php continua existindo e funcionando do jeito que está
 * (acesso direto via /administrativo/) — esta tela não o substitui, só
 * cobre o caminho público que faltava.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_dashboard_url  = home_url( '/administrativo/painel/' );
$ibdmar_associado_url  = ibdmar_nav_translated_url( 'associados', '/associados/' );

if ( is_user_logged_in() ) {
	wp_safe_redirect( current_user_can( 'edit_posts' ) ? $ibdmar_dashboard_url : $ibdmar_associado_url );
	exit;
}

$ibdmar_login_erro = '';

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['ibdmar_login_nonce'] ) ) {
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_login_nonce'] ) ), 'ibdmar_login' ) ) {
		$ibdmar_login_erro = __( 'Sessão expirada, tente novamente.', 'ibdmar' );
	} else {
		$creds = array(
			'user_login'    => isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '',
			'user_password' => isset( $_POST['senha'] ) ? wp_unslash( $_POST['senha'] ) : '',
			'remember'      => true,
		);
		$user = wp_signon( $creds, is_ssl() );

		if ( is_wp_error( $user ) ) {
			$ibdmar_login_erro = __( 'E-mail ou senha incorretos.', 'ibdmar' );
		} else {
			wp_safe_redirect( user_can( $user, 'edit_posts' ) ? $ibdmar_dashboard_url : $ibdmar_associado_url );
			exit;
		}
	}
}

get_header( 'blank' );
?>
<div class="ibdmar-admin-login">
	<div class="ibdmar-admin-login__card">
		<p class="ibdmar-admin-login__eyebrow"><?php esc_html_e( 'IBDMAR', 'ibdmar' ); ?></p>
		<h1 class="ibdmar-admin-login__title"><?php esc_html_e( 'Entrar', 'ibdmar' ); ?></h1>

		<?php if ( $ibdmar_login_erro ) : ?>
			<p class="ibdmar-admin-login__error"><?php echo esc_html( $ibdmar_login_erro ); ?></p>
		<?php endif; ?>

		<form method="post" action="">
			<?php wp_nonce_field( 'ibdmar_login', 'ibdmar_login_nonce' ); ?>
			<div class="ibdmar-admin-login__field">
				<label for="ibdmar-login-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
				<input type="text" id="ibdmar-login-email" name="email" placeholder="seu@email.com" required autofocus>
			</div>
			<div class="ibdmar-admin-login__field">
				<label for="ibdmar-login-senha"><?php esc_html_e( 'Senha', 'ibdmar' ); ?></label>
				<input type="password" id="ibdmar-login-senha" name="senha" placeholder="********" required>
			</div>
			<a class="ibdmar-admin-login__forgot" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Esqueci minha senha', 'ibdmar' ); ?></a>
			<button type="submit" class="ibdmar-admin-login__submit"><?php esc_html_e( 'Entrar', 'ibdmar' ); ?></button>
		</form>

		<a class="ibdmar-admin-login__back" href="<?php echo esc_url( $ibdmar_associado_url ); ?>">← <?php esc_html_e( 'Ainda não é associado? Conheça os benefícios', 'ibdmar' ); ?></a>
	</div>
</div>
<?php
get_footer( 'blank' );
