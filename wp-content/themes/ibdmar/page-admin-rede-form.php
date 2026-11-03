<?php
/**
 * Template Name: Administrativo — Instituição da Rede (Formulário)
 *
 * Formulário de Instituição da Rede Internacional — mesmo padrão de
 * page-admin-noticia-form.php. Cria/edita um post real do CPT 'membro_rede'
 * (backend do Marcelo).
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
$ibdmar_editing       = $ibdmar_post && 'membro_rede' === $ibdmar_post->post_type;

$ibdmar_titulo    = $ibdmar_editing ? $ibdmar_post->post_title : '';
$ibdmar_pais      = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'pais', $ibdmar_post_id ) : '';
$ibdmar_descricao = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'descricao', $ibdmar_post_id ) : '';
$ibdmar_link      = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'link_site', $ibdmar_post_id ) : '';
$ibdmar_avatar_id = $ibdmar_editing ? get_post_thumbnail_id( $ibdmar_post_id ) : 0;

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'rede' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php echo $ibdmar_editing ? esc_html__( 'Editar Instituição', 'ibdmar' ) : esc_html__( 'Nova Instituição', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<a class="ibdmar-admin__back" href="<?php echo esc_url( home_url( '/administrativo/rede/' ) ); ?>">← <?php esc_html_e( 'Voltar para Rede', 'ibdmar' ); ?></a>

		<?php
		// O aviso de sessão expirada toma o lugar do erro genérico:
		// "confira o título" seria mentira, o título estava certo.
		if ( ! ibdmar_admin_aviso_sessao_expirada() ) :
			?>
			<?php if ( isset( $_GET['ibdmar_erro'] ) ) : ?>
				<div class="ibdmar-admin__notice ibdmar-admin__notice--error"><?php esc_html_e( 'Não foi possível salvar. Confira o nome e tente novamente.', 'ibdmar' ); ?></div>
			<?php endif; ?>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ibdmar-admin__form">
			<input type="hidden" name="action" value="ibdmar_admin_rede_save">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
			<?php wp_nonce_field( 'ibdmar_admin_rede_save', 'ibdmar_admin_rede_nonce' ); ?>

			<div class="ibdmar-admin__form-columns">
				<div class="ibdmar-admin__form-col-main">
					<div class="ibdmar-admin__field">
						<label for="ibdmar-titulo"><?php esc_html_e( 'Nome da instituição', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-titulo" name="titulo" required value="<?php echo esc_attr( $ibdmar_titulo ); ?>" placeholder="<?php esc_attr_e( 'Ex.: Institute of Law of the Sea', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-pais"><?php esc_html_e( 'País', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-pais" name="pais" value="<?php echo esc_attr( $ibdmar_pais ); ?>" placeholder="<?php esc_attr_e( 'Ex.: Portugal', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-descricao"><?php esc_html_e( 'Descrição', 'ibdmar' ); ?></label>
						<textarea id="ibdmar-descricao" name="descricao" rows="3" placeholder="<?php esc_attr_e( 'Texto curto exibido no card da Rede', 'ibdmar' ); ?>"><?php echo esc_textarea( $ibdmar_descricao ); ?></textarea>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-link"><?php esc_html_e( 'Link do site', 'ibdmar' ); ?></label>
						<input type="url" id="ibdmar-link" name="link_site" value="<?php echo esc_attr( $ibdmar_link ); ?>" placeholder="https://">
					</div>
				</div>

				<div class="ibdmar-admin__form-col-meta">
					<?php
					// Avatar redondo de 48px na Rede Internacional
					// (.ibdmar-rede-card__avatar, assets/css/rede.css).
					get_template_part(
						'template-parts/admin/campo-midia',
						null,
						array(
							'name'          => 'avatar',
							'label'         => __( 'Avatar / logo', 'ibdmar' ),
							'attachment_id' => $ibdmar_avatar_id,
							'ratio'         => '1/1',
							'shape'         => 'circle',
							'min_w'         => 96,
							'min_h'         => 96,
							'destino'       => __( 'Avatar em /rede/ — padrão quadrado 1:1, ideal 400 × 400 px, rosto centralizado (o círculo corta os cantos)', 'ibdmar' ),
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
					ibdmar_admin_campo_idioma_do_post( $ibdmar_post_id, home_url( '/administrativo/rede/formulario/' ) );
					?>

					<button type="submit" class="ibdmar-admin__btn ibdmar-admin__btn--primary ibdmar-admin__form-submit"><?php esc_html_e( 'Salvar', 'ibdmar' ); ?></button>
				</div>
			</div>
		</form>
	</main>
</div>
<?php
get_footer( 'blank' );
