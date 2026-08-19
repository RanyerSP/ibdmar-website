<?php
/**
 * Template Name: Publicações — Podcast
 *
 * Podcast Ao Mar! — Figma node 117:2 "[IDM-38] Podcast Ao Mar". Substitui o
 * antigo CPT dedicado 'episodio' (archive-episodio.php) — os episódios agora
 * são posts do CPT real 'publicacao' do backend do Marcelo, filtrados pela
 * taxonomia 'tipo_publicacao' (termo "Podcast"). O schema real é mais
 * simples que o antigo campo-a-campo do tema (sem número do episódio,
 * descrição do convidado ou links separados de Spotify/YouTube) — usa
 * 'duracao' (texto) + 'link_externo' (um único link genérico, qualquer
 * plataforma) em vez disso. Ver ibdmar-project memory (2026-08-15).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$ibdmar_episodios = new WP_Query(
	array(
		'post_type'      => 'publicacao',
		'posts_per_page' => -1,
		'tax_query'      => array(
			array(
				'taxonomy' => 'tipo_publicacao',
				'field'    => 'slug',
				'terms'    => 'podcast',
			),
		),
	)
);

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Podcast Ao Mar!', 'ibdmar' ),
		'parent' => array( 'label' => __( 'Publicações', 'ibdmar' ) ),
	)
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead">
			<?php esc_html_e( 'Conversas sobre o Direito do Mar, os oceanos e a Amazônia Azul com pesquisadores e convidados especiais.', 'ibdmar' ); ?>
		</p>

		<?php if ( $ibdmar_episodios->have_posts() ) : ?>
			<div class="ibdmar-episodes-list">
				<?php
				while ( $ibdmar_episodios->have_posts() ) :
					$ibdmar_episodios->the_post();
					$ibdmar_duracao = function_exists( 'get_field' ) ? get_field( 'duracao' ) : '';
					$ibdmar_link    = function_exists( 'get_field' ) ? get_field( 'link_externo' ) : '';
					?>
					<article class="ibdmar-episode-row">
						<a href="<?php the_permalink(); ?>" class="ibdmar-episode-row__thumb">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'thumbnail' ); ?>
							<?php endif; ?>
							<span class="ibdmar-episode-row__play"><?php echo ibdmar_icon( 'play', array( 'size' => 20 ) ); ?></span>
						</a>
						<div class="ibdmar-episode-row__body">
							<?php if ( $ibdmar_duracao ) : ?>
								<p class="ibdmar-episode-row__ep"><?php echo esc_html( $ibdmar_duracao ); ?></p>
							<?php endif; ?>
							<h3 class="ibdmar-episode-row__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<?php if ( get_the_excerpt() ) : ?>
								<p class="ibdmar-episode-row__convidado"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
							<?php endif; ?>
							<?php if ( $ibdmar_link ) : ?>
								<div class="ibdmar-episode-row__links">
									<a href="<?php echo esc_url( $ibdmar_link ); ?>" class="ibdmar-chip" target="_blank" rel="noopener">▶ <?php esc_html_e( 'Ouvir', 'ibdmar' ); ?></a>
								</div>
							<?php endif; ?>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhum episódio publicado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
