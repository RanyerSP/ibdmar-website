<?php
/**
 * Conferência mecânica dos escapes de saída nos templates do tema.
 *
 * Todo valor que sai num template passou por um banco de dados e pode ter
 * vindo de alguém de fora (campo de busca, formulário de contato, cadastro de
 * associado, nome digitado por quem publica). Escapar na SAÍDA é a regra do
 * WordPress: não se confia no que entrou, se escapa onde sai, de acordo com o
 * lugar em que o valor vai cair — corpo do HTML, valor de atributo, URL.
 *
 * O escape errado não é só segurança: um nome com apóstrofo escapado como HTML
 * dentro de um atributo quebra o atributo e desmonta o layout.
 *
 * Não altera nada.
 */

require dirname( __DIR__, 2 ) . '/lib/fe-comum.php';

$opcoes = fe_opcoes( $argv );

if ( $opcoes['ajuda'] ) {
	fe_ajuda(
		'fe-escape — escapes de saída nos templates',
		<<<TXT

  1. Saída sem nenhum escape                      [ERRO]
     echo de variável ou de chamada sem esc_* em lugar nenhum da linha.

  2. Variável concatenada sem escape               [aviso]
     A linha tem esc_*, mas sobrou um pedaço solto na concatenação.

  3. Dado de \$_GET/\$_POST sem sanitização         [ERRO]
     Vem de quem abriu a página: filtro de busca, paginação, formulário.

  4. href/src/action sem esc_url                   [aviso]
     esc_attr não barra javascript: numa URL; esc_url barra.

  5. esc_html dentro de atributo                   [aviso]
     Atributo pede esc_attr. esc_html deixa passar aspas que fecham o
     atributo antes da hora.

  6. _e() / __() crus dentro de atributo           [aviso]
     Use esc_attr_e() / esc_attr__().

Respeita `phpcs:ignore …EscapeOutput…`, que é como o projeto marca a
exceção consciente (ibdmar_moldura devolve HTML pronto, por exemplo).

TXT
	);
}

$achados = new FeAchados();
$php_conferir = fe_arquivos( array( 'php' ), $opcoes['diff'] );

/**
 * Funções cuja saída já é segura para o HTML.
 *
 * Inclui os helpers do próprio tema que devolvem marcação montada por eles:
 * ibdmar_icon() monta o SVG com esc_attr por dentro (inc/icons.php) e
 * ibdmar_moldura() monta a figura da imagem (inc/moldura.php). Os dois são
 * echoados de propósito e o código já traz phpcs:ignore nos lugares em que a
 * equipe marcou isso.
 */
const FE_SEGURAS = array(
	'esc_html', 'esc_attr', 'esc_url', 'esc_url_raw', 'esc_textarea', 'esc_js',
	'esc_html__', 'esc_html_e', 'esc_html_x', 'esc_attr__', 'esc_attr_e', 'esc_attr_x',
	'wp_kses', 'wp_kses_post', 'wp_kses_data', 'sanitize_text_field',
	'absint', 'intval', 'floatval', 'number_format_i18n', 'count',
	'get_search_query', 'paginate_links', 'wp_nonce_field', 'wp_dropdown_pages',
	'ibdmar_icon', 'ibdmar_moldura', 'ibdmar_hero_bg_style',
	'wp_get_attachment_image', 'get_avatar', 'wp_login_form',
	'get_the_post_thumbnail', 'wp_json_encode', 'get_search_form',
	'checked', 'selected', 'disabled',
);

/**
 * Conversões que tornam a saída segura por si.
 *
 * (int) e (float) só podem produzir número. (string) NÃO entra: converter para
 * texto não escapa nada.
 */
const FE_CASTS_SEGUROS = array( 'int', 'integer', 'float', 'double', 'bool', 'boolean' );

