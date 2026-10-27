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
	// (2026-10-21) Até esta data o painel gravava o subtítulo em
	// 'subtitulo_memorial' (campo do mu-plugin), que esta página não lia.
	// O painel passou a gravar 'subtitulo'; o antigo fica de reserva para
	// os memoriais salvos antes.
	if ( ! $ibdmar_subtitulo && function_exists( 'get_field' ) ) {
		$ibdmar_subtitulo = get_field( 'subtitulo_memorial' );
	}
	$ibdmar_homenagem   = function_exists( 'get_field' ) ? get_field( 'texto_homenagem' ) : '';
	// "Trajetória" e "Contribuições e Legado" eram repeaters (parágrafo a
	// parágrafo / contribuição a contribuição), mas viraram um campo de
	// texto rico cada — sem ACF PRO em nenhum ambiente, repeater não é
	// editável no wp-admin. Ver ibdmar-project memory, decisão 2026-08-12.
	$ibdmar_trajetoria  = function_exists( 'get_field' ) ? get_field( 'trajetoria_texto' ) : '';
	$ibdmar_legado      = function_exists( 'get_field' ) ? get_field( 'legado_texto' ) : '';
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

			<?php // h2: o título principal (h1) já é o do topo da página (subpage-hero), com o mesmo nome. A classe define a fonte. ?>
			<h2 class="ibdmar-memorial-name"><?php the_title(); ?></h2>

			<?php if ( $ibdmar_subtitulo ) : ?>
				<p class="ibdmar-memorial-subtitle"><?php echo esc_html( $ibdmar_subtitulo ); ?></p>
			<?php endif; ?>

			<span class="ibdmar-memorial-divider" aria-hidden="true"></span>

			<p class="ibdmar-memorial-lead">
				<?php echo $ibdmar_homenagem ? esc_html( $ibdmar_homenagem ) : esc_html__( 'Conteúdo em edição.', 'ibdmar' ); ?>
			</p>
		</div>
	</section>

	<?php if ( $ibdmar_trajetoria ) : ?>
	<section class="ibdmar-page-section ibdmar-page-section--subtle">
		<div class="ibdmar-container">
			<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Trajetória', 'ibdmar' ); ?></h2>
			<div class="ibdmar-page-section__lead">
				<?php echo wp_kses_post( $ibdmar_trajetoria ); ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<?php if ( $ibdmar_legado ) : ?>
	<section class="ibdmar-page-section">
		<div class="ibdmar-container">
			<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Contribuições e Legado', 'ibdmar' ); ?></h2>
			<div class="ibdmar-page-section__lead">
				<?php echo wp_kses_post( $ibdmar_legado ); ?>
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
			<p class="ibdmar-page-cta__eyebrow"><?php esc_html_e( 'Sobre o IBDMAR', 'ibdmar' ); ?></p>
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
