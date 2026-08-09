<?php
/**
 * Congressos — Figma node 128:3 "[IDM-40] Congressos". Arquivo nativo do
 * CPT 'evento' (has_archive: true, slug "eventos"). Filtro por ano via
 * query var 'ano_evento' (não é taxonomia — ano vem do campo ACF 'ano').
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

get_template_part(
	'template-parts/sections/subpage-hero',
	null,
	array( 'title' => __( 'Congressos', 'ibdmar' ) )
);

$ibdmar_todos_eventos = get_posts( array( 'post_type' => 'evento', 'numberposts' => -1, 'fields' => 'ids' ) );
$ibdmar_anos          = array();
foreach ( $ibdmar_todos_eventos as $ibdmar_evento_id ) {
	$ibdmar_ano = get_field( 'ano', $ibdmar_evento_id );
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
					<a href="<?php echo esc_url( add_query_arg( 'ano_evento', $ibdmar_ano ) ); ?>"
						class="ibdmar-chip<?php echo $ibdmar_ano_ativo === $ibdmar_ano ? ' is-active' : ''; ?>">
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
			$ibdmar_query_args['meta_query'] = array(
				array(
					'key'   => 'ano',
					'value' => $ibdmar_ano_ativo,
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
					$ibdmar_ano   = get_field( 'ano' );
					?>
					<article class="ibdmar-congress-row">
						<div class="ibdmar-congress-row__media">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'medium' ); ?>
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
								<?php esc_html_e( 'Ver galeria e anais', 'ibdmar' ); ?>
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
