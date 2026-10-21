<?php
/**
 * Congressos — Figma node 128:3 "[IDM-40] Congressos". CPT 'evento' é
 * registrado pelo backend do Marcelo (mu-plugin), não pelo tema — ver nota em
 * inc/post-types.php. O ano vem de 'data_inicio' (campo real do backend,
 * date_picker Ymd) quando preenchido, com fallback pro campo legado 'ano' do
 * tema (os 3 congressos reais semeados no Sprint 5 só tinham o ano, sem data
 * exata — não inventar um dia/mês que não existe na fonte).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ano de exibição de um evento: prioriza 'data_inicio' (Ymd) do backend real,
 * cai pro campo legado 'ano' do tema quando a data ainda não foi preenchida.
 */
function ibdmar_evento_ano( $post_id ) {
	// 2026-10-21: guarda de ACF, como no resto do tema — sem o plugin ativo
	// a listagem quebrava com erro fatal em vez de só ficar sem o ano.
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	$ibdmar_data_inicio = get_field( 'data_inicio', $post_id );
	if ( $ibdmar_data_inicio ) {
		return substr( $ibdmar_data_inicio, 0, 4 );
	}
	return get_field( 'ano', $post_id );
}

/**
 * 2026-10-21: chave de ordenação de um evento — 'data_inicio' (Ymd) quando
 * preenchida; senão o ano legado como AAAA0000 (vai para o fim do próprio
 * ano, sem inventar mês/dia); sem nenhum dos dois, ''. Empates (e eventos
 * sem data) desempatam pela data de publicação.
 */
function ibdmar_evento_chave_ordem( $post_id ) {
	if ( ! function_exists( 'get_field' ) ) {
		return '';
	}
	$ibdmar_data_inicio = (string) get_field( 'data_inicio', $post_id );
	if ( preg_match( '/^\d{8}$/', $ibdmar_data_inicio ) ) {
		return $ibdmar_data_inicio;
	}
	$ibdmar_ano_legado = (string) get_field( 'ano', $post_id );
	if ( preg_match( '/^\d{4}$/', $ibdmar_ano_legado ) ) {
		return $ibdmar_ano_legado . '0000';
	}
	return '';
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array(
		'title'  => __( 'Congressos', 'ibdmar' ),
		'parent' => array( 'label' => __( 'Eventos', 'ibdmar' ) ),
		'image'  => 'subpage-hero-eventos.jpg',
	)
);

$ibdmar_todos_eventos = get_posts( array( 'post_type' => 'evento', 'numberposts' => -1, 'fields' => 'ids' ) );
$ibdmar_anos          = array();
foreach ( $ibdmar_todos_eventos as $ibdmar_evento_id ) {
	$ibdmar_ano = ibdmar_evento_ano( $ibdmar_evento_id );
	if ( $ibdmar_ano ) {
		$ibdmar_anos[ $ibdmar_ano ] = true;
	}
}
krsort( $ibdmar_anos );
$ibdmar_ano_ativo = isset( $_GET['ano_evento'] ) ? sanitize_text_field( wp_unslash( $_GET['ano_evento'] ) ) : '';
// 2026-10-21: só ano de 4 dígitos vale como filtro (o BETWEEN abaixo monta
// AAAA0101..AAAA1231 a partir dele); qualquer outra coisa é ignorada.
if ( ! preg_match( '/^\d{4}$/', $ibdmar_ano_ativo ) ) {
	$ibdmar_ano_ativo = '';
}
?>

