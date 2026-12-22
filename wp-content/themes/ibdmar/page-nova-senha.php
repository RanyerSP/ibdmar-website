<?php
/**
 * Template Name: Nova Senha
 *
 * Segunda metade do fluxo de "Esqueci a senha" (ver page-esqueci-senha.php)
 * — recebe o link que o e-mail manda (?key=...&login=...) e deixa a pessoa
 * definir uma senha nova, sem nunca passar pelo wp-login.php.
 *
 * check_password_reset_key() e reset_password() são as mesmas funções
 * nativas do WP (wp-includes/user.php) que o wp-login.php usa — só a casca
 * visual muda. A chave é reconferida de novo no POST (não só no GET inicial)
 * porque um link só pode ser usado uma vez; se alguém atualizar a página
 * depois de já ter trocado a senha, a segunda tentativa tem que falhar do
 * jeito certo, não silenciosamente.
 *
 * Desde 2026-10-21 esta tela também é onde a pessoa cria a PRIMEIRA senha:
 * o cadastro não pede mais senha, e o link de confirmação do e-mail traz a
 * pessoa para cá com uma chave de redefinição (ver
 * ibdmar_processar_verificacao_email(), em inc/auth-security.php) e
 * ibdmar_confirmado=1, que só troca os textos da tela. A chave é conferida
 * do mesmo jeito; o parâmetro não dá acesso a nada.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_entrar_url  = ibdmar_nav_translated_url( 'entrar', '/entrar/' );
// Na tela do idioma (2026-10-26), como o resto do fluxo de senha.
$ibdmar_esqueci_url = ibdmar_nav_translated_url( 'esqueci-senha', '/esqueci-senha/' );

$ibdmar_key   = isset( $_REQUEST['key'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['key'] ) ) : '';
$ibdmar_login = isset( $_REQUEST['login'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['login'] ) ) : '';

// Veio do link de confirmação do e-mail (2026-10-21): primeira senha da
// conta, não troca. Vai junto no POST (campo escondido) para a tela de
// sucesso falar a mesma língua.
$ibdmar_confirmado = isset( $_REQUEST['ibdmar_confirmado'] ) && '1' === $_REQUEST['ibdmar_confirmado'];

$ibdmar_erro         = '';
$ibdmar_ok           = false;
$ibdmar_key_invalida = ( '' === $ibdmar_key || '' === $ibdmar_login || is_wp_error( check_password_reset_key( $ibdmar_key, $ibdmar_login ) ) );

if ( $ibdmar_key_invalida ) {
	$ibdmar_erro = __( 'Este link é inválido ou já expirou. Solicite um novo.', 'ibdmar' );
} elseif ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['ibdmar_nova_senha_nonce'] ) ) {
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_nova_senha_nonce'] ) ), 'ibdmar_nova_senha_' . $ibdmar_key ) ) {
		$ibdmar_erro = __( 'Sessão expirada, tente novamente.', 'ibdmar' );
	} else {
		$ibdmar_senha      = isset( $_POST['senha'] ) ? wp_unslash( $_POST['senha'] ) : '';
		$ibdmar_confirmar  = isset( $_POST['confirmar_senha'] ) ? wp_unslash( $_POST['confirmar_senha'] ) : '';
		$ibdmar_erro_forca = ibdmar_validar_forca_senha( $ibdmar_senha );

		if ( $ibdmar_senha !== $ibdmar_confirmar ) {
			$ibdmar_erro = __( 'As senhas não coincidem.', 'ibdmar' );
		} elseif ( $ibdmar_erro_forca ) {
			$ibdmar_erro = $ibdmar_erro_forca;
		} else {
			// Reconfere a chave logo antes de usar — evita reaproveitar um link já
			// consumido por uma segunda submissão (ex.: botão voltar + reenviar).
			$ibdmar_user_final = check_password_reset_key( $ibdmar_key, $ibdmar_login );
			if ( is_wp_error( $ibdmar_user_final ) ) {
				$ibdmar_erro         = __( 'Este link é inválido ou já expirou. Solicite um novo.', 'ibdmar' );
				$ibdmar_key_invalida = true;
			} else {
				// Primeira senha de uma conta nova (o link de confirmação ainda
				// vale): sem o aviso "Password changed" que o WordPress manda ao
				// e-mail do administrador a cada redefinição — com a senha criada
				// só depois da confirmação (2026-10-21), seria um e-mail por
				// cadastro. Conferido pela conta, não pelo ibdmar_confirmado do
				// pedido. Troca de senha de verdade segue avisando.
				$ibdmar_primeira_senha = (bool) get_user_meta( $ibdmar_user_final->ID, IBDMAR_META_EMAIL_TOKEN, true );
				if ( $ibdmar_primeira_senha ) {
					remove_action( 'after_password_reset', 'wp_password_change_notification' );
				}

				reset_password( $ibdmar_user_final, $ibdmar_senha );

				if ( $ibdmar_primeira_senha ) {
					add_action( 'after_password_reset', 'wp_password_change_notification' );
				}

				// Encerra todas as sessões da conta (2026-10-21): quem pede senha
				// nova costuma desconfiar que alguém mais tem a antiga, e uma
				// sessão aberta com ela (outro computador, "Lembrar de mim" por
				// 14 dias) não pode sobreviver à troca. A troca do hash da senha
				// já invalida os cookies antigos no WordPress de hoje; apagar as
				// sessões não depende desse detalhe e tira os registros delas do
				// banco. Se quem troca estiver logado neste navegador, sai também,
				// e a tela abaixo já leva para entrar com a senha nova.
				if ( class_exists( 'WP_Session_Tokens' ) ) {
					WP_Session_Tokens::get_instance( $ibdmar_user_final->ID )->destroy_all();
				}

				// A chave chegou por e-mail, então quem a usou lê aquela caixa: o
				// e-mail fica confirmado (2026-10-21). Assim a dona de um e-mail
				// que alguém cadastrou antes dela, sem confirmar, recupera a conta
				// pelo "Esqueci a senha". Ver inc/auth-security.php.
				ibdmar_confirmar_email_pela_redefinicao( $ibdmar_user_final->ID );

				$ibdmar_ok = true;
			}
		}
	}
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Nova Senha', 'ibdmar' ),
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
			<h2 class="ibdmar-login-card__title"><?php echo $ibdmar_confirmado ? esc_html__( 'Criar sua senha', 'ibdmar' ) : esc_html__( 'Definir nova senha', 'ibdmar' ); ?></h2>

			<?php if ( $ibdmar_ok ) : ?>
				<p class="ibdmar-contact-form__status ibdmar-contact-form__status--success"><?php echo $ibdmar_confirmado ? esc_html__( 'Senha criada! Já pode entrar com seu e-mail e a senha que acabou de criar.', 'ibdmar' ) : esc_html__( 'Senha alterada com sucesso! Já pode entrar com a nova senha.', 'ibdmar' ); ?></p>
				<p class="ibdmar-login-card__signup">
					<a href="<?php echo esc_url( $ibdmar_entrar_url ); ?>"><?php esc_html_e( 'Ir para o login', 'ibdmar' ); ?></a>
				</p>
			<?php else : ?>

				<?php if ( $ibdmar_erro ) : ?>
					<p class="ibdmar-contact-form__status ibdmar-contact-form__status--error" role="alert"><?php echo esc_html( $ibdmar_erro ); ?></p>
				<?php endif; ?>

				<?php if ( $ibdmar_key_invalida ) : ?>
					<p class="ibdmar-login-card__signup">
						<a href="<?php echo esc_url( $ibdmar_esqueci_url ); ?>"><?php esc_html_e( 'Solicitar novo link', 'ibdmar' ); ?></a>
					</p>
				<?php elseif ( $ibdmar_confirmado ) : ?>
					<?php
					// Primeira senha, vinda do link de confirmação (2026-10-21): no
					// lugar do "Escolha uma senha nova", a confirmação do e-mail e
					// as regras da senha numa linha à parte. Sem aviso verde se o
					// envio voltou com erro, para não ficarem dois avisos.
					?>
					<?php if ( ! $ibdmar_erro ) : ?>
						<p class="ibdmar-contact-form__status ibdmar-contact-form__status--success"><?php esc_html_e( 'E-mail confirmado! Agora crie a senha que você vai usar para entrar.', 'ibdmar' ); ?></p>
					<?php endif; ?>
				<?php else : ?>
					<p class="ibdmar-login-card__subtitle"><?php esc_html_e( 'Escolha uma senha nova.', 'ibdmar' ); ?></p>
				<?php endif; ?>

				<?php if ( ! $ibdmar_key_invalida ) : ?>
					<form class="ibdmar-login-card__form" method="post" action="">
						<?php wp_nonce_field( 'ibdmar_nova_senha_' . $ibdmar_key, 'ibdmar_nova_senha_nonce' ); ?>
						<input type="hidden" name="key" value="<?php echo esc_attr( $ibdmar_key ); ?>">
						<input type="hidden" name="login" value="<?php echo esc_attr( $ibdmar_login ); ?>">
						<?php if ( $ibdmar_confirmado ) : ?>
							<input type="hidden" name="ibdmar_confirmado" value="1">
						<?php endif; ?>
						<?php
						// Na primeira senha, os rótulos do antigo formulário de
						// cadastro ("Senha"), sem o "nova" (2026-10-21).
						?>
						<?php
						/*
						 * 2026-10-27: a regra da senha cobrada no próprio campo,
						 * não só depois de enviar. O texto acima já dizia
						 * "mínimo de 8 caracteres, com letras e números", mas o
						 * campo aceitava qualquer coisa: quem digitasse "123"
						 * só descobria depois do envio, com a página recarregada
						 * e os dois campos em branco de novo.
						 *
						 * O 'pattern' é a MESMA regra de
						 * ibdmar_validar_forca_senha() (inc/auth-security.php),
						 * escrita como expressão: (?=.*[A-Za-z]) exige pelo menos
						 * uma letra em algum ponto, (?=.*\d) pelo menos um
						 * número, e .{8,} o comprimento. Símbolo continua
						 * permitido — não é exigido, e não atrapalha.
						 *
						 * Quem valida de verdade continua sendo o servidor, logo
						 * acima neste arquivo: isto aqui só evita a viagem
						 * perdida. Se as duas regras divergirem um dia, a de lá
						 * é que vale — mudar as duas juntas.
						 *
						 * A frase da regra é a mesma que ficava solta acima do
						 * formulário até hoje (e que já está traduzida nos .po):
						 * ela só mudou de lugar, para debaixo do campo a que se
						 * refere, ligada a ele por aria-describedby.
						 */
						$ibdmar_senha_pattern = '(?=.*[A-Za-z])(?=.*\d).{8,}';
						$ibdmar_senha_regra   = __( 'Mínimo de 8 caracteres, com letras e números.', 'ibdmar' );
						?>
						<div class="ibdmar-footer__field">
							<label for="ibdmar-nova-senha"><?php echo $ibdmar_confirmado ? esc_html__( 'Senha', 'ibdmar' ) : esc_html__( 'Nova senha', 'ibdmar' ); ?></label>
							<input type="password" id="ibdmar-nova-senha" name="senha"
								autocomplete="new-password" placeholder="********" required<?php echo $ibdmar_erro ? '' : ' autofocus'; ?>
								minlength="8"
								pattern="<?php echo esc_attr( $ibdmar_senha_pattern ); ?>"
								aria-describedby="ibdmar-nova-senha-dica"
								title="<?php echo esc_attr( $ibdmar_senha_regra ); ?>">
							<p class="ibdmar-campo-dica" id="ibdmar-nova-senha-dica"><?php echo esc_html( $ibdmar_senha_regra ); ?></p>
						</div>
						<div class="ibdmar-footer__field">
							<label for="ibdmar-nova-senha-confirmar"><?php echo $ibdmar_confirmado ? esc_html__( 'Confirmar senha', 'ibdmar' ) : esc_html__( 'Confirmar nova senha', 'ibdmar' ); ?></label>
							<input type="password" id="ibdmar-nova-senha-confirmar" name="confirmar_senha"
								autocomplete="new-password" placeholder="********" required
								minlength="8"
								aria-describedby="ibdmar-nova-senha-confirmar-dica">
							<p class="ibdmar-campo-dica" id="ibdmar-nova-senha-confirmar-dica"><?php esc_html_e( 'Repita a senha digitada acima.', 'ibdmar' ); ?></p>
						</div>
						<button type="submit" class="ibdmar-btn ibdmar-btn--primary ibdmar-login-card__submit"><?php echo $ibdmar_confirmado ? esc_html__( 'Criar senha', 'ibdmar' ) : esc_html__( 'Salvar nova senha', 'ibdmar' ); ?></button>
					</form>
				<?php endif; ?>

			<?php endif; ?>
		</div>
	</div>
</section>

<script>
( function () {
	/*
	 * "As senhas não coincidem" na hora de digitar, e não depois de enviar
	 * (2026-10-27). setCustomValidity() é o jeito do próprio navegador: com
	 * uma mensagem posta, o campo conta como inválido e o formulário não
	 * envia; com a string vazia, volta a valer. Não substitui a conferência
	 * do servidor, que roda de qualquer forma.
	 */
	var senha = document.getElementById( 'ibdmar-nova-senha' );
	var confirmar = document.getElementById( 'ibdmar-nova-senha-confirmar' );

	if ( ! senha || ! confirmar ) {
		return;
	}

	function conferir() {
		// Enquanto a confirmação está vazia não há o que reclamar: o
		// "required" já cobra o preenchimento no envio.
		var diferentes = '' !== confirmar.value && senha.value !== confirmar.value;
		confirmar.setCustomValidity( diferentes ? '<?php echo esc_js( __( 'As senhas não coincidem.', 'ibdmar' ) ); ?>' : '' );
	}

	senha.addEventListener( 'input', conferir );
	confirmar.addEventListener( 'input', conferir );
} )();
</script>
<?php
get_footer();
