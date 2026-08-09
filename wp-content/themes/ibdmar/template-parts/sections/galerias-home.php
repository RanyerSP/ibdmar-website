<?php
/**
 * "Galerias IBDMAR" — Figma node 78:81. Tiles de largura variável (300/230/
 * 270/230/300) com legenda real (nomes dos congressos/encontros), mas sem
 * foto real ainda — Sprint 9 (Conteúdo WordPress) é quando as galerias reais
 * de cada evento (Eventos > Galeria, node 128:2) entram e estes 5 tiles
 * passam a linkar para elas.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_galerias = array(
	array( 'label' => __( 'XXXII Congresso · São Paulo (2025)', 'ibdmar' ), 'size' => 'lg' ),
	array( 'label' => __( 'XXXI Congresso · Brasília (2024)', 'ibdmar' ), 'size' => 'sm' ),
	array( 'label' => __( 'XIII Encontro · Montevidéu', 'ibdmar' ), 'size' => 'md' ),
	array( 'label' => __( 'XXX Congresso · Fortaleza (2023)', 'ibdmar' ), 'size' => 'sm' ),
	array( 'label' => __( 'XII Encontro · Buenos Aires (2023)', 'ibdmar' ), 'size' => 'lg' ),
);
?>
<section class="ibdmar-section-galerias">
	<div class="ibdmar-container">
		<h2 class="ibdmar-section-galerias__title"><?php esc_html_e( 'Galerias IBDMAR', 'ibdmar' ); ?></h2>

		<div class="ibdmar-gallery-tiles">
			<?php foreach ( $ibdmar_galerias as $ibdmar_galeria ) : ?>
				<a href="#" class="ibdmar-gallery-tile ibdmar-gallery-tile--<?php echo esc_attr( $ibdmar_galeria['size'] ); ?>">
					<span class="ibdmar-gallery-tile__label"><?php echo esc_html( $ibdmar_galeria['label'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
