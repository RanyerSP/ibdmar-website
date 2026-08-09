<?php
/**
 * Hero da Home — Figma node 74:58. Textos reais do design. Sem CTA/carrossel
 * nesta versão: o frame desktop não tem nenhum dos dois — isso só aparece no
 * redesenho de tablet/mobile (node 160:58), que fica para o Sprint 7.
 *
 * A causa real do "texto duplicado" (2026-08-09): a primeira versão de
 * hero-home.jpg era um screenshot do frame JÁ COM o texto do Figma
 * renderizado dentro da própria imagem — então o texto real em HTML ficava
 * sobreposto ao texto "assado" nos pixels, cada um com fonte/posição
 * ligeiramente diferentes, parecendo duplicado. Corrigido extraindo a foto
 * original (download_assets → rawImages, sem nenhuma camada de texto),
 * recortando na mesma proporção do banner e reaplicando o escurecimento por
 * cima via PIL — sem depender do render do Figma compor o texto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="ibdmar-hero" style="background-image: url('<?php echo esc_url( IBDMAR_THEME_URI . '/assets/images/hero-home.jpg' ); ?>');">
	<div class="ibdmar-container ibdmar-hero__inner">
		<p class="ibdmar-hero__kicker"><?php esc_html_e( 'Direito do Mar · Pesquisa · Diplomacia', 'ibdmar' ); ?></p>
		<p class="ibdmar-hero__subtitle"><?php esc_html_e( 'Pelos oceanos do Brasil e do mundo, conhecimento que navega.', 'ibdmar' ); ?></p>
		<p class="ibdmar-hero__body">
			<?php esc_html_e( 'Há mais de duas décadas, o IBDMar produz e divulga pesquisas, congrega especialistas e promove o diálogo institucional sobre o Direito do Mar — pilar da soberania, da sustentabilidade e da cooperação internacional.', 'ibdmar' ); ?>
		</p>
	</div>
</section>
