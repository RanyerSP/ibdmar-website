<?php
/**
 * Template Name: Estatuto e Portarias
 *
 * Página "Estatuto e Portarias" — Figma node 271:2 "Estatuto e Portarias ·
 * Unificada" (Seção Estatuto com download + visualizador embutido, Seção
 * Portarias e Comunicados, CTA de volta ao Instituto). Conteúdo editável via
 * ACF (inc/acf-fields.php, grupo preso a este template).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ibdmar_intro     = function_exists( 'get_field' ) ? get_field( 'estatuto_intro_texto' ) : '';
$ibdmar_arquivo   = function_exists( 'get_field' ) ? get_field( 'estatuto_arquivo' ) : null;
$ibdmar_portarias = function_exists( 'get_field' ) ? get_field( 'portarias' ) : array();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Estatuto, Portarias e Comunicados', 'ibdmar' ) )
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-page-section__lead">
			<?php echo $ibdmar_intro ? wp_kses_post( $ibdmar_intro ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>

		<?php if ( ! empty( $ibdmar_arquivo['url'] ) ) : ?>
			<div class="ibdmar-doc-download">
				<?php echo ibdmar_icon( 'file', array( 'size' => 28 ) ); ?>
				<div class="ibdmar-doc-download__meta">
					<p class="ibdmar-doc-download__title"><?php esc_html_e( 'Estatuto Social do IBDMar — 2024', 'ibdmar' ); ?></p>
					<p class="ibdmar-doc-download__size">PDF · <?php echo esc_html( size_format( filesize( get_attached_file( $ibdmar_arquivo['id'] ) ) ) ); ?></p>
				</div>
				<a href="<?php echo esc_url( $ibdmar_arquivo['url'] ); ?>" class="ibdmar-btn ibdmar-btn--secondary" download>
					<?php esc_html_e( 'Baixar PDF', 'ibdmar' ); ?>
				</a>
			</div>

			<div class="ibdmar-doc-viewer">
				<iframe src="<?php echo esc_url( $ibdmar_arquivo['url'] ); ?>" title="<?php esc_attr_e( 'Visualizador do Estatuto Social', 'ibdmar' ); ?>"></iframe>
			</div>
		<?php else : ?>
			<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Arquivo do Estatuto ainda não enviado.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php if ( ! empty( $ibdmar_portarias ) ) : ?>
<section class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Banco de documentos oficiais do IBDMar. Clique para visualizar ou baixar.', 'ibdmar' ); ?></p>
		<div class="ibdmar-doc-list">
			<?php foreach ( $ibdmar_portarias as $ibdmar_portaria ) : ?>
				<div class="ibdmar-doc-row">
					<?php echo ibdmar_icon( 'file', array( 'size' => 22 ) ); ?>
					<div class="ibdmar-doc-row__meta">
						<p class="ibdmar-doc-row__title"><?php echo esc_html( $ibdmar_portaria['titulo'] ); ?></p>
						<p class="ibdmar-doc-row__date"><?php echo esc_html( $ibdmar_portaria['data'] ); ?></p>
					</div>
					<?php if ( ! empty( $ibdmar_portaria['arquivo']['url'] ) ) : ?>
						<a href="<?php echo esc_url( $ibdmar_portaria['arquivo']['url'] ); ?>" class="ibdmar-doc-row__download" download aria-label="<?php esc_attr_e( 'Baixar arquivo', 'ibdmar' ); ?>">
							<?php echo ibdmar_icon( 'download', array( 'size' => 18 ) ); ?>
						</a>
					<?php else : ?>
						<span class="ibdmar-doc-row__download ibdmar-doc-row__download--disabled" aria-hidden="true">
							<?php echo ibdmar_icon( 'download', array( 'size' => 18 ) ); ?>
						</span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="ibdmar-page-cta">
	<div class="ibdmar-container">
		<p class="ibdmar-page-cta__eyebrow"><?php esc_html_e( 'Sobre o IBDMar', 'ibdmar' ); ?></p>
		<h2 class="ibdmar-page-cta__title"><?php esc_html_e( 'Conheça o Instituto', 'ibdmar' ); ?></h2>
		<p class="ibdmar-page-cta__desc"><?php esc_html_e( 'Volte para a página do Instituto: quem somos, história, missão, diretoria e membros.', 'ibdmar' ); ?></p>
		<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'instituto', '/instituto/' ) ); ?>" class="ibdmar-btn">
			<?php esc_html_e( '← Ir para o Instituto', 'ibdmar' ); ?>
		</a>
	</div>
</section>

<?php
get_footer();
