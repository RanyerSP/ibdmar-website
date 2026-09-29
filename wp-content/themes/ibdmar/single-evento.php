<?php
/**
 * Galeria do Evento — Figma node 129:2 "[IDM-41] Galeria do Evento":
 * fotos, documentos e colaborações temporárias de um congresso específico.
 *
 * Reconferido no Figma em 2026-08-23 (Ranyer apontou divergência visual) —
 * a "Content" desse node só tem 3 seções (Galeria de fotos, Documentos do
 * evento, Colaborações Temporárias), sem banda de local/data/inscrição e
 * sem seção de texto corrido; o breadcrumb tem 4 níveis (Início › Eventos ›
 * Congressos › Galeria, o último fixo, não o nome do evento) e o H1 combina
 * título + local + ano numa string só ("Título — Local (Ano)"). Os campos
 * local/data_inicio/data_fim/link_inscricao/texto completo continuam
 * reais no formulário administrativo (não foram removidos, só pararam de
 * ser exibidos aqui — nenhum dado foi perdido).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

while ( have_posts() ) :
	the_post();

	$ibdmar_local = get_field( 'local' );
	$ibdmar_data_inicio = get_field( 'data_inicio' );
	$ibdmar_ano   = $ibdmar_data_inicio ? substr( $ibdmar_data_inicio, 0, 4 ) : get_field( 'ano' );

	// "Galeria de fotos" usa a mídia nativa anexada a este post (sem campo
	// ACF — "gallery" é recurso do ACF PRO, que este projeto não tem).
	// "Documentos" e "Colaborações" viraram CPTs próprios (evento_documento/
	// evento_colaboracao, ligados a este evento por um campo de
	// relacionamento) pelo mesmo motivo. Ver ibdmar-project memory.
	$ibdmar_galeria = get_attached_media( 'image', get_the_ID() );

	$ibdmar_docs = get_posts(
		array(
			'post_type'      => 'evento_documento',
			'posts_per_page' => -1,
			'meta_key'       => 'evento',
			'meta_value'     => get_the_ID(),
		)
	);

	$ibdmar_colab = get_posts(
		array(
			'post_type'      => 'evento_colaboracao',
			'posts_per_page' => -1,
			'meta_key'       => 'evento',
			'meta_value'     => get_the_ID(),
		)
	);

	// H1 igual ao Figma: "Título — Local (Ano)", com degradação graciosa
	// quando local/ano ainda não foram preenchidos (sem inventar dado).
	$ibdmar_titulo_completo = get_the_title();
	if ( $ibdmar_local && $ibdmar_ano ) {
		$ibdmar_titulo_completo .= ' — ' . $ibdmar_local . ' (' . $ibdmar_ano . ')';
	} elseif ( $ibdmar_local ) {
		$ibdmar_titulo_completo .= ' — ' . $ibdmar_local;
	} elseif ( $ibdmar_ano ) {
		$ibdmar_titulo_completo .= ' (' . $ibdmar_ano . ')';
	}

	get_template_part(
		'template-parts/sections/subpage-hero',
		null,
		array(
			'title'             => $ibdmar_titulo_completo,
			'breadcrumb_current' => __( 'Galeria', 'ibdmar' ),
			'parent'            => array(
				array( 'label' => __( 'Eventos', 'ibdmar' ) ),
				array( 'label' => __( 'Congressos', 'ibdmar' ), 'url' => get_post_type_archive_link( 'evento' ) ),
			),
			'image'             => 'subpage-hero-eventos-galeria.jpg',
		)
	);
	?>

	<?php if ( ! empty( $ibdmar_galeria ) ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Galeria de fotos', 'ibdmar' ); ?></h2>
				<div class="ibdmar-photo-grid">
					<?php foreach ( $ibdmar_galeria as $ibdmar_foto ) : ?>
						<?php echo ibdmar_moldura( $ibdmar_foto->ID, array( 'class' => 'ibdmar-photo-grid__img', 'sizes' => '(min-width: 1280px) 266px, (min-width: 768px) 33vw, 50vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( ! empty( $ibdmar_docs ) ) : ?>
		<section class="ibdmar-page-section">
			<div class="ibdmar-container">
				<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Documentos do evento', 'ibdmar' ); ?></h2>
				<div class="ibdmar-doc-list">
					<?php foreach ( $ibdmar_docs as $ibdmar_doc ) : ?>
						<?php $ibdmar_doc_arquivo = get_field( 'arquivo', $ibdmar_doc->ID ); ?>
						<?php if ( empty( $ibdmar_doc_arquivo ) ) { continue; } ?>
						<a href="<?php echo esc_url( $ibdmar_doc_arquivo['url'] ); ?>" class="ibdmar-doc-row" target="_blank" rel="noopener">
							<?php echo ibdmar_icon( 'file', array( 'size' => 22 ) ); ?>
							<div class="ibdmar-doc-row__body">
								<p class="ibdmar-doc-row__title"><?php echo esc_html( get_the_title( $ibdmar_doc ) ); ?></p>
								<p class="ibdmar-doc-row__meta">
									PDF · <?php echo esc_html( size_format( $ibdmar_doc_arquivo['filesize'] ) ); ?>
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
				<div class="ibdmar-evento-colab">
					<h2 class="ibdmar-page-section__title" style="text-align:left;"><?php esc_html_e( 'Colaborações Temporárias', 'ibdmar' ); ?></h2>
					<p class="ibdmar-evento-colab__lead"><?php esc_html_e( 'Parceiros e apoiadores deste congresso.', 'ibdmar' ); ?></p>
					<div class="ibdmar-evento-colab-grid">
						<?php foreach ( $ibdmar_colab as $ibdmar_c ) : ?>
							<div class="ibdmar-evento-colab-card">
								<?php if ( has_post_thumbnail( $ibdmar_c->ID ) ) : ?>
									<?php echo get_the_post_thumbnail( $ibdmar_c->ID, 'medium', array( 'class' => 'ibdmar-evento-colab-card__logo' ) ); ?>
								<?php else : ?>
									<span class="ibdmar-evento-colab-card__logo" aria-hidden="true"></span>
								<?php endif; ?>
								<span class="ibdmar-evento-colab-card__name"><?php echo esc_html( get_the_title( $ibdmar_c ) ); ?></span>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
endwhile;

get_footer();
