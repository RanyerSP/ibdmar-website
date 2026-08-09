<?php
/**
 * Página individual de Livro — o Figma só desenhou o catálogo (116:3), sem
 * uma tela de detalhe própria; esta view mínima existe só porque o WP
 * precisa de algum template para a permalink de cada post, evitando cair no
 * single.php (feito especificamente para Notícias).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$ibdmar_autor = function_exists( 'get_field' ) ? get_field( 'autor' ) : '';
	$ibdmar_link  = function_exists( 'get_field' ) ? get_field( 'link_comprar' ) : '';
	?>
	<article class="ibdmar-article">
		<div class="ibdmar-container ibdmar-article__inner">
			<nav class="ibdmar-article__breadcrumb">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'ibdmar' ); ?></a>
				<span aria-hidden="true">›</span>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'livro' ) ); ?>"><?php esc_html_e( 'Livros', 'ibdmar' ); ?></a>
			</nav>

			<h1 class="ibdmar-article__title"><?php the_title(); ?></h1>
			<?php if ( $ibdmar_autor ) : ?>
				<p class="ibdmar-article__subtitle"><?php echo esc_html( $ibdmar_autor ); ?></p>
			<?php endif; ?>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ibdmar-article__media"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>

			<div class="ibdmar-article__content entry-content"><?php the_content(); ?></div>

			<?php if ( $ibdmar_link ) : ?>
				<a href="<?php echo esc_url( $ibdmar_link ); ?>" class="ibdmar-btn ibdmar-btn--secondary" target="_blank" rel="noopener">
					<?php esc_html_e( 'Comprar', 'ibdmar' ); ?>
				</a>
			<?php endif; ?>
		</div>
	</article>
	<?php
endwhile;

get_footer();
