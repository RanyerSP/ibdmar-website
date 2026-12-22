<?php
/**
 * Componente "Card de Notícia" — Figma node 78:7 (Home · Sec Últimas Notícias).
 * Espera receber $args['post'] (WP_Post). Reutilizável na Home e, no Sprint 5,
 * na listagem de Notícias.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ibdmar_card_post = $args['post'] ?? null;
if ( ! $ibdmar_card_post instanceof WP_Post ) {
	return;
}
// 2026-10-21 (acessibilidade): nível do título do card. Padrão h3 (Home e
// "Notícias relacionadas" já têm um h2 acima); a listagem de Notícias passa
// 2, porque lá o card vem logo abaixo do h1 do hero. O visual não muda: o
// CSS (.ibdmar-card-noticia__title em home.css) define a fonte pela classe.
$ibdmar_card_heading = ( isset( $args['heading_level'] ) && 2 === (int) $args['heading_level'] ) ? 'h2' : 'h3';
?>
<article class="ibdmar-card-noticia">
	<?php
	// 2026-10-21 (acessibilidade): o link da imagem repete o do título (mesmo
	// destino) e, com a imagem de alt vazio, não tinha nome nenhum — leitor
	// de tela anunciava "link" sem texto. Sai da ordem do Tab e da árvore de
	// acessibilidade; o clique com mouse/toque continua funcionando.
	?>
	<a href="<?php echo esc_url( get_permalink( $ibdmar_card_post ) ); ?>" class="ibdmar-card-noticia__media" aria-hidden="true" tabindex="-1">
		<?php if ( has_post_thumbnail( $ibdmar_card_post ) ) : ?>
			<?php
			// Caixa 4:5, o formato dos cartazes de Instagram que o Instituto
			// publica (as capas mais recentes são todas assim): o card tem a
			// largura da imagem, sem sobra. A imagem aparece sempre inteira
			// (inc/moldura.php); uma quadrada fica com faixa clara fina em
			// cima e embaixo. Substitui o corte 464x180 + tratamento especial de
			// pôster vertical (PRs #17/#18): nenhuma posição de corte numa faixa
			// tão baixa mostrava o cartaz inteiro.
			// sizes: 3 colunas de 768px pra cima (até 464px com o container
			// cheio de 1440), 1 coluna no celular — ver .ibdmar-cards-noticias.
			echo ibdmar_moldura( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				get_post_thumbnail_id( $ibdmar_card_post ),
				array(
					'ratio' => '4/5',
					'sizes' => '(min-width: 768px) 360px, calc(100vw - 32px)',
					'alt'   => '',
				)
			);
			?>
		<?php else : ?>
			<span class="ibdmar-card-noticia__media-placeholder" aria-hidden="true"></span>
		<?php endif; ?>
	</a>
	<div class="ibdmar-card-noticia__body">
		<p class="ibdmar-card-noticia__date"><?php echo esc_html( ibdmar_data_publicacao( $ibdmar_card_post ) ); ?></p>
		<<?php echo $ibdmar_card_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 'h2' ou 'h3', fixo acima. ?> class="ibdmar-card-noticia__title">
			<a href="<?php echo esc_url( get_permalink( $ibdmar_card_post ) ); ?>"><?php echo esc_html( get_the_title( $ibdmar_card_post ) ); ?></a>
		</<?php echo $ibdmar_card_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php
		// 'resumo' é o campo real do backend (mu-plugin do Marcelo, CPT
		// 'noticia') pensado pra isso — usa quando existir, senão cai pro
		// resumo automático do WP (mantém o componente genérico pra outros
		// post types que não têm esse campo).
		$ibdmar_card_resumo = function_exists( 'get_field' ) ? get_field( 'resumo', $ibdmar_card_post->ID ) : '';
		$ibdmar_card_resumo = $ibdmar_card_resumo ? $ibdmar_card_resumo : get_the_excerpt( $ibdmar_card_post );
		?>
		<p class="ibdmar-card-noticia__excerpt"><?php echo esc_html( wp_trim_words( $ibdmar_card_resumo, 20 ) ); ?></p>
		<a href="<?php echo esc_url( get_permalink( $ibdmar_card_post ) ); ?>" class="ibdmar-card-noticia__arrow" aria-label="<?php esc_attr_e( 'Ler notícia completa', 'ibdmar' ); ?>">
			<?php echo ibdmar_icon( 'arrow-right', array( 'size' => 20 ) ); ?>
		</a>
	</div>
</article>
