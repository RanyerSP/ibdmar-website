<?php
/**
 * Template Name: Administrativo — Associado (Formulário)
 *
 * Edição/aprovação de um cadastro de Associado — mesmo padrão de
 * page-admin-noticia-form.php, mas sem criação (só edita posts que já
 * existem, criados pelo /cadastro/ público). "Situação do cadastro"
 * (pending/publish) + "Status de pagamento" (adimplente/inadimplente)
 * juntos cobrem os 4 estados do Figma (Em análise/Ativa/Pendente/Inativa),
 * mesmo mapeamento de inc/associado.php — aprovar aqui é só mudar a
 * Situação pra "Aprovado".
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
$ibdmar_editing       = $ibdmar_post && 'associado' === $ibdmar_post->post_type;

if ( ! $ibdmar_editing ) {
	wp_safe_redirect( home_url( '/administrativo/associados/' ) );
	exit;
}

$ibdmar_nome        = $ibdmar_post->post_title;
$ibdmar_situacao    = $ibdmar_post->post_status;
$ibdmar_categoria   = get_field( 'categoria_associado', $ibdmar_post_id );
$ibdmar_pagamento   = get_field( 'status_pagamento', $ibdmar_post_id );
$ibdmar_cpf         = get_field( 'cpf', $ibdmar_post_id );
$ibdmar_telefone    = get_field( 'telefone', $ibdmar_post_id );
$ibdmar_numero      = get_field( 'numero_associado', $ibdmar_post_id );
$ibdmar_desde       = get_field( 'associado_desde', $ibdmar_post_id );
$ibdmar_anuidade    = get_field( 'anuidade_validade', $ibdmar_post_id );
$ibdmar_comprovante = get_field( 'comprovante', $ibdmar_post_id );
$ibdmar_user_id     = get_field( 'usuario_vinculado', $ibdmar_post_id );
$ibdmar_user_obj    = $ibdmar_user_id ? get_userdata( is_array( $ibdmar_user_id ) ? ( $ibdmar_user_id['ID'] ?? 0 ) : $ibdmar_user_id ) : false;

$ibdmar_aceite_resumo = $ibdmar_user_obj ? ibdmar_aceite_resumo( $ibdmar_user_obj->ID ) : '';

$ibdmar_desde_html    = $ibdmar_desde ? substr( $ibdmar_desde, 0, 4 ) . '-' . substr( $ibdmar_desde, 4, 2 ) . '-' . substr( $ibdmar_desde, 6, 2 ) : '';
$ibdmar_anuidade_html = $ibdmar_anuidade ? substr( $ibdmar_anuidade, 0, 4 ) . '-' . substr( $ibdmar_anuidade, 4, 2 ) . '-' . substr( $ibdmar_anuidade, 6, 2 ) : '';

$ibdmar_categorias_opcoes = array(
	'fundador'     => __( 'Fundador', 'ibdmar' ),
	'efetivo'      => __( 'Efetivo', 'ibdmar' ),
	'emerito'      => __( 'Emérito', 'ibdmar' ),
	'colaboradora' => __( 'Colaboradora', 'ibdmar' ),
);

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'associados' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php esc_html_e( 'Editar Associado', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<a class="ibdmar-admin__back" href="<?php echo esc_url( home_url( '/administrativo/associados/' ) ); ?>">← <?php esc_html_e( 'Voltar para Associados', 'ibdmar' ); ?></a>

		<?php
		// O aviso de sessão expirada toma o lugar do erro genérico:
		// "confira o título" seria mentira, o título estava certo.
		if ( ! ibdmar_admin_aviso_sessao_expirada() ) :
			?>
			<?php if ( isset( $_GET['ibdmar_erro'] ) && 'cpf' === $_GET['ibdmar_erro'] ) : ?>
				<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'CPF inválido. Confira os números digitados ou deixe o campo em branco.', 'ibdmar' ); ?></div>
			<?php elseif ( isset( $_GET['ibdmar_erro'] ) && 'telefone' === $_GET['ibdmar_erro'] ) : ?>
				<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'Telefone inválido. Digite só os números, com DDD — ou, para número de fora do Brasil, comece com "+" e o código do país. Deixe em branco se não houver.', 'ibdmar' ); ?></div>
			<?php elseif ( isset( $_GET['ibdmar_erro'] ) ) : ?>
				<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'Não foi possível salvar. Confira o nome e tente novamente.', 'ibdmar' ); ?></div>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		// data-ibdmar-sem-rascunho: CPF e telefone não ficam guardados no
		// navegador (ver assets/js/admin-form-guard.js). O aviso de sair sem
		// salvar continua valendo.
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ibdmar-admin__form" data-ibdmar-sem-rascunho>
			<input type="hidden" name="action" value="ibdmar_admin_associado_save">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
			<?php wp_nonce_field( 'ibdmar_admin_associado_save_' . $ibdmar_post_id, 'ibdmar_admin_associado_nonce' ); ?>

			<div class="ibdmar-admin__form-columns">
				<div class="ibdmar-admin__form-col-main">
					<div class="ibdmar-admin__field">
						<label for="ibdmar-nome"><?php esc_html_e( 'Nome completo', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-nome" name="nome" required value="<?php echo esc_attr( $ibdmar_nome ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label><?php esc_html_e( 'E-mail (conta vinculada)', 'ibdmar' ); ?></label>
						<p class="ibdmar-admin__lang-current"><?php echo $ibdmar_user_obj ? esc_html( $ibdmar_user_obj->user_email ) : '—'; ?></p>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-cpf"><?php esc_html_e( 'CPF', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-cpf" name="cpf" value="<?php echo esc_attr( ibdmar_formatar_cpf( $ibdmar_cpf ) ); ?>" inputmode="numeric" autocomplete="off" maxlength="14" placeholder="000.000.000-00" data-ibdmar-mascara="cpf">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-nacionalidade"><?php esc_html_e( 'Nacionalidade', 'ibdmar' ); ?></label>
						<select id="ibdmar-nacionalidade" name="nacionalidade">
							<?php foreach ( ibdmar_nacionalidades() as $ibdmar_valor => $ibdmar_rotulo ) : ?>
								<option value="<?php echo esc_attr( $ibdmar_valor ); ?>" <?php selected( ibdmar_nacionalidade_do_associado( $ibdmar_post_id ), $ibdmar_valor ); ?>><?php echo esc_html( $ibdmar_rotulo ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-telefone"><?php esc_html_e( 'Telefone', 'ibdmar' ); ?></label>
						<input type="tel" id="ibdmar-telefone" name="telefone" value="<?php echo esc_attr( $ibdmar_telefone ); ?>" inputmode="tel" maxlength="16" placeholder="(31) 99999-9999" data-ibdmar-mascara="telefone">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-categoria"><?php esc_html_e( 'Categoria', 'ibdmar' ); ?></label>
						<select id="ibdmar-categoria" name="categoria_associado">
							<option value=""><?php esc_html_e( 'Selecione…', 'ibdmar' ); ?></option>
							<?php foreach ( $ibdmar_categorias_opcoes as $ibdmar_valor => $ibdmar_label ) : ?>
								<option value="<?php echo esc_attr( $ibdmar_valor ); ?>" <?php selected( $ibdmar_categoria, $ibdmar_valor ); ?>><?php echo esc_html( $ibdmar_label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Fundador/Efetivo/Emérito: pessoa física. Colaboradora: pessoa jurídica.', 'ibdmar' ); ?></p>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-numero"><?php esc_html_e( 'Número do associado', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-numero" name="numero_associado" value="<?php echo esc_attr( $ibdmar_numero ); ?>" placeholder="<?php esc_attr_e( 'Preenchido pela equipe na aprovação', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-desde"><?php esc_html_e( 'Associado desde', 'ibdmar' ); ?></label>
						<input type="date" id="ibdmar-desde" name="associado_desde" value="<?php echo esc_attr( $ibdmar_desde_html ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-anuidade"><?php esc_html_e( 'Anuidade válida até', 'ibdmar' ); ?></label>
						<input type="date" id="ibdmar-anuidade" name="anuidade_validade" value="<?php echo esc_attr( $ibdmar_anuidade_html ); ?>">
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Deixar vazio se ainda não houver pagamento registrado.', 'ibdmar' ); ?></p>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-comprovante"><?php esc_html_e( 'Comprovante de pagamento', 'ibdmar' ); ?></label>
						<div class="ibdmar-admin__upload">
							<?php if ( $ibdmar_comprovante ) : ?>
								<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Arquivo atual:', 'ibdmar' ); ?> <a href="<?php echo esc_url( ibdmar_comprovante_url( $ibdmar_comprovante ) ); ?>"><?php echo esc_html( ibdmar_comprovante_nome( $ibdmar_comprovante ) ); ?></a></p>
							<?php else : ?>
								<span class="ibdmar-admin__upload-placeholder"><?php esc_html_e( 'Nenhum comprovante anexado', 'ibdmar' ); ?></span>
							<?php endif; ?>
							<input type="file" name="comprovante" accept="image/*,application/pdf" id="ibdmar-comprovante">
							<label class="ibdmar-admin__upload-btn" for="ibdmar-comprovante"><?php esc_html_e( 'Escolher arquivo', 'ibdmar' ); ?></label>
						</div>
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'O associado só vê o botão "Baixar comprovante" na Minha Área quando este campo estiver preenchido.', 'ibdmar' ); ?></p>
					</div>
				</div>

				<div class="ibdmar-admin__form-col-meta">
					<div class="ibdmar-admin__field">
						<label><?php esc_html_e( 'Situação do cadastro', 'ibdmar' ); ?></label>
						<div class="ibdmar-admin__pill-choice">
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="situacao" value="pending" <?php checked( $ibdmar_situacao, 'pending' ); ?>>
								<span><?php esc_html_e( 'Em análise', 'ibdmar' ); ?></span>
							</label>
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="situacao" value="publish" <?php checked( $ibdmar_situacao, 'publish' ); ?>>
								<span><?php esc_html_e( 'Aprovado', 'ibdmar' ); ?></span>
							</label>
							<?php // (2026-10-21) Inativa = draft (inc/associado.php); sem esta opção não havia como inativar pelo painel. ?>
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="situacao" value="draft" <?php checked( $ibdmar_situacao, 'draft' ); ?>>
								<span><?php esc_html_e( 'Inativa', 'ibdmar' ); ?></span>
							</label>
						</div>
					</div>

					<div class="ibdmar-admin__field">
						<label><?php esc_html_e( 'Status de pagamento', 'ibdmar' ); ?></label>
						<div class="ibdmar-admin__pill-choice">
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="status_pagamento" value="inadimplente" <?php checked( $ibdmar_pagamento, 'inadimplente' ); ?>>
								<span><?php esc_html_e( 'Inadimplente', 'ibdmar' ); ?></span>
							</label>
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="status_pagamento" value="adimplente" <?php checked( $ibdmar_pagamento, 'adimplente' ); ?>>
								<span><?php esc_html_e( 'Adimplente', 'ibdmar' ); ?></span>
							</label>
						</div>
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Aprovado + Adimplente = badge "Ativa" na Minha Área. Aprovado + Inadimplente = "Pendente".', 'ibdmar' ); ?></p>
					</div>

					<div class="ibdmar-admin__field">
						<label><?php esc_html_e( 'Aceite da Política de Privacidade', 'ibdmar' ); ?></label>
						<?php if ( $ibdmar_aceite_resumo ) : ?>
							<p class="ibdmar-admin__field-hint"><?php echo esc_html( $ibdmar_aceite_resumo ); ?></p>
						<?php else : ?>
							<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Sem aceite registrado — cadastro anterior ao registro de consentimento, ou criado fora do formulário público.', 'ibdmar' ); ?></p>
						<?php endif; ?>
					</div>

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__form-submit"><?php esc_html_e( 'Salvar', 'ibdmar' ); ?></button>
				</div>
			</div>
		</form>
	</main>
</div>
<?php
get_footer( 'blank' );
