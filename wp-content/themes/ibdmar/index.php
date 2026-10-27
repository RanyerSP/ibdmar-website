<?php
/**
 * Template padrão (fallback). front-page.php cobre a Home a partir do Sprint 4.
 *
 * (2026-10-21) Em listagens (busca, arquivo de categoria/tag/data do post
 * nativo — o que não tem template próprio nem é redirecionado por
 * ibdmar_redirecionar_cpts_sem_pagina(), em inc/post-types.php) este
 * template imprimia o texto INTEIRO de cada post, um atrás do outro, com um
 * <h1> por post. Agora lista título (com link) e resumo, com um <h1> só e
 * paginação. Página/post único continua como era.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<?php if ( is_singular() ) : ?>
<div class="ibdmar-container">
	<?php if ( have_posts() ) : ?>
		<?php while ( have_posts() ) : the_post(); ?>
			<article <?php post_class(); ?> id="post-<?php the_ID(); ?>">
				<h1><?php the_title(); ?></h1>
				<div class="entry-content">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<p><?php esc_html_e( 'Nenhum conteúdo encontrado.', 'ibdmar' ); ?></p>
	<?php endif; ?>
</div>
<?php else : ?>
<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<h1 class="ibdmar-page-section__title">
			<?php
			if ( is_search() ) {
				/* translators: %s: termo buscado */
				echo esc_html( sprintf( __( 'Resultados da busca por “%s”', 'ibdmar' ), get_search_query( false ) ) );
			} else {
				echo esc_html( wp_strip_all_tags( get_the_archive_title() ) );
			}
			?>
		</h1>

		<?php if ( have_posts() ) : ?>
			<?php while ( have_posts() ) : the_post(); ?>
				<article <?php post_class(); ?> id="post-<?php the_ID(); ?>">
					<h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php $ibdmar_resumo = wp_trim_words( get_the_excerpt(), 40 ); ?>
					<?php if ( $ibdmar_resumo ) : ?>
						<p><?php echo esc_html( $ibdmar_resumo ); ?></p>
					<?php endif; ?>
				</article>
			<?php endwhile; ?>

			<?php
			// Mesmas classes/estilo da paginação de Notícias (noticias.css).
			the_posts_pagination(
				array(
					'class'              => 'ibdmar-pagination',
					'type'               => 'list',
					'prev_text'          => esc_html__( 'Página anterior', 'ibdmar' ),
					'next_text'          => esc_html__( 'Próxima página', 'ibdmar' ),
				)
			);
			?>
		<?php else : ?>
			<p><?php esc_html_e( 'Nenhum conteúdo encontrado.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>
<?php endif; ?>

<?php
get_footer();
