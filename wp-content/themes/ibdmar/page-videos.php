<?php
/**
 * Template Name: Publicações — Vídeos
 *
 * Vídeos do canal do IBDMAR no YouTube (2026-11-01, pedido do Ranyer).
 *
 * Até aqui os vídeos só existiam no carrossel da Home
 * (template-parts/sections/videos-home.php), que mostra 4 e some no celular
 * (ver a media query de .ibdmar-section-videos em assets/css/home.css) — não
 * havia nenhuma tela com o acervo inteiro, e a página individual de um vídeo
 * e o arquivo do CPT redirecionavam para a Home (ibdmar_cpt_destinos(), em
 * inc/post-types.php). Agora esses redirecionamentos vêm para cá.
 *
 * Consome o CPT real 'video' do mu-plugin (title/thumbnail, ACF 'url_youtube'
 * oembed, taxonomia 'tipo_video') — mesmo padrão "consumir, não possuir" do
 * resto do tema. Cada card abre o vídeo no YouTube, não uma página interna:
 * o CPT não tem texto nenhum, e uma página interna com só o título repetiria
 * o erro já corrigido no Podcast (ver template-parts/sections/podcast-home.php).
 *
 * A miniatura é sempre a cópia LOCAL importada pelo servidor
 * (ibdmar_video_miniatura_html(), em inc/youtube.php): nenhum <img> aponta
 * para i.ytimg.com, que entregaria o IP do visitante ao Google antes do
 * banner de cookies (LGPD).
 *
 * Como toda tela do painel/tema, esta precisa de uma Página real do
 * WordPress com este template (slug sugerido: "videos") — o template sozinho
 * não cria a URL. Ver README, seção "Painel administrativo".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

/**
 * Só vídeo com 'url_youtube' preenchido: sem a URL não há o que abrir, e o
 * card viraria um link morto. Mesma consulta do carrossel da Home, sem o
 * limite de 4 (2026-10-21, ver videos-home.php).
 */
$ibdmar_videos = new WP_Query(
	array(
		'post_type'      => 'video',
		'posts_per_page' => -1,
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
$ibdmar_videos_total = (int) $ibdmar_videos->found_posts;

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Vídeos', 'ibdmar' ),
		'parent' => array( 'label' => __( 'Publicações', 'ibdmar' ) ),
		'image'  => 'subpage-hero-publicacoes.jpg',
	)
);
?>

<section class="ibdmar-page-section" id="videos">
	<div class="ibdmar-container">
		<p class="ibdmar-page-section__lead">
			<?php esc_html_e( 'Palestras, debates e aulas abertas do IBDMAR, publicados no canal do Instituto no YouTube.', 'ibdmar' ); ?>
		</p>

		<div class="ibdmar-videos-panel">
			<div class="ibdmar-videos-panel__channel">
				<div class="ibdmar-videos-panel__channel-info">
					<img
						src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-chip.png' ); ?>"
						alt="" width="48" height="48" loading="lazy" decoding="async"
					>
					<div>
						<p class="ibdmar-videos-panel__channel-name">IBDMAR BILOS</p>
						<p class="ibdmar-videos-panel__channel-meta">
							<?php
							echo esc_html(
								sprintf(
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

			<?php if ( $ibdmar_videos->have_posts() ) : ?>
				<div class="ibdmar-videos-grid">
					<?php
					while ( $ibdmar_videos->have_posts() ) :
						$ibdmar_videos->the_post();
						// format_value=false: o campo é oembed do ACF, que formatado
						// devolveria o iframe do player; aqui precisamos da URL crua.
						$ibdmar_video_url = function_exists( 'get_field' ) ? get_field( 'url_youtube', get_the_ID(), false ) : get_post_meta( get_the_ID(), 'url_youtube', true );
						if ( ! $ibdmar_video_url ) {
							continue;
						}
						$ibdmar_video_tipos = wp_get_post_terms( get_the_ID(), 'tipo_video', array( 'fields' => 'names' ) );
						?>
						<a href="<?php echo esc_url( $ibdmar_video_url ); ?>" target="_blank" rel="noopener" class="ibdmar-video-card">
							<span class="ibdmar-video-card__thumb">
								<?php
								// Cópia local da miniatura (inc/youtube.php); sem ela,
								// fundo neutro do próprio tema. Nunca i.ytimg.com.
								echo ibdmar_video_miniatura_html( get_the_ID(), '(min-width: 1280px) 336px, (min-width: 768px) 45vw, 92vw' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML de wp_get_attachment_image()/ibdmar_moldura().
								?>
								<span class="ibdmar-video-card__play"><?php echo ibdmar_icon( 'play', array( 'size' => 20 ) ); ?></span>
							</span>
							<span class="ibdmar-video-card__title"><?php the_title(); ?></span>
							<span class="ibdmar-video-card__source">
								<?php
								// "Palestra · Assistir no YouTube" — o tipo só aparece
								// quando o vídeo tem um cadastrado.
								if ( ! empty( $ibdmar_video_tipos ) && ! is_wp_error( $ibdmar_video_tipos ) ) {
									echo esc_html( $ibdmar_video_tipos[0] ) . ' · ';
								}
								esc_html_e( 'Assistir no YouTube', 'ibdmar' );
								?>
							</span>
						</a>
						<?php
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			<?php else : ?>
				<p class="ibdmar-videos-panel__empty"><?php esc_html_e( 'Nenhum vídeo cadastrado ainda.', 'ibdmar' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
get_footer();
