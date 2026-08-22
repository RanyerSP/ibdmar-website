<?php
/**
 * Template Name: Publicações — Livros
 *
 * Catálogo de Livros — Figma node 116:3 "[IDM-37] Catálogo de Livros".
 * Substitui o antigo CPT dedicado 'livro' (archive-livro.php) — os livros
 * agora são posts do CPT real 'publicacao' do backend do Marcelo
 * (wp-content/mu-plugins/ibdmar-cpts.php), filtrados pela taxonomia
 * 'tipo_publicacao' (termo "Livro"). Ver ibdmar-project memory (unificação
 * de Publicações, 2026-08-15).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ibdmar_livros = new WP_Query(
	array(
		'post_type'      => 'publicacao',
		'posts_per_page' => -1,
		'tax_query'      => array(
			array(
				'taxonomy' => 'tipo_publicacao',
				'field'    => 'slug',
				'terms'    => 'livro',
			),
		),
	)
);

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Livros', 'ibdmar' ),
		'parent' => array( 'label' => __( 'Publicações', 'ibdmar' ) ),
		'image'  => 'subpage-hero-publicacoes.jpg',
	)
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead">
			<?php esc_html_e( 'Obras publicadas e apoiadas pelo IBDMar sobre o Direito do Mar e temas correlatos.', 'ibdmar' ); ?>
		</p>

		<?php if ( $ibdmar_livros->have_posts() ) : ?>
			<div class="ibdmar-books-grid">
				<?php
				while ( $ibdmar_livros->have_posts() ) :
					$ibdmar_livros->the_post();
					$ibdmar_autor = function_exists( 'get_field' ) ? get_field( 'autor' ) : '';
					$ibdmar_link  = function_exists( 'get_field' ) ? get_field( 'link_externo' ) : '';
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
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhum livro cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
