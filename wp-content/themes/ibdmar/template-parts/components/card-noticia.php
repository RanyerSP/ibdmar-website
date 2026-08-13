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
			<?php echo get_the_post_thumbnail( $ibdmar_card_post, 'ibdmar-card' ); ?>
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
