<?php
/**
 * Página individual do CPT real 'publicacao' — unifica os antigos
 * single-livro.php/single-episodio.php num só template, já que ambos agora
 * são o mesmo post type (diferenciado pela taxonomia 'tipo_publicacao').
 * O Figma só desenhou os catálogos (Livros/Podcast), sem tela de detalhe
 * própria — esta view mínima existe só porque o WP precisa de algum
 * template para a permalink de cada post. Ver ibdmar-project memory
 * (2026-08-15).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$ibdmar_tipo_terms = get_the_terms( get_the_ID(), 'tipo_publicacao' );
	$ibdmar_tipo_slug  = ( $ibdmar_tipo_terms && ! is_wp_error( $ibdmar_tipo_terms ) ) ? $ibdmar_tipo_terms[0]->slug : '';
	// 2026-10-21: 'tipo_publicacao' é traduzível pelo Polylang e cada idioma
	// tem o termo com slug próprio — um episódio em inglês não tinha slug
	// 'podcast' e caía no ramo de Livro ("Comprar", volta pra Livros). Compara
	// sempre pelo slug do termo do idioma padrão (mesma ideia de page-livros.php
	// e ibdmar_pt_slug_for_ordering() em page-noticias.php).
	if ( $ibdmar_tipo_slug && function_exists( 'pll_get_term' ) && function_exists( 'pll_default_language' ) ) {
		$ibdmar_tipo_padrao_id = pll_get_term( $ibdmar_tipo_terms[0]->term_id, pll_default_language() );
		if ( $ibdmar_tipo_padrao_id && (int) $ibdmar_tipo_padrao_id !== (int) $ibdmar_tipo_terms[0]->term_id ) {
			$ibdmar_tipo_padrao = get_term( $ibdmar_tipo_padrao_id, 'tipo_publicacao' );
			if ( $ibdmar_tipo_padrao && ! is_wp_error( $ibdmar_tipo_padrao ) ) {
				$ibdmar_tipo_slug = $ibdmar_tipo_padrao->slug;
			}
		}
	}

	$ibdmar_autor           = function_exists( 'get_field' ) ? get_field( 'autor' ) : '';
	$ibdmar_duracao         = function_exists( 'get_field' ) ? get_field( 'duracao' ) : '';
	$ibdmar_edicao          = function_exists( 'get_field' ) ? get_field( 'edicao_volume' ) : '';
	$ibdmar_link            = function_exists( 'get_field' ) ? get_field( 'link_externo' ) : '';
	$ibdmar_link_youtube    = function_exists( 'get_field' ) ? get_field( 'link_youtube' ) : '';
	$ibdmar_link_spotify    = function_exists( 'get_field' ) ? get_field( 'link_spotify' ) : '';
	$ibdmar_numero_episodio = function_exists( 'get_field' ) ? get_field( 'numero_episodio' ) : '';

	if ( 'podcast' === $ibdmar_tipo_slug ) {
		$ibdmar_back_url   = ibdmar_nav_translated_url( 'podcast', '/podcast/' );
		$ibdmar_back_label = __( 'Podcast Ao Mar!', 'ibdmar' );
		$ibdmar_link_label = __( 'Ouvir', 'ibdmar' );
	} elseif ( 'revista' === $ibdmar_tipo_slug ) {
		$ibdmar_back_url   = ibdmar_nav_translated_url( 'livros', '/livros/' );
		$ibdmar_back_label = __( 'Publicações', 'ibdmar' );
		$ibdmar_link_label = __( 'Acessar', 'ibdmar' );
	} else {
		$ibdmar_back_url   = ibdmar_nav_translated_url( 'livros', '/livros/' );
		$ibdmar_back_label = __( 'Livros', 'ibdmar' );
		$ibdmar_link_label = __( 'Comprar', 'ibdmar' );
	}
	?>
	<article class="ibdmar-article">
		<div class="ibdmar-container ibdmar-article__inner">
			<nav class="ibdmar-article__breadcrumb" aria-label="<?php esc_attr_e( 'Trilha de navegação', 'ibdmar' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'ibdmar' ); ?></a>
				<span aria-hidden="true">›</span>
				<a href="<?php echo esc_url( $ibdmar_back_url ); ?>"><?php echo esc_html( $ibdmar_back_label ); ?></a>
			</nav>

			<h1 class="ibdmar-article__title">
				<?php if ( 'podcast' === $ibdmar_tipo_slug && $ibdmar_numero_episodio ) : ?>
					<?php
					/* translators: %s: número do episódio do podcast (EP = abreviação de "episódio"); o travessão separa do título que vem em seguida */
					echo esc_html( sprintf( __( 'EP %s — ', 'ibdmar' ), $ibdmar_numero_episodio ) );
					?>
				<?php endif; ?>
				<?php the_title(); ?>
			</h1>
			<?php if ( $ibdmar_autor ) : ?>
				<p class="ibdmar-article__subtitle"><?php echo esc_html( $ibdmar_autor ); ?></p>
			<?php elseif ( $ibdmar_duracao ) : ?>
				<p class="ibdmar-article__subtitle"><?php echo esc_html( $ibdmar_duracao ); ?></p>
			<?php elseif ( $ibdmar_edicao ) : ?>
				<p class="ibdmar-article__subtitle"><?php echo esc_html( $ibdmar_edicao ); ?></p>
			<?php endif; ?>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ibdmar-article__media"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>

			<div class="ibdmar-article__content entry-content"><?php the_content(); ?></div>

			<div class="ibdmar-article__actions">
				<?php if ( 'podcast' === $ibdmar_tipo_slug ) : ?>
					<a href="<?php echo esc_url( $ibdmar_link_spotify ?: IBDMAR_SPOTIFY_PODCAST_URL ); ?>" class="ibdmar-btn ibdmar-btn--secondary" target="_blank" rel="noopener">▶ Spotify</a>
					<?php if ( $ibdmar_link_youtube ) : ?>
						<a href="<?php echo esc_url( $ibdmar_link_youtube ); ?>" class="ibdmar-btn ibdmar-btn--outline" target="_blank" rel="noopener">▶ YouTube</a>
					<?php endif; ?>
				<?php elseif ( $ibdmar_link ) : ?>
					<a href="<?php echo esc_url( $ibdmar_link ); ?>" class="ibdmar-btn ibdmar-btn--secondary" target="_blank" rel="noopener">
						<?php echo esc_html( $ibdmar_link_label ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
	</article>
	<?php
endwhile;

get_footer();
