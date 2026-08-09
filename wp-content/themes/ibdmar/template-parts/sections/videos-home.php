<?php
/**
 * "Vídeos" — Figma node 78:39. Textos do canal e títulos dos vídeos são
 * reais (vêm do Figma), mas SEM link/embed de verdade: o canal do YouTube
 * ainda não foi confirmado pelo Ranyer (pendência aberta, ver memória do
 * projeto) — não inventar ID de vídeo nem URL de canal. Quando o link vier,
 * trocar o href="#" pelo canal real e, se fizer sentido, os 4 vídeos por uma
 * consulta real (API do YouTube ou CPT próprio).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_videos = array(
	array( 'title' => __( 'Abertura do Congresso IBDMar 2024', 'ibdmar' ), 'source' => 'IBDMar | BILOS' ),
	array( 'title' => __( 'Painel: Direito do Mar e Amazônia Azul', 'ibdmar' ), 'source' => 'IBDMar | BILOS' ),
	array( 'title' => __( 'Entrevista — Marotta Rangel', 'ibdmar' ), 'source' => 'Ao Mar! Podcast' ),
	array( 'title' => __( 'LACJLOS: chamada de submissões', 'ibdmar' ), 'source' => 'IBDMar | BILOS' ),
);
?>
<section class="ibdmar-section-videos">
	<div class="ibdmar-container">
		<div class="ibdmar-section-videos__channel">
			<div class="ibdmar-section-videos__channel-info">
				<img
					src="<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/logo-chip.png' ); ?>"
					alt="" width="48" height="48"
				>
				<div>
					<p class="ibdmar-section-videos__channel-name">IBDMAR BILOS</p>
					<p class="ibdmar-section-videos__channel-meta">
						<?php esc_html_e( '@ibdmar_bilos · 800 inscritos · 46 vídeos · Canal oficial do IBDMAR', 'ibdmar' ); ?>
					</p>
				</div>
			</div>
			<a href="#" class="ibdmar-btn ibdmar-btn--primary"><?php esc_html_e( 'Inscreva-se', 'ibdmar' ); ?></a>
		</div>

		<div class="ibdmar-section-videos__carousel">
			<?php foreach ( $ibdmar_videos as $ibdmar_video ) : ?>
				<a href="#" class="ibdmar-video-card">
					<span class="ibdmar-video-card__thumb">
						<span class="ibdmar-video-card__play"><?php echo ibdmar_icon( 'play', array( 'size' => 20 ) ); ?></span>
					</span>
					<span class="ibdmar-video-card__title"><?php echo esc_html( $ibdmar_video['title'] ); ?></span>
					<span class="ibdmar-video-card__source"><?php echo esc_html( $ibdmar_video['source'] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
