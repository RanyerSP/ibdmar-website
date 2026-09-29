<?php
/**
 * "Últimas Notícias" — Figma node 78:2. Consulta os 3 posts mais recentes.
 *
 * post_type 'noticia' é o CPT real do backend (mu-plugin do Marcelo,
 * ibdmar-cpts.php) — trocado de 'post' nativo em 2026-08-12 pra resolver a
 * colisão de categoria_noticia entre tema e backend (ver ibdmar-project
 * memory). WP_Query + card-noticia.php já eram genéricos, não precisou mudar.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_noticias_query = new WP_Query(
	array(
		'post_type'      => 'noticia',
		'posts_per_page' => 3,
		'post_status'    => 'publish',
		'ignore_sticky_posts' => true,
	)
);
?>
<section class="ibdmar-section-noticias" aria-labelledby="ibdmar-home-noticias">
	<div class="ibdmar-container">
		<p class="ibdmar-section-eyebrow"><?php esc_html_e( 'Atualidades', 'ibdmar' ); ?></p>
		<h2 class="ibdmar-section-title" id="ibdmar-home-noticias"><?php esc_html_e( 'Últimas Notícias', 'ibdmar' ); ?></h2>
		<span class="ibdmar-section-rule" aria-hidden="true"></span>

		<?php if ( $ibdmar_noticias_query->have_posts() ) : ?>
			<div class="ibdmar-cards-noticias">
				<?php
				while ( $ibdmar_noticias_query->have_posts() ) :
					$ibdmar_noticias_query->the_post();
					get_template_part( 'template-parts/components/card-noticia', null, array( 'post' => get_post() ) );
				endwhile;
				wp_reset_postdata();
				?>
			</div>

			<div class="ibdmar-section-noticias__cta">
				<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'noticias', '/noticias/' ) ); ?>" class="ibdmar-btn ibdmar-btn--primary">
					<?php esc_html_e( 'Ver todas as notícias', 'ibdmar' ); ?>
					<?php echo ibdmar_icon( 'arrow-right', array( 'size' => 16 ) ); ?>
				</a>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhuma notícia publicada ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>
