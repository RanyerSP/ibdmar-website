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
	$ibdmar_data_inicio = get_field( 'data_inicio', $post_id );
	if ( $ibdmar_data_inicio ) {
		return substr( $ibdmar_data_inicio, 0, 4 );
	}
	return get_field( 'ano', $post_id );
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
			$ibdmar_query_args['meta_query'] = array(
				'relation' => 'OR',
				array(
					'key'   => 'ano',
					'value' => $ibdmar_ano_ativo,
				),
				array(
					'key'     => 'data_inicio',
					'value'   => $ibdmar_ano_ativo,
					'compare' => 'LIKE',
				),
			);
		}
		$ibdmar_eventos_query = new WP_Query( $ibdmar_query_args );
		?>

		<?php if ( $ibdmar_eventos_query->have_posts() ) : ?>
			<div class="ibdmar-congress-list">
				<?php
				while ( $ibdmar_eventos_query->have_posts() ) :
					$ibdmar_eventos_query->the_post();
					$ibdmar_local = get_field( 'local' );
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
							<h3 class="ibdmar-congress-row__title"><?php the_title(); ?></h3>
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
