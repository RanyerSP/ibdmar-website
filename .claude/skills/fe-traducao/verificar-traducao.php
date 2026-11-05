<?php
/**
 * Conferência mecânica da internacionalização do tema (PT/EN/ES/FR).
 *
 * O site tem quatro idiomas via Polylang, e o texto da INTERFACE (botão,
 * rótulo, aviso, aria-label) não é traduzido pelo Polylang: ele sai das
 * chamadas __()/_e() do tema e dos arquivos languages/*.po. Um texto escrito
 * direto no template aparece em português nas quatro versões do site, sem
 * nenhum erro, em nenhum lugar — por isso vale um script.
 *
 * Não altera nada.
 */

require dirname( __DIR__, 2 ) . '/lib/fe-comum.php';

$opcoes = fe_opcoes( $argv );

if ( $opcoes['ajuda'] ) {
	fe_ajuda(
		'fe-traducao — internacionalização (PT/EN/ES/FR)',
		<<<TXT

  1. Domínio de texto errado ou ausente           [ERRO]
     O domínio é 'ibdmar'. Sem ele (ou com outro), o WordPress procura a
     tradução numa tabela que não existe e devolve o português.

  2. Texto não literal dentro de __()             [ERRO]
     __( \$variavel ) ou __( 'a' . \$b ) não pode ser extraído: a tradução
     nunca entra no .po, porque o extrator lê o código, não o que roda.

  3. Texto da interface sem tradução nos .po      [aviso]
     A chamada está certa, mas o msgid não existe em en_US/es_ES/fr_FR:
     na prática o site sai em português naquele idioma.

  4. Texto escrito direto no HTML do template     [aviso]
     Texto solto entre tags, fora de qualquer __().

  5. %s/%d sem comentário translators             [aviso]
     Quem traduz vê a frase sem o código em volta e precisa saber o que
     entra em cada marcador — e em algumas línguas a ordem muda.

TXT
	);
}

$achados = new FeAchados();
$tema = fe_tema();
$php_conferir = fe_arquivos( array( 'php' ), $opcoes['diff'] );

/* ---------------------------------------------------------------------------
 * Onde fica o domínio em cada função de tradução do WordPress.
 * (índice do argumento, contando de zero)
 * ------------------------------------------------------------------------- */
const FE_FUNCOES_I18N = array(
	'__'             => 1,
	'_e'             => 1,
	'esc_html__'     => 1,
	'esc_html_e'     => 1,
	'esc_attr__'     => 1,
	'esc_attr_e'     => 1,
	'_x'             => 2,
	'_ex'            => 2,
	'esc_html_x'     => 2,
	'esc_attr_x'     => 2,
	'_n'             => 3,
	'_nx'            => 4,
	'_n_noop'        => 2,
);

/**
 * Lê a lista de argumentos de uma chamada, a partir do parêntese de abertura.
 *
 * Feito com um varredor de caracteres e não com regex porque os argumentos têm
 * parênteses e vírgulas dentro (sprintf, concatenação, outra chamada), e
 * nenhuma regex acompanha aninhamento. Respeita string entre apóstrofo e entre
 * aspas, com escape.
 *
 * @return string[]|null Argumentos já aparados, ou null se o parêntese não fecha.
 */
function fe_argumentos( string $codigo, int $pos_abre ): ?array {
	$tamanho = strlen( $codigo );
	$profundidade = 0;
	$aspas = null;
	$argumentos = array();
	$atual = '';

	for ( $i = $pos_abre; $i < $tamanho; $i++ ) {
		$c = $codigo[ $i ];

		if ( null !== $aspas ) {
			$atual .= $c;
			if ( '\\' === $c && $i + 1 < $tamanho ) {
				$atual .= $codigo[ ++$i ];
				continue;
			}
			if ( $c === $aspas ) {
				$aspas = null;
			}
			continue;
		}

		if ( "'" === $c || '"' === $c ) {
			$aspas = $c;
			$atual .= $c;
			continue;
		}

		if ( '(' === $c || '[' === $c ) {
			$profundidade++;
			if ( 1 === $profundidade ) {
				continue; // o parêntese da própria chamada não entra
			}
			$atual .= $c;
			continue;
		}

		if ( ')' === $c || ']' === $c ) {
			$profundidade--;
			if ( 0 === $profundidade ) {
				$argumentos[] = trim( $atual );
				return $argumentos;
			}
			$atual .= $c;
			continue;
		}

		if ( ',' === $c && 1 === $profundidade ) {
			$argumentos[] = trim( $atual );
			$atual = '';
			continue;
		}

		$atual .= $c;
	}

	return null;
}

