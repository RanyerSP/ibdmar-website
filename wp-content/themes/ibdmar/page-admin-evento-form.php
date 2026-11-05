<?php
/**
 * Template Name: Administrativo — Evento (Formulário)
 *
 * Formulário de Evento (Congresso) — mesmo padrão de
 * page-admin-noticia-form.php. Cria/edita um post real do CPT 'evento'
 * (backend do Marcelo). Galeria de fotos, Documentos do evento e
 * Colaborações Temporárias são todos gerenciados aqui mesmo, não em telas
 * próprias — decisão do Ranyer, 2026-08-23: as três seções só aparecem de
 * fato dentro da página pública do congresso (single-evento.php), então
 * cadastrá-las já no formulário do evento é mais direto do que telas
 * administrativas separadas. Só existem depois que o evento já foi salvo
 * pela primeira vez (precisam de um ID real pra se vincular a ele).
 * Documentos/Colaborações usam os CPTs 'evento_documento'/
 * 'evento_colaboracao' já existentes no tema (inc/post-types.php,
 * inc/acf-fields.php), ligados ao evento pelo campo ACF post_object
 * 'evento' — antes só geríveis pelo wp-admin genérico.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! ibdmar_pode_usar_painel() ) {
	wp_safe_redirect( home_url( '/administrativo/' ) );
	exit;
}

$ibdmar_current_user = wp_get_current_user();
$ibdmar_post_id        = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
$ibdmar_post           = $ibdmar_post_id ? get_post( $ibdmar_post_id ) : null;
$ibdmar_editing        = $ibdmar_post && 'evento' === $ibdmar_post->post_type;

$ibdmar_titulo         = $ibdmar_editing ? $ibdmar_post->post_title : '';
$ibdmar_resumo         = $ibdmar_editing ? $ibdmar_post->post_excerpt : '';
$ibdmar_conteudo       = $ibdmar_editing ? $ibdmar_post->post_content : '';
$ibdmar_local          = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'local', $ibdmar_post_id ) : '';
$ibdmar_data_inicio    = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'data_inicio', $ibdmar_post_id ) : '';
$ibdmar_data_fim       = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'data_fim', $ibdmar_post_id ) : '';
$ibdmar_link_inscricao = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'link_inscricao', $ibdmar_post_id ) : '';
$ibdmar_status         = $ibdmar_editing ? $ibdmar_post->post_status : 'draft';
$ibdmar_capa_id        = $ibdmar_editing ? get_post_thumbnail_id( $ibdmar_post_id ) : 0;
// (2026-10-21) Galeria sem a capa (ver ibdmar_evento_galeria_fotos() em
// inc/admin-eventos.php) — antes a capa aparecia aqui e "Excluir" a apagava.
// Documentos/colaborações com 'lang' => '': sem isso o Polylang filtrava
// pelo idioma do painel e itens em outro idioma sumiam da lista.
$ibdmar_galeria_fotos  = $ibdmar_editing ? ibdmar_evento_galeria_fotos( $ibdmar_post_id ) : array();
$ibdmar_documentos     = $ibdmar_editing ? get_posts( array( 'post_type' => 'evento_documento', 'posts_per_page' => -1, 'meta_key' => 'evento', 'meta_value' => $ibdmar_post_id, 'lang' => '' ) ) : array();
$ibdmar_colaboracoes   = $ibdmar_editing ? get_posts( array( 'post_type' => 'evento_colaboracao', 'posts_per_page' => -1, 'meta_key' => 'evento', 'meta_value' => $ibdmar_post_id, 'lang' => '' ) ) : array();

// Campos ACF date_picker guardam "AAAAMMDD"; o input HTML5 type="date"
// espera "AAAA-MM-DD".
$ibdmar_data_inicio_html = $ibdmar_data_inicio ? substr( $ibdmar_data_inicio, 0, 4 ) . '-' . substr( $ibdmar_data_inicio, 4, 2 ) . '-' . substr( $ibdmar_data_inicio, 6, 2 ) : '';
$ibdmar_data_fim_html    = $ibdmar_data_fim ? substr( $ibdmar_data_fim, 0, 4 ) . '-' . substr( $ibdmar_data_fim, 4, 2 ) . '-' . substr( $ibdmar_data_fim, 6, 2 ) : '';

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'eventos' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php echo $ibdmar_editing ? esc_html__( 'Editar Evento', 'ibdmar' ) : esc_html__( 'Novo Evento', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<a class="ibdmar-admin__back" href="<?php echo esc_url( home_url( '/administrativo/eventos/' ) ); ?>">← <?php esc_html_e( 'Voltar para Eventos', 'ibdmar' ); ?></a>

		<?php
		// O aviso de sessão expirada toma o lugar do erro genérico:
		// "confira o título" seria mentira, o título estava certo.
		if ( ! ibdmar_admin_aviso_sessao_expirada() ) :
			?>
			<?php if ( isset( $_GET['ibdmar_erro'] ) ) : ?>
				<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'Não foi possível salvar. Confira o título e tente novamente.', 'ibdmar' ); ?></div>
			<?php endif; ?>
		<?php endif; ?>

		<?php
		// Esta tela é o destino de três formulários (fotos, documentos e
		// colaborações). O aviso de falha de envio é consumido uma vez só e
		// substitui qualquer mensagem de sucesso — ver inc/admin-uploads.php.
		if ( ! ibdmar_admin_aviso_falha_upload( __( 'O envio foi processado, mas houve problema:', 'ibdmar' ) ) ) :
			?>
			<?php if ( isset( $_GET['ibdmar_status'] ) ) : ?>
				<?php if ( 'salvo' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Fotos enviadas com sucesso.', 'ibdmar' ); ?></div>
				<?php elseif ( 'excluido' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Foto excluída.', 'ibdmar' ); ?></div>
				<?php elseif ( 'sem_fotos' === $_GET['ibdmar_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'Nenhuma foto selecionada.', 'ibdmar' ); ?></div>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( isset( $_GET['ibdmar_doc_status'] ) ) : ?>
				<?php if ( 'salvo' === $_GET['ibdmar_doc_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Documento salvo com sucesso.', 'ibdmar' ); ?></div>
				<?php elseif ( 'excluido' === $_GET['ibdmar_doc_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Documento excluído.', 'ibdmar' ); ?></div>
				<?php elseif ( 'erro' === $_GET['ibdmar_doc_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'Não foi possível salvar o documento. Confira o título e o arquivo.', 'ibdmar' ); ?></div>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( isset( $_GET['ibdmar_colab_status'] ) ) : ?>
				<?php if ( 'salvo' === $_GET['ibdmar_colab_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Colaboração salva com sucesso.', 'ibdmar' ); ?></div>
				<?php elseif ( 'excluido' === $_GET['ibdmar_colab_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--success"><?php esc_html_e( 'Colaboração excluída.', 'ibdmar' ); ?></div>
				<?php elseif ( 'erro' === $_GET['ibdmar_colab_status'] ) : ?>
					<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'Não foi possível salvar. Confira o nome.', 'ibdmar' ); ?></div>
				<?php endif; ?>
			<?php endif; ?>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ibdmar-admin__form">
			<input type="hidden" name="action" value="ibdmar_admin_evento_save">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
			<?php wp_nonce_field( 'ibdmar_admin_evento_save', 'ibdmar_admin_evento_nonce' ); ?>

			<div class="ibdmar-admin__form-columns">
				<div class="ibdmar-admin__form-col-main">
					<div class="ibdmar-admin__field">
						<label for="ibdmar-titulo"><?php esc_html_e( 'Título do evento', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-titulo" name="titulo" required value="<?php echo esc_attr( $ibdmar_titulo ); ?>" placeholder="<?php esc_attr_e( 'Ex.: III Congresso Brasileiro de Direito do Mar', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-resumo"><?php esc_html_e( 'Resumo', 'ibdmar' ); ?></label>
						<textarea id="ibdmar-resumo" name="resumo" rows="3" placeholder="<?php esc_attr_e( 'Texto curto usado na listagem de Congressos', 'ibdmar' ); ?>"><?php echo esc_textarea( $ibdmar_resumo ); ?></textarea>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar_conteudo"><?php esc_html_e( 'Texto completo', 'ibdmar' ); ?></label>
						<?php
						wp_editor(
							$ibdmar_conteudo,
							'ibdmar_conteudo',
							array(
								'textarea_name' => 'conteudo',
								'media_buttons' => false,
								'teeny'         => true,
								'textarea_rows' => 14,
							)
						);
						?>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-local"><?php esc_html_e( 'Local', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-local" name="local" value="<?php echo esc_attr( $ibdmar_local ); ?>" placeholder="<?php esc_attr_e( 'Ex.: São Paulo, SP', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-data-inicio"><?php esc_html_e( 'Data de início', 'ibdmar' ); ?></label>
						<input type="date" id="ibdmar-data-inicio" name="data_inicio" value="<?php echo esc_attr( $ibdmar_data_inicio_html ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-data-fim"><?php esc_html_e( 'Data de término', 'ibdmar' ); ?></label>
						<input type="date" id="ibdmar-data-fim" name="data_fim" value="<?php echo esc_attr( $ibdmar_data_fim_html ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-inscricao"><?php esc_html_e( 'Link de inscrição', 'ibdmar' ); ?></label>
						<input type="url" id="ibdmar-inscricao" name="link_inscricao" value="<?php echo esc_attr( $ibdmar_link_inscricao ); ?>" placeholder="https://">
					</div>
				</div>

				<div class="ibdmar-admin__form-col-meta">
					<?php
					// Card do congresso: 260x160 (.ibdmar-congress-row__media,
					// assets/css/eventos.css), origem em 2x.
					get_template_part(
						'template-parts/admin/campo-midia',
						null,
						array(
							'name'          => 'capa',
							'label'         => __( 'Capa', 'ibdmar' ),
							'attachment_id' => $ibdmar_capa_id,
							'ratio'         => '3/2',
							'largura'       => 260,
							'min_w'         => 520,
							'min_h'         => 347,
							'destino'       => __( 'Card do congresso em /eventos/ — padrão paisagem 3:2, ideal 1200 × 800 px', 'ibdmar' ),
						)
					);
					?>

					<?php
					// (2026-11-02) Qual versão está aberta aqui. Virou
					// necessário quando a lista passou a abrir as traduções
					// direto pelos selos da coluna "Traduções" — ver
					// ibdmar_admin_campo_idioma_do_post() em
					// inc/admin-traducoes.php.
					ibdmar_admin_campo_idioma_do_post( $ibdmar_post_id, home_url( '/administrativo/eventos/formulario/' ) );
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

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__form-submit"><?php esc_html_e( 'Salvar', 'ibdmar' ); ?></button>
				</div>
			</div>
		</form>

		<?php if ( $ibdmar_editing ) : ?>
			<div class="ibdmar-admin__section">
				<h2><?php esc_html_e( 'Galeria de fotos', 'ibdmar' ); ?></h2>
				<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Estas fotos aparecem só na página pública deste congresso, não na listagem de Eventos.', 'ibdmar' ); ?></p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ibdmar-admin__form">
					<input type="hidden" name="action" value="ibdmar_admin_evento_foto_upload">
					<input type="hidden" name="evento_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
					<?php wp_nonce_field( 'ibdmar_admin_evento_foto_upload_' . $ibdmar_post_id, 'ibdmar_admin_evento_foto_nonce' ); ?>

					<?php
					// Grade de fotos da página do evento: 266x180
					// (.ibdmar-photo-grid__img, assets/css/eventos.css).
					get_template_part(
						'template-parts/admin/campo-midia',
						null,
						array(
							'name'      => 'fotos[]',
							'label'     => __( 'Fotos', 'ibdmar' ),
							'ratio'     => '3/2',
							'largura'   => 266,
							'min_w'     => 532,
							'min_h'     => 355,
							'multiple'  => true,
							'destino'   => __( 'Grade de fotos da página do congresso — padrão paisagem 3:2, ideal 1200 × 800 px', 'ibdmar' ),
							'hint'      => __( 'Pode selecionar várias imagens de uma vez.', 'ibdmar' ),
							'frame_max' => '260px',
						)
					);
					?>

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary"><?php esc_html_e( 'Enviar fotos', 'ibdmar' ); ?></button>
				</form>

				<?php if ( $ibdmar_galeria_fotos ) : ?>
					<div class="ibdmar-admin__gallery-grid">
						<?php foreach ( $ibdmar_galeria_fotos as $ibdmar_foto ) : ?>
							<div class="ibdmar-admin__gallery-item">
								<?php echo wp_get_attachment_image( $ibdmar_foto->ID, 'medium', false, array( 'class' => 'ibdmar-admin__gallery-img' ) ); ?>
								<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_evento_foto_delete&attachment_id=' . $ibdmar_foto->ID . '&evento_id=' . $ibdmar_post_id ), 'ibdmar_admin_evento_foto_delete_' . $ibdmar_post_id . '_' . $ibdmar_foto->ID ) ); ?>" class="ibdmar-admin__gallery-delete" onclick="return confirm('<?php echo esc_js( __( 'Excluir esta foto?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhuma foto na galeria ainda.', 'ibdmar' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="ibdmar-admin__section">
				<h2><?php esc_html_e( 'Documentos do evento', 'ibdmar' ); ?></h2>
				<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Estes documentos aparecem só na página pública deste congresso, não na listagem de Eventos.', 'ibdmar' ); ?></p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ibdmar-admin__form">
					<input type="hidden" name="action" value="ibdmar_admin_evento_doc_save">
					<input type="hidden" name="evento_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
					<?php wp_nonce_field( 'ibdmar_admin_evento_doc_upload_' . $ibdmar_post_id, 'ibdmar_admin_evento_doc_nonce' ); ?>

					<?php
					// (2026-11-05, pedido do Ranyer) O exemplo era "Anais do
					// congresso". "Anais" é o termo acadêmico certo para os
					// trabalhos publicados, mas soa pesado no site e é o
					// título que todo mundo acabava copiando do exemplo —
					// inclusive para documentos que não eram anais. O exemplo
					// agora é "Programação do congresso", que todo congresso
					// tem; a dica abaixo lembra que o título é livre.
					//
					// Isto troca só o exemplo. Documento já cadastrado com o
					// título antigo continua como está: o título é conteúdo,
					// e quem renomeia é a equipe, na lista aqui embaixo.
					?>
					<div class="ibdmar-admin__field">
						<label for="ibdmar-doc-titulo"><?php esc_html_e( 'Título do documento', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-doc-titulo" name="doc_titulo" placeholder="<?php esc_attr_e( 'Ex.: Programação do congresso', 'ibdmar' ); ?>" aria-describedby="ibdmar-doc-titulo-dica">
						<p class="ibdmar-admin__field-hint" id="ibdmar-doc-titulo-dica"><?php esc_html_e( 'É o nome que aparece na página do congresso. Escreva como a pessoa que vai baixar reconheceria o arquivo.', 'ibdmar' ); ?></p>
					</div>

					<div class="ibdmar-admin__field">
						<div class="ibdmar-admin__upload">
							<input type="file" name="doc_arquivo" accept="application/pdf" id="ibdmar-doc-arquivo">
							<label class="ibdmar-admin__upload-btn" for="ibdmar-doc-arquivo"><?php esc_html_e( 'Escolher PDF', 'ibdmar' ); ?></label>
						</div>
					</div>

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary"><?php esc_html_e( 'Adicionar documento', 'ibdmar' ); ?></button>
				</form>

				<?php if ( $ibdmar_documentos ) : ?>
					<div class="ibdmar-admin__table-wrap">
						<table class="ibdmar-admin__table" role="table">
							<thead role="rowgroup">
								<tr role="row">
									<th role="columnheader"><?php esc_html_e( 'Título', 'ibdmar' ); ?></th>
									<th role="columnheader"><?php esc_html_e( 'Arquivo', 'ibdmar' ); ?></th>
									<th role="columnheader"><?php esc_html_e( 'Ações', 'ibdmar' ); ?></th>
								</tr>
							</thead>
							<tbody role="rowgroup">
								<?php foreach ( $ibdmar_documentos as $ibdmar_doc ) : ?>
									<?php $ibdmar_doc_arquivo = get_field( 'arquivo', $ibdmar_doc->ID ); ?>
									<tr role="row">
										<td data-label="<?php esc_attr_e( 'Título', 'ibdmar' ); ?>" class="ibdmar-admin__cell-nome"><?php echo esc_html( $ibdmar_doc->post_title ); ?></td>
										<td data-label="<?php esc_attr_e( 'Arquivo', 'ibdmar' ); ?>"><?php echo $ibdmar_doc_arquivo ? '<a href="' . esc_url( $ibdmar_doc_arquivo['url'] ) . '" target="_blank" rel="noopener">' . esc_html( basename( $ibdmar_doc_arquivo['url'] ) ) . '</a>' : '—'; ?></td>
										<td class="ibdmar-admin__actions" data-label="<?php esc_attr_e( 'Ações', 'ibdmar' ); ?>">
											<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_evento_doc_delete&doc_id=' . $ibdmar_doc->ID . '&evento_id=' . $ibdmar_post_id ), 'ibdmar_admin_evento_doc_delete_' . $ibdmar_doc->ID ) ); ?>" class="ibdmar-admin__delete-link" onclick="return confirm('<?php echo esc_js( __( 'Excluir este documento?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php else : ?>
					<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhum documento cadastrado ainda.', 'ibdmar' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="ibdmar-admin__section">
				<h2><?php esc_html_e( 'Colaborações Temporárias', 'ibdmar' ); ?></h2>
				<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Parceiros e apoiadores deste congresso — aparecem só na página pública dele.', 'ibdmar' ); ?></p>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ibdmar-admin__form">
					<input type="hidden" name="action" value="ibdmar_admin_evento_colab_save">
					<input type="hidden" name="evento_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
					<?php wp_nonce_field( 'ibdmar_admin_evento_colab_upload_' . $ibdmar_post_id, 'ibdmar_admin_evento_colab_nonce' ); ?>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-colab-nome"><?php esc_html_e( 'Nome do parceiro', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-colab-nome" name="colab_nome" placeholder="<?php esc_attr_e( 'Ex.: CONPEDI', 'ibdmar' ); ?>">
					</div>

					<?php
					// Logo do parceiro: caixa de 90px de altura com
					// object-fit:contain (.ibdmar-evento-colab-card__logo) —
					// a logo inteira aparece, sem corte.
					get_template_part(
						'template-parts/admin/campo-midia',
						null,
						array(
							'name'      => 'colab_logo',
							'label'     => __( 'Logo do parceiro', 'ibdmar' ),
							'ratio'     => '220/90',
							'fit'       => 'contain',
							'min_w'     => 220,
							'min_h'     => 90,
							'destino'   => __( 'Logo na página do congresso — faixa de 90 px de altura, sem corte (a logo inteira aparece)', 'ibdmar' ),
							'hint'      => __( 'Opcional. Fundo transparente (PNG) fica melhor.', 'ibdmar' ),
						)
					);
					?>

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary"><?php esc_html_e( 'Adicionar colaboração', 'ibdmar' ); ?></button>
				</form>

				<?php if ( $ibdmar_colaboracoes ) : ?>
					<div class="ibdmar-admin__gallery-grid">
						<?php foreach ( $ibdmar_colaboracoes as $ibdmar_colab ) : ?>
							<div class="ibdmar-admin__gallery-item">
								<?php if ( has_post_thumbnail( $ibdmar_colab->ID ) ) : ?>
									<?php echo get_the_post_thumbnail( $ibdmar_colab->ID, 'medium', array( 'class' => 'ibdmar-admin__gallery-img' ) ); ?>
								<?php else : ?>
									<span class="ibdmar-admin__gallery-img" aria-hidden="true"></span>
								<?php endif; ?>
								<p class="ibdmar-admin__rascunho-title"><?php echo esc_html( $ibdmar_colab->post_title ); ?></p>
								<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ibdmar_admin_evento_colab_delete&colab_id=' . $ibdmar_colab->ID . '&evento_id=' . $ibdmar_post_id ), 'ibdmar_admin_evento_colab_delete_' . $ibdmar_colab->ID ) ); ?>" class="ibdmar-admin__gallery-delete" onclick="return confirm('<?php echo esc_js( __( 'Excluir esta colaboração?', 'ibdmar' ) ); ?>');"><?php esc_html_e( 'Excluir', 'ibdmar' ); ?></a>
							</div>
						<?php endforeach; ?>
					</div>
				<?php else : ?>
					<p class="ibdmar-admin__empty"><?php esc_html_e( 'Nenhuma colaboração cadastrada ainda.', 'ibdmar' ); ?></p>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<div class="ibdmar-admin__section">
				<h2><?php esc_html_e( 'Galeria, documentos e colaborações', 'ibdmar' ); ?></h2>
				<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Salve o evento primeiro — essas seções ficam disponíveis para edição depois que o congresso já existe.', 'ibdmar' ); ?></p>
			</div>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer( 'blank' );
