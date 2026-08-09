<?php
/**
 * Podcast Ao Mar! — Figma node 117:2 "[IDM-38] Podcast Ao Mar".
 * Arquivo nativo do CPT 'episodio' (has_archive: true, slug "podcast").
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Podcast Ao Mar!', 'ibdmar' ) )
);
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead">
			<?php esc_html_e( 'Conversas sobre o Direito do Mar, os oceanos e a Amazônia Azul com pesquisadores e convidados especiais.', 'ibdmar' ); ?>
		</p>

		<?php if ( have_posts() ) : ?>
			<div class="ibdmar-episodes-list">
				<?php
				while ( have_posts() ) :
					the_post();
					$ibdmar_numero    = function_exists( 'get_field' ) ? get_field( 'numero_episodio' ) : '';
					$ibdmar_convidado = function_exists( 'get_field' ) ? get_field( 'convidado_descricao' ) : '';
					$ibdmar_spotify   = function_exists( 'get_field' ) ? get_field( 'link_spotify' ) : '';
					$ibdmar_youtube   = function_exists( 'get_field' ) ? get_field( 'link_youtube' ) : '';
					?>
					<article class="ibdmar-episode-row">
						<a href="<?php the_permalink(); ?>" class="ibdmar-episode-row__thumb">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'thumbnail' ); ?>
							<?php endif; ?>
							<span class="ibdmar-episode-row__play"><?php echo ibdmar_icon( 'play', array( 'size' => 20 ) ); ?></span>
						</a>
						<div class="ibdmar-episode-row__body">
							<?php if ( $ibdmar_numero ) : ?>
								<p class="ibdmar-episode-row__ep"><?php echo esc_html( $ibdmar_numero ); ?></p>
							<?php endif; ?>
							<h3 class="ibdmar-episode-row__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<?php if ( $ibdmar_convidado ) : ?>
								<p class="ibdmar-episode-row__convidado"><?php echo esc_html( $ibdmar_convidado ); ?></p>
							<?php endif; ?>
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
				?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhum episódio publicado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
