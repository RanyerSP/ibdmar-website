<?php
/**
 * Template Name: Publicações — Podcast
 *
 * Podcast Ao Mar! — Figma node 117:2 "[IDM-38] Podcast Ao Mar". Substitui o
 * antigo CPT dedicado 'episodio' (archive-episodio.php) — os episódios agora
 * são posts do CPT real 'publicacao' do backend do Marcelo, filtrados pela
 * taxonomia 'tipo_publicacao' (termo "Podcast"). 'duracao' (texto) vem do
 * schema original do Marcelo; 'link_youtube' e 'numero_episodio' foram
 * adicionados de forma aditiva em 2026-08-22 pra aproximar do Figma (botões
 * separados Spotify/YouTube + "EP N") — o YouTube só aparece se o campo
 * estiver preenchido. O Spotify usa o link do episódio ('link_spotify',
 * 2026-09-02) quando cadastrado, senão cai no link fixo do show
 * (IBDMAR_SPOTIFY_PODCAST_URL, em functions.php). Ver ibdmar-project
 * memory (2026-08-22 e 2026-09-02).
 *
 * (2026-11-01, pedido do Ranyer) O "play" sobre a capa saiu, aqui e na Home
 * (template-parts/sections/podcast-home.php): nada nesta tela toca o
 * episódio, quem toca é o Spotify. As ações do episódio ficam só nos botões
 * "Spotify" e "YouTube" abaixo do título.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

// 'tipo_publicacao' é traduzível pelo Polylang (termo próprio por idioma) —
// resolver por slug PT fixo só funciona em PT, e o Polylang intercepta até
// get_term_by('slug', ...) filtrando pelo idioma atual, por isso o
// 'lang' => '' explícito abaixo. Mesmo bug achado e corrigido em
// page-livros.php (2026-09-05, ver ibdmar-project memory); aplicado aqui
// preventivamente, mesmo sem episódio traduzido ainda.
$ibdmar_termos_podcast   = get_terms(
	array(
		'taxonomy'   => 'tipo_publicacao',
		'slug'       => 'podcast',
		'hide_empty' => false,
		'lang'       => '',
	)
);
$ibdmar_termo_podcast_id = ! empty( $ibdmar_termos_podcast ) && ! is_wp_error( $ibdmar_termos_podcast ) ? $ibdmar_termos_podcast[0]->term_id : 0;
if ( $ibdmar_termo_podcast_id && function_exists( 'pll_get_term' ) ) {
	$ibdmar_termo_podcast_id = pll_get_term( $ibdmar_termo_podcast_id ) ?: $ibdmar_termo_podcast_id;
}

$ibdmar_episodios = new WP_Query(
	array(
		'post_type'      => 'publicacao',
		'posts_per_page' => -1,
		'tax_query'      => array(
			array(
				'taxonomy' => 'tipo_publicacao',
				'field'    => 'term_id',
				'terms'    => $ibdmar_termo_podcast_id,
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
		'image'  => 'subpage-hero-publicacoes.jpg',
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
					$ibdmar_duracao      = function_exists( 'get_field' ) ? get_field( 'duracao' ) : '';
					$ibdmar_link_youtube = function_exists( 'get_field' ) ? get_field( 'link_youtube' ) : '';
					$ibdmar_link_spotify = function_exists( 'get_field' ) ? get_field( 'link_spotify' ) : '';
					$ibdmar_numero_ep    = function_exists( 'get_field' ) ? get_field( 'numero_episodio' ) : '';
					?>
					<article class="ibdmar-episode-row">
						<?php
						// 2026-10-21 (acessibilidade): link da capa só com imagem de alt
						// vazio e ícone aria-hidden — sem nome acessível. Repete o link
						// do título (mesmo destino), então sai do Tab e do leitor de
						// tela; o clique continua funcionando.
						?>
						<a href="<?php the_permalink(); ?>" class="ibdmar-episode-row__thumb" aria-hidden="true" tabindex="-1">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php echo ibdmar_moldura( get_post_thumbnail_id(), array( 'class' => 'ibdmar-episode-row__moldura', 'sizes' => '(min-width: 768px) 150px, 220px', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>
						</a>
						<div class="ibdmar-episode-row__body">
							<?php if ( $ibdmar_numero_ep ) : ?>
								<p class="ibdmar-episode-row__ep"><?php /* translators: %s: número do episódio do podcast (EP = abreviação de "episódio") */ echo esc_html( sprintf( __( 'EP %s', 'ibdmar' ), $ibdmar_numero_ep ) ); ?><?php echo $ibdmar_duracao ? ' · ' . esc_html( $ibdmar_duracao ) : ''; ?></p>
							<?php elseif ( $ibdmar_duracao ) : ?>
								<p class="ibdmar-episode-row__ep"><?php echo esc_html( $ibdmar_duracao ); ?></p>
							<?php endif; ?>
							<?php // 2026-10-21 (acessibilidade): era h3 logo abaixo do h1 do hero — a fonte vem da classe (publicacoes.css), o visual não muda. ?>
							<h2 class="ibdmar-episode-row__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
							<?php if ( get_the_excerpt() ) : ?>
								<p class="ibdmar-episode-row__convidado"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 20 ) ); ?></p>
							<?php endif; ?>
							<div class="ibdmar-episode-row__links">
								<a href="<?php echo esc_url( $ibdmar_link_spotify ?: IBDMAR_SPOTIFY_PODCAST_URL ); ?>" class="ibdmar-chip" target="_blank" rel="noopener">▶ Spotify</a>
								<?php if ( $ibdmar_link_youtube ) : ?>
									<a href="<?php echo esc_url( $ibdmar_link_youtube ); ?>" class="ibdmar-chip" target="_blank" rel="noopener">▶ YouTube</a>
								<?php endif; ?>
							</div>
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