<section class="ibdmar-page-section">
	<div class="ibdmar-container">

		<?php if ( $ibdmar_anos ) : ?>
			<div class="ibdmar-chip-filters ibdmar-chip-filters--center">
				<?php foreach ( array_keys( $ibdmar_anos ) as $ibdmar_ano ) : ?>
					<?php
					// O PHP guarda a chave "2024" do array como o número 2024, e o
					// ano vindo da URL é texto: sem o (string), a comparação
					// estrita nunca batia e o ano escolhido não ficava destacado.
					?>
					<a href="<?php echo esc_url( add_query_arg( 'ano_evento', $ibdmar_ano ) ); ?>"
						class="ibdmar-chip<?php echo $ibdmar_ano_ativo === (string) $ibdmar_ano ? ' is-active' : ''; ?>">
						<?php echo esc_html( $ibdmar_ano ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<?php
		$ibdmar_query_args = array(
			'post_type'      => 'evento',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( $ibdmar_ano_ativo ) {
			// Casa tanto o campo legado 'ano' quanto o real 'data_inicio' (Ymd) do backend.
			// 2026-10-21: data_inicio era LIKE '%AAAA%' — casava os 4 dígitos
			// em qualquer posição do texto da data, não só no ano. Agora é o
			// intervalo numérico exato do ano (AAAA0101 a AAAA1231).
			$ibdmar_query_args['meta_query'] = array(
				'relation' => 'OR',
				array(
					'key'   => 'ano',
					'value' => $ibdmar_ano_ativo,
				),
				array(
					'key'     => 'data_inicio',
					'value'   => array( $ibdmar_ano_ativo . '0101', $ibdmar_ano_ativo . '1231' ),
					'compare' => 'BETWEEN',
					'type'    => 'NUMERIC',
				),
			);
		}
		$ibdmar_eventos_query = new WP_Query( $ibdmar_query_args );

		/**
		 * 2026-10-21: a lista saía pela data de PUBLICAÇÃO do post, não do
		 * congresso — um evento antigo cadastrado agora aparecia no topo.
		 * Ordena pela data do evento (ibdmar_evento_chave_ordem(), mais
		 * recente primeiro) em PHP, depois da consulta: a lista já vem inteira
		 * (posts_per_page -1) e um orderby por meta no SQL deixaria de fora os
		 * eventos que só têm o ano legado ou nenhuma data. O 'orderby' => 'date'
		 * da consulta fica como desempate (usort mantém a ordem nos empates
		 * desde o PHP 8; o desempate explícito abaixo garante o mesmo antes).
		 */
		if ( $ibdmar_eventos_query->posts ) {
			$ibdmar_eventos_ordem = array();
			foreach ( $ibdmar_eventos_query->posts as $ibdmar_evento_pos => $ibdmar_evento_post ) {
				$ibdmar_eventos_ordem[ $ibdmar_evento_post->ID ] = array( ibdmar_evento_chave_ordem( $ibdmar_evento_post->ID ), $ibdmar_evento_pos );
			}
			usort(
				$ibdmar_eventos_query->posts,
				function ( $a, $b ) use ( $ibdmar_eventos_ordem ) {
					$cmp = strcmp( $ibdmar_eventos_ordem[ $b->ID ][0], $ibdmar_eventos_ordem[ $a->ID ][0] );
					return 0 !== $cmp ? $cmp : $ibdmar_eventos_ordem[ $a->ID ][1] <=> $ibdmar_eventos_ordem[ $b->ID ][1];
				}
			);
		}
		?>

		<?php if ( $ibdmar_eventos_query->have_posts() ) : ?>
			<div class="ibdmar-congress-list">
				<?php
				while ( $ibdmar_eventos_query->have_posts() ) :
					$ibdmar_eventos_query->the_post();
					$ibdmar_local = function_exists( 'get_field' ) ? get_field( 'local' ) : '';
					$ibdmar_ano   = ibdmar_evento_ano( get_the_ID() );
					?>
					<article class="ibdmar-congress-row">
						<div class="ibdmar-congress-row__media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php echo ibdmar_moldura( get_post_thumbnail_id(), array( 'sizes' => '(min-width: 768px) 260px, calc(100vw - 32px)', 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>
						</div>
						<div class="ibdmar-congress-row__body">
							<?php if ( $ibdmar_local || $ibdmar_ano ) : ?>
								<p class="ibdmar-congress-row__meta">
									<?php echo esc_html( trim( $ibdmar_local . ( $ibdmar_local && $ibdmar_ano ? ' · ' : '' ) . $ibdmar_ano ) ); ?>
								</p>
							<?php endif; ?>
							<?php // 2026-10-21 (acessibilidade): era h3 logo abaixo do h1 do hero, sem h2 no meio — o CSS define a fonte pela classe (eventos.css), o visual não muda. ?>
							<h2 class="ibdmar-congress-row__title"><?php the_title(); ?></h2>
							<p class="ibdmar-congress-row__desc"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24 ) ); ?></p>
							<a href="<?php the_permalink(); ?>" class="ibdmar-btn ibdmar-btn--primary">
								<?php esc_html_e( 'Ver galeria', 'ibdmar' ); ?>
							</a>
						</div>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
		<?php else : ?>
			<p class="ibdmar-section-empty"><?php esc_html_e( 'Nenhum congresso cadastrado ainda.', 'ibdmar' ); ?></p>
		<?php endif; ?>

	</div>
</section>

<?php
get_footer();
