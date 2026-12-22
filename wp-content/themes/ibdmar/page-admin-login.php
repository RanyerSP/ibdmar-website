<?php
/**
 * Template Name: Administrativo — Login
 *
 * Login Administrativo — Figma node 686:69/686:70, canvas "🔐 Administrativo"
 * (node 686:68). Reabertura de escopo 2026-08-15 a pedido explícito do
 * Ranyer — a decisão de 2026-08-08 era não construir um painel custom
 * pixel-a-pixel; ele apontou de novo pro mesmo node e pediu pra construir.
 *
 * Autentica contra usuários reais do WordPress (wp_signon) — não é um
 * sistema de login próprio, só uma tela de entrada com a cara do Figma na
 * frente da sessão real do WP. Exige ibdmar_pode_usar_painel() (mesma regra
 * que protege todas as telas do painel, ver inc/auth-security.php) pra não
 * abrir a porta pra qualquer assinante.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Depois de entrar: o endereço do painel que a pessoa tentou abrir
// (redirect_to, guardado por ibdmar_painel_exigir_login() em
// inc/auth-security.php), se for válido, ou o Dashboard. A validação aceita
// só /administrativo/... deste site (ibdmar_painel_destino()).
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- só escolhe para onde ir depois do login; o login em si confere o nonce abaixo.
$ibdmar_redirect_to    = isset( $_REQUEST['redirect_to'] ) && is_string( $_REQUEST['redirect_to'] ) ? wp_unslash( $_REQUEST['redirect_to'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validado na linha de baixo.
$ibdmar_destino_valido = ibdmar_painel_destino( $ibdmar_redirect_to );
$ibdmar_dashboard_url  = $ibdmar_destino_valido ? $ibdmar_destino_valido : home_url( '/administrativo/painel/' );

if ( ibdmar_pode_usar_painel() ) {
	wp_safe_redirect( $ibdmar_dashboard_url );
	exit;
}

$ibdmar_login_erro = '';

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['ibdmar_admin_login_nonce'] ) ) {
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_login_nonce'] ) ), 'ibdmar_admin_login' ) ) {
		$ibdmar_login_erro = __( 'Sessão expirada, tente novamente.', 'ibdmar' );
	} else {
		// "Lembrar de mim": mesma regra do login público (page-login.php).
		$creds = array(
			'user_login'    => isset( $_POST['email'] ) ? sanitize_text_field( wp_unslash( $_POST['email'] ) ) : '',
			'user_password' => isset( $_POST['senha'] ) ? wp_unslash( $_POST['senha'] ) : '',
			'remember'      => ! empty( $_POST['lembrar'] ),
		);
		$user  = wp_signon( $creds, is_ssl() );

		// Senha errada e conta sem acesso ao painel recebem a MESMA mensagem, de
		// propósito: uma mensagem própria para "conta sem acesso" só aparecia
		// com a senha certa, e confirmava a senha de qualquer conta de associado
		// a quem estivesse testando.
		$ibdmar_erro_generico = __( 'E-mail ou senha incorretos, ou a conta não tem acesso ao painel.', 'ibdmar' );

		if ( is_wp_error( $user ) ) {
			// Bloqueio por tentativas tem mensagem própria (inc/auth-security.php),
			// igual ao login público.
			$ibdmar_login_erro = in_array( 'ibdmar_rate_limited', $user->get_error_codes(), true )
				? $user->get_error_message()
				: $ibdmar_erro_generico;
		} elseif ( ! ibdmar_pode_usar_painel( $user->ID ) ) {
			wp_logout();
			$ibdmar_login_erro = $ibdmar_erro_generico;
		} else {
			wp_safe_redirect( $ibdmar_dashboard_url );
			exit;
		}
	}
}

get_header( 'blank' );
?>
<div class="ibdmar-admin-login">
	<div class="ibdmar-admin-login__card">
		<p class="ibdmar-admin-login__eyebrow"><?php esc_html_e( 'IBDMAR · ADMINISTRATIVO', 'ibdmar' ); ?></p>
		<h1 class="ibdmar-admin-login__title"><?php esc_html_e( 'Acessar o painel', 'ibdmar' ); ?></h1>

		<?php if ( $ibdmar_login_erro ) : ?>
			<p class="ibdmar-admin-login__error" role="alert"><?php echo esc_html( $ibdmar_login_erro ); ?></p>
		<?php endif; ?>

		<form method="post" action="">
			<?php wp_nonce_field( 'ibdmar_admin_login', 'ibdmar_admin_login_nonce' ); ?>
			<?php if ( $ibdmar_destino_valido ) : ?>
				<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $ibdmar_destino_valido ); ?>">
			<?php endif; ?>
			<div class="ibdmar-admin-login__field">
				<label for="ibdmar-admin-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
				<input type="text" id="ibdmar-admin-email" name="email" autocomplete="username" inputmode="email" autocapitalize="none" spellcheck="false" placeholder="<?php echo esc_attr_x( 'seu@email.com', 'placeholder de e-mail', 'ibdmar' ); ?>" required<?php echo $ibdmar_login_erro ? '' : ' autofocus'; ?>>
			</div>
			<div class="ibdmar-admin-login__field">
				<label for="ibdmar-admin-senha"><?php esc_html_e( 'Senha', 'ibdmar' ); ?></label>
				<input type="password" id="ibdmar-admin-senha" name="senha" autocomplete="current-password" placeholder="********" required>
			</div>
			<div class="ibdmar-admin-login__options">
				<label class="ibdmar-admin-login__remember">
					<input type="checkbox" name="lembrar" value="1">
					<?php esc_html_e( 'Lembrar de mim', 'ibdmar' ); ?>
				</label>
				<a class="ibdmar-admin-login__forgot" href="<?php echo esc_url( ibdmar_nav_translated_url( 'esqueci-senha', '/esqueci-senha/' ) ); ?>"><?php esc_html_e( 'Esqueci minha senha', 'ibdmar' ); ?></a>
			</div>
			<button type="submit" class="ibdmar-admin-login__submit"><?php esc_html_e( 'Entrar', 'ibdmar' ); ?></button>
		</form>

		<a class="ibdmar-admin-login__back" href="<?php echo esc_url( home_url( '/' ) ); ?>">← <?php esc_html_e( 'Voltar ao site', 'ibdmar' ); ?></a>
	</div>
</div>
<?php
get_footer( 'blank' );
