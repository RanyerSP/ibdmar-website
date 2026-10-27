<?php
/**
 * Template Name: Administrativo — Mensagem (Detalhe)
 *
 * Leitura de uma mensagem de contato + ação de marcar como respondida.
 * Não é um formulário de criação/edição de conteúdo (a mensagem em si é
 * somente leitura, escrita pelo visitante que enviou) — só o "Respondida?"
 * é editável aqui. Mesmo padrão nonce+admin-post.php das outras seções.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! ibdmar_pode_usar_painel() ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();
$ibdmar_post_id       = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
$ibdmar_post          = $ibdmar_post_id ? get_post( $ibdmar_post_id ) : null;
$ibdmar_editing       = $ibdmar_post && 'mensagem_contato' === $ibdmar_post->post_type;

if ( ! $ibdmar_editing ) {
	wp_safe_redirect( home_url( '/administrativo/mensagens/' ) );
	exit;
}

$ibdmar_nome       = get_field( 'nome', $ibdmar_post_id );
$ibdmar_email      = get_field( 'email', $ibdmar_post_id );
$ibdmar_assunto    = get_field( 'assunto', $ibdmar_post_id );
$ibdmar_mensagem   = get_field( 'mensagem', $ibdmar_post_id );
$ibdmar_respondida = get_field( 'respondida', $ibdmar_post_id );

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'mensagens' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php echo esc_html( $ibdmar_assunto ? $ibdmar_assunto : __( 'Mensagem', 'ibdmar' ) ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<a class="ibdmar-admin__back" href="<?php echo esc_url( home_url( '/administrativo/mensagens/' ) ); ?>">← <?php esc_html_e( 'Voltar para Mensagens', 'ibdmar' ); ?></a>

		<?php
		// (2026-10-21) O handler já redirecionava com ibdmar_status=salvo,
		// mas a tela não dizia nada — a pessoa ficava sem saber se o
		// "Respondida" tinha sido gravado.
		if ( isset( $_GET['ibdmar_status'] ) && 'salvo' === $_GET['ibdmar_status'] ) :
			?>
			<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Salvo com sucesso.', 'ibdmar' ); ?></div>
		<?php endif; ?>

		<div class="ibdmar-admin__form-columns">
			<div class="ibdmar-admin__form-col-main">
				<div class="ibdmar-admin__field">
					<label><?php esc_html_e( 'Nome', 'ibdmar' ); ?></label>
					<p class="ibdmar-admin__lang-current"><?php echo esc_html( $ibdmar_nome ? $ibdmar_nome : '—' ); ?></p>
				</div>

				<div class="ibdmar-admin__field">
					<label><?php esc_html_e( 'E-mail', 'ibdmar' ); ?></label>
					<p class="ibdmar-admin__lang-current"><?php echo $ibdmar_email ? '<a href="mailto:' . esc_attr( $ibdmar_email ) . '">' . esc_html( $ibdmar_email ) . '</a>' : '—'; ?></p>
				</div>

				<div class="ibdmar-admin__field">
					<label><?php esc_html_e( 'Data de envio', 'ibdmar' ); ?></label>
					<p class="ibdmar-admin__lang-current"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' H:i', $ibdmar_post->post_date ) ); ?></p>
				</div>

				<div class="ibdmar-admin__field">
					<label><?php esc_html_e( 'Mensagem', 'ibdmar' ); ?></label>
					<p class="ibdmar-admin__message-body"><?php echo nl2br( esc_html( $ibdmar_mensagem ) ); ?></p>
				</div>
			</div>

			<div class="ibdmar-admin__form-col-meta">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ibdmar-admin__form">
					<input type="hidden" name="action" value="ibdmar_admin_mensagem_respondida">
					<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
					<?php wp_nonce_field( 'ibdmar_admin_mensagem_respondida_' . $ibdmar_post_id, 'ibdmar_admin_mensagem_nonce' ); ?>

					<div class="ibdmar-admin__field">
						<label><?php esc_html_e( 'Situação', 'ibdmar' ); ?></label>
						<div class="ibdmar-admin__pill-choice">
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="respondida" value="0" <?php checked( ! $ibdmar_respondida ); ?>>
								<span><?php esc_html_e( 'Sem resposta', 'ibdmar' ); ?></span>
							</label>
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="respondida" value="1" <?php checked( (bool) $ibdmar_respondida ); ?>>
								<span><?php esc_html_e( 'Respondida', 'ibdmar' ); ?></span>
							</label>
						</div>
					</div>

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__form-submit"><?php esc_html_e( 'Salvar', 'ibdmar' ); ?></button>
				</form>

				<?php if ( $ibdmar_email ) : ?>
					<a href="<?php echo esc_url( 'mailto:' . $ibdmar_email . '?subject=' . rawurlencode( 'Re: ' . $ibdmar_assunto ) ); ?>" class="ibdmar-admin__btn ibdmar-admin__btn--ghost ibdmar-admin__form-submit"><?php esc_html_e( 'Responder por e-mail', 'ibdmar' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	</main>
</div>
<?php
get_footer( 'blank' );
