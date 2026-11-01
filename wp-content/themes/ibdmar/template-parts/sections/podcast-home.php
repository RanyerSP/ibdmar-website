<?php
/**
 * "Podcast Ao Mar!" — antes essa seção mostrava o carrossel de vídeos do
 * YouTube (Figma node 78:39). Trocada por pedido do Ranyer/equipe do
 * Instituto (2026-08-28): a seção passa a divulgar o podcast no Spotify,
 * não o YouTube. O Figma original não previa isso — node 78:39 é mesmo um
 * carrossel de canal do YouTube — então essa é uma mudança deliberada de
 * produto, não uma correção de fidelidade ao Figma.
 *
 * Reaproveita os episódios reais do CPT 'publicacao' (tipo_publicacao =
 * podcast) que /podcast/ já usa (page-podcast.php), mesmo padrão "consumir,
 * não possuir" do resto do tema — sem inventar nenhum embed do Spotify (não
 * existe padrão de embed por episódio no tema, só o link fixo do show,
 * IBDMAR_SPOTIFY_PODCAST_URL, em functions.php — não há URL por episódio).
 *
 * Os cards linkam direto pro Spotify, não pra página interna do episódio
 * (`single-publicacao.php`) — testado 2026-08-29: o Ranyer clicou esperando
 * ir direto pro Spotify e caiu numa página interna sem nenhuma imagem de
 * fundo (single-publicacao não tem hero/foto, é só texto), o que pareceu
 * "uma tela estranha". Usa o link do episódio (campo 'link_spotify',
 * 2026-09-02) quando cadastrado; senão cai no link fixo do show
 * (IBDMAR_SPOTIFY_PODCAST_URL).
 *
 * (2026-11-01, pedido do Ranyer) O botão de "play" sobre a capa saiu: ele
 * prometia tocar o episódio ali mesmo, o que o card nunca fez — o clique
 * sempre levou ao Spotify. Com ele fora, a única ação do card é a que de
 * fato acontece: abrir o episódio no Spotify. O ícone de play do carrossel
 * de Vídeos (videos-home.php) continua, porque lá ele é do YouTube.
 *
 * assets/images/podcast-ao-mar-cover.jpg: capa oficial real do programa,
 * baixada do endpoint público open.spotify.com/oembed (sem chave de API,
 * `thumbnail_url` da resposta) e comitada como asset estático. Usada só
 * dentro de .ibdmar-podcast-card (fundo do "thumb"), como fallback quando
 * o episódio ainda não tem foto própria cadastrada — pedido explícito do
 * Ranyer 2026-08-29, depois de uma primeira tentativa espalhando a mesma
 * imagem pelo fundo da seção inteira e pelo ícone, que ele não queria.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_podcast_cover = esc_url( IBDMAR_THEME_URI . '/assets/images/podcast-ao-mar-cover.jpg' );

// 'tipo_publicacao' é traduzível pelo Polylang — mesmo fix de page-livros.php
// e page-podcast.php (2026-09-05, ver ibdmar-project memory), incluindo o
// 'lang' => '' pra driblar o filtro de idioma do Polylang em get_terms().
$ibdmar_termos_podcast_home   = get_terms(
	array(
		'taxonomy'   => 'tipo_publicacao',
		'slug'       => 'podcast',
		'hide_empty' => false,
		'lang'       => '',
	)
);
$ibdmar_termo_podcast_home_id = ! empty( $ibdmar_termos_podcast_home ) && ! is_wp_error( $ibdmar_termos_podcast_home ) ? $ibdmar_termos_podcast_home[0]->term_id : 0;
if ( $ibdmar_termo_podcast_home_id && function_exists( 'pll_get_term' ) ) {
	$ibdmar_termo_podcast_home_id = pll_get_term( $ibdmar_termo_podcast_home_id ) ?: $ibdmar_termo_podcast_home_id;
}

$ibdmar_episodios = new WP_Query(
	array(
		'post_type'      => 'publicacao',
		'posts_per_page' => 4,
		'orderby'        => 'date',
		'order'          => 'DESC',
		'tax_query'      => array(
			array(
				'taxonomy' => 'tipo_publicacao',
				'field'    => 'term_id',
				'terms'    => $ibdmar_termo_podcast_home_id,
			),
		),
	)
);
?>
<section class="ibdmar-section-podcast" aria-labelledby="ibdmar-home-podcast">
	<div class="ibdmar-container">
		<div class="ibdmar-section-podcast__channel">
			<div class="ibdmar-section-podcast__channel-info">
				<span class="ibdmar-section-podcast__icon" aria-hidden="true"><?php echo ibdmar_icon( 'spotify', array( 'size' => 28 ) ); ?></span>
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
					<h2 class="ibdmar-section-podcast__channel-name" id="ibdmar-home-podcast"><?php esc_html_e( 'Podcast Ao Mar!', 'ibdmar' ); ?></h2>
					<p class="ibdmar-section-podcast__channel-meta">
						<?php
						echo esc_html(
							sprintf(
								// 2026-10-21: _n() em vez do ternário "1 ===" — o
								// ternário só serve pra regra de plural do português;
								// idiomas com outras regras (ou com o zero no
								// singular, como o francês) precisam do plural do .po.
								/* translators: %d: número real de episódios publicados */
								_n(
									'Podcast oficial do IBDMAR · %d episódio no Spotify',
									'Podcast oficial do IBDMAR · %d episódios no Spotify',
									(int) $ibdmar_episodios->found_posts,
									'ibdmar'
								),
								(int) $ibdmar_episodios->found_posts
							)
						);
						?>
					</p>
				</div>
			</div>
			<a href="<?php echo esc_url( IBDMAR_SPOTIFY_PODCAST_URL ); ?>" target="_blank" rel="noopener" class="ibdmar-btn ibdmar-btn--primary">
				<?php esc_html_e( 'Ouvir no Spotify', 'ibdmar' ); ?>
			</a>
		</div>

		<?php if ( $ibdmar_episodios->have_posts() ) : ?>
			<div class="ibdmar-section-podcast__carousel">
				<?php while ( $ibdmar_episodios->have_posts() ) : $ibdmar_episodios->the_post(); ?>
					<?php
					// 2026-10-21: guarda de ACF, mesmo padrão de page-podcast.php.
					$ibdmar_duracao   = function_exists( 'get_field' ) ? get_field( 'duracao' ) : '';
					$ibdmar_numero_ep = function_exists( 'get_field' ) ? get_field( 'numero_episodio' ) : '';
					$ibdmar_link_card = ( function_exists( 'get_field' ) ? get_field( 'link_spotify' ) : '' ) ?: IBDMAR_SPOTIFY_PODCAST_URL;
					?>
					<a href="<?php echo esc_url( $ibdmar_link_card ); ?>" target="_blank" rel="noopener" class="ibdmar-podcast-card">
						<span class="ibdmar-podcast-card__thumb">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php echo ibdmar_moldura( get_post_thumbnail_id(), array( 'class' => 'ibdmar-podcast-card__thumb-img', 'sizes' => '96px', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php else : ?>
								<?php
								// Capa do programa (300x300) quando o episódio não tem capa própria.
								echo ibdmar_moldura_url( $ibdmar_podcast_cover, array( 'class' => 'ibdmar-podcast-card__thumb-img', 'width' => 300, 'height' => 300 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								?>
							<?php endif; ?>
						</span>
						<span class="ibdmar-podcast-card__info">
							<?php if ( $ibdmar_numero_ep || $ibdmar_duracao ) : ?>
								<span class="ibdmar-podcast-card__source">
									<?php
									if ( $ibdmar_numero_ep ) {
										/* translators: %s: número do episódio do podcast (EP = abreviação de "episódio") */
										echo esc_html( sprintf( __( 'EP %s', 'ibdmar' ), $ibdmar_numero_ep ) );
										echo $ibdmar_duracao ? ' · ' . esc_html( $ibdmar_duracao ) : '';
									} else {
										echo esc_html( $ibdmar_duracao );
									}
									?>
								</span>
							<?php endif; ?>
							<span class="ibdmar-podcast-card__title"><?php the_title(); ?></span>
						</span>
					</a>
				<?php endwhile; wp_reset_postdata(); ?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-podcast__empty"><?php esc_html_e( 'Nenhum episódio cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>
	</div>
</section>
