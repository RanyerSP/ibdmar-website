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
 *
 * Bug real encontrado 2026-08-27 (relatado pelo Ranyer testando no celular
 * de verdade, no Hostinger): o escurecimento acima foi calibrado pro recorte
 * do desktop (proporção bem larga). No mobile o hero fica bem mais baixo e
 * estreito (240px de altura, ver home.css) e o `background-size:cover`
 * recorta uma fatia bem diferente da mesma foto — sobra uma faixa mais clara
 * (linha d'água/céu) atrás do parágrafo, texto quase ilegível. Corrigido com
 * um overlay via CSS (ver --ibdmar-hero-bg em home.css), que escurece de
 * forma uniforme independente de qual pedaço da foto o cover mostrar em cada
 * breakpoint — não depende mais de recorte calibrado manualmente na imagem.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="ibdmar-hero" style="<?php echo ibdmar_hero_bg_style( 'hero-home.jpg' ); ?>">
	<div class="ibdmar-container ibdmar-hero__inner">
		<p class="ibdmar-hero__kicker"><?php esc_html_e( 'Direito do Mar · Pesquisa · Diplomacia', 'ibdmar' ); ?></p>
		<?php
		/**
		 * 2026-09-29 (acessibilidade/SEO): esta frase era um <p> e a Home
		 * inteira não tinha NENHUM <h1> — nem aqui nem nas seções abaixo.
		 * Isso é um problema real em duas frentes:
		 *  - quem navega com leitor de tela pula de título em título (tecla H);
		 *    sem H1 a página não anuncia do que ela trata, e a primeira parada
		 *    era "Últimas Notícias", lá embaixo;
		 *  - o Google usa o H1 como o título do assunto da página. Sem ele, a
		 *    página mais importante do site ficava sem essa sinalização.
		 * Virou <h1> mantendo a MESMA classe: .ibdmar-hero__subtitle já define
		 * font/color/margin (ver home.css) e classe vence seletor de elemento
		 * na cascata do CSS — ou seja, nada muda visualmente, só o significado
		 * do elemento para quem lê o HTML (leitor de tela e buscador).
		 */
		?>
		<h1 class="ibdmar-hero__subtitle"><?php esc_html_e( 'Pelos oceanos do Brasil e do mundo, conhecimento que navega.', 'ibdmar' ); ?></h1>
		<p class="ibdmar-hero__body">
			<?php esc_html_e( 'Há mais de duas décadas, o IBDMAR produz e divulga pesquisas, congrega especialistas e promove o diálogo institucional sobre o Direito do Mar — pilar da soberania, da sustentabilidade e da cooperação internacional.', 'ibdmar' ); ?>
		</p>
	</div>
</section>
