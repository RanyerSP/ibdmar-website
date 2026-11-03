<?php
/**
 * Template Name: Administrativo — Livro (Formulário)
 *
 * Formulário de Livro do Catálogo de Publicações — mesmo padrão de
 * page-admin-noticia-form.php. Cria/edita um post real do CPT 'publicacao'
 * (backend do Marcelo), sempre com a taxonomia 'tipo_publicacao' fixada em
 * "Livro" (esta tela não cobre Podcast/Revista — decisão do Ranyer,
 * 2026-08-22, ver ibdmar-project memory).
 *
 * Duas pré-visualizações, com papéis diferentes: o campo de Capa
 * (template-parts/admin/campo-midia.php) mostra o recorte 3:4 do arquivo e
 * avisa sobre resolução/peso; o bloco "Como vai aparecer no Catálogo" replica
 * o card real (.ibdmar-book-card em page-livros.php) com título e autor —
 * pedido explícito do Ranyer pra ver "como a imagem vai aparecer na tela"
 * antes de salvar.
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
$ibdmar_editing       = $ibdmar_post && 'publicacao' === $ibdmar_post->post_type;

$ibdmar_titulo  = $ibdmar_editing ? $ibdmar_post->post_title : '';
$ibdmar_autor   = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'autor', $ibdmar_post_id ) : '';
$ibdmar_link    = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'link_externo', $ibdmar_post_id ) : '';
$ibdmar_pdf_url = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'arquivo_pdf', $ibdmar_post_id ) : '';
$ibdmar_status  = $ibdmar_editing ? $ibdmar_post->post_status : 'draft';
$ibdmar_capa_id = $ibdmar_editing ? get_post_thumbnail_id( $ibdmar_post_id ) : 0;
$ibdmar_capa_url = $ibdmar_capa_id ? wp_get_attachment_image_url( $ibdmar_capa_id, 'medium' ) : '';

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'publicacoes' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php echo $ibdmar_editing ? esc_html__( 'Editar Livro', 'ibdmar' ) : esc_html__( 'Novo Livro', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<a class="ibdmar-admin__back" href="<?php echo esc_url( home_url( '/administrativo/publicacoes/' ) ); ?>">← <?php esc_html_e( 'Voltar para Publicações', 'ibdmar' ); ?></a>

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
			<input type="hidden" name="action" value="ibdmar_admin_publicacao_save">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
			<?php wp_nonce_field( 'ibdmar_admin_publicacao_save', 'ibdmar_admin_publicacao_nonce' ); ?>

			<div class="ibdmar-admin__form-columns">
				<div class="ibdmar-admin__form-col-main">
					<div class="ibdmar-admin__field">
						<label for="ibdmar-titulo"><?php esc_html_e( 'Título do livro', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-titulo" name="titulo" required value="<?php echo esc_attr( $ibdmar_titulo ); ?>" placeholder="<?php esc_attr_e( 'Ex.: Direito do Mar: Fronteiras e Governança', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-autor"><?php esc_html_e( 'Autor', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-autor" name="autor" value="<?php echo esc_attr( $ibdmar_autor ); ?>" placeholder="<?php esc_attr_e( 'Ex.: João da Silva', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-resumo"><?php esc_html_e( 'Resumo (excerpt)', 'ibdmar' ); ?></label>
						<textarea id="ibdmar-resumo" name="resumo" rows="3" placeholder="<?php esc_attr_e( 'Texto curto exibido no card do Catálogo', 'ibdmar' ); ?>"><?php echo esc_textarea( $ibdmar_editing ? $ibdmar_post->post_excerpt : '' ); ?></textarea>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-link"><?php esc_html_e( 'Link externo (Comprar)', 'ibdmar' ); ?></label>
						<input type="url" id="ibdmar-link" name="link_externo" value="<?php echo esc_attr( $ibdmar_link ); ?>" placeholder="https://">
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Opcional. Se preenchido, o botão "Comprar" aparece ao lado do "Baixar PDF" (os dois podem coexistir).', 'ibdmar' ); ?></p>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-arquivo-pdf"><?php esc_html_e( 'PDF do livro', 'ibdmar' ); ?></label>
						<div class="ibdmar-admin__upload">
							<?php if ( $ibdmar_pdf_url ) : ?>
								<?php // Pelo download protegido (2026-10-21): o PDF vai para uploads/ibdmar-privado/livros/, que o servidor não entrega direto (inc/associado.php). ?>
								<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Arquivo atual:', 'ibdmar' ); ?> <a href="<?php echo esc_url( ibdmar_livro_pdf_url( $ibdmar_post_id ) ); ?>"><?php echo esc_html( ibdmar_comprovante_nome( basename( wp_parse_url( $ibdmar_pdf_url, PHP_URL_PATH ) ) ) ); ?></a></p>
							<?php else : ?>
								<span class="ibdmar-admin__upload-placeholder"><?php esc_html_e( 'Nenhum PDF enviado', 'ibdmar' ); ?></span>
							<?php endif; ?>
							<input type="file" name="pdf" accept="application/pdf" id="ibdmar-arquivo-pdf">
							<label class="ibdmar-admin__upload-btn" for="ibdmar-arquivo-pdf"><?php esc_html_e( 'Escolher PDF', 'ibdmar' ); ?></label>
						</div>
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Gera o botão "Baixar PDF" no Catálogo. Enviar um novo arquivo substitui o atual; deixar em branco mantém o existente.', 'ibdmar' ); ?></p>
					</div>
				</div>

				<div class="ibdmar-admin__form-col-meta">
					<?php
					// Capa do livro: 3:4 na tela (.ibdmar-book-card__media,
					// assets/css/publicacoes.css), recortada pelo CSS a partir
					// dos tamanhos sem corte, com srcset (page-livros.php; até
					// 2026-10-27 era o recorte 670x1005 'ibdmar-book-cover').
					// Quadro compacto porque o card completo do Catálogo
					// aparece logo abaixo.
					get_template_part(
						'template-parts/admin/campo-midia',
						null,
						array(
							'name'          => 'capa',
							'label'         => __( 'Capa', 'ibdmar' ),
							'attachment_id' => $ibdmar_capa_id,
							'ratio'         => '3/4',
							// O card real corta pelo rodapé de propósito
							// (publicacoes.css): título e autor da capa ficam
							// na metade de baixo e precisam sobreviver.
							'fit'           => 'cover',
							'position'      => 'center bottom',
							'min_w'         => 670,
							'min_h'         => 1005,
							'destino'       => __( 'Card do Catálogo em /livros/ — retrato 2:3, ideal 1000 × 1500 px; o card mostra a parte de baixo da capa em 3:4', 'ibdmar' ),
							'frame_max'     => '132px',
						)
					);
					?>

					<?php
					// (2026-11-02) Qual versão está aberta aqui. Virou
					// necessário quando a lista passou a abrir as traduções
					// direto pelos selos da coluna "Traduções" — ver
					// ibdmar_admin_campo_idioma_do_post() em
					// inc/admin-traducoes.php.
					ibdmar_admin_campo_idioma_do_post( $ibdmar_post_id, home_url( '/administrativo/publicacoes/formulario/' ) );
					?>

					<div class="ibdmar-admin__field">
						<label><?php esc_html_e( 'Status', 'ibdmar' ); ?></label>
						<div class="ibdmar-admin__pill-choice">
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="status" value="draft" <?php checked( $ibdmar_status, 'draft' ); ?>>
								<span><?php esc_html_e( 'Rascunho', 'ibdmar' ); ?></span>
							</label>
							<label class="ibdmar-admin__pill-option">
								<input type="radio" name="status" value="publish" <?php checked( $ibdmar_status, 'publish' ); ?>>
								<span><?php esc_html_e( 'Publicado', 'ibdmar' ); ?></span>
							</label>
						</div>
					</div>

					<div class="ibdmar-admin__field">
						<label><?php esc_html_e( 'Como vai aparecer no Catálogo', 'ibdmar' ); ?></label>
						<div class="ibdmar-admin__card-preview">
							<div class="ibdmar-admin__card-preview-media">
								<?php $ibdmar_preview_img_class = 'ibdmar-admin__card-preview-img' . ( $ibdmar_capa_url ? '' : ' is-empty' );
								$ibdmar_preview_placeholder_class = 'ibdmar-admin__card-preview-placeholder' . ( $ibdmar_capa_url ? '' : ' is-empty' );
								?>
								<?php
									// Sem capa, um pixel transparente em vez de src="" — src vazio
									// faz alguns navegadores repetirem a requisição da própria página.
									$ibdmar_preview_src = $ibdmar_capa_url ? $ibdmar_capa_url : 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
									?>
									<img id="ibdmar-preview-img" src="<?php echo esc_url( $ibdmar_preview_src ); ?>" alt="" class="<?php echo esc_attr( $ibdmar_preview_img_class ); ?>">
								<span id="ibdmar-preview-placeholder" class="<?php echo esc_attr( $ibdmar_preview_placeholder_class ); ?>"><?php esc_html_e( 'Sem capa', 'ibdmar' ); ?></span>
							</div>
							<div class="ibdmar-admin__card-preview-body">
								<p class="ibdmar-admin__card-preview-title" id="ibdmar-preview-titulo"><?php echo esc_html( $ibdmar_titulo ? $ibdmar_titulo : __( 'Título do livro', 'ibdmar' ) ); ?></p>
								<p class="ibdmar-admin__card-preview-autor" id="ibdmar-preview-autor"><?php echo esc_html( $ibdmar_autor ); ?></p>
							</div>
						</div>
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Atualiza sozinho conforme você preenche o formulário — é exatamente o card que vai aparecer em /livros/.', 'ibdmar' ); ?></p>
					</div>

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__form-submit"><?php esc_html_e( 'Salvar', 'ibdmar' ); ?></button>
				</div>
			</div>
		</form>
	</main>
</div>
<script>
( function () {
	var tituloInput = document.getElementById( 'ibdmar-titulo' );
	var autorInput = document.getElementById( 'ibdmar-autor' );
	var capaInput = document.getElementById( 'ibdmar-midia-capa' );
	var previewTitulo = document.getElementById( 'ibdmar-preview-titulo' );
	var previewAutor = document.getElementById( 'ibdmar-preview-autor' );
	var previewImg = document.getElementById( 'ibdmar-preview-img' );
	var previewPlaceholder = document.getElementById( 'ibdmar-preview-placeholder' );

	if ( tituloInput && previewTitulo ) {
		tituloInput.addEventListener( 'input', function () {
			previewTitulo.textContent = tituloInput.value || '<?php echo esc_js( __( 'Título do livro', 'ibdmar' ) ); ?>';
		} );
	}
	if ( autorInput && previewAutor ) {
		autorInput.addEventListener( 'input', function () {
			previewAutor.textContent = autorInput.value;
		} );
	}
	if ( capaInput && previewImg ) {
		capaInput.addEventListener( 'change', function () {
			if ( capaInput.files && capaInput.files[0] ) {
				previewImg.src = URL.createObjectURL( capaInput.files[0] );
				previewImg.classList.remove( 'is-empty' );
				if ( previewPlaceholder ) {
					previewPlaceholder.classList.remove( 'is-empty' );
				}
			}
		} );
	}
} )();
</script>
<?php
get_footer( 'blank' );