/**
 * Converte um literal PHP no texto que ele representa — é esse texto que
 * aparece como msgid no .po.
 *
 * @return string|null null quando o argumento não é um literal puro
 *                     (variável, concatenação, chamada).
 */
function fe_valor_literal( string $argumento ): ?string {
	$argumento = trim( $argumento );

	if ( '' === $argumento || ( "'" !== $argumento[0] && '"' !== $argumento[0] ) ) {
		return null;
	}

	$aspas = $argumento[0];
	$tamanho = strlen( $argumento );
	$valor = '';

	for ( $i = 1; $i < $tamanho; $i++ ) {
		$c = $argumento[ $i ];

		if ( '\\' === $c && $i + 1 < $tamanho ) {
			$proximo = $argumento[ ++$i ];
			if ( "'" === $aspas ) {
				// Em string de apóstrofo o PHP só escapa \' e \\.
				$valor .= in_array( $proximo, array( "'", '\\' ), true ) ? $proximo : '\\' . $proximo;
			} else {
				$valor .= strtr( $proximo, array( 'n' => "\n", 't' => "\t", 'r' => "\r" ) );
			}
			continue;
		}

		if ( $c === $aspas ) {
			// Se sobra qualquer coisa depois do fecha-aspas, não é literal
			// puro: é concatenação ('a' . $b) ou outra expressão.
			return '' === trim( substr( $argumento, $i + 1 ) ) ? $valor : null;
		}

		$valor .= $c;
	}

	return null;
}

/**
 * Lê os msgid de um arquivo .po, incluindo os que seguem em várias linhas.
 *
 * @return array<string,bool>
 */
function fe_msgids_do_po( string $caminho ): array {
	$msgids = array();

	if ( ! is_readable( $caminho ) ) {
		return $msgids;
	}

	$linhas = preg_split( '/\R/', (string) file_get_contents( $caminho ) );
	$juntando = false;
	$atual = '';

	$desescapar = static fn( string $s ): string => strtr(
		$s,
		array( '\\n' => "\n", '\\t' => "\t", '\\r' => "\r", '\\"' => '"', '\\\\' => '\\' )
	);

	foreach ( $linhas as $linha ) {
		$linha = trim( $linha );

		if ( preg_match( '/^msgid(_plural)?\s+"(.*)"$/', $linha, $m ) ) {
			if ( $juntando && '' !== $atual ) {
				$msgids[ $atual ] = true;
			}
			$atual = $desescapar( $m[2] );
			$juntando = true;
			continue;
		}

		// Continuação: uma linha que é só uma string.
		if ( $juntando && preg_match( '/^"(.*)"$/', $linha, $m ) ) {
			$atual .= $desescapar( $m[1] );
			continue;
		}

		if ( $juntando ) {
			if ( '' !== $atual ) {
				$msgids[ $atual ] = true;
			}
			$juntando = false;
			$atual = '';
		}
	}

	if ( $juntando && '' !== $atual ) {
		$msgids[ $atual ] = true;
	}

	return $msgids;
}

/* ---------------------------------------------------------------------------
 * Catálogos dos três idiomas de destino.
 * ------------------------------------------------------------------------- */
$catalogos = array();
foreach ( array( 'en_US', 'es_ES', 'fr_FR' ) as $locale ) {
	$catalogos[ $locale ] = fe_msgids_do_po( $tema . '/languages/' . $locale . '.po' );
}

$sem_catalogo = array();
foreach ( $catalogos as $locale => $msgids ) {
	if ( ! $msgids ) {
		$sem_catalogo[] = $locale;
	}
}

/* ---------------------------------------------------------------------------
 * Conferência arquivo por arquivo.
 * ------------------------------------------------------------------------- */
$nomes_funcoes = implode( '|', array_map( 'preg_quote', array_keys( FE_FUNCOES_I18N ) ) );

// Quantas chamadas de tela da equipe ficaram fora da conferência de catálogo.
$pulados_painel = 0;

