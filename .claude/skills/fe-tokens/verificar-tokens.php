<?php
/**
 * Conferência mecânica dos tokens de design no CSS do tema.
 *
 * Não altera nada: lê os CSS, imprime achados e devolve código de saída.
 * Rode com --ajuda para a lista do que ele confere.
 */

require dirname( __DIR__, 2 ) . '/lib/fe-comum.php';

$opcoes = fe_opcoes( $argv );

if ( $opcoes['ajuda'] ) {
	fe_ajuda(
		'fe-tokens — conferência de tokens de design',
		<<<TXT

Confere, em assets/css/*.css (fora de comentários):

  1. var(--x) sem definição em lugar nenhum  [ERRO]
     O caso mais perigoso: o navegador não avisa, a declaração é descartada
     e o espaçamento vira zero. Foi o bug do --sp-12 (4 declarações caíam
     para zero, achado na crítica de 2026-09-28).

  2. Cor em hex escrita direto na regra       [aviso]
     A paleta é tokens.css. Hex solto diverge do Figma em silêncio.

  3. padding/margin/gap em px fora da escala  [aviso]
     Escala [IDM-15]: 4, 8, 16, 24, 32, 48 (--sp-4 … --sp-48).

  4. Breakpoint fora dos oficiais             [aviso]
     Oficiais: 768px (tablet) e 1280px (desktop) — e 767/1279 nos
     max-width. Outros valores existem no tema por motivo documentado
     (ver SKILL.md); um valor NOVO costuma ser descuido.

  5. font-size/family/weight soltos           [aviso]
     A escala tipográfica é font: var(--text-*). Declarar a peça solta
     fura a escala e não acompanha o ajuste de celular de tokens.css.

TXT
	);
}

$achados = new FeAchados();
$css_todos = fe_arquivos( array( 'css' ) );
$css_conferir = fe_arquivos( array( 'css' ), $opcoes['diff'] );

/* ---------------------------------------------------------------------------
 * Passo 1: catálogo de TODAS as variáveis definidas no projeto.
 *
 * Sempre lê o tema inteiro, mesmo no modo --diff: uma variável usada no
 * arquivo que você mudou pode estar definida em outro que você não mudou.
 * ------------------------------------------------------------------------- */
$definidas = array();

foreach ( $css_todos as $arquivo ) {
	$css = fe_css_sem_comentarios( (string) file_get_contents( $arquivo ) );
	if ( preg_match_all( '/(--[A-Za-z0-9_-]+)\s*:/', $css, $m ) ) {
		foreach ( $m[1] as $nome ) {
			$definidas[ $nome ] = true;
		}
	}
}

// Variáveis criadas fora do CSS: o PHP monta o style="" dos heroes
// (--ibdmar-hero-bg*) e o JS pode usar setProperty(). Qualquer menção ao
// nome nesses arquivos conta como definição, para não acusar falso erro.
foreach ( fe_arquivos( array( 'php', 'js' ) ) as $arquivo ) {
	$codigo = (string) file_get_contents( $arquivo );
	if ( preg_match_all( '/(--[A-Za-z0-9_-]{3,})/', $codigo, $m ) ) {
		foreach ( $m[1] as $nome ) {
			$definidas[ $nome ] = true;
		}
	}
}

/* ---------------------------------------------------------------------------
 * Passo 2: as conferências, arquivo por arquivo.
 * ------------------------------------------------------------------------- */
const FE_ESCALA_SP = array( 0, 4, 8, 16, 24, 32, 48 );
const FE_BREAKPOINTS_OFICIAIS = array( 360, 767, 768, 1279, 1280 );

foreach ( $css_conferir as $arquivo ) {
	$bruto = (string) file_get_contents( $arquivo );
	$css   = fe_css_sem_comentarios( $bruto );
	$linhas = fe_linhas( $css );
	$nome_arquivo = basename( $arquivo );

	foreach ( $linhas as $n => $linha ) {
		if ( '' === trim( $linha ) ) {
			continue;
		}

		// 1. var(--x) sem definição.
		if ( preg_match_all( '/var\(\s*(--[A-Za-z0-9_-]+)/', $linha, $m ) ) {
			foreach ( $m[1] as $usada ) {
				if ( ! isset( $definidas[ $usada ] ) ) {
					$achados->erro(
						'var() sem definição',
						$arquivo,
						$n,
						'A variável não existe em tokens.css nem em nenhum outro arquivo: o navegador descarta a declaração inteira em silêncio (um espaçamento vira zero, uma cor vira herdada). Defina o token ou use o token existente mais próximo.',
						$usada . '  —  ' . trim( $linha )
					);
				}
			}
		}

		// 2. Cor em hex direto na regra (tokens.css é a fonte da paleta;
		//    fonts.css não tem cor).
		if ( ! in_array( $nome_arquivo, array( 'tokens.css', 'fonts.css' ), true )
			&& preg_match_all( '/#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})\b/', $linha, $m )
		) {
			foreach ( $m[0] as $hex ) {
				$achados->aviso(
					'cor em hex fora de tokens.css',
					$arquivo,
					$n,
					'A paleta do projeto é tokens.css, amostrada do Figma. Um hex escrito direto na regra deixa de acompanhar qualquer correção do token (foi o que aconteceu com --color-text-tertiary e --color-feedback-warning, corrigidos por contraste). Se a cor realmente não tem token equivalente, crie uma variável local no :root do próprio arquivo e comente o motivo, como administrativo.css faz com --ibdmar-admin-alert-bg.',
					$hex . '  —  ' . trim( $linha )
				);
			}
		}

		// 3. padding/margin/gap em px fora da escala de espaçamento.
		if ( preg_match( '/(?<![\w-])(padding|margin|gap|row-gap|column-gap)(-(top|right|bottom|left|inline|block))?(-(start|end))?\s*:\s*([^;{}]+)/i', $linha, $m ) ) {
			// Tira os var(...) antes de olhar os px: o px de dentro de um
			// var(--sp-4, 4px) é o valor de reserva do próprio token, não um
			// espaçamento solto.
			$valores = preg_replace( '/var\([^()]*\)/', '', $m[6] );
			if ( preg_match_all( '/(-?\d+(?:\.\d+)?)px/', $valores, $px ) ) {
				foreach ( $px[1] as $valor ) {
					$abs = abs( (float) $valor );
					// Até 3px é ajuste óptico (compensar borda, alinhar ícone
					// com a linha de base) e não tem token na escala.
					if ( $abs > 3 && ! in_array( $abs, FE_ESCALA_SP, true ) && $abs === floor( $abs ) ) {
						$achados->aviso(
							'espaçamento fora da escala',
							$arquivo,
							$n,
							'A escala de espaçamento [IDM-15] é 4, 8, 16, 24, 32 e 48px (--sp-4 … --sp-48). Um valor fora dela desalinha o ritmo vertical com o resto do site. Use o token mais próximo; se o valor for proposital (um ajuste óptico de 1px, a altura de uma borda), deixe um comentário dizendo por quê.',
							$abs . 'px  —  ' . trim( $linha )
						);
					}
				}
			}
		}

		// 4. Breakpoint fora dos oficiais.
		if ( preg_match( '/@media/', $linha ) && preg_match_all( '/(min|max)-width\s*:\s*(\d+)px/i', $linha, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $bp ) {
				$valor = (int) $bp[2];
				if ( ! in_array( $valor, FE_BREAKPOINTS_OFICIAIS, true ) ) {
					$achados->aviso(
						'breakpoint fora dos oficiais',
						$arquivo,
						$n,
						'Os breakpoints do projeto são 768px (tablet) e 1280px (desktop) — 767/1279 nos max-width. Um valor novo cria um ponto de quebra que só existe nesta regra: a tela muda de layout num lugar onde nada mais muda. Alguns valores fora da lista já existem no tema por motivo documentado (resolução de hero, tabela do painel); confira o comentário antes de tratar como erro.',
						$bp[0] . '  —  ' . trim( $linha )
					);
				}
			}
		}

		// 5. Peças de tipografia declaradas soltas.
		if ( ! in_array( $nome_arquivo, array( 'tokens.css', 'fonts.css' ), true )
			// font-weight de propósito fica fora: mudar só o peso dentro de um
			// trecho de texto é uso normal de CSS e não fura a escala.
			&& preg_match( '/(?<![\w-])(font-size|font-family)\s*:\s*([^;{}]+)/i', $linha, $m )
		) {
			$propriedade = strtolower( $m[1] );
			$valor = trim( $m[2] );
			// `font-family: var(--font-heading)` e `font-weight: inherit` não
			// furam a escala — o que fura é o valor literal.
			$usa_token = str_contains( $valor, 'var(--font-' ) || str_contains( $valor, 'var(--text-' );
			$neutro = in_array( strtolower( $valor ), array( 'inherit', 'unset', 'initial', 'revert' ), true );
			if ( ! $usa_token && ! $neutro ) {
				$achados->aviso(
					'tipografia fora da escala',
					$arquivo,
					$n,
					'A escala tipográfica do Figma [IDM-13] está em tokens.css como font: var(--text-*) — que já traz família, peso, tamanho e entrelinha juntos, e já é reduzida no celular pela media query de tokens.css. Declarar a peça solta sai dessa escala e não acompanha o ajuste de celular. Use o --text-* equivalente; se precisar de um tamanho que não existe na escala, esse é um assunto de Design System, não de um arquivo de página.',
					$propriedade . ': ' . $valor
				);
			}
		}
	}
}

exit(
	$achados->relatorio(
		'fe-tokens — tokens de design no CSS',
		count( $css_conferir ),
		$opcoes['json']
	)
);
