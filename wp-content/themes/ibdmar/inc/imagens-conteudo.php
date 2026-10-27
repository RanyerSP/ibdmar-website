<?php
/**
 * Imagens do texto que vieram do Drupal: srcset, sizes e carregamento
 * preguiçoso como as enviadas pelo WordPress (2026-10-27).
 *
 * O PROBLEMA
 *
 * O WordPress só otimiza uma <img> do texto (wp_filter_content_tags(), no
 * the_content com prioridade 12) quando ela tem a classe wp-image-<ID>, que
 * diz de qual anexo da Mídia ela é. As notícias importadas do Drupal têm
 * <img src=".../uploads/...png"> sem essa classe: o WordPress não sabe que é
 * um anexo, não põe srcset nem sizes, nem width/height (sem os dois ele
 * também não põe loading="lazy"). O navegador baixava o PNG original, de
 * 1 a 1,9 MB, até no celular, e todas as imagens da notícia já na abertura.
 *
 * COMO RESOLVE
 *
 * Este filtro roda logo antes (prioridade 11). Para cada <img> sem
 * wp-image-<ID> e sem srcset, cujo endereço está na pasta de uploads DESTE
 * site, acha o anexo (attachment_url_to_postid(), tirando o sufixo -LxA de
 * um tamanho gerado e tentando o -scaled das imagens grandes) e acrescenta:
 *   - a classe wp-image-<ID>, para o WordPress fazer o resto (srcset, sizes,
 *     loading, decoding) no filtro dele;
 *   - width e height do arquivo, quando faltam (com só um dos dois, o outro
 *     sai na mesma proporção);
 *   - nas telas de artigo (notícia e as que usam single.php), um sizes com a
 *     largura real da coluna de texto: o sizes padrão do WordPress diz "a
 *     largura da tela, até a largura do arquivo", e num computador o
 *     navegador baixaria a versão de 1536px para uma coluna de 732px.
 * Imagem que é o original de um anexo "-scaled" (o WordPress reduz para
 * 2560px o que é maior que isso, e o anexo passa a ser a cópia reduzida)
 * passa a apontar para a cópia reduzida: o original não entra no srcset, e
 * sem apontar para um arquivo do anexo o WordPress não monta o srcset.
 *
 * Nada muda no banco: é só na hora de mostrar. Imagem de outro site, ou que
 * não é anexo da Mídia, fica como está. Cada endereço é procurado uma vez
 * por pedido.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'the_content', 'ibdmar_imagens_conteudo', 11 );

/**
 * @param string $html Texto do post.
 * @return string
 */
function ibdmar_imagens_conteudo( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, '<img' ) ) {
		return $html;
	}

	$novo = preg_replace_callback( '/<img\s[^>]+>/i', 'ibdmar_imagens_conteudo_tag', $html );

	return null === $novo ? $html : $novo;
}

/**
 * Uma <img>.
 *
 * @param array $achado Resultado do preg_replace_callback().
 * @return string
 */
