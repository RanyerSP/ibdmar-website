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

$ibdmar_dashboard_url = home_url( '/administrativo/painel/' );
$ibdmar_associado_url = ibdmar_nav_translated_url( 'associados', '/associados/' );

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

			<?php if ( $ibdmar_login_erro ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--error"><?php echo esc_html( $ibdmar_login_erro ); ?></p>
			<?php endif; ?>

			<form class="ibdmar-login-card__form" method="post" action="">
				<?php wp_nonce_field( 'ibdmar_login', 'ibdmar_login_nonce' ); ?>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-login-email"><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
					<input type="text" id="ibdmar-login-email" name="email" placeholder="seu@email.com" required autofocus>
				</div>
				<div class="ibdmar-footer__field">
					<label for="ibdmar-login-senha"><?php esc_html_e( 'Senha', 'ibdmar' ); ?></label>
					<input type="password" id="ibdmar-login-senha" name="senha" placeholder="********" required>
				</div>
				<a class="ibdmar-login-card__forgot" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Esqueci minha senha', 'ibdmar' ); ?></a>
				<button type="submit" class="ibdmar-btn ibdmar-btn--primary ibdmar-login-card__submit"><?php esc_html_e( 'Entrar', 'ibdmar' ); ?></button>
			</form>

			<p class="ibdmar-login-card__signup">
				<?php esc_html_e( 'Ainda não é associado?', 'ibdmar' ); ?>
				<a href="<?php echo esc_url( $ibdmar_associado_url ); ?>"><?php esc_html_e( 'Associe-se', 'ibdmar' ); ?></a>
			</p>
		</div>
	</div>
</section>

<?php
get_footer();
