<?php
/**
 * Moldura de imagem inteira — componente único para toda imagem enviada pelo
 * painel (capa de notícia, congresso, galeria, Diretoria, livro, podcast…).
 *
 * Por que existe (2026-09-28, pedido do Ranyer): as caixas do site tinham
 * proporção fixa (464x180, 260x160, 342x220…) e as imagens reais não — em
 * homolog, 17 das 20 capas de notícia são quadradas ou cartazes 4:5 de
 * Instagram. Com object-fit:cover, uma quadrada perdia ~61% da altura, bem
 * onde fica o título da arte.
 *
 * Como resolve:
 *  - Cada caixa tem a proporção do conteúdo que ela recebe de verdade
 *    (notícia 1:1, livro 2:3, podcast 1:1, vídeo 16:9, fotos 3:2 — ver o guia
 *    "Padrão de imagens"). Com o padrão seguido, a imagem ocupa a caixa toda.
 *  - Fora do padrão, a imagem aparece INTEIRA (object-fit:contain),
 *    centralizada, e a sobra é só a cor clara da própria caixa. Uma primeira
 *    versão preenchia a sobra com a imagem desfocada; o Ranyer preferiu sem
 *    esse fundo (2026-09-28), e com a caixa na proporção certa a sobra é
 *    pequena ou nenhuma.
 *  - Nitidez: a fonte é sempre um tamanho SEM corte ('large' + srcset com
 *    todos os tamanhos de mesma proporção), com `sizes` real de cada
 *    componente, para o navegador escolher a versão 2x em tela retina.
 *  - Nunca amplia além do tamanho real do arquivo: imagem pequena aparece
 *    menor e nítida, em vez de esticada e borrada.
 *
 * O painel (template-parts/admin/campo-midia.php + admin-upload-preview.js)
 * desenha a pré-visualização com as MESMAS classes (assets/css/moldura.css),
 * então o que a pessoa vê ao escolher o arquivo é o que o site mostra.
 *
 * Fora deste componente, de propósito: fundos dos heroes (arte decorativa do
 * tema, com texto por cima) e retratos/avatares em círculo (um círculo corta
 * os cantos de qualquer retângulo; o rosto inteiro num círculo de 48px
 * ficaria minúsculo).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Monta a moldura para um anexo do WordPress.
 *
 * @param int   $attachment_id ID do anexo.
 * @param array $args {
 *   @type string $ratio   Proporção da caixa, ex.: '1/1'. Vazio = a caixa
 *                         ocupa 100% do pai (quando o pai já tem altura).
 *   @type string $sizes   Atributo sizes do <img> (largura real exibida).
 *   @type string $class   Classes extras na moldura.
 *   @type string $alt     Texto alternativo. Padrão: o alt do anexo.
 *   @type string $loading 'lazy' (padrão) ou 'eager'.
 * }
 * @return string HTML, ou '' se o anexo não for uma imagem.
 */
function ibdmar_moldura( $attachment_id, $args = array() ) {
	$attachment_id = (int) $attachment_id;
	if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
		return '';
	}

	$args = wp_parse_args(
		$args,
		array(
			'ratio'   => '',
			'sizes'   => '100vw',
			'class'   => '',
			'alt'     => null,
			'loading' => 'lazy',
		)
	);

	$full = wp_get_attachment_image_src( $attachment_id, 'full' );

	$img_attrs = array(
		'class'    => 'ibdmar-moldura__img',
		'sizes'    => $args['sizes'],
		'loading'  => $args['loading'],
		'decoding' => 'async',
	);
	if ( null !== $args['alt'] ) {
		$img_attrs['alt'] = $args['alt'];
	}
	if ( $full ) {
		// Teto = tamanho real do arquivo (em px CSS): não estica além dele.
		$img_attrs['style'] = sprintf( 'max-width:%dpx;max-height:%dpx;', (int) $full[1], (int) $full[2] );
	}

	$img = wp_get_attachment_image( $attachment_id, 'large', false, $img_attrs );

	return ibdmar_moldura_html( $img, $args );
}

/**
 * Moldura para uma imagem que não é anexo (ex.: capa do Spotify, arquivo do
 * próprio tema). Sem srcset — a fonte é única.
 *
 * @param string $url  URL da imagem.
 * @param array  $args Mesmos de ibdmar_moldura(), mais 'width'/'height' do
 *                     arquivo quando conhecidos (teto de ampliação).
 */
function ibdmar_moldura_url( $url, $args = array() ) {
	if ( ! $url ) {
		return '';
	}
	$args = wp_parse_args(
		$args,
		array(
			'ratio'   => '',
			'class'   => '',
			'alt'     => '',
			'loading' => 'lazy',
			'width'   => 0,
			'height'  => 0,
		)
	);

	$estilo = ( $args['width'] && $args['height'] )
		? sprintf( ' style="max-width:%dpx;max-height:%dpx;"', (int) $args['width'], (int) $args['height'] )
		: '';

	$img = sprintf(
		'<img src="%s" alt="%s" class="ibdmar-moldura__img" loading="%s" decoding="async"%s>',
		esc_url( $url ),
		esc_attr( $args['alt'] ),
		esc_attr( $args['loading'] ),
		$estilo
	);

	return ibdmar_moldura_html( $img, $args );
}

/**
 * Casca comum: <span> com a proporção em variável CSS.
 * <span> (não <div>) porque a moldura entra dentro de <a> em vários cards.
 */
function ibdmar_moldura_html( $img, $args ) {
	$classes = 'ibdmar-moldura' . ( $args['class'] ? ' ' . $args['class'] : '' );
	$ratio   = $args['ratio'] ? preg_replace( '#[^0-9./ ]#', '', $args['ratio'] ) : '';

	return sprintf(
		'<span class="%s"%s>%s</span>',
		esc_attr( $classes ),
		$ratio ? ' data-ratio style="' . esc_attr( '--ibdmar-moldura-ratio:' . $ratio ) . '"' : '',
		$img
	);
}