function ibdmar_imagens_conteudo_tag( $achado ) {
	$tag = $achado[0];

	if ( preg_match( '/\bwp-image-\d+\b/i', $tag ) || preg_match( '/\ssrcset\s*=/i', $tag ) ) {
		return $tag;
	}
	if ( ! preg_match( '/\ssrc\s*=\s*(["\'])(.*?)\1/is', $tag, $src ) ) {
		return $tag;
	}

	$url      = html_entity_decode( trim( $src[2] ), ENT_QUOTES, 'UTF-8' );
	$relativo = ibdmar_imagens_conteudo_relativo( $url );
	if ( '' === $relativo ) {
		return $tag;
	}

	$id = ibdmar_imagens_conteudo_anexo( $relativo );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		return $tag;
	}
	$meta = wp_get_attachment_metadata( $id );
	if ( ! is_array( $meta ) || empty( $meta['width'] ) || empty( $meta['height'] ) ) {
		return $tag;
	}

	// O original de um anexo -scaled vira a cópia reduzida (ver o topo).
	$url_final = $url;
	if ( ! empty( $meta['original_image'] ) && wp_basename( $relativo ) === $meta['original_image'] ) {
		$url_final = (string) wp_get_attachment_url( $id );
	}

	// src="..." com aspas duplas, que é o que o WordPress lê para montar o
	// srcset (aspas simples ele não reconhece). Fora isso e a troca pela
	// cópia reduzida, o src fica como veio.
	if ( $url_final !== $url || '"' !== $src[1] ) {
		$tag = str_replace( $src[0], ' src="' . esc_url( $url_final ) . '"', $tag );
	}

	// Classe do anexo.
	if ( preg_match( '/\sclass\s*=\s*(["\'])(.*?)\1/is', $tag, $classe ) ) {
		$tag = str_replace( $classe[0], ' class="' . esc_attr( trim( $classe[2] . ' wp-image-' . $id ) ) . '"', $tag );
	} else {
		$tag = preg_replace( '/^<img\s/i', '<img class="wp-image-' . $id . '" ', $tag );
	}

	// Largura e altura do arquivo para o qual o src aponta (a função compara
	// só o nome do arquivo; o caminho decodificado bate com o da Mídia).
	$dimensoes = wp_image_src_get_dimensions( $url_final !== $url ? $url_final : $relativo, $meta, $id );
	$largura   = preg_match( '/\swidth\s*=\s*["\']?(\d+)["\']?(?=[\s>\/])/i', $tag, $l ) ? (int) $l[1] : 0;
	$altura    = preg_match( '/\sheight\s*=\s*["\']?(\d+)["\']?(?=[\s>\/])/i', $tag, $a ) ? (int) $a[1] : 0;
	$tem_l     = (bool) preg_match( '/\swidth\s*=/i', $tag );
	$tem_a     = (bool) preg_match( '/\sheight\s*=/i', $tag );
	if ( $dimensoes && ! $tem_l && ! $tem_a ) {
		list( $largura, $altura ) = $dimensoes;
		$tag = preg_replace( '/^<img\s/i', sprintf( '<img width="%d" height="%d" ', $largura, $altura ), $tag );
	} elseif ( $dimensoes && $largura && ! $tem_a ) {
		$altura = (int) round( $largura * $dimensoes[1] / $dimensoes[0] );
		$tag    = preg_replace( '/^<img\s/i', sprintf( '<img height="%d" ', $altura ), $tag );
	} elseif ( $dimensoes && $altura && ! $tem_l ) {
		$largura = (int) round( $altura * $dimensoes[0] / $dimensoes[1] );
		$tag     = preg_replace( '/^<img\s/i', sprintf( '<img width="%d" ', $largura ), $tag );
	}

	// sizes com a largura da coluna, nas telas de artigo.
	$coluna = ibdmar_imagens_conteudo_coluna();
	if ( $coluna && $largura && ! preg_match( '/\ssizes\s*=/i', $tag ) ) {
		$mostrada = min( $largura, $coluna['largura'] );
		$tag      = preg_replace(
			'/^<img\s/i',
			sprintf( '<img sizes="(max-width: %1$dpx) calc(100vw - %2$dpx), %3$dpx" ', $mostrada + $coluna['folga'], $coluna['folga'], $mostrada ),
			$tag
		);
	}

	return $tag;
}

/**
 * Caminho do arquivo dentro da pasta de uploads (ex.: "2025/03/foto.png"),
 * se o endereço é de uploads deste site; '' se não é.
 *
 * Vale endereço completo (com o domínio deste site, em http ou https, com
 * ou sem "www."), sem protocolo ("//dominio/...") e sem domínio
 * ("/wp-content/uploads/..."). Outro domínio fica de fora: o arquivo pode
 * não ser o mesmo.
 *
 * @param string $url Endereço do src.
 * @return string
 */
