<?php
/**
 * Template Name: Notícias (Listagem)
 *
 * Listagem de Notícias — Figma node 110:3 "[IDM-35] Listagem de Notícias":
 * chips de filtro por categoria (taxonomia categoria_noticia), grade de 6
 * cards (reaproveita template-parts/components/card-noticia.php, o mesmo da
 * Home) e paginação nativa do WP.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title' => __( 'Notícias', 'ibdmar' ),
		'image' => 'subpage-hero-noticias.jpg',
	)
);

// Ordem editorial do Figma (node 110:62) — não é alfabética, então não dá
// para confiar na ordenação padrão do get_terms().
$ibdmar_ordem_categorias = array(
	'radar-academico',
	'panorama-internacional',
	'panorama-nacional',
	'institucional',
	'e-o-mar-com-isso',
	'na-agenda',
	'entre-linhas-e-ondas',
	'oceano-de-oportunidades',
);
// Traduções da taxonomia têm slugs próprios (ex.: "academic-radar" em vez de
// "radar-academico"), então a ordenação editorial precisa comparar sempre
// pelo slug do termo PT original do grupo de tradução, não pelo slug exibido.
function ibdmar_pt_slug_for_ordering( $term ) {
	if ( function_exists( 'pll_get_term' ) && function_exists( 'pll_default_language' ) ) {
		// Idioma padrão pelo próprio Polylang, e não um código fixo: esta linha
		// usava 'pt-br', e o resto do projeto (a tradução automática do
		// mu-plugin, por exemplo) trabalha com 'pt'.
		$pt_term_id = pll_get_term( $term->term_id, pll_default_language() );
		if ( $pt_term_id ) {
			$pt_term = get_term( $pt_term_id, $term->taxonomy );
			if ( $pt_term && ! is_wp_error( $pt_term ) ) {
				return $pt_term->slug;
			}
		}
	}
	return $term->slug;
}

// Só editorias com notícia (2026-10-26): sem nenhuma notícia na categoria, o
// chip levava a "Nenhuma notícia encontrada nesta categoria". Quando a equipe
// atribuir categorias às notícias, os chips aparecem sozinhos.
$ibdmar_categorias = get_terms( array( 'taxonomy' => 'categoria_noticia', 'hide_empty' => true, 'orderby' => 'slug' ) );
if ( ! is_wp_error( $ibdmar_categorias ) ) {
	usort(
		$ibdmar_categorias,
		function ( $a, $b ) use ( $ibdmar_ordem_categorias ) {
			// Termo fora da ordem editorial (ex.: adicionado depois direto no
			// backend, como "Ao Mar!") vai pro final, não pro início — sem
			// isso array_search() retorna false, que o <=> trata como "menor
			// que qualquer índice real" e o termo pula pra frente por acidente.
			$a_pos = array_search( ibdmar_pt_slug_for_ordering( $a ), $ibdmar_ordem_categorias, true );
			$b_pos = array_search( ibdmar_pt_slug_for_ordering( $b ), $ibdmar_ordem_categorias, true );
			$a_pos = false === $a_pos ? count( $ibdmar_ordem_categorias ) : $a_pos;
			$b_pos = false === $b_pos ? count( $ibdmar_ordem_categorias ) : $b_pos;
			return $a_pos <=> $b_pos;
		}
	);
}
$ibdmar_active_cat   = isset( $_GET['categoria_noticia'] ) ? sanitize_title( wp_unslash( $_GET['categoria_noticia'] ) ) : '';
$ibdmar_paged        = max( 1, get_query_var( 'paged' ) ? get_query_var( 'paged' ) : ( isset( $_GET['pagina'] ) ? absint( $_GET['pagina'] ) : 1 ) );

$ibdmar_query_args = array(
	'post_type'           => 'noticia',
	'posts_per_page'      => 6,
	'paged'               => $ibdmar_paged,
	'post_status'         => 'publish',
	'ignore_sticky_posts' => true,
);

if ( $ibdmar_active_cat ) {
	$ibdmar_query_args['tax_query'] = array(
		array(
			'taxonomy' => 'categoria_noticia',
			'field'    => 'slug',
			'terms'    => $ibdmar_active_cat,
		),
	);
}

$ibdmar_noticias_query = new WP_Query( $ibdmar_query_args );
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">

		<?php if ( ! is_wp_error( $ibdmar_categorias ) && $ibdmar_categorias ) : ?>
			<div class="ibdmar-chip-filters">
				<a href="<?php echo esc_url( remove_query_arg( array( 'categoria_noticia', 'pagina' ) ) ); ?>"
					class="ibdmar-chip<?php echo '' === $ibdmar_active_cat ? ' is-active' : ''; ?>">
					<?php esc_html_e( 'Todas', 'ibdmar' ); ?>
				</a>
				<?php foreach ( $ibdmar_categorias as $ibdmar_cat ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'categoria_noticia', $ibdmar_cat->slug, remove_query_arg( 'pagina' ) ) ); ?>"
						class="ibdmar-chip<?php echo $ibdmar_active_cat === $ibdmar_cat->slug ? ' is-active' : ''; ?>">
						<?php echo esc_html( $ibdmar_cat->name ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php if ( $ibdmar_noticias_query->have_posts() ) : ?>
			<div class="ibdmar-cards-noticias">
				<?php
				while ( $ibdmar_noticias_query->have_posts() ) :
					$ibdmar_noticias_query->the_post();
					// heading_level 2: logo abaixo do h1 do hero (sem h2 no meio).
					get_template_part( 'template-parts/components/card-noticia', null, array( 'post' => get_post(), 'heading_level' => 2 ) );
				endwhile;
				wp_reset_postdata();
				?>
			</div>

			<nav class="ibdmar-pagination" aria-label="<?php esc_attr_e( 'Paginação de notícias', 'ibdmar' ); ?>">
				<?php
				echo paginate_links(
					array(
						'total'     => $ibdmar_noticias_query->max_num_pages,
						'current'   => $ibdmar_paged,
						// 2026-10-21 (acessibilidade): os links Anterior/Próxima eram só
						// o ícone (aria-hidden) — leitor de tela anunciava "link" sem
						// nome. O texto vai num .screen-reader-text (base.css).
						'prev_text' => ibdmar_icon( 'arrow-right', array( 'size' => 14, 'class' => 'ibdmar-pagination__prev-icon' ) ) . '<span class="screen-reader-text">' . esc_html__( 'Página anterior', 'ibdmar' ) . '</span>',
						'next_text' => ibdmar_icon( 'arrow-right', array( 'size' => 14 ) ) . '<span class="screen-reader-text">' . esc_html__( 'Próxima página', 'ibdmar' ) . '</span>',
						'type'      => 'list',
					)
				);
				?>
			</nav>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhuma notícia encontrada nesta categoria.', 'ibdmar' ); ?></p>
		<?php endif; ?>

	</div>
</section>

<?php
get_footer();
