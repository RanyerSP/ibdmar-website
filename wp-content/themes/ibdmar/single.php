<?php
/**
 * Template de Artigo — Figma node 111:2 "[IDM-36] Template de Artigo".
 * Aplica-se a todo post do tipo nativo 'post' (Notícias).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$ibdmar_categorias   = get_the_terms( get_the_ID(), 'categoria_noticia' );
	$ibdmar_categoria    = ( $ibdmar_categorias && ! is_wp_error( $ibdmar_categorias ) ) ? $ibdmar_categorias[0] : null;
	// 2026-10-21: str_word_count() não entende UTF-8 — palavras com
	// acento ("informação") viravam 2 ou 3, inflando o tempo de leitura.
	$ibdmar_word_count   = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( get_the_content() ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	$ibdmar_reading_time = max( 1, (int) ceil( $ibdmar_word_count / 200 ) );

	/**
	 * (2026-10-21) Este template é do post nativo, mas também abre para o
	 * que não tem single-*.php próprio. Os CPTs "de lista" publicados vão
	 * por 301 para a página que os mostra (ibdmar_redirecionar_cpts_sem_pagina()
	 * em inc/post-types.php); aqui só chega a equipe revisando um rascunho
	 * desses tipos (ou a página de um anexo). Para eles, a trilha leva à
	 * página de destino com o nome do tipo, em vez de "Notícias", e não há
	 * "Notícias relacionadas" (eram posts do tipo 'post', sem relação).
	 */
	$ibdmar_e_post_nativo = 'post' === get_post_type();
	$ibdmar_trilha_url    = ibdmar_nav_translated_url( 'noticias', '/noticias/' );
	$ibdmar_trilha_rotulo = __( 'Notícias', 'ibdmar' );
	if ( ! $ibdmar_e_post_nativo ) {
		$ibdmar_tipo_obj      = get_post_type_object( get_post_type() );
		$ibdmar_destino       = ibdmar_cpt_destino_post( get_post() );
		$ibdmar_trilha_url    = $ibdmar_destino ? $ibdmar_destino : '';
		$ibdmar_trilha_rotulo = $ibdmar_tipo_obj ? $ibdmar_tipo_obj->labels->name : '';
	}
	?>

	<article class="ibdmar-article">
		<div class="ibdmar-container ibdmar-article__inner">
			<nav class="ibdmar-article__breadcrumb" aria-label="<?php esc_attr_e( 'Trilha de navegação', 'ibdmar' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Início', 'ibdmar' ); ?></a>
				<?php if ( $ibdmar_trilha_rotulo ) : ?>
					<span aria-hidden="true">›</span>
					<?php if ( $ibdmar_trilha_url ) : ?>
						<a href="<?php echo esc_url( $ibdmar_trilha_url ); ?>"><?php echo esc_html( $ibdmar_trilha_rotulo ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $ibdmar_trilha_rotulo ); ?></span>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( $ibdmar_categoria ) : ?>
					<span aria-hidden="true">›</span>
					<span><?php echo esc_html( $ibdmar_categoria->name ); ?></span>
				<?php endif; ?>
			</nav>

			<?php if ( $ibdmar_categoria ) : ?>
				<span class="ibdmar-article__tag"><?php echo esc_html( $ibdmar_categoria->name ); ?></span>
			<?php endif; ?>

			<h1 class="ibdmar-article__title"><?php the_title(); ?></h1>

			<?php if ( has_excerpt() ) : ?>
				<p class="ibdmar-article__subtitle"><?php echo esc_html( get_the_excerpt() ); ?></p>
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
							(int) $ibdmar_reading_time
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
	// "Relacionadas" só para o post nativo (ver $ibdmar_e_post_nativo acima).
	if ( ! $ibdmar_e_post_nativo ) {
		continue;
	}
	$ibdmar_related_args = array(
		'post_type'           => 'post',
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
