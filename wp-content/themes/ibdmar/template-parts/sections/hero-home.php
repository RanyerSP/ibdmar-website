<?php
/**
 * Hero da Home — Figma node 74:58. Foto real (mar + barco) recortada do
 * screenshot do Figma (já com o escurecimento/scrim aplicado na própria
 * imagem) + textos reais do design. Sem CTA/carrossel nesta versão: o frame
 * desktop não tem nenhum dos dois — isso só aparece no redesenho de
 * tablet/mobile (node 160:58), que fica para o Sprint 7.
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
