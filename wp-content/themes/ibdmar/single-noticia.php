<?php
/**
 * Template de Artigo — Figma node 111:2 "[IDM-36] Template de Artigo".
 * Aplica-se ao CPT real 'noticia' (backend do Marcelo, mu-plugin
 * ibdmar-cpts.php) — antes era single.php pro 'post' nativo; a hierarquia de
 * templates do WP não usa single.php pra um CPT diferente, por isso este
 * arquivo próprio. single.php continua existindo pros posts nativos que
 * ainda restarem (ex.: conteúdo de teste).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$ibdmar_categorias = get_the_terms( get_the_ID(), 'categoria_noticia' );
	$ibdmar_categoria  = ( $ibdmar_categorias && ! is_wp_error( $ibdmar_categorias ) ) ? $ibdmar_categorias[0] : null;

	// 'tempo_leitura' é o campo real do backend (mais confiável que estimar
	// por contagem de palavras) — cai pro cálculo por palavra só se estiver vazio.
	$ibdmar_tempo_leitura = function_exists( 'get_field' ) ? get_field( 'tempo_leitura' ) : '';
	if ( ! $ibdmar_tempo_leitura ) {
		// 2026-10-21: str_word_count() não entende UTF-8 — palavras com
		// acento ("informação") viravam 2 ou 3, inflando o tempo de leitura.
		$ibdmar_word_count    = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( get_the_content() ) ), -1, PREG_SPLIT_NO_EMPTY ) );
		$ibdmar_tempo_leitura = max( 1, (int) ceil( $ibdmar_word_count / 200 ) );
	}

	$ibdmar_resumo = function_exists( 'get_field' ) ? get_field( 'resumo' ) : '';
	?>

	<article class="ibdmar-article">
		<div class="ibdmar-container ibdmar-article__inner">
			<nav class="ibdmar-article__breadcrumb" aria-label="<?php esc_attr_e( 'Trilha de navegação', 'ibdmar' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'ibdmar' ); ?></a>
				<span aria-hidden="true">›</span>
				<a href="<?php echo esc_url( ibdmar_nav_translated_url( 'noticias', '/noticias/' ) ); ?>"><?php esc_html_e( 'Notícias', 'ibdmar' ); ?></a>
				<?php if ( $ibdmar_categoria ) : ?>
					<span aria-hidden="true">›</span>
					<span><?php echo esc_html( $ibdmar_categoria->name ); ?></span>
				<?php endif; ?>
			</nav>

			<?php if ( $ibdmar_categoria ) : ?>
				<span class="ibdmar-article__tag"><?php echo esc_html( $ibdmar_categoria->name ); ?></span>
			<?php endif; ?>

			<h1 class="ibdmar-article__title"><?php the_title(); ?></h1>

			<?php if ( $ibdmar_resumo || has_excerpt() ) : ?>
				<p class="ibdmar-article__subtitle"><?php echo esc_html( $ibdmar_resumo ? $ibdmar_resumo : get_the_excerpt() ); ?></p>
			<?php endif; ?>

			<div class="ibdmar-article__meta">
				<?php
				/**
				 * 2026-10-21 (privacidade): era get_avatar() + the_author(). O
				 * nome de exibição costuma ser o próprio login da conta (meia
				 * credencial à mostra), e o Gravatar entrega o hash do e-mail de
				 * quem publicou e o IP de cada visitante a um serviço externo.
				 * Agora a assinatura é o nome do instituto (mesma escolha dos
				 * feeds, ver ibdmar_feed_sem_autor() em inc/protecao-site.php), e
				 * o lugar do avatar fica com o selo do IBDMAR — mesma classe, o
				 * layout flex de .ibdmar-article__meta não muda.
				 */
				?>
				<img
					src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-chip.png' ); ?>"
					alt="" width="36" height="36" class="ibdmar-article__avatar" decoding="async"
				>
				<div>
					<p class="ibdmar-article__author"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
					<p class="ibdmar-article__date">
						<?php
						printf(
							/* translators: 1: data de publicação, 2: tempo estimado de leitura */
							esc_html__( 'Publicado em %1$s · %2$d min de leitura', 'ibdmar' ),
							esc_html( ibdmar_data_publicacao() ),
							(int) $ibdmar_tempo_leitura
						);
						?>
					</p>
				</div>
			</div>

			<?php if ( has_post_thumbnail() ) : ?>
				<div class="ibdmar-article__media">
					<?php the_post_thumbnail( 'large' ); ?>
				</div>
			<?php else : ?>
				<div class="ibdmar-article__media ibdmar-article__media--placeholder" aria-hidden="true"></div>
			<?php endif; ?>

			<div class="ibdmar-article__content entry-content">
				<?php the_content(); ?>
			</div>
		</div>
	</article>

	<?php
	$ibdmar_related_args = array(
		'post_type'           => 'noticia',
		'posts_per_page'      => 3,
		'post__not_in'        => array( get_the_ID() ),
		'ignore_sticky_posts' => true,
	);
	if ( $ibdmar_categoria ) {
		$ibdmar_related_args['tax_query'] = array(
			array(
				'taxonomy' => 'categoria_noticia',
				'field'    => 'term_id',
				'terms'    => $ibdmar_categoria->term_id,
			),
		);
	}
	$ibdmar_related = new WP_Query( $ibdmar_related_args );
	if ( $ibdmar_related->have_posts() ) :
		?>
		<section class="ibdmar-related-noticias">
			<div class="ibdmar-container">
				<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Notícias relacionadas', 'ibdmar' ); ?></h2>
				<div class="ibdmar-cards-noticias">
					<?php
					while ( $ibdmar_related->have_posts() ) :
						$ibdmar_related->the_post();
						get_template_part( 'template-parts/components/card-noticia', null, array( 'post' => get_post() ) );
					endwhile;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
		<?php
	endif;

endwhile;

get_footer();
