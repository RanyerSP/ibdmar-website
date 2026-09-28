<?php
/**
 * Moldura de imagem inteira — componente único para toda imagem enviada pelo
 * painel (capa de notícia, congresso, galeria, Diretoria, livro, podcast…).
 *
 * Por que existe (2026-09-28, pedido do Ranyer): as caixas do site têm
 * proporção fixa (464x180, 260x160, 342x220…) e as imagens reais não — em
 * homolog, 11 das 14 capas de notícia eram quadradas ou cartazes verticais
 * de WhatsApp (4:5). Com object-fit:cover, uma quadrada perdia ~61% da altura
 * e um cartaz ~69%, justamente onde fica o título da arte.
 *
 * Como resolve:
 *  - A caixa mantém a proporção dela (a grade continua alinhada).
 *  - A imagem aparece INTEIRA (object-fit:contain), centralizada.
 *  - A sobra é preenchida pela própria imagem, ampliada e desfocada — não
 *    por faixa de cor sólida, que foi o que pareceu "estranho" no card de
 *    podcast em 2026-08-29.
 *  - Nitidez: a fonte é sempre um tamanho SEM corte ('large' + srcset com
 *    todos os tamanhos de mesma proporção), com `sizes` real de cada
 *    componente, para o navegador escolher a versão 2x em tela retina.
 *  - Nunca amplia além do tamanho real do arquivo: imagem pequena aparece
 *    menor e nítida, com o desfocado em volta, em vez de esticada e borrada.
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
 *   @type string $ratio   Proporção da caixa, ex.: '3/2'. Vazio = a caixa
 *                         ocupa 100% do pai (quando o pai já tem altura).
 *   @type string $sizes   Atributo sizes do <img> (largura real exibida).
 *   @type string $class   Classes extras na moldura.
 *   @type string $alt     Texto alternativo. Padrão: o alt do anexo.
 *   @type string $variant '' ou 'pad' (respiro em volta — capa de livro).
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
			'variant' => '',
			'loading' => 'lazy',
		)
	);

	$full = wp_get_attachment_image_src( $attachment_id, 'full' );
	// Fundo desfocado: 'medium' (até 300px, sem corte). Desfocado, qualquer
	// tamanho maior só custaria bytes; 'thumbnail' não serve porque é um
	// quadrado cortado e mudaria as cores da borda.
	$fundo = wp_get_attachment_image_url( $attachment_id, 'medium' );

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

	// Imagem com fundo transparente (logo em PNG): o desfocado apareceria
	// ATRAVÉS das áreas transparentes e borraria a própria imagem. Nesses
	// casos a sobra vira um fundo claro liso, como já é nas logos.
	if ( ibdmar_imagem_tem_transparencia( $attachment_id ) ) {
		$fundo          = '';
		$args['class'] .= ' ibdmar-moldura--solida';
	}

	return ibdmar_moldura_html( $img, $fundo, $args );
}

/**
 * A imagem tem transparência de verdade? Calculado uma vez por anexo (amostra
 * de até 48x48 pontos da versão 'medium') e guardado no próprio anexo.
 * JPEG nunca tem; sem GD no servidor, assume que não tem (fica o desfocado).
 */
function ibdmar_imagem_tem_transparencia( $attachment_id ) {
	$cache = get_post_meta( $attachment_id, '_ibdmar_transparente', true );
	if ( '' !== $cache ) {
		return '1' === $cache;
	}

	$tem  = false;
	$mime = get_post_mime_type( $attachment_id );
	if ( in_array( $mime, array( 'image/png', 'image/webp', 'image/gif' ), true ) && function_exists( 'imagecreatefromstring' ) ) {
		$arquivo = get_attached_file( $attachment_id );
		$meta    = wp_get_attachment_metadata( $attachment_id );
		if ( $arquivo && ! empty( $meta['sizes']['medium']['file'] ) ) {
			$arquivo = path_join( dirname( $arquivo ), $meta['sizes']['medium']['file'] );
		}
		$gd = ( $arquivo && is_readable( $arquivo ) ) ? @imagecreatefromstring( (string) file_get_contents( $arquivo ) ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $gd ) {
			if ( ! imageistruecolor( $gd ) ) {
				imagepalettetotruecolor( $gd );
			}
			$w       = imagesx( $gd );
			$h       = imagesy( $gd );
			$passo_x = max( 1, (int) floor( $w / 48 ) );
			$passo_y = max( 1, (int) floor( $h / 48 ) );
			$total   = 0;
			$vazados = 0;
			for ( $y = 0; $y < $h; $y += $passo_y ) {
				for ( $x = 0; $x < $w; $x += $passo_x ) {
					++$total;
					// Alfa do GD: 0 = opaco, 127 = totalmente transparente.
					if ( ( ( imagecolorat( $gd, $x, $y ) >> 24 ) & 0x7F ) > 8 ) {
						++$vazados;
					}
				}
			}
			imagedestroy( $gd );
			// Mais de 1% dos pontos vazados: não é só anti-aliasing de borda.
			$tem = $total && ( $vazados / $total ) > 0.01;
		}
	}

	update_post_meta( $attachment_id, '_ibdmar_transparente', $tem ? '1' : '0' );
	return $tem;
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
			'variant' => '',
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

	return ibdmar_moldura_html( $img, $url, $args );
}

/**
 * Casca comum: <span> com a proporção e o fundo desfocado em variáveis CSS.
 * <span> (não <div>) porque a moldura entra dentro de <a> em vários cards.
 */
function ibdmar_moldura_html( $img, $fundo, $args ) {
	$classes = 'ibdmar-moldura';
	if ( 'pad' === $args['variant'] ) {
		$classes .= ' ibdmar-moldura--pad';
	}
	if ( $args['class'] ) {
		$classes .= ' ' . $args['class'];
	}

	$estilo = array();
	if ( $args['ratio'] ) {
		$estilo[] = '--ibdmar-moldura-ratio:' . preg_replace( '#[^0-9./ ]#', '', $args['ratio'] );
	}
	if ( $fundo ) {
		$estilo[] = "--ibdmar-moldura-fundo:url('" . esc_url( $fundo ) . "')";
	}

	return sprintf(
		'<span class="%s"%s%s>%s</span>',
		esc_attr( $classes ),
		$args['ratio'] ? ' data-ratio' : '',
		$estilo ? ' style="' . esc_attr( implode( ';', $estilo ) ) . '"' : '',
		$img
	);
}