/**
 * Funções que não introduzem risco próprio: a saída delas é tão segura quanto
 * o que entrou. nl2br( esc_html( $x ) ) é seguro porque o esc_html roda
 * primeiro e o nl2br só acrescenta <br>; sprintf( esc_html( $molde ), ... ) é
 * seguro se o molde E cada valor forem seguros.
 *
 * Por isso elas não são avaliadas pelo nome, e sim pelos argumentos, um por
 * um, recursivamente.
 */
const FE_TRANSPARENTES = array(
	'nl2br', 'wpautop', 'sprintf', 'vsprintf', 'printf', 'implode', 'join',
	'trim', 'rtrim', 'ltrim', 'ucfirst', 'ucwords', 'strtoupper', 'strtolower',
	'mb_strtoupper', 'mb_strtolower', 'str_replace', 'wp_trim_words',
);

/** Funções que sanitizam dado de entrada. */
const FE_SANITIZADORAS = array(
	'sanitize_text_field', 'sanitize_email', 'sanitize_key', 'sanitize_title',
	'sanitize_file_name', 'sanitize_textarea_field', 'absint', 'intval',
	'floatval', 'wp_verify_nonce', 'check_admin_referer', 'isset', 'empty',
	'array_map', 'in_array', 'wp_unslash', 'esc_url_raw', 'filter_var',
);

