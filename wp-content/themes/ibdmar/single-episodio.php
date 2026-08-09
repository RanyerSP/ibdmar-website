<?php
/**
 * Página individual de Episódio — mesmo caso do single-livro.php: o Figma só
 * desenhou a lista (117:2), sem tela de detalhe própria.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();
	$ibdmar_numero    = function_exists( 'get_field' ) ? get_field( 'numero_episodio' ) : '';
	$ibdmar_convidado = function_exists( 'get_field' ) ? get_field( 'convidado_descricao' ) : '';
	$ibdmar_spotify   = function_exists( 'get_field' ) ? get_field( 'link_spotify' ) : '';
	$ibdmar_youtube   = function_exists( 'get_field' ) ? get_field( 'link_youtube' ) : '';
	?>
	<article class="ibdmar-article">
		<div class="ibdmar-container ibdmar-article__inner">
			<nav class="ibdmar-article__breadcrumb">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'ibdmar' ); ?></a>
				<span aria-hidden="true">›</span>
				<a href="<?php echo esc_url( get_post_type_archive_link( 'episodio' ) ); ?>"><?php esc_html_e( 'Podcast Ao Mar!', 'ibdmar' ); ?></a>
			</nav>

			<?php if ( $ibdmar_numero ) : ?>
				<span class="ibdmar-article__tag"><?php echo esc_html( $ibdmar_numero ); ?></span>
			<?php endif; ?>

			<h1 class="ibdmar-article__title"><?php the_title(); ?></h1>
			<?php if ( $ibdmar_convidado ) : ?>
				<p class="ibdmar-article__subtitle"><?php echo esc_html( $ibdmar_convidado ); ?></p>
			<?php endif; ?>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ibdmar-article__media"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>

			<div class="ibdmar-article__content entry-content"><?php the_content(); ?></div>

			<div class="ibdmar-episode-row__links">
				<?php if ( $ibdmar_spotify ) : ?>
					<a href="<?php echo esc_url( $ibdmar_spotify ); ?>" class="ibdmar-chip" target="_blank" rel="noopener">▶ Spotify</a>
				<?php endif; ?>
				<?php if ( $ibdmar_youtube ) : ?>
					<a href="<?php echo esc_url( $ibdmar_youtube ); ?>" class="ibdmar-chip" target="_blank" rel="noopener">▶ YouTube</a>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
endwhile;

get_footer();
