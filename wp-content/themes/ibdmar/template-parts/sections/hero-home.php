<?php
/**
 * Hero da Home — Figma node 74:58. Textos reais do design. Sem CTA/carrossel
 * nesta versão: o frame desktop não tem nenhum dos dois — isso só aparece no
 * redesenho de tablet/mobile (node 160:58), que fica para o Sprint 7.
 *
 * A foto real (mar + barco) foi retirada temporariamente em 2026-08-09: texto
 * sobre essa imagem específica dispara um bug de renderização (texto
 * duplicado/embaralhado) confirmado no navegador real do Ranyer, isolado via
 * página de teste fora do WordPress — é bug de GPU/Chrome nessa máquina, não
 * do tema (ver memória do projeto). Fundo trocado para cor sólida da marca
 * até haver uma solução. Reverter para a foto assim que resolvido.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="ibdmar-hero">
	<div class="ibdmar-container ibdmar-hero__inner">
		<p class="ibdmar-hero__kicker"><?php esc_html_e( 'Direito do Mar · Pesquisa · Diplomacia', 'ibdmar' ); ?></p>
		<p class="ibdmar-hero__subtitle"><?php esc_html_e( 'Pelos oceanos do Brasil e do mundo, conhecimento que navega.', 'ibdmar' ); ?></p>
		<p class="ibdmar-hero__body">
			<?php esc_html_e( 'Há mais de duas décadas, o IBDMar produz e divulga pesquisas, congrega especialistas e promove o diálogo institucional sobre o Direito do Mar — pilar da soberania, da sustentabilidade e da cooperação internacional.', 'ibdmar' ); ?>
		</p>
	</div>
</section>
