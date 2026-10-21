<?php
/**
 * Template Name: Parceiros
 *
 * Página "Parceiros" — pedido da Letícia (Instituto), 2026-09-05. Sem node
 * Figma próprio (não existe design desta página); layout/campos seguem o
 * molde já usado na Rede Internacional (node 459:3521 "Seção · Membros da
 * Rede") — mesmo card (avatar circular + nome + descrição + link "Visitar
 * site ↗"), só sem o campo país. Ajustado 2026-09-05 depois do Ranyer
 * comparar o resultado com a página da Rede — a 1ª versão usava um card com
 * logo grande quadrada + botão, sem nenhuma fonte real (Figma não tem essa
 * página), então virou "parecido" em vez de igual ao padrão já validado do
 * site pra esse mesmo tipo de conteúdo (diretório de instituições externas).
 * Gerenciável via CPT 'parceiro' + tela
 * /administrativo/institucional/?tipo=parceiro (inc/admin-institucional.php).
 * Breadcrumb de 2 níveis ("Início › Parceiros"), mesmo padrão de Estatuto e
 * Memoriais — outras subpáginas do dropdown Instituto que também não
 * aninham "Instituto" no breadcrumb.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ibdmar_parceiros = get_posts(
	array(
		'post_type'      => 'parceiro',
		'posts_per_page' => -1,
		'orderby'        => 'meta_value_num',
		'meta_key'       => 'ordem',
		'order'          => 'ASC',
	)
);

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Parceiros', 'ibdmar' ) )
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Instituições, empresas e organizações que colaboram com o IBDMAR na produção e difusão do Direito do Mar.', 'ibdmar' ); ?></p>

		<?php if ( ! empty( $ibdmar_parceiros ) ) : ?>
			<div class="ibdmar-partner-grid">
				<?php foreach ( $ibdmar_parceiros as $ibdmar_parceiro ) : ?>
					<?php
					$ibdmar_link      = function_exists( 'get_field' ) ? get_field( 'link_site', $ibdmar_parceiro->ID ) : '';
					$ibdmar_descricao = function_exists( 'get_field' ) ? get_field( 'descricao', $ibdmar_parceiro->ID ) : '';
					?>
					<div class="ibdmar-partner-card">
						<div class="ibdmar-partner-card__top">
							<?php if ( has_post_thumbnail( $ibdmar_parceiro->ID ) ) : ?>
								<?php echo get_the_post_thumbnail( $ibdmar_parceiro->ID, 'thumbnail', array( 'class' => 'ibdmar-partner-card__avatar' ) ); ?>
							<?php else : ?>
								<span class="ibdmar-partner-card__avatar" aria-hidden="true"></span>
							<?php endif; ?>
							<p class="ibdmar-partner-card__name"><?php echo esc_html( get_the_title( $ibdmar_parceiro ) ); ?></p>
						</div>
						<?php if ( $ibdmar_descricao ) : ?>
							<p class="ibdmar-partner-card__desc"><?php echo esc_html( $ibdmar_descricao ); ?></p>
						<?php endif; ?>
						<?php if ( $ibdmar_link ) : ?>
							<a href="<?php echo esc_url( $ibdmar_link ); ?>" class="ibdmar-partner-card__link" target="_blank" rel="noopener">
								<?php esc_html_e( 'Visitar site ↗', 'ibdmar' ); ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Nenhum parceiro cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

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
get_footer();
