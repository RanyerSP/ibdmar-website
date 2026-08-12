<?php
/**
 * Template nativo para o CPT 'memorial' — Figma nodes 442:280 (Marotta
 * Rangel Memorial) e 444:409 (Fábio Hazin Memorial), que compartilham a
 * mesma estrutura (Homenagem, Trajetória, Legado, Citação, CTA de volta ao
 * Instituto). Todo o conteúdo de homenagem é editável via ACF e fica vazio
 * até a equipe preencher — o Figma só desenha placeholders ("Nome do
 * Homenageado", "[Parágrafo 1 — ... Conteúdo a ser inserido.]", etc.), não
 * texto real (ver decisão registrada em memória de processo).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$ibdmar_subtitulo   = function_exists( 'get_field' ) ? get_field( 'subtitulo' ) : '';
	$ibdmar_homenagem   = function_exists( 'get_field' ) ? get_field( 'texto_homenagem' ) : '';
	$ibdmar_trajetoria  = function_exists( 'get_field' ) ? get_field( 'trajetoria' ) : array();
	$ibdmar_legado      = function_exists( 'get_field' ) ? get_field( 'legado' ) : array();
	$ibdmar_citacao     = function_exists( 'get_field' ) ? get_field( 'citacao_texto' ) : '';
	$ibdmar_citacao_atr = function_exists( 'get_field' ) ? get_field( 'citacao_atribuicao' ) : '';

	get_template_part(
		'template-parts/sections/subpage-hero',
		null,
		array( 'title' => get_the_title() )
	);
	?>

	<section class="ibdmar-page-section">
		<div class="ibdmar-container ibdmar-memorial-homenagem">
			<?php if ( has_post_thumbnail() ) : ?>
				<?php the_post_thumbnail( 'medium', array( 'class' => 'ibdmar-memorial-portrait' ) ); ?>
			<?php else : ?>
				<span class="ibdmar-memorial-portrait" aria-hidden="true"></span>
			<?php endif; ?>

			<h1 class="ibdmar-memorial-name"><?php the_title(); ?></h1>

			<?php if ( $ibdmar_subtitulo ) : ?>
				<p class="ibdmar-memorial-subtitle"><?php echo esc_html( $ibdmar_subtitulo ); ?></p>
			<?php endif; ?>

			<span class="ibdmar-memorial-divider" aria-hidden="true"></span>

			<p class="ibdmar-memorial-lead">
				<?php echo $ibdmar_homenagem ? esc_html( $ibdmar_homenagem ) : esc_html__( 'Conteúdo em edição.', 'ibdmar' ); ?>
			</p>
		</div>
	</section>

	<?php if ( ! empty( $ibdmar_trajetoria ) ) : ?>
	<section class="ibdmar-page-section ibdmar-page-section--subtle">
		<div class="ibdmar-container">
			<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Trajetória', 'ibdmar' ); ?></h2>
			<div class="ibdmar-page-section__lead">
				<?php foreach ( $ibdmar_trajetoria as $ibdmar_paragrafo ) : ?>
					<p><?php echo esc_html( $ibdmar_paragrafo['paragrafo'] ); ?></p>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( ! empty( $ibdmar_legado ) ) : ?>
	<section class="ibdmar-page-section">
		<div class="ibdmar-container">
			<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Contribuições e Legado', 'ibdmar' ); ?></h2>
			<div class="ibdmar-pilares-grid">
				<?php foreach ( $ibdmar_legado as $ibdmar_item ) : ?>
					<div class="ibdmar-pilar-card">
						<h3 class="ibdmar-pilar-card__title"><?php echo esc_html( $ibdmar_item['titulo'] ); ?></h3>
						<p class="ibdmar-pilar-card__desc"><?php echo esc_html( $ibdmar_item['descricao'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $ibdmar_citacao ) : ?>
	<section class="ibdmar-quote-bar">
		<div class="ibdmar-container">
			<span class="ibdmar-quote-bar__mark" aria-hidden="true">&ldquo;</span>
			<p class="ibdmar-quote-bar__text"><?php echo esc_html( $ibdmar_citacao ); ?></p>
			<?php if ( $ibdmar_citacao_atr ) : ?>
				<p class="ibdmar-quote-bar__attr">— <?php echo esc_html( $ibdmar_citacao_atr ); ?></p>
			<?php endif; ?>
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
endwhile;

get_footer();