/** A linha tem alguma dessas funções? */
function fe_contem_funcao( string $trecho, array $funcoes ): bool {
	foreach ( $funcoes as $funcao ) {
		if ( preg_match( '/(?<![\w$>])' . preg_quote( $funcao, '/' ) . '\s*\(/', $trecho ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Lê a expressão de um echo/print/<?=, do início até o `;` ou o fecha-PHP,
 * respeitando string e parêntese.
 */
function fe_expressao( string $codigo, int $inicio ): string {
	$tamanho = strlen( $codigo );
	$aspas = null;
	$profundidade = 0;
	$fim = $inicio;

	for ( $i = $inicio; $i < $tamanho; $i++ ) {
		$c = $codigo[ $i ];

		if ( null !== $aspas ) {
			if ( '\\' === $c ) {
				$i++;
				continue;
			}
			if ( $c === $aspas ) {
				$aspas = null;
			}
			continue;
		}

		if ( "'" === $c || '"' === $c ) {
			$aspas = $c;
			continue;
		}

		if ( '(' === $c || '[' === $c ) {
			$profundidade++;
			continue;
		}
		if ( ')' === $c || ']' === $c ) {
			$profundidade--;
			continue;
		}

		if ( 0 === $profundidade && ( ';' === $c || ( '?' === $c && ( $codigo[ $i + 1 ] ?? '' ) === FE_FECHA ) ) ) {
			$fim = $i;
			break;
		}

		$fim = $i + 1;
	}

	return substr( $codigo, $inicio, $fim - $inicio );
}

/** Quebra uma expressão nas concatenações de primeiro nível. */
function fe_partes_concatenadas( string $expressao ): array {
	$tamanho = strlen( $expressao );
	$aspas = null;
	$profundidade = 0;
	$partes = array();
	$atual = '';

	for ( $i = 0; $i < $tamanho; $i++ ) {
		$c = $expressao[ $i ];

		if ( null !== $aspas ) {
			$atual .= $c;
			if ( '\\' === $c && $i + 1 < $tamanho ) {
				$atual .= $expressao[ ++$i ];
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
		} elseif ( ')' === $c || ']' === $c ) {
			$profundidade--;
		}

		if ( '.' === $c && 0 === $profundidade ) {
			$partes[] = trim( $atual );
			$atual = '';
			continue;
		}

		$atual .= $c;
	}

	$partes[] = trim( $atual );
	return array_values( array_filter( $partes, static fn( string $p ): bool => '' !== $p ) );
}

/**
 * A expressão de um echo é segura para o HTML?
 *
 * Trabalha pela estrutura da expressão, não por "tem esc_ em algum lugar da
 * linha", porque os dois casos mais comuns no tema davam falso positivo:
 *
 *   echo $ativo ? ' is-active' : '';   → só sai literal, nada a escapar
 *   echo (int) $largura;               → só pode sair número
 *
 * No ternário, a condição não vai para a tela: só os dois ramos vão. Por isso
 * a função olha apenas os ramos, e recursivamente, já que ramo pode ser outro
 * ternário ou outra concatenação.
 *
 * @param int $profundidade Guarda contra expressão patológica.
 */
function fe_saida_segura( string $expressao, int $profundidade = 0 ): bool {
	$expressao = trim( $expressao );

	if ( '' === $expressao ) {
		return true;
	}

	if ( $profundidade > 8 ) {
		return false; // fundo demais: deixa o humano olhar
	}

	// Parênteses em volta de tudo.
	if ( str_starts_with( $expressao, '(' ) ) {
		$fim = fe_fecha_parentese( $expressao, 0 );
		if ( null !== $fim && $fim === strlen( $expressao ) - 1 ) {
			return fe_saida_segura( substr( $expressao, 1, -1 ), $profundidade + 1 );
		}
	}

	// Ternário de primeiro nível: só os ramos saem na tela.
	$ternario = fe_parte_ternario( $expressao );
	if ( null !== $ternario ) {
		return fe_saida_segura( $ternario[0], $profundidade + 1 )
			&& fe_saida_segura( $ternario[1], $profundidade + 1 );
	}

	// Concatenação: todo pedaço precisa ser seguro.
	$partes = fe_partes_concatenadas( $expressao );
	if ( count( $partes ) > 1 ) {
		foreach ( $partes as $parte ) {
			if ( ! fe_saida_segura( $parte, $profundidade + 1 ) ) {
				return false;
			}
		}
		return true;
	}

	// Pedaço único.
	$parte = trim( $partes[0] ?? $expressao );

	// Literal de texto puro.
	if ( preg_match( '/^([\'"])(?:\\\\.|(?!\1).)*\1$/s', $parte ) ) {
		return true;
	}

	// Número.
	if ( preg_match( '/^-?\d+(\.\d+)?$/', $parte ) ) {
		return true;
	}

	// Conversão para número ou booleano.
	if ( preg_match( '/^\(\s*(' . implode( '|', FE_CASTS_SEGUROS ) . ')\s*\)/i', $parte ) ) {
		return true;
	}

	// Chamada de função segura, logo no início do pedaço.
	foreach ( FE_SEGURAS as $funcao ) {
		if ( preg_match( '/^' . preg_quote( $funcao, '/' ) . '\s*\(/', $parte ) ) {
			return true;
		}
	}

	// Função transparente: segura se cada argumento dela for seguro.
	foreach ( FE_TRANSPARENTES as $funcao ) {
		if ( ! preg_match( '/^' . preg_quote( $funcao, '/' ) . '\s*\(/', $parte, $m ) ) {
			continue;
		}
		$argumentos = fe_argumentos_escape( $parte, strlen( $m[0] ) - 1 );
		if ( null === $argumentos ) {
			return false;
		}
		foreach ( $argumentos as $argumento ) {
			if ( ! fe_saida_segura( $argumento, $profundidade + 1 ) ) {
				return false;
			}
		}
		return true;
	}

	return false;
}

/**
 * Argumentos de uma chamada, a partir do parêntese de abertura.
 * Mesma ideia do varredor de fe-traducao: regex não acompanha aninhamento.
 *
 * @return string[]|null
 */
function fe_argumentos_escape( string $codigo, int $pos_abre ): ?array {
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
				continue;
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

/** Deslocamento do `)` que fecha o `(` em $pos, ou null. */
function fe_fecha_parentese( string $texto, int $pos ): ?int {
	$tamanho = strlen( $texto );
	$profundidade = 0;
	$aspas = null;

	for ( $i = $pos; $i < $tamanho; $i++ ) {
		$c = $texto[ $i ];
		if ( null !== $aspas ) {
			if ( '\\' === $c ) {
				$i++;
			} elseif ( $c === $aspas ) {
				$aspas = null;
			}
			continue;
		}
		if ( "'" === $c || '"' === $c ) {
			$aspas = $c;
			continue;
		}
		if ( '(' === $c ) {
			$profundidade++;
		} elseif ( ')' === $c ) {
			$profundidade--;
			if ( 0 === $profundidade ) {
				return $i;
			}
		}
	}

	return null;
}

/**
 * Separa os dois ramos de um ternário de primeiro nível.
 *
 * @return array{0:string,1:string}|null [ramo verdadeiro, ramo falso]
 */
function fe_parte_ternario( string $expressao ): ?array {
	$tamanho = strlen( $expressao );
	$aspas = null;
	$profundidade = 0;
	$pos_interrogacao = null;

	for ( $i = 0; $i < $tamanho; $i++ ) {
		$c = $expressao[ $i ];

		if ( null !== $aspas ) {
			if ( '\\' === $c ) {
				$i++;
			} elseif ( $c === $aspas ) {
				$aspas = null;
			}
			continue;
		}
		if ( "'" === $c || '"' === $c ) {
			$aspas = $c;
			continue;
		}
		if ( '(' === $c || '[' === $c ) {
			$profundidade++;
			continue;
		}
		if ( ')' === $c || ']' === $c ) {
			$profundidade--;
			continue;
		}
		if ( 0 !== $profundidade ) {
			continue;
		}

		if ( '?' === $c && null === $pos_interrogacao ) {
			// ?? (coalescência) e ?: (atalho) não são ternário de dois ramos.
			if ( '?' === ( $expressao[ $i + 1 ] ?? '' ) || ':' === ( $expressao[ $i + 1 ] ?? '' ) ) {
				return null;
			}
			$pos_interrogacao = $i;
			continue;
		}

		if ( ':' === $c && null !== $pos_interrogacao ) {
			return array(
				substr( $expressao, $pos_interrogacao + 1, $i - $pos_interrogacao - 1 ),
				substr( $expressao, $i + 1 ),
			);
		}
	}

	return null;
}

foreach ( $php_conferir as $arquivo ) {
	$bruto = (string) file_get_contents( $arquivo );
	$sem_comentarios = fe_php_sem_comentarios( $bruto );
	$codigo = fe_mascarar_php( $sem_comentarios );
	$linhas_bruto = fe_linhas( $bruto );

	// Para as regras de saída, o que interessa é o PHP: usa o código sem
	// máscara, que é onde os echo moram.
	$php = $sem_comentarios;
	$linha_de = static function ( int $offset ) use ( $php ): int {
		return substr_count( substr( $php, 0, $offset ), "\n" ) + 1;
	};

	/* --- 1 e 2: saída sem escape --------------------------------------- */
	if ( preg_match_all( '/(?<![\w$>])(echo|print)\s|<\?=/', $php, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$inicio = $grupo[0][1] + strlen( $grupo[0][0] );
			$linha = $linha_de( $grupo[0][1] );
			$expressao = fe_expressao( $php, $inicio );

			if ( '' === trim( $expressao ) ) {
				continue;
			}

			// Exceção consciente, já marcada e revisada pela equipe.
			if ( fe_tem_phpcs_ignore( $linhas_bruto, $linha, 'EscapeOutput' ) ) {
				continue;
			}

			$tem_variavel = (bool) preg_match( '/\$[A-Za-z_]/', $expressao );
			$tem_chamada = (bool) preg_match( '/(?<![\w$>])[a-z_][a-z0-9_]*\s*\(/i', $expressao );

			if ( ! $tem_variavel && ! $tem_chamada ) {
				continue; // só texto literal
			}

			$segura = fe_saida_segura( $expressao );

			// Duas camadas. Sem nenhum escape na expressão, é erro: nada
			// protege a saída. Com escape em parte dela e um pedaço solto na
			// concatenação, é aviso: alguém pensou no escape e deixou um
			// pedaço de fora, e esse pedaço pode ser interno e inofensivo.
			if ( ! $segura && fe_contem_funcao( $expressao, FE_SEGURAS ) ) {
				foreach ( fe_partes_concatenadas( $expressao ) as $parte ) {
					if ( ! fe_saida_segura( $parte ) ) {
						$achados->aviso(
							'variável concatenada sem escape',
							$arquivo,
							$linha,
							'A expressão escapa uma parte e deixa esta solta. Numa concatenação cada pedaço precisa do seu próprio escape — o esc_html() de um pedaço não cobre o pedaço vizinho. Se este pedaço é HTML montado pelo próprio código (atributos prontos, por exemplo), ele é seguro: marque com phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped e diga isso, para o relatório não repetir o achado toda rodada.',
							trim( mb_substr( preg_replace( '/\s+/', ' ', $parte ), 0, 80 ) ) . '   em:  ' . trim( mb_substr( preg_replace( '/\s+/', ' ', $expressao ), 0, 70 ) )
						);
					}
				}
				continue;
			}

			if ( ! $segura ) {
				$achados->erro(
					'saída sem escape',
					$arquivo,
					$linha,
					'O valor sai no HTML sem passar por nenhuma função de escape. Escolha pelo LUGAR onde ele cai: esc_html() no corpo do texto, esc_attr() dentro de valor de atributo, esc_url() em href/src/action, esc_textarea() dentro de <textarea>, wp_kses_post() quando o HTML precisa sobreviver (conteúdo rico). Se a função já devolve HTML pronto de propósito — como ibdmar_moldura() ou ibdmar_icon() —, marque com phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped e diga o motivo depois do --, como o tema faz em card-noticia.php.',
					trim( mb_substr( preg_replace( '/\s+/', ' ', $expressao ), 0, 100 ) )
				);
				continue;
			}

		}
	}

	/* --- 3: dado de entrada sem sanitização ---------------------------- */
	if ( preg_match_all( '/\$_(GET|POST|REQUEST|COOKIE)\s*\[/', $php, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$linha = $linha_de( $grupo[0][1] );

			if ( fe_tem_phpcs_ignore( $linhas_bruto, $linha, 'Sanitize' )
				|| fe_tem_phpcs_ignore( $linhas_bruto, $linha, 'InputNotSanitized' ) ) {
				continue;
			}

			// A sanitização pode estar na mesma linha ou na seguinte, quando a
			// atribuição é quebrada em duas.
			$janela = ( $linhas_bruto[ $linha ] ?? '' ) . ( $linhas_bruto[ $linha + 1 ] ?? '' );

			if ( fe_contem_funcao( $janela, FE_SANITIZADORAS ) ) {
				continue;
			}

			/*
			 * Comparação com um literal fixo não precisa de sanitização: o
			 * valor não é usado, só comparado, e o resultado é verdadeiro ou
			 * falso. É o padrão de todo o painel —
			 * if ( 'salvo' === $_GET['ibdmar_status'] ) — e era o maior grupo
			 * de falso positivo deste script.
			 */
			$linha_texto = $linhas_bruto[ $linha ] ?? '';
			if ( preg_match(
				'/([\'"][^\'"]*[\'"]\s*[!=]==?\s*\$_(GET|POST|REQUEST|COOKIE)\s*\[|\$_(GET|POST|REQUEST|COOKIE)\s*\[[^\]]*\]\s*[!=]==?\s*[\'"])/',
				$linha_texto
			) ) {
				continue;
			}

			$achados->erro(
				'dado de entrada sem sanitização',
				$arquivo,
				$linha,
				'Este valor vem de quem abriu a página — qualquer pessoa pode pôr o que quiser nele. Sanitize na ENTRADA, de acordo com o tipo esperado: absint() para id e número de página, sanitize_text_field() para busca e texto curto, sanitize_email() para e-mail, sanitize_key() para chave de filtro. Depois, ao imprimir, escape de novo pelo lugar de saída (as duas coisas, não uma ou outra). Se o uso é só um isset() ou uma comparação, marque com phpcs:ignore e diga isso.',
				trim( mb_substr( preg_replace( '/\s+/', ' ', $linhas_bruto[ $linha ] ?? '' ), 0, 100 ) )
			);
		}
	}

	/* --- 4, 5, 6: escape errado para o lugar --------------------------- */
	// Atributos: pega `nome="` seguido de um bloco PHP mascarado.
	if ( preg_match_all(
		'/\b([a-zA-Z-]+)\s*=\s*"\s*' . FE_ABRE . '\?(?:php|=)?(.*?)(?:\?' . FE_FECHA . ')/s',
		$codigo,
		$m,
		PREG_OFFSET_CAPTURE | PREG_SET_ORDER
	) ) {
		foreach ( $m as $grupo ) {
			$atributo = strtolower( $grupo[1][0] );
			$miolo = $grupo[2][0];
			$linha = substr_count( substr( $codigo, 0, $grupo[0][1] ), "\n" ) + 1;

			if ( fe_tem_phpcs_ignore( $linhas_bruto, $linha, 'EscapeOutput' ) ) {
				continue;
			}

			$e_url = in_array( $atributo, array( 'href', 'src', 'action', 'poster', 'formaction', 'cite', 'data-url' ), true );

			if ( $e_url
				&& ! fe_contem_funcao( $miolo, array( 'esc_url', 'esc_url_raw' ) )
				&& fe_contem_funcao( $miolo, array( 'esc_attr', 'esc_html' ) ) ) {
				$achados->aviso(
					'href/src sem esc_url',
					$arquivo,
					$linha,
					"O atributo {$atributo} é uma URL e está escapado como texto. A diferença importa: esc_attr() só cuida das aspas, então deixa passar um javascript:… ou data:… que o navegador executa ao clique. esc_url() rejeita protocolo que não esteja na lista permitida. Troque por esc_url().",
					$atributo . '="' . trim( mb_substr( preg_replace( '/\s+/', ' ', $miolo ), 0, 70 ) )
				);
				continue;
			}

			if ( ! $e_url && fe_contem_funcao( $miolo, array( 'esc_html', 'esc_html__', 'esc_html_e' ) ) ) {
				$achados->aviso(
					'esc_html dentro de atributo',
					$arquivo,
					$linha,
					"Valor de atributo pede esc_attr(), não esc_html(). As duas escapam coisas diferentes: um apóstrofo ou uma aspa que esc_html() deixa passar fecha o atributo antes da hora e o resto do texto vira atributo HTML — o layout se desmonta e abre brecha. Troque por esc_attr() (ou esc_attr_e() / esc_attr__() se for texto traduzido).",
					$atributo . '="' . trim( mb_substr( preg_replace( '/\s+/', ' ', $miolo ), 0, 70 ) )
				);
				continue;
			}

			if ( preg_match( '/(?<![\w$>_])(__|_e)\s*\(/', $miolo )
				&& ! fe_contem_funcao( $miolo, array( 'esc_attr__', 'esc_attr_e', 'esc_attr', 'esc_url' ) ) ) {
				$achados->aviso(
					'texto traduzido cru em atributo',
					$arquivo,
					$linha,
					"__() e _e() devolvem a tradução sem escapar nada. Dentro de atributo use esc_attr__() ou esc_attr_e(): a tradução vem de um arquivo .po que pode ter apóstrofo (muito comum em francês: l'océan) e isso fecha o atributo. É o caso do aria-label, do title, do placeholder e do alt.",
					$atributo . '="' . trim( mb_substr( preg_replace( '/\s+/', ' ', $miolo ), 0, 70 ) )
				);
			}
		}
	}
}

exit(
	$achados->relatorio(
		'fe-escape — escapes de saída nos templates',
		count( $php_conferir ),
		$opcoes['json']
	)
);
