<?php
/**
 * Página não encontrada (404) — criada 2026-10-21. Até aqui o WP caía no
 * index.php genérico: só "Nenhum conteúdo encontrado." solto no meio da
 * página, sem título e sem caminho de volta. O Figma não desenhou esta tela;
 * segue o mesmo padrão visual das subpáginas (hero com breadcrumb + seção de
 * texto, como page-legal.php) e reaproveita o bloco de CTA (.ibdmar-page-cta)
 * pra levar o visitante de volta ao Início ou às Notícias.
 * subpage.css é carregado no 404 por inc/enqueue.php (is_404()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Página não encontrada', 'ibdmar' ) )
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<div class="ibdmar-page-section__lead">
			<p><?php esc_html_e( 'O endereço que você acessou não existe ou foi alterado. Confira se ele foi digitado corretamente ou use os links abaixo para continuar navegando.', 'ibdmar' ); ?></p>
		</div>
	</div>
</section>

<section class="ibdmar-page-cta">
	<div class="ibdmar-container">
		<p class="ibdmar-page-cta__eyebrow"><?php esc_html_e( 'Erro 404', 'ibdmar' ); ?></p>
		<h2 class="ibdmar-page-cta__title"><?php esc_html_e( 'Volte ao início', 'ibdmar' ); ?></h2>
		<p class="ibdmar-page-cta__desc"><?php esc_html_e( 'Na página inicial você encontra as últimas notícias, o podcast e os vídeos do IBDMAR.', 'ibdmar' ); ?></p>
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="ibdmar-btn">
			<?php esc_html_e( '← Ir para o Início', 'ibdmar' ); ?>
		</a>
	</div>
</section>

<?php
get_footer();
