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
?>
<article class="ibdmar-card-noticia">
	<a href="<?php echo esc_url( get_permalink( $ibdmar_card_post ) ); ?>" class="ibdmar-card-noticia__media">
		<?php if ( has_post_thumbnail( $ibdmar_card_post ) ) : ?>
			<?php
			// Fotos de pauta normais são horizontais e o corte centralizado (padrão)
			// funciona bem com o tamanho 'ibdmar-card' (464x180, corte duro no
			// upload). Artes/pôsteres verticais (comuns quando a imagem vem de
			// divulgação no WhatsApp) têm o título perto do topo — o corte duro
			// de 'ibdmar-card' já descarta esse pixel no arquivo gerado, então
			// nenhum CSS alcança de volta. Pra esses casos, usa 'large' (sem
			// corte, arquivo já existe pra qualquer mídia) e deixa o
			// object-fit:cover + object-position:top da CSS cortar no
			// navegador, com a imagem inteira disponível pra escolher de onde.
			$ibdmar_card_thumb_size = 'ibdmar-card';
			$ibdmar_card_portrait   = false;
			$ibdmar_card_thumb_id   = get_post_thumbnail_id( $ibdmar_card_post );
			$ibdmar_card_thumb_full = $ibdmar_card_thumb_id ? wp_get_attachment_image_src( $ibdmar_card_thumb_id, 'full' ) : false;
			if ( $ibdmar_card_thumb_full && $ibdmar_card_thumb_full[2] > $ibdmar_card_thumb_full[1] ) {
				$ibdmar_card_thumb_size = 'large';
				$ibdmar_card_portrait   = true;
			}
			$ibdmar_card_thumb_classes = 'attachment-' . $ibdmar_card_thumb_size . ' size-' . $ibdmar_card_thumb_size . ' wp-post-image';
			if ( $ibdmar_card_portrait ) {
				$ibdmar_card_thumb_classes .= ' ibdmar-card-noticia__media-img--portrait';
			}
			echo get_the_post_thumbnail( $ibdmar_card_post, $ibdmar_card_thumb_size, array( 'class' => $ibdmar_card_thumb_classes ) );
			?>
		<?php else : ?>
			<span class="ibdmar-card-noticia__media-placeholder" aria-hidden="true"></span>
		<?php endif; ?>
	</a>
	<div class="ibdmar-card-noticia__body">
		<p class="ibdmar-card-noticia__date"><?php echo esc_html( get_the_date( '', $ibdmar_card_post ) ); ?></p>
		<h3 class="ibdmar-card-noticia__title">
			<a href="<?php echo esc_url( get_permalink( $ibdmar_card_post ) ); ?>"><?php echo esc_html( get_the_title( $ibdmar_card_post ) ); ?></a>
		</h3>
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