foreach ( $php_conferir as $arquivo ) {
	$bruto = (string) file_get_contents( $arquivo );
	$sem_comentarios = fe_php_sem_comentarios( $bruto );
	$linhas_bruto = fe_linhas( $bruto );

	$linha_de = static function ( int $offset ) use ( $sem_comentarios ): int {
		return substr_count( substr( $sem_comentarios, 0, $offset ), "\n" ) + 1;
	};

	// Tela da equipe: o arquivo inteiro, ou só as faixas de wp_localize_script
	// de script do painel dentro de um arquivo público (caso do enqueue.php).
	$arquivo_publico = fe_publico( $arquivo );
	$faixas_painel   = $arquivo_publico ? fe_faixas_painel( $sem_comentarios ) : array();
	$e_do_painel     = static function ( int $offset ) use ( $arquivo_publico, $faixas_painel ): bool {
		if ( ! $arquivo_publico ) {
			return true;
		}
		foreach ( $faixas_painel as list( $inicio, $fim ) ) {
			if ( $offset >= $inicio && $offset <= $fim ) {
				return true;
			}
		}
		return false;
	};

	/* --- Chamadas de tradução ---------------------------------------- */
	if ( preg_match_all( '/(?<![\w$>:])(' . $nomes_funcoes . ')\s*\(/', $sem_comentarios, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$funcao = $grupo[1][0];
			$pos_abre = $grupo[0][1] + strlen( $grupo[0][0] ) - 1;
			$linha = $linha_de( $grupo[0][1] );

			$argumentos = fe_argumentos( $sem_comentarios, $pos_abre );
			if ( null === $argumentos ) {
				continue;
			}

			// 1. Domínio.
			$indice_dominio = FE_FUNCOES_I18N[ $funcao ];
			$dominio = $argumentos[ $indice_dominio ] ?? null;
			$dominio_valor = null === $dominio ? null : fe_valor_literal( $dominio );

			if ( 'ibdmar' !== $dominio_valor && ! fe_tem_phpcs_ignore( $linhas_bruto, $linha, 'I18n' ) ) {
				$achados->erro(
					'domínio de texto errado ou ausente',
					$arquivo,
					$linha,
					"O domínio de texto do tema é 'ibdmar', e ele é o que liga a chamada aos arquivos languages/*.po. Sem o domínio, o WordPress procura a tradução no domínio padrão (do próprio WordPress) e, não achando, devolve o português — em silêncio, nas quatro versões do site. Acrescente 'ibdmar' como último argumento.",
					$funcao . '( ' . mb_substr( (string) ( $argumentos[0] ?? '' ), 0, 60 ) . ' … )  domínio: ' . ( null === $dominio ? 'ausente' : $dominio )
				);
				continue;
			}

			// 2. O texto precisa ser literal.
			$texto = fe_valor_literal( $argumentos[0] ?? '' );
			if ( null === $texto ) {
				$achados->erro(
					'texto não literal dentro da tradução',
					$arquivo,
					$linha,
					'O extrator de textos lê o CÓDIGO, não o que ele produz na execução. Variável ou concatenação dentro da chamada nunca viram msgid: o texto não chega aos .po e nunca é traduzido. Use a frase inteira como literal e ponha a parte variável num marcador: sprintf( __( \'Enviado para %s inscritos\', \'ibdmar\' ), $total ) — nunca __( \'Enviado para \' . $total, \'ibdmar\' ).',
					$funcao . '( ' . mb_substr( (string) ( $argumentos[0] ?? '' ), 0, 70 ) . ' )'
				);
				continue;
			}

			// 3. Presença nos catálogos — só para tela do site público.
			if ( ! $sem_catalogo && ( $e_do_painel( $grupo[0][1] ) || fe_tem_phpcs_ignore( $linhas_bruto, $linha, 'I18n' ) ) ) {
				$pulados_painel++;
			} elseif ( ! $sem_catalogo ) {
				$faltando = array();
				foreach ( $catalogos as $locale => $msgids ) {
					if ( ! isset( $msgids[ $texto ] ) ) {
						$faltando[] = $locale;
					}
				}
				if ( $faltando ) {
					$achados->aviso(
						'texto sem tradução nos .po',
						$arquivo,
						$linha,
						'A chamada está correta, mas este texto não tem msgid em ' . implode( ', ', $faltando ) . '. O resultado é que o site mostra a frase em português nessas versões, sem nenhum aviso. Acrescente o par msgid/msgstr nos .po que faltam e gere o .mo correspondente (o WordPress lê o .mo, não o .po). Se o texto mudou, o msgid antigo deixou de casar e virou tradução órfã — troque o msgid em vez de criar outro.',
						'"' . mb_substr( $texto, 0, 60 ) . '" → falta em ' . implode( ', ', $faltando )
					);
				}
			}

			// 4. Marcadores sem comentário para quem traduz.
			if ( preg_match( '/%(\d+\$)?[sd]/', $texto ) && ! $e_do_painel( $grupo[0][1] ) ) {
				$janela = '';
				for ( $i = max( 1, $linha - 4 ); $i < $linha; $i++ ) {
					$janela .= ( $linhas_bruto[ $i ] ?? '' ) . "\n";
				}
				if ( ! str_contains( $janela, 'translators:' ) ) {
					$achados->aviso(
						'marcador sem comentário translators',
						$arquivo,
						$linha,
						'A frase tem %s/%d e nenhum comentário /* translators: ... */ nas linhas acima. Quem traduz vê a frase sozinha, sem o código em volta, e não tem como saber o que entra em cada marcador. Em frases com dois marcadores isso é pior: em outras línguas a ordem das palavras muda, e quem traduz precisa dos marcadores numerados (%1$s, %2$s) para poder inverter. O tema já usa esse comentário em inc/enqueue.php — siga o modelo de lá.',
						'"' . mb_substr( $texto, 0, 60 ) . '"'
					);
				}
			}
		}
	}

	/* --- Texto escrito direto no HTML -------------------------------- */
	$html = fe_mascarar_php( $sem_comentarios );

	// Tira o que não é texto para a pessoa ler.
	$html = preg_replace( '#<(script|style|svg)\b.*?</\1>#is', '', $html );

	if ( preg_match_all( '/>([^<' . FE_ABRE . FE_FECHA . ']+)</', (string) $html, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$texto = $grupo[1][0];
			$limpo = trim( html_entity_decode( $texto, ENT_QUOTES, 'UTF-8' ) );

			/*
			 * Marca, sigla e nome próprio não se traduzem: o lockup
			 * "IBDMAR | BILOS" e o "à Proa" do rodapé são a identidade do
			 * Instituto e saem iguais nos quatro idiomas, de propósito. Saem
			 * da contagem para não virar aviso toda rodada.
			 */
			$sem_marca = preg_replace(
				'/\b(IBDMAR|IBDMar|BILOS|Proa|LGPD|ACF|WordPress|Polylang|Hostinger|YouTube|Spotify|CPF|CNPJ|PDF|WebP|JPG|PNG)\b/iu',
				' ',
				$limpo
			);
			$sem_marca = trim( (string) preg_replace( '/[\s|·—–-]+/u', ' ', $sem_marca ) );

			// Precisa parecer frase: duas palavras de letras, ou uma palavra
			// com acento (o que descarta "ID", "px", números, símbolos).
			$palavras = preg_match_all( '/\p{L}{2,}/u', $sem_marca );
			if ( $palavras < 1 ) {
				continue;
			}
			if ( $palavras < 2 && ! preg_match( '/[áàâãéêíóôõúüç]/iu', $sem_marca ) ) {
				continue;
			}
			if ( mb_strlen( $limpo ) < 4 ) {
				continue;
			}

			$achados->aviso(
				'texto direto no HTML do template',
				$arquivo,
				$linha_de( $grupo[0][1] ),
				'Este texto está escrito no template, fora de qualquer __(). Ele sai igual nas quatro versões do site: quem abre em inglês lê português. Envolva em esc_html_e( \'…\', \'ibdmar\' ) — ou esc_attr_e() se for valor de atributo — e acrescente o par msgid/msgstr nos três .po. Se o texto é nome próprio, sigla ou marca (IBDMar, BILOS, LGPD), não traduza: deixe como está, e vale um comentário dizendo isso.',
				'"' . mb_substr( $limpo, 0, 70 ) . '"'
			);
		}
	}
}

if ( $pulados_painel && ! $opcoes['json'] ) {
	echo "\nNota: {$pulados_painel} textos de tela da equipe (painel, ACF, rótulos do wp-admin) ficaram\n",
		"fora da conferência de catálogo — essas telas são em português por decisão do projeto.\n";
}

if ( $sem_catalogo && ! $opcoes['json'] ) {
	echo "\nAviso: não foi possível ler ", implode( ', ', $sem_catalogo ),
		" em languages/ — a conferência de textos sem tradução foi pulada.\n";
}

exit(
	$achados->relatorio(
		'fe-traducao — internacionalização do tema',
		count( $php_conferir ),
		$opcoes['json']
	)
);