function ibdmar_imagens_conteudo_relativo( $url ) {
	static $base = null;
	if ( null === $base ) {
		$uploads = wp_get_upload_dir();
		$hosts   = array();
		foreach ( array( home_url(), site_url(), $uploads['baseurl'] ) as $endereco ) {
			$host = wp_parse_url( $endereco, PHP_URL_HOST );
			if ( $host ) {
				$hosts[] = preg_replace( '/^www\./', '', strtolower( $host ) );
			}
		}
		$base = array(
			'caminho' => trailingslashit( (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH ) ),
			'hosts'   => array_unique( $hosts ),
		);
	}

	if ( '' === $url || 0 === strpos( $url, 'data:' ) ) {
		return '';
	}
	$partes = wp_parse_url( $url );
	if ( ! $partes || empty( $partes['path'] ) ) {
		return '';
	}
	if ( ! empty( $partes['host'] ) && ! in_array( preg_replace( '/^www\./', '', strtolower( $partes['host'] ) ), $base['hosts'], true ) ) {
		return '';
	}

	$caminho = '/' . ltrim( rawurldecode( $partes['path'] ), '/' );
	if ( 0 !== strpos( $caminho, $base['caminho'] ) ) {
		return '';
	}

	return substr( $caminho, strlen( $base['caminho'] ) );
}

/**
 * ID do anexo de um arquivo de uploads, ou 0. O arquivo pode ser um dos
 * tamanhos gerados ("foto-1024x768.png") ou o original de um anexo -scaled
 * ("foto.png", com o anexo em "foto-scaled.png"). Guardado por pedido: a
 * mesma imagem aparece no texto e, às vezes, no resumo.
 *
 * @param string $relativo Caminho dentro de uploads.
 * @return int
 */
function ibdmar_imagens_conteudo_anexo( $relativo ) {
	static $ids = array();
	if ( isset( $ids[ $relativo ] ) ) {
		return $ids[ $relativo ];
	}

	$baseurl     = wp_get_upload_dir()['baseurl'];
	$candidatos  = array( $relativo );
	$sem_tamanho = preg_replace( '/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', $relativo );
	if ( $sem_tamanho !== $relativo ) {
		$candidatos[] = $sem_tamanho;
	}
	foreach ( $candidatos as $candidato ) {
		if ( ! preg_match( '/-scaled\.[a-z0-9]+$/i', $candidato ) ) {
			$candidatos[] = preg_replace( '/(\.[a-z0-9]+)$/i', '-scaled$1', $candidato );
		}
	}

	$id = 0;
	foreach ( array_unique( $candidatos ) as $candidato ) {
		$id = (int) attachment_url_to_postid( $baseurl . '/' . $candidato );
		if ( $id ) {
			break;
		}
	}

	$ids[ $relativo ] = $id;
	return $id;
}

/**
 * Largura da coluna de texto da tela atual, para o sizes, ou null quando
 * não se sabe (aí vale o sizes do WordPress).
 *
 * As telas de artigo com noticias.css (.ibdmar-article__inner: até 780px,
 * menos 24px de cada lado do .ibdmar-container, ou seja, 732px; abaixo
 * disso, a tela menos os 48px): a notícia e o que cai no single.php — a
 * mesma regra do $ibdmar_single_generico em inc/enqueue.php. A página de
 * publicação (single-publicacao.php) usa a mesma marcação, mas não carrega
 * noticias.css, e a coluna lá é a do container inteiro. Ao mudar a largura
 * em noticias.css, mudar aqui junto.
 *
 * @return array|null ['largura' => px, 'folga' => px].
 */
function ibdmar_imagens_conteudo_coluna() {
	$artigo = is_singular( 'noticia' ) || ( is_single() && ! is_singular( array( 'noticia', 'evento', 'memorial', 'publicacao' ) ) );

	return $artigo ? array(
		'largura' => 732,
		'folga'   => 48,
	) : null;
}
