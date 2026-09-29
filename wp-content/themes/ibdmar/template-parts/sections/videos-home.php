<?php
/**
 * "Vídeos" — Figma node 78:39. Consome o CPT real 'video' do backend do
 * Marcelo (title/thumbnail, ACF url_youtube oembed, duracao; taxonomia
 * tipo_video) — mesmo padrão "consumir, não possuir" já usado pra
 * Notícias/Eventos/Publicações. Canal real confirmado por Ranyer
 * 2026-08-22: youtube.com/channel/UCT1TBBxmddOdKN0WpikGuWA (@ibdmar_bilos).
 *
 * Restaurada 2026-09-02 — tinha sido trocada pela seção "Podcast Ao Mar!"
 * (Spotify) em 2026-08-28 (ver podcast-home.php), mas o Ranyer pediu de
 * volta as duas juntas na Home: Notícias → Podcast → Vídeos (ver
 * front-page.php — Galerias foi removida da Home no mesmo pedido).
 * Diferenças reais em relação à versão original:
 * - Texto do cabeçalho tinha um número de inscritos digitado à mão ("799
 *   inscritos") — tirado aqui porque não há como confirmar o valor atual
 *   sem inventar (não existe integração com a API do YouTube neste tema);
 *   o número de vídeos agora é real, calculado via found_posts (mesmo
 *   padrão já usado pela contagem de episódios em podcast-home.php).
 * - Duração do vídeo (campo 'duracao') não aparece mais no card — pedido
 *   do Ranyer 2026-09-02. O campo ACF continua existindo no CPT 'video'
 *   (não removido do schema), só não é mais lido/exibido nesta seção.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_videos_query = new WP_Query(
	array(
		'post_type'      => 'video',
		'posts_per_page' => 4,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);
?>
<section class="ibdmar-section-videos" aria-labelledby="ibdmar-home-videos">
	<div class="ibdmar-container">
		<div class="ibdmar-section-videos__channel">
			<div class="ibdmar-section-videos__channel-info">
				<img
					src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-chip.png' ); ?>"
					alt="" width="48" height="48" loading="lazy" decoding="async"
				>
				<div>
										<?php
					/**
					 * 2026-09-29 (acessibilidade): era um <p>, então esta
					 * <section> não tinha título nenhum — na lista de títulos
					 * de um leitor de tela a Home saltava de "Últimas Notícias"
					 * direto para o rodapé, e estas duas seções inteiras
					 * ficavam invisíveis nessa navegação. Virou <h2> com a
					 * MESMA classe (o CSS não muda: classe vence seletor de
					 * elemento), e o id liga a <section> ao título via
					 * aria-labelledby, o que dá nome à região.
					 */
					?>
					<h2 class="ibdmar-section-videos__channel-name" id="ibdmar-home-videos">IBDMAR BILOS</h2>
					<p class="ibdmar-section-videos__channel-meta">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %d: número real de vídeos publicados */
								1 === $ibdmar_videos_query->found_posts
									? __( '@ibdmar_bilos · %d vídeo · Canal oficial do IBDMAR', 'ibdmar' )
									: __( '@ibdmar_bilos · %d vídeos · Canal oficial do IBDMAR', 'ibdmar' ),
								$ibdmar_videos_query->found_posts
							)
						);
						?>
					</p>
				</div>
			</div>
			<a href="<?php echo esc_url( IBDMAR_YOUTUBE_CHANNEL_URL ); ?>" target="_blank" rel="noopener" class="ibdmar-btn ibdmar-btn--primary"><?php esc_html_e( 'Inscreva-se', 'ibdmar' ); ?></a>
		</div>

		<?php if ( $ibdmar_videos_query->have_posts() ) : ?>
			<div class="ibdmar-section-videos__carousel">
				<?php while ( $ibdmar_videos_query->have_posts() ) : $ibdmar_videos_query->the_post(); ?>
					<?php
					// format_value=false: o campo é do tipo 'oembed' do ACF, que por padrão
					// devolve o HTML do embed já renderizado (iframe) — aqui precisamos da
					// URL crua pra montar o link "abrir no YouTube", não o embed.
					$ibdmar_video_url = get_field( 'url_youtube', get_the_ID(), false );
					if ( ! $ibdmar_video_url ) {
						continue;
					}
					?>
					<a href="<?php echo esc_url( $ibdmar_video_url ); ?>" target="_blank" rel="noopener" class="ibdmar-video-card">
						<span class="ibdmar-video-card__thumb">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php echo ibdmar_moldura( get_post_thumbnail_id(), array( 'class' => 'ibdmar-video-card__thumb-img', 'sizes' => '(min-width: 1280px) 336px, 270px', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php else : ?>
								<?php $ibdmar_yt_thumb = ibdmar_youtube_thumbnail_url( $ibdmar_video_url ); ?>
								<?php if ( $ibdmar_yt_thumb ) : ?>
									<img src="<?php echo esc_url( $ibdmar_yt_thumb ); ?>" alt="" class="ibdmar-video-card__thumb-img" loading="lazy">
								<?php endif; ?>
							<?php endif; ?>
							<span class="ibdmar-video-card__play"><?php echo ibdmar_icon( 'play', array( 'size' => 20 ) ); ?></span>
						</span>
						<span class="ibdmar-video-card__title"><?php the_title(); ?></span>
					</a>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-videos__empty"><?php esc_html_e( 'Nenhum vídeo cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>
