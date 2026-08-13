<?php
/**
 * Galeria do Evento — Figma node 129:2 "[IDM-41] Galeria do Evento":
 * fotos, documentos e colaborações temporárias de um congresso específico.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$ibdmar_local         = get_field( 'local' );
	$ibdmar_data_inicio   = get_field( 'data_inicio' );
	$ibdmar_data_fim      = get_field( 'data_fim' );
	$ibdmar_link_inscricao = get_field( 'link_inscricao' );
	$ibdmar_ano           = ! $ibdmar_data_inicio ? get_field( 'ano' ) : '';
	$ibdmar_galeria       = get_field( 'galeria_fotos' );
	$ibdmar_docs          = get_field( 'documentos' );
	$ibdmar_colab         = get_field( 'colaboracoes' );

	get_template_part(
		'template-parts/sections/subpage-hero',
		null,
		array(
			'title'  => get_the_title(),
			'parent' => array( 'label' => __( 'Congressos', 'ibdmar' ), 'url' => get_post_type_archive_link( 'evento' ) ),
		)
	);

	// Data de exibição: intervalo real (data_inicio/data_fim) quando o backend
	// já tiver isso preenchido, senão o ano legado do tema (sem inventar dia/mês).
	$ibdmar_data_display = '';
	if ( $ibdmar_data_inicio ) {
		$ibdmar_data_display = date_i18n( 'j \d\e F \d\e Y', strtotime( $ibdmar_data_inicio ) );
		if ( $ibdmar_data_fim && $ibdmar_data_fim !== $ibdmar_data_inicio ) {
			$ibdmar_data_display .= ' – ' . date_i18n( 'j \d\e F \d\e Y', strtotime( $ibdmar_data_fim ) );
		}
	} elseif ( $ibdmar_ano ) {
		$ibdmar_data_display = $ibdmar_ano;
	}
	?>

	<?php if ( $ibdmar_local || $ibdmar_data_display || $ibdmar_link_inscricao ) : ?>
		<section class="ibdmar-page-section ibdmar-page-section--subtle">
			<div class="ibdmar-container ibdmar-evento-meta">
				<?php if ( $ibdmar_local || $ibdmar_data_display ) : ?>
					<p class="ibdmar-evento-meta__text">
						<?php echo esc_html( trim( $ibdmar_local . ( $ibdmar_local && $ibdmar_data_display ? ' · ' : '' ) . $ibdmar_data_display ) ); ?>
					</p>
				<?php endif; ?>
				<?php if ( $ibdmar_link_inscricao ) : ?>
					<a href="<?php echo esc_url( $ibdmar_link_inscricao ); ?>" class="ibdmar-btn ibdmar-btn--primary" target="_blank" rel="noopener">
						<?php esc_html_e( 'Inscreva-se', 'ibdmar' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $ibdmar_galeria ) ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Galeria de fotos', 'ibdmar' ); ?></h2>
				<div class="ibdmar-photo-grid">
					<?php foreach ( $ibdmar_galeria as $ibdmar_foto_id ) : ?>
						<?php echo wp_get_attachment_image( $ibdmar_foto_id, 'medium', false, array( 'class' => 'ibdmar-photo-grid__img' ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $ibdmar_docs ) ) : ?>
		<section class="ibdmar-page-section ibdmar-page-section--subtle">
			<div class="ibdmar-container">
				<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Documentos do evento', 'ibdmar' ); ?></h2>
				<div class="ibdmar-doc-list">
					<?php foreach ( $ibdmar_docs as $ibdmar_doc ) : ?>
						<?php if ( empty( $ibdmar_doc['arquivo'] ) ) { continue; } ?>
						<a href="<?php echo esc_url( $ibdmar_doc['arquivo']['url'] ); ?>" class="ibdmar-doc-row" target="_blank" rel="noopener">
							<?php echo ibdmar_icon( 'file', array( 'size' => 22 ) ); ?>
							<div class="ibdmar-doc-row__body">
								<p class="ibdmar-doc-row__title"><?php echo esc_html( $ibdmar_doc['titulo'] ); ?></p>
								<p class="ibdmar-doc-row__meta">
									PDF · <?php echo esc_html( size_format( $ibdmar_doc['arquivo']['filesize'] ) ); ?>
								</p>
							</div>
							<?php echo ibdmar_icon( 'download', array( 'size' => 18 ) ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $ibdmar_colab ) ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<h2 class="ibdmar-page-section__title"><?php esc_html_e( 'Colaborações Temporárias', 'ibdmar' ); ?></h2>
				<p class="ibdmar-page-section__lead"><?php esc_html_e( 'Parceiros e apoiadores deste congresso.', 'ibdmar' ); ?></p>
				<div class="ibdmar-support-grid">
					<?php foreach ( $ibdmar_colab as $ibdmar_c ) : ?>
						<div class="ibdmar-support-card">
							<?php if ( ! empty( $ibdmar_c['logo'] ) ) : ?>
								<?php echo wp_get_attachment_image( $ibdmar_c['logo'], 'medium', false, array( 'class' => 'ibdmar-support-card__logo' ) ); ?>
							<?php else : ?>
								<span class="ibdmar-support-card__logo" aria-hidden="true"></span>
							<?php endif; ?>
							<span class="ibdmar-support-card__name"><?php echo esc_html( $ibdmar_c['nome'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
endwhile;

get_footer();
