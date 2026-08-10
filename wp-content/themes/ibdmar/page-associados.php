<?php
/**
 * Template Name: Associados
 *
 * Página "Associados" — Figma node 147:3 "[IDM-43] Benefícios e
 * Associação" (única tela desta seção dentro do escopo atual). "Minha
 * Área" (148:2), "CTA fixo Associe-se" (151:2), "Login" (460:305) e
 * "Cadastro" (461:420) ficam fora de escopo — área logada de associado
 * e pagamento de anuidade foram adiados para fase futura (decisão
 * 2026-08-08, ver ibdmar-project memory). O botão "Associe-se agora"
 * aponta para "#" até essa fase existir — não inventar destino.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ibdmar_beneficios = function_exists( 'get_field' ) ? get_field( 'beneficios' ) : array();
$ibdmar_passos     = function_exists( 'get_field' ) ? get_field( 'passos' ) : array();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Associe-se ao IBDMar', 'ibdmar' ) )
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Benefícios de ser associado', 'ibdmar' ); ?></h2>

		<?php if ( $ibdmar_beneficios ) : ?>
			<div class="ibdmar-benefit-grid">
				<?php foreach ( $ibdmar_beneficios as $ibdmar_beneficio ) : ?>
					<div class="ibdmar-benefit-card">
						<?php echo ibdmar_icon( $ibdmar_beneficio['icone'] ? $ibdmar_beneficio['icone'] : 'badge', array( 'size' => 26 ) ); ?>
						<p class="ibdmar-benefit-card__title"><?php echo esc_html( $ibdmar_beneficio['titulo'] ); ?></p>
						<p class="ibdmar-benefit-card__desc"><?php echo esc_html( $ibdmar_beneficio['descricao'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<section class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Como se associar', 'ibdmar' ); ?></h2>

		<?php if ( $ibdmar_passos ) : ?>
			<div class="ibdmar-steps-grid">
				<?php foreach ( $ibdmar_passos as $ibdmar_i => $ibdmar_passo ) : ?>
					<div class="ibdmar-step-card">
						<span class="ibdmar-step-card__number"><?php echo (int) ( $ibdmar_i + 1 ); ?></span>
						<p class="ibdmar-step-card__title"><?php echo esc_html( $ibdmar_passo['titulo'] ); ?></p>
						<p class="ibdmar-step-card__desc"><?php echo esc_html( $ibdmar_passo['descricao'] ); ?></p>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-cta-bar">
			<div class="ibdmar-cta-bar__text">
				<p class="ibdmar-cta-bar__title"><?php esc_html_e( 'Pronto para fazer parte?', 'ibdmar' ); ?></p>
				<p class="ibdmar-cta-bar__desc"><?php esc_html_e( 'Junte-se à maior rede de Direito do Mar do Brasil.', 'ibdmar' ); ?></p>
			</div>
			<a href="#" class="ibdmar-btn">
				<?php esc_html_e( 'Associe-se agora', 'ibdmar' ); ?>
			</a>
		</div>
	</div>
</section>

<?php
get_footer();
