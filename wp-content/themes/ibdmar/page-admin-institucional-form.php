<?php
/**
 * Template Name: Administrativo — Institucional (Formulário)
 *
 * Formulário compartilhado dos 6 CPTs simples — mesma config de
 * inc/admin-institucional.php usada pela lista. Campos renderizados
 * dinamicamente conforme o tipo (?tipo=).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! ibdmar_pode_usar_painel() ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();
$ibdmar_config        = ibdmar_institucional_config();
$ibdmar_tipo          = isset( $_GET['tipo'] ) ? sanitize_key( wp_unslash( $_GET['tipo'] ) ) : '';

if ( ! isset( $ibdmar_config[ $ibdmar_tipo ] ) ) {
	wp_safe_redirect( home_url( '/administrativo/institucional/' ) );
	exit;
}

$ibdmar_tipo_config = $ibdmar_config[ $ibdmar_tipo ];
$ibdmar_post_id       = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
$ibdmar_post          = $ibdmar_post_id ? get_post( $ibdmar_post_id ) : null;
$ibdmar_editing       = $ibdmar_post && $ibdmar_tipo === $ibdmar_post->post_type;

$ibdmar_titulo   = $ibdmar_editing ? $ibdmar_post->post_title : '';
$ibdmar_conteudo = $ibdmar_editing ? $ibdmar_post->post_content : '';
$ibdmar_capa_id  = $ibdmar_editing ? get_post_thumbnail_id( $ibdmar_post_id ) : 0;
$ibdmar_ordem    = $ibdmar_editing ? get_field( 'ordem', $ibdmar_post_id ) : 0;

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'institucional' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php echo $ibdmar_editing ? esc_html( sprintf( __( 'Editar %s', 'ibdmar' ), $ibdmar_tipo_config['label_singular'] ) ) : esc_html( sprintf( __( 'Novo(a) %s', 'ibdmar' ), $ibdmar_tipo_config['label_singular'] ) ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<a class="ibdmar-admin__back" href="<?php echo esc_url( home_url( '/administrativo/institucional/?tipo=' . $ibdmar_tipo ) ); ?>">← <?php echo esc_html( sprintf( __( 'Voltar para %s', 'ibdmar' ), $ibdmar_tipo_config['label'] ) ); ?></a>

		<?php
		// O aviso de sessão expirada toma o lugar do erro genérico:
		// "confira o título" seria mentira, o título estava certo.
		if ( ! ibdmar_admin_aviso_sessao_expirada() ) :
			?>
			<?php if ( isset( $_GET['ibdmar_erro'] ) ) : ?>
				<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'Não foi possível salvar. Confira o título e tente novamente.', 'ibdmar' ); ?></div>
			<?php endif; ?>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ibdmar-admin__form">
			<input type="hidden" name="action" value="ibdmar_admin_institucional_save">
			<?php // (2026-10-21) 'ibdmar_tipo', não 'tipo': colidia com o campo ACF 'tipo' do Conselho Fiscal (ver inc/admin-institucional.php). ?>
			<input type="hidden" name="ibdmar_tipo" value="<?php echo esc_attr( $ibdmar_tipo ); ?>">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
			<?php wp_nonce_field( 'ibdmar_admin_institucional_save_' . $ibdmar_tipo, 'ibdmar_admin_institucional_nonce' ); ?>

			<div class="ibdmar-admin__form-columns">
				<div class="ibdmar-admin__form-col-main">
					<div class="ibdmar-admin__field">
						<label for="ibdmar-titulo"><?php esc_html_e( 'Título', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-titulo" name="titulo" required value="<?php echo esc_attr( $ibdmar_titulo ); ?>">
					</div>

					<?php foreach ( $ibdmar_tipo_config['fields'] as $ibdmar_field ) : ?>
						<?php
						$ibdmar_field_val = $ibdmar_editing ? get_field( $ibdmar_field['name'], $ibdmar_post_id ) : '';
						// 'fallback': campo antigo que guardava o mesmo dado (ver
						// config do Memorial em inc/admin-institucional.php).
						if ( $ibdmar_editing && ! $ibdmar_field_val && ! empty( $ibdmar_field['fallback'] ) ) {
							$ibdmar_field_val = get_field( $ibdmar_field['fallback'], $ibdmar_post_id );
						}
						// wp_editor exige id só com letras minúsculas e "_".
						$ibdmar_field_id = 'wysiwyg' === $ibdmar_field['type'] ? 'ibdmar_' . $ibdmar_field['name'] : ( 'file' === $ibdmar_field['type'] ? 'ibdmar-arquivo-' : 'ibdmar-' ) . $ibdmar_field['name'];
						?>
						<div class="ibdmar-admin__field">
							<label for="<?php echo esc_attr( $ibdmar_field_id ); ?>"><?php echo esc_html( $ibdmar_field['label'] ); ?></label>
							<?php if ( 'textarea' === $ibdmar_field['type'] ) : ?>
								<textarea id="<?php echo esc_attr( $ibdmar_field_id ); ?>" name="<?php echo esc_attr( $ibdmar_field['name'] ); ?>" rows="4"><?php echo esc_textarea( (string) $ibdmar_field_val ); ?></textarea>
							<?php elseif ( 'wysiwyg' === $ibdmar_field['type'] ) : ?>
								<?php
								wp_editor(
									(string) $ibdmar_field_val,
									$ibdmar_field_id,
									array(
										'textarea_name' => $ibdmar_field['name'],
										'media_buttons' => false,
										'teeny'         => true,
										'textarea_rows' => 10,
									)
								);
								?>
							<?php elseif ( 'select' === $ibdmar_field['type'] ) : ?>
								<select id="ibdmar-<?php echo esc_attr( $ibdmar_field['name'] ); ?>" name="<?php echo esc_attr( $ibdmar_field['name'] ); ?>">
									<?php foreach ( $ibdmar_field['choices'] as $ibdmar_choice_val => $ibdmar_choice_label ) : ?>
										<option value="<?php echo esc_attr( $ibdmar_choice_val ); ?>" <?php selected( $ibdmar_field_val, $ibdmar_choice_val ); ?>><?php echo esc_html( $ibdmar_choice_label ); ?></option>
									<?php endforeach; ?>
								</select>
							<?php elseif ( 'date' === $ibdmar_field['type'] ) : ?>
								<?php $ibdmar_field_val_html = $ibdmar_field_val ? substr( $ibdmar_field_val, 0, 4 ) . '-' . substr( $ibdmar_field_val, 4, 2 ) . '-' . substr( $ibdmar_field_val, 6, 2 ) : ''; ?>
								<input type="date" id="ibdmar-<?php echo esc_attr( $ibdmar_field['name'] ); ?>" name="<?php echo esc_attr( $ibdmar_field['name'] ); ?>" value="<?php echo esc_attr( $ibdmar_field_val_html ); ?>">
							<?php elseif ( 'file' === $ibdmar_field['type'] ) : ?>
								<div class="ibdmar-admin__upload">
									<?php if ( $ibdmar_field_val ) : ?>
										<?php $ibdmar_file_url = is_array( $ibdmar_field_val ) ? $ibdmar_field_val['url'] : $ibdmar_field_val; ?>
										<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Arquivo atual:', 'ibdmar' ); ?> <a href="<?php echo esc_url( $ibdmar_file_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( basename( wp_parse_url( $ibdmar_file_url, PHP_URL_PATH ) ) ); ?></a></p>
									<?php else : ?>
										<span class="ibdmar-admin__upload-placeholder"><?php esc_html_e( 'Nenhum arquivo enviado', 'ibdmar' ); ?></span>
									<?php endif; ?>
									<input type="file" name="<?php echo esc_attr( $ibdmar_field['name'] ); ?>" accept="application/pdf" id="ibdmar-arquivo-<?php echo esc_attr( $ibdmar_field['name'] ); ?>">
									<label class="ibdmar-admin__upload-btn" for="ibdmar-arquivo-<?php echo esc_attr( $ibdmar_field['name'] ); ?>"><?php esc_html_e( 'Escolher PDF', 'ibdmar' ); ?></label>
								</div>
							<?php else : ?>
								<input type="<?php echo 'url' === $ibdmar_field['type'] ? 'url' : 'text'; ?>" id="ibdmar-<?php echo esc_attr( $ibdmar_field['name'] ); ?>" name="<?php echo esc_attr( $ibdmar_field['name'] ); ?>" <?php echo ! empty( $ibdmar_field['required'] ) ? 'required' : ''; ?> value="<?php echo esc_attr( $ibdmar_field_val ); ?>" <?php echo ! empty( $ibdmar_field['placeholder'] ) ? 'placeholder="' . esc_attr( $ibdmar_field['placeholder'] ) . '"' : ( 'url' === $ibdmar_field['type'] ? 'placeholder="https://"' : '' ); ?>>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>

					<?php if ( $ibdmar_tipo_config['editor'] ) : ?>
						<div class="ibdmar-admin__field">
							<label for="ibdmar_conteudo"><?php esc_html_e( 'Texto', 'ibdmar' ); ?></label>
							<?php
							wp_editor(
								$ibdmar_conteudo,
								'ibdmar_conteudo',
								array(
									'textarea_name' => 'conteudo',
									'media_buttons' => false,
									'teeny'         => true,
									'textarea_rows' => 12,
								)
							);
							?>
						</div>
					<?php endif; ?>
				</div>

				<div class="ibdmar-admin__form-col-meta">
					<?php
					if ( $ibdmar_tipo_config['thumbnail'] ) :
						// Cada tipo aparece numa caixa diferente no site (foto
						// de pessoa, logo de apoiador, retrato de memorial) —
						// a proporção vem da config em inc/admin-institucional.php.
						$ibdmar_preview = wp_parse_args(
							$ibdmar_tipo_config['preview'] ?? array(),
							array( 'ratio' => '3/2', 'fit' => 'inteira', 'shape' => 'rect', 'largura' => 0, 'min_w' => 0, 'min_h' => 0, 'destino' => '' )
						);
						get_template_part(
							'template-parts/admin/campo-midia',
							null,
							array(
								'name'          => 'capa',
								'label'         => __( 'Capa', 'ibdmar' ),
								'attachment_id' => $ibdmar_capa_id,
								'ratio'         => $ibdmar_preview['ratio'],
								'fit'           => $ibdmar_preview['fit'],
								'shape'         => $ibdmar_preview['shape'],
								'largura'       => $ibdmar_preview['largura'],
								'min_w'         => $ibdmar_preview['min_w'],
								'min_h'         => $ibdmar_preview['min_h'],
								'destino'       => $ibdmar_preview['destino'],
							)
						);
					endif;
					?>

					<?php if ( $ibdmar_tipo_config['has_ordem'] ) : ?>
						<div class="ibdmar-admin__field">
							<label for="ibdmar-ordem"><?php esc_html_e( 'Ordem de exibição', 'ibdmar' ); ?></label>
							<input type="number" id="ibdmar-ordem" name="ordem" min="0" value="<?php echo esc_attr( $ibdmar_ordem ?: 0 ); ?>">
							<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Números menores aparecem primeiro.', 'ibdmar' ); ?></p>
						</div>
					<?php endif; ?>

					<?php
					// (2026-11-02) Qual versão está aberta aqui. Virou
					// necessário quando a lista passou a abrir as traduções
					// direto pelos selos da coluna "Traduções" — ver
					// ibdmar_admin_campo_idioma_do_post() em
					// inc/admin-traducoes.php.
					ibdmar_admin_campo_idioma_do_post( $ibdmar_post_id, home_url( '/administrativo/institucional/formulario/?tipo=' . $ibdmar_tipo ) );
					?>

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__form-submit"><?php esc_html_e( 'Salvar', 'ibdmar' ); ?></button>
				</div>
			</div>
		</form>
	</main>
</div>
<?php
get_footer( 'blank' );
