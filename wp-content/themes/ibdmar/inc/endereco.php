<?php
/**
 * Endereço institucional — fonte única para o rodapé e a página Instituto.
 *
 * O texto vem do campo ACF 'contato_endereco' da página Instituto (uma por
 * idioma, via Polylang), que a equipe já edita no painel. O rodapé lê o mesmo
 * campo, então mudar o endereço num lugar muda nos dois.
 *
 * O mapa (Google Maps) usa sempre o endereço em português: é o que o Google
 * geocodifica com o número exato. O OpenStreetMap foi descartado porque não
 * tem o número 628 da R. Álvares Maciel — o pino cairia só "na rua".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Endereço informado pelo Ranyer em 2026-09-28; usado se o campo estiver vazio. */
define( 'IBDMAR_ENDERECO_PADRAO', 'R. Álvares Maciel, 628 - Santa Efigênia, Belo Horizonte - MG' );

/**
 * ID da página Instituto (template page-instituto.php) em português.
 */
function ibdmar_pagina_instituto_id() {
	static $id = null;
	if ( null !== $id ) {
		return $id;
	}
	$paginas = get_posts(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_wp_page_template',
			'meta_value'  => 'page-instituto.php',
			'lang'        => '',
		)
	);
	$id = 0;
	foreach ( $paginas as $p ) {
		if ( ! function_exists( 'pll_get_post_language' ) || pll_default_language() === pll_get_post_language( $p ) ) {
			$id = (int) $p;
			break;
		}
	}
	if ( ! $id && $paginas ) {
		$id = (int) $paginas[0];
	}
	return $id;
}

/**
 * Endereço no idioma atual (cai para o português e, por fim, para o padrão).
 *
 * $idioma (slug do Polylang), 2026-10-29: para a newsletter
 * (inc/newsletter-envio.php), que monta o e-mail no idioma de cada inscrito
 * fora de uma página do site (WP-Cron, WP-CLI), onde não há idioma atual.
 *
 * @param string $idioma Slug do idioma; vazio = idioma atual.
 */
function ibdmar_endereco( $idioma = '' ) {
	$pt = ibdmar_pagina_instituto_id();
	if ( ! $pt || ! function_exists( 'get_field' ) ) {
		return IBDMAR_ENDERECO_PADRAO;
	}
	$atual = function_exists( 'pll_get_post' ) ? pll_get_post( $pt, (string) $idioma ) : $pt;
	foreach ( array_filter( array( $atual, $pt ) ) as $id ) {
		$valor = trim( (string) get_field( 'contato_endereco', $id ) );
		if ( '' !== $valor ) {
			return $valor;
		}
	}
	return IBDMAR_ENDERECO_PADRAO;
}

/**
 * Endereço em português, para o Google Maps.
 */
function ibdmar_endereco_mapa() {
	$pt    = ibdmar_pagina_instituto_id();
	$valor = ( $pt && function_exists( 'get_field' ) ) ? trim( (string) get_field( 'contato_endereco', $pt ) ) : '';
	return '' !== $valor ? $valor : IBDMAR_ENDERECO_PADRAO;
}

/** URL do mapa embutido (sem chave de API). */
function ibdmar_mapa_embed_url() {
	return 'https://www.google.com/maps?output=embed&q=' . rawurlencode( ibdmar_endereco_mapa() );
}

/** URL para abrir o endereço no Google Maps (app no celular). */
function ibdmar_mapa_link_url() {
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( ibdmar_endereco_mapa() );
}

/**
 * Caixa do mapa (rodapé e Fale Conosco da página Instituto). O <iframe> do
 * Google só é criado depois do aceite de cookies ou do clique em "Ver mapa"
 * (assets/js/mapa.js, LGPD) — até lá, só o botão.
 *
 * @param string $class Classe extra (variação de cor/tamanho do lugar).
 */
function ibdmar_mapa_html( $class = '' ) {
	ob_start();
	?>
	<div class="ibdmar-mapa<?php echo $class ? ' ' . esc_attr( $class ) : ''; ?>" data-ibdmar-mapa
		data-src="<?php echo esc_url( ibdmar_mapa_embed_url() ); ?>"
		data-title="<?php esc_attr_e( 'Mapa com a localização do IBDMAR', 'ibdmar' ); ?>">
		<button type="button" class="ibdmar-mapa__btn">
			<?php echo ibdmar_icon( 'map-pin', array( 'size' => 22 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="ibdmar-mapa__label"><?php esc_html_e( 'Ver mapa', 'ibdmar' ); ?></span>
			<span class="ibdmar-mapa__note"><?php esc_html_e( 'Carrega o Google Maps', 'ibdmar' ); ?></span>
		</button>
	</div>
	<?php
	return ob_get_clean();
}
