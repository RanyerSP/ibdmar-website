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

/**
 * 2026-10-21: o carrossel pula vídeo sem 'url_youtube' (não há o que abrir),
 * mas a contagem do cabeçalho (found_posts) e o "tem vídeo?" (have_posts())
 * contavam esses também — "4 vídeos" com 3 cards, ou carrossel vazio em vez
 * da mensagem de "nenhum vídeo". Agora a própria consulta só traz vídeo com
 * o meta 'url_youtube' preenchido (o ACF grava ali a URL crua do oembed):
 * found_posts passa a contar só o que vira card, e os 4 da Home são sempre
 * 4 cards de verdade quando houver. O 'continue' do loop fica como guarda.
 */
$ibdmar_videos_query = new WP_Query(
	array(
		'post_type'      => 'video',
		'posts_per_page' => 4,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'meta_query'     => array(
			array(
				'key'     => 'url_youtube',
				'value'   => '',
				'compare' => '!=',
			),
		),
	)
);
$ibdmar_videos_total = (int) $ibdmar_videos_query->found_posts;
// id="videos" (2026-10-21): era o destino do 301 das páginas individuais e do
// arquivo do CPT 'video'. Desde 2026-11-01 esse 301 vai para a tela /videos/
// (page-videos.php), e esta âncora só é usada como reserva, enquanto a Página
// do WordPress com aquele template não existe — ver ibdmar_videos_url() em
// inc/post-types.php. O id fica: links antigos para /#videos continuam valendo.
?>
<section class="ibdmar-section-videos" id="videos" aria-labelledby="ibdmar-home-videos">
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
								// 2026-10-21: _n() em vez do ternário "1 ===" (regra de
								// plural de cada idioma vem do .po).
								/* translators: %d: número real de vídeos publicados */
								_n(
									'@ibdmar_bilos · %d vídeo · Canal oficial do IBDMAR',
									'@ibdmar_bilos · %d vídeos · Canal oficial do IBDMAR',
									$ibdmar_videos_total,
									'ibdmar'
								),
								$ibdmar_videos_total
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
					$ibdmar_video_url = function_exists( 'get_field' ) ? get_field( 'url_youtube', get_the_ID(), false ) : get_post_meta( get_the_ID(), 'url_youtube', true );
					if ( ! $ibdmar_video_url ) {
						continue;
					}
					?>
					<a href="<?php echo esc_url( $ibdmar_video_url ); ?>" target="_blank" rel="noopener" class="ibdmar-video-card">
						<span class="ibdmar-video-card__thumb">
							<?php
							// (2026-10-21, LGPD) Nada de <img> apontando para i.ytimg.com:
							// a miniatura do YouTube agora é uma cópia local, gravada como
							// imagem destacada do vídeo (com srcset e width/height); sem
							// ela, fundo neutro do tema, e a cópia vai para o WP-Cron.
							// Imagem escolhida à mão continua na moldura. Ver inc/youtube.php.
							echo ibdmar_video_miniatura_html( get_the_ID(), '(min-width: 1280px) 336px, 270px' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de wp_get_attachment_image()/ibdmar_moldura().
							?>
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
