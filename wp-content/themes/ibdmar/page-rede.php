<?php
/**
 * Template Name: Rede
 *
 * Página "Rede" — Figma node 459:68/459:69 "Rede · Unificada" (seções
 * Sobre a Rede + Instituições da Rede). "Rede" não tem dropdown no menu
 * (confirmado no node 284:3, único item de topo sem chevron).
 *
 * Instituições da Rede vêm do CPT 'membro_rede', não de um repeater ACF —
 * os 6 exemplos do Figma (node 459:3521) são nomes genéricos de template
 * ("Institute of Law of the Sea", "Law of the Sea Institute" etc., cada
 * um só a mesma ideia traduzida/reformulada por país), não parceiros reais
 * nomeados — mesmo padrão do catálogo de Livros e dos Apoios Permanentes:
 * estrutura pronta, sem dado fake semeado.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ibdmar_sobre_rede = function_exists( 'get_field' ) ? get_field( 'sobre_rede_texto' ) : '';

$ibdmar_membros_rede = get_posts(
	array(
		'post_type'      => 'membro_rede',
		'posts_per_page' => -1,
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
	)
);

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title' => __( 'Rede', 'ibdmar' ),
		'image' => 'subpage-hero-rede.jpg',
	)
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__eyebrow"><?php esc_html_e( 'Sobre a Rede', 'ibdmar' ); ?></p>
		<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'O que é a Rede IBDMAR', 'ibdmar' ); ?></h2>
		<div class="ibdmar-page-section__lead">
			<?php echo $ibdmar_sobre_rede ? wp_kses_post( $ibdmar_sobre_rede ) : '<p>' . esc_html__( 'Conteúdo em edição.', 'ibdmar' ) . '</p>'; ?>
		</div>
	</div>
</section>

<section class="ibdmar-page-section ibdmar-page-section--subtle">
	<div class="ibdmar-container">
		<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Instituições da Rede', 'ibdmar' ); ?></h2>

		<?php if ( $ibdmar_membros_rede ) : ?>
			<div class="ibdmar-rede-grid">
				<?php foreach ( $ibdmar_membros_rede as $ibdmar_membro ) : ?>
					<?php
					$ibdmar_pais      = function_exists( 'get_field' ) ? get_field( 'pais', $ibdmar_membro->ID ) : '';
					$ibdmar_descricao = function_exists( 'get_field' ) ? get_field( 'descricao', $ibdmar_membro->ID ) : '';
					$ibdmar_link      = function_exists( 'get_field' ) ? get_field( 'link_site', $ibdmar_membro->ID ) : '';
					?>
					<div class="ibdmar-rede-card">
						<div class="ibdmar-rede-card__top">
							<?php if ( has_post_thumbnail( $ibdmar_membro->ID ) ) : ?>
								<?php echo get_the_post_thumbnail( $ibdmar_membro->ID, 'thumbnail', array( 'class' => 'ibdmar-rede-card__avatar' ) ); ?>
							<?php else : ?>
								<span class="ibdmar-rede-card__avatar" aria-hidden="true"></span>
							<?php endif; ?>
							<div>
								<p class="ibdmar-rede-card__name"><?php echo esc_html( get_the_title( $ibdmar_membro ) ); ?></p>
								<?php if ( $ibdmar_pais ) : ?>
									<p class="ibdmar-rede-card__country">
										<?php echo ibdmar_icon( 'map-pin', array( 'size' => 14 ) ); ?>
										<?php echo esc_html( $ibdmar_pais ); ?>
									</p>
								<?php endif; ?>
							</div>
						</div>
						<?php if ( $ibdmar_descricao ) : ?>
							<p class="ibdmar-rede-card__desc"><?php echo esc_html( $ibdmar_descricao ); ?></p>
						<?php endif; ?>
						<?php if ( $ibdmar_link ) : ?>
							<a href="<?php echo esc_url( $ibdmar_link ); ?>" class="ibdmar-rede-card__link" target="_blank" rel="noopener">
								<?php esc_html_e( 'Visitar site ↗', 'ibdmar' ); ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhuma instituição parceira cadastrada ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
