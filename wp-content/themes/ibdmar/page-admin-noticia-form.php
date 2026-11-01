<?php
/**
 * Template Name: Administrativo — Notícia (Formulário)
 *
 * Formulário de Notícia — Figma node 694:68, canvas "🔐 Administrativo".
 * Cria/edita um post real do CPT 'noticia' (backend do Marcelo). Dois campos
 * do mockup do Figma não têm campo real no backend e foram deixados de fora
 * de propósito, em vez de inventar armazenamento pra eles (mesma regra do
 * projeto desde sempre — ver ibdmar-project memory):
 *   - "Subtítulo": só existe 'resumo' no schema real; usar um campo só.
 *   - "Relacionados" (tags de notícias relacionadas): nenhum campo/relação
 *     equivalente existe no CPT 'noticia'.
 * "Idiomas" também fica só como indicador (qual idioma esta notícia É),
 * não como criador de tradução — isso continua sendo feito via o "+" do
 * Polylang no wp-admin ou pelo painel de Auditoria de Tradução já existente.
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
$ibdmar_editing       = $ibdmar_post && 'noticia' === $ibdmar_post->post_type;

$ibdmar_titulo   = $ibdmar_editing ? $ibdmar_post->post_title : '';
$ibdmar_resumo   = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'resumo', $ibdmar_post_id ) : '';
$ibdmar_conteudo = $ibdmar_editing ? $ibdmar_post->post_content : '';
$ibdmar_status   = $ibdmar_editing ? $ibdmar_post->post_status : 'draft';
$ibdmar_cat_atual = $ibdmar_editing ? wp_get_post_terms( $ibdmar_post_id, 'categoria_noticia', array( 'fields' => 'ids' ) ) : array();
$ibdmar_capa_id  = $ibdmar_editing ? get_post_thumbnail_id( $ibdmar_post_id ) : 0;
$ibdmar_lang     = $ibdmar_editing && function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $ibdmar_post_id ) : ( function_exists( 'pll_default_language' ) ? pll_default_language() : '' );

// (2026-11-01) As categorias saem agrupadas por idioma, com o idioma desta
// notícia primeiro — antes eram as ~36 dos 4 idiomas numa lista plana e
// alfabética, com três "Institucional" seguidos. Ver
// ibdmar_admin_termos_por_idioma() em inc/admin-formularios.php.
$ibdmar_grupos_categoria = ibdmar_admin_termos_por_idioma( 'categoria_noticia', $ibdmar_lang );

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'noticias' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php echo $ibdmar_editing ? esc_html__( 'Editar Notícia', 'ibdmar' ) : esc_html__( 'Nova Notícia', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<a class="ibdmar-admin__back" href="<?php echo esc_url( home_url( '/administrativo/noticias/' ) ); ?>">← <?php esc_html_e( 'Voltar para Notícias', 'ibdmar' ); ?></a>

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
			<input type="hidden" name="action" value="ibdmar_admin_noticia_save">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
			<?php wp_nonce_field( 'ibdmar_admin_noticia_save', 'ibdmar_admin_noticia_nonce' ); ?>

			<div class="ibdmar-admin__form-columns">
				<div class="ibdmar-admin__form-col-main">
					<div class="ibdmar-admin__field">
						<label for="ibdmar-titulo"><?php esc_html_e( 'Título da notícia', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-titulo" name="titulo" required value="<?php echo esc_attr( $ibdmar_titulo ); ?>" placeholder="<?php esc_attr_e( 'Ex.: IBDMAR participa de congresso internacional', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-resumo"><?php esc_html_e( 'Resumo', 'ibdmar' ); ?></label>
						<textarea id="ibdmar-resumo" name="resumo" rows="3" placeholder="<?php esc_attr_e( 'Texto curto usado nos cards e na listagem', 'ibdmar' ); ?>"><?php echo esc_textarea( $ibdmar_resumo ); ?></textarea>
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
				</div>

				<div class="ibdmar-admin__form-col-meta">
					<?php
					// Card de notícia: caixa 4:5 (360 x 450 px), imagem sempre
					// inteira (inc/moldura.php). Ideal 2x.
					get_template_part(
						'template-parts/admin/campo-midia',
						null,
						array(
							'name'          => 'capa',
							'label'         => __( 'Capa', 'ibdmar' ),
							'attachment_id' => $ibdmar_capa_id,
							'ratio'         => '4/5',
							'largura'       => 360,
							'min_w'         => 720,
							'min_h'         => 900,
							'destino'       => __( 'Card de notícia na Home e em /noticias/ — padrão retrato 4:5, ideal 1080 × 1350 px (post vertical do Instagram)', 'ibdmar' ),
						)
					);
					?>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-categoria"><?php esc_html_e( 'Categoria', 'ibdmar' ); ?></label>
						<select id="ibdmar-categoria" name="categoria">
							<option value=""><?php esc_html_e( 'Selecione…', 'ibdmar' ); ?></option>
							<?php foreach ( $ibdmar_grupos_categoria as $ibdmar_grupo ) : ?>
								<?php if ( '' !== $ibdmar_grupo['rotulo'] ) : ?>
									<optgroup label="<?php echo esc_attr( $ibdmar_grupo['rotulo'] ); ?>">
								<?php endif; ?>
								<?php foreach ( $ibdmar_grupo['termos'] as $ibdmar_term ) : ?>
									<option value="<?php echo esc_attr( $ibdmar_term->term_id ); ?>" <?php selected( in_array( $ibdmar_term->term_id, $ibdmar_cat_atual, true ) ); ?>><?php echo esc_html( $ibdmar_term->name ); ?></option>
								<?php endforeach; ?>
								<?php if ( '' !== $ibdmar_grupo['rotulo'] ) : ?>
									</optgroup>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'As categorias aparecem agrupadas por idioma, e as do idioma desta notícia vêm primeiro. Marcar a de outro idioma tira a notícia dos filtros da editoria.', 'ibdmar' ); ?></p>
					</div>

					<div class="ibdmar-admin__field">
						<label><?php esc_html_e( 'Idioma', 'ibdmar' ); ?></label>
						<p class="ibdmar-admin__lang-current"><?php echo esc_html( strtoupper( $ibdmar_lang ?: '—' ) ); ?></p>
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Traduções são criadas pelo wp-admin (ícone "+" na tela de tradução) ou revisadas na Auditoria de Tradução.', 'ibdmar' ); ?></p>
					</div>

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

		<?php
		// (2026-10-29) "Enviar aos inscritos": só para notícia publicada, em
		// qualquer idioma (o envio é do grupo, a partir da original em
		// português). Fora do formulário acima, com formulários próprios —
		// ver template-parts/admin/newsletter-envio.php.
		if ( $ibdmar_editing && 'publish' === $ibdmar_status ) {
			get_template_part( 'template-parts/admin/newsletter-envio', null, array( 'post_id' => $ibdmar_post_id ) );
		}
		?>
	</main>
</div>
<?php
get_footer( 'blank' );
