<?php
/**
 * "Vídeos" — Figma node 78:39. Consome o CPT real 'video' do backend do
 * Marcelo (title/thumbnail, ACF url_youtube oembed, duracao; taxonomia
 * tipo_video) — mesmo padrão "consumir, não possuir" já usado pra
 * Notícias/Eventos/Publicações. Canal real confirmado por Ranyer
 * 2026-08-22: youtube.com/channel/UCT1TBBxmddOdKN0WpikGuWA (@ibdmar_bilos).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_videos = get_posts(
	array(
		'post_type'      => 'video',
		'posts_per_page' => 4,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);
?>
<section class="ibdmar-section-videos">
	<div class="ibdmar-container">
		<div class="ibdmar-section-videos__channel">
			<div class="ibdmar-section-videos__channel-info">
				<img
					src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-chip.png' ); ?>"
					alt="" width="48" height="48"
				>
				<div>
					<p class="ibdmar-section-videos__channel-name">IBDMAR BILOS</p>
					<p class="ibdmar-section-videos__channel-meta">
						<?php esc_html_e( '@ibdmar_bilos · 799 inscritos · 46 vídeos · Canal oficial do IBDMAR', 'ibdmar' ); ?>
					</p>
				</div>
			</div>
			<a href="<?php echo esc_url( IBDMAR_YOUTUBE_CHANNEL_URL ); ?>" target="_blank" rel="noopener" class="ibdmar-btn ibdmar-btn--primary"><?php esc_html_e( 'Inscreva-se', 'ibdmar' ); ?></a>
		</div>

		<?php if ( ! empty( $ibdmar_videos ) ) : ?>
			<div class="ibdmar-section-videos__carousel">
				<?php foreach ( $ibdmar_videos as $ibdmar_video ) : ?>
					<?php
					// format_value=false: o campo é do tipo 'oembed' do ACF, que por padrão
					// devolve o HTML do embed já renderizado (iframe) — aqui precisamos da
					// URL crua pra montar o link "abrir no YouTube", não o embed.
					$ibdmar_video_url = get_field( 'url_youtube', $ibdmar_video->ID, false );
					$ibdmar_duracao   = get_field( 'duracao', $ibdmar_video->ID );
					if ( ! $ibdmar_video_url ) {
						continue;
					}
					?>
					<a href="<?php echo esc_url( $ibdmar_video_url ); ?>" target="_blank" rel="noopener" class="ibdmar-video-card">
						<span class="ibdmar-video-card__thumb">
							<?php if ( has_post_thumbnail( $ibdmar_video ) ) : ?>
								<?php echo get_the_post_thumbnail( $ibdmar_video, 'medium', array( 'class' => 'ibdmar-video-card__thumb-img' ) ); ?>
							<?php else : ?>
								<?php $ibdmar_yt_thumb = ibdmar_youtube_thumbnail_url( $ibdmar_video_url ); ?>
								<?php if ( $ibdmar_yt_thumb ) : ?>
									<img src="<?php echo esc_url( $ibdmar_yt_thumb ); ?>" alt="" class="ibdmar-video-card__thumb-img" loading="lazy">
								<?php endif; ?>
							<?php endif; ?>
							<span class="ibdmar-video-card__play"><?php echo ibdmar_icon( 'play', array( 'size' => 20 ) ); ?></span>
						</span>
						<span class="ibdmar-video-card__title"><?php echo esc_html( get_the_title( $ibdmar_video ) ); ?></span>
						<?php if ( $ibdmar_duracao ) : ?>
							<span class="ibdmar-video-card__source"><?php echo esc_html( $ibdmar_duracao ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-videos__empty"><?php esc_html_e( 'Nenhum vídeo cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>
