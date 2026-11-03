<?php
/**
 * Template Name: Administrativo — Episódio (Formulário)
 *
 * Formulário de episódio do Podcast Ao Mar! — mesmo padrão de
 * page-admin-publicacao-form.php. Cria/edita um post real do CPT
 * 'publicacao' (backend do Marcelo), sempre com 'tipo_publicacao' fixada em
 * "Podcast". O botão Spotify usa o link do episódio (campo 'link_spotify',
 * adicionado 2026-09-02) quando preenchido; se vazio, cai no link fixo do
 * show (IBDMAR_SPOTIFY_PODCAST_URL, em functions.php) — mesmo padrão de
 * fallback já usado pelas seções que consomem 'publicacao'.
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

$ibdmar_titulo       = $ibdmar_editing ? $ibdmar_post->post_title : '';
$ibdmar_convidado    = $ibdmar_editing ? $ibdmar_post->post_excerpt : '';
$ibdmar_duracao      = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'duracao', $ibdmar_post_id ) : '';
$ibdmar_numero_ep    = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'numero_episodio', $ibdmar_post_id ) : '';
// (2026-10-21) Episódios salvos antes da correção têm 0 gravado; mostrar
// vazio, senão o min="1" do campo impede salvar o formulário.
if ( ! $ibdmar_numero_ep || (int) $ibdmar_numero_ep <= 0 ) {
	$ibdmar_numero_ep = '';
}
$ibdmar_link_youtube = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'link_youtube', $ibdmar_post_id ) : '';
$ibdmar_link_spotify = $ibdmar_editing && function_exists( 'get_field' ) ? get_field( 'link_spotify', $ibdmar_post_id ) : '';
$ibdmar_status       = $ibdmar_editing ? $ibdmar_post->post_status : 'draft';
$ibdmar_capa_id      = $ibdmar_editing ? get_post_thumbnail_id( $ibdmar_post_id ) : 0;

get_header( 'blank' );
?>
<div class="ibdmar-admin">
	<?php get_template_part( 'template-parts/admin/sidebar', null, array( 'active' => 'podcast' ) ); ?>

	<main class="ibdmar-admin__main">
		<header class="ibdmar-admin__topbar">
			<h1><?php echo $ibdmar_editing ? esc_html__( 'Editar Episódio', 'ibdmar' ) : esc_html__( 'Novo Episódio', 'ibdmar' ); ?></h1>
			<p class="ibdmar-admin__user"><?php echo esc_html( $ibdmar_current_user->display_name ); ?></p>
		</header>

		<a class="ibdmar-admin__back" href="<?php echo esc_url( home_url( '/administrativo/podcast/' ) ); ?>">← <?php esc_html_e( 'Voltar para Podcast', 'ibdmar' ); ?></a>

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
			<input type="hidden" name="action" value="ibdmar_admin_podcast_save">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( $ibdmar_post_id ); ?>">
			<?php wp_nonce_field( 'ibdmar_admin_podcast_save', 'ibdmar_admin_podcast_nonce' ); ?>

			<div class="ibdmar-admin__form-columns">
				<div class="ibdmar-admin__form-col-main">
					<div class="ibdmar-admin__field">
						<label for="ibdmar-titulo"><?php esc_html_e( 'Título do episódio', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-titulo" name="titulo" required value="<?php echo esc_attr( $ibdmar_titulo ); ?>" placeholder="<?php esc_attr_e( 'Ex.: Direito do Mar e a Amazônia Azul', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-convidado"><?php esc_html_e( 'Convidado / descrição', 'ibdmar' ); ?></label>
						<textarea id="ibdmar-convidado" name="convidado" rows="3" placeholder="<?php esc_attr_e( 'Ex.: com Fulano de Tal, pesquisador do IBDMAR', 'ibdmar' ); ?>"><?php echo esc_textarea( $ibdmar_convidado ); ?></textarea>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-duracao"><?php esc_html_e( 'Duração', 'ibdmar' ); ?></label>
						<input type="text" id="ibdmar-duracao" name="duracao" value="<?php echo esc_attr( $ibdmar_duracao ); ?>" placeholder="<?php esc_attr_e( 'Ex.: 42 min', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-numero-episodio"><?php esc_html_e( 'Número do episódio', 'ibdmar' ); ?></label>
						<input type="number" id="ibdmar-numero-episodio" name="numero_episodio" min="1" value="<?php echo esc_attr( $ibdmar_numero_ep ); ?>" placeholder="<?php esc_attr_e( 'Ex.: 12', 'ibdmar' ); ?>">
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-spotify"><?php esc_html_e( 'Link do Spotify', 'ibdmar' ); ?></label>
						<input type="url" id="ibdmar-spotify" name="link_spotify" value="<?php echo esc_attr( $ibdmar_link_spotify ); ?>" placeholder="https://open.spotify.com/episode/...">
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Opcional. Se vazio, o botão Spotify usa o link fixo do programa (todos os episódios juntos).', 'ibdmar' ); ?></p>
					</div>

					<div class="ibdmar-admin__field">
						<label for="ibdmar-youtube"><?php esc_html_e( 'Link do YouTube', 'ibdmar' ); ?></label>
						<input type="url" id="ibdmar-youtube" name="link_youtube" value="<?php echo esc_attr( $ibdmar_link_youtube ); ?>" placeholder="https://">
						<p class="ibdmar-admin__field-hint"><?php esc_html_e( 'Opcional. O botão YouTube só aparece se este campo estiver preenchido.', 'ibdmar' ); ?></p>
					</div>
				</div>

				<div class="ibdmar-admin__form-col-meta">
					<?php
					// Miniatura do episódio: quadrado de 150px (.ibdmar-episode-row__thumb,
					// assets/css/publicacoes.css) — 300px de origem para telas retina.
					get_template_part(
						'template-parts/admin/campo-midia',
						null,
						array(
							'name'          => 'capa',
							'label'         => __( 'Capa', 'ibdmar' ),
							'attachment_id' => $ibdmar_capa_id,
							'ratio'         => '1/1',
							'largura'       => 336,
							'min_w'         => 640,
							'min_h'         => 640,
							'destino'       => __( 'Card do episódio na Home e em /podcast/ — padrão quadrado 1:1, ideal 1000 × 1000 px (a capa do Spotify, 640 × 640, também serve)', 'ibdmar' ),
							'frame_max'     => '168px',
						)
					);
					?>

					<?php
					// (2026-11-02) Qual versão está aberta aqui. Virou
					// necessário quando a lista passou a abrir as traduções
					// direto pelos selos da coluna "Traduções" — ver
					// ibdmar_admin_campo_idioma_do_post() em
					// inc/admin-traducoes.php.
					ibdmar_admin_campo_idioma_do_post( $ibdmar_post_id, home_url( '/administrativo/podcast/formulario/' ) );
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
	</main>
</div>
<?php
get_footer( 'blank' );
