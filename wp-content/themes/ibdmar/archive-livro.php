<?php
/**
 * Catálogo de Livros — Figma node 116:3 "[IDM-37] Catálogo de Livros".
 * Arquivo nativo do CPT 'livro' (has_archive: true, slug "livros").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Livros', 'ibdmar' ) )
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead">
			<?php esc_html_e( 'Obras publicadas e apoiadas pelo IBDMar sobre o Direito do Mar e temas correlatos.', 'ibdmar' ); ?>
		</p>

		<?php if ( have_posts() ) : ?>
			<div class="ibdmar-books-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					$ibdmar_autor   = function_exists( 'get_field' ) ? get_field( 'autor' ) : '';
					$ibdmar_link    = function_exists( 'get_field' ) ? get_field( 'link_comprar' ) : '';
					?>
					<article class="ibdmar-book-card">
						<a href="<?php the_permalink(); ?>" class="ibdmar-book-card__media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'medium' ); ?>
							<?php else : ?>
								<span class="ibdmar-book-card__placeholder" aria-hidden="true"></span>
							<?php endif; ?>
						</a>
						<div class="ibdmar-book-card__body">
							<h3 class="ibdmar-book-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<?php if ( $ibdmar_autor ) : ?>
								<p class="ibdmar-book-card__autor"><?php echo esc_html( $ibdmar_autor ); ?></p>
							<?php endif; ?>
							<p class="ibdmar-book-card__desc"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 16 ) ); ?></p>
							<?php if ( $ibdmar_link ) : ?>
								<a href="<?php echo esc_url( $ibdmar_link ); ?>" class="ibdmar-btn ibdmar-btn--secondary" target="_blank" rel="noopener">
									<?php esc_html_e( 'Comprar', 'ibdmar' ); ?>
								</a>
							<?php endif; ?>
						</div>
					</article>
					<?php
				endwhile;
				?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhum livro cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
