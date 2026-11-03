<?php
/**
 * Gera a tabela de tamanhos de imagem a partir do código do tema.
 *
 * POR QUE ISTO EXISTE
 *
 * Os tamanhos de imagem estavam escritos à mão em dois lugares — o
 * GUIA-IMAGENS.md e o manual do painel — e declarados num terceiro: o próprio
 * código, onde cada campo de upload diz a proporção que espera e o tamanho
 * ideal. Três cópias dos mesmos números envelhecem em ritmos diferentes, e a
 * primeira a mentir é sempre a que ninguém lembra de abrir.
 *
 * Agora o código é a única fonte. Este script lê as declarações, monta a
 * tabela e a escreve nos dois documentos, entre marcadores. Rodar de novo
 * depois de mudar um campo basta para os dois ficarem certos.
 *
 * DE ONDE SAEM OS NÚMEROS
 *
 *   1. As chamadas de `template-parts/admin/campo-midia` nos formulários do
 *      painel (wp-content/themes/ibdmar/page-admin-*.php). Cada uma declara
 *      'ratio', 'min_w', 'min_h' e um 'destino' em português.
 *   2. Os `'preview' => array( … )` de inc/admin-institucional.php, que são
 *      os mesmos campos para os 9 cadastros institucionais — o formulário de
 *      lá passa esses valores adiante por variável, então é na configuração
 *      que eles estão escritos.
 *
 * O 'destino' é a frase que o painel mostra embaixo do campo, para quem vai
 * enviar a imagem. É dela que sai o tamanho recomendado ("ideal 1080 × 1350
 * px"), e não do min_w/min_h: o mínimo é o que o JS usa para avisar que a
 * imagem vai ficar borrada; o ideal é a recomendação editorial, arredondada
 * para um número que alguém consegue decorar. Ler o 'destino' é o que garante
 * que o manual diga exatamente o que o painel diz.
 *
 * COMO NÃO MENTE
 *
 * Ler prosa seria frágil se o script desistisse em silêncio. Ele não desiste:
 * qualquer campo cujo 'destino' não dê para ler, qualquer campo novo que
 * ninguém nomeou, e qualquer tamanho ideal que não bata com o min_w/min_h
 * param o script com erro e código de saída diferente de zero. Em vez de uma
 * tabela errada, um erro.
 *
 * COMO USAR
 *
 *   php docs/manual/gerar-tabela-imagens.php            → reescreve os dois documentos
 *   php docs/manual/gerar-tabela-imagens.php --conferir → não escreve; sai 1 se algo mudou
 *   php docs/manual/gerar-tabela-imagens.php --mostrar  → só imprime a tabela
 *
 * O `--conferir` roda no job `lint` do deploy: se alguém mudar um campo do
 * painel e esquecer de rodar o gerador, o pull request fica vermelho.
 */

declare( strict_types=1 );

const RAIZ = __DIR__ . '/../..';

/** Onde cada campo de imagem aparece, como a tabela vai chamá-lo.
 *
 * A chave é "<origem>:<name do campo>". Campo de imagem que não estiver aqui
 * para o script — é melhor um erro do que uma tabela faltando uma linha que
 * ninguém vai notar. Ao acrescentar um campo de upload no painel,
 * acrescente o nome dele aqui também.
 *
 * A ordem desta lista é a ordem das linhas na tabela: do que se publica todo
 * dia para o que se mexe uma vez por ano.
 */
const NOMES = array(
	'page-admin-noticia-form.php:capa'        => 'Notícia — capa',
	'page-admin-publicacao-form.php:capa'     => 'Livro — capa',
	'page-admin-podcast-form.php:capa'        => 'Podcast — capa do episódio',
	'page-admin-evento-form.php:capa'         => 'Congresso — capa',
	'page-admin-evento-form.php:fotos[]'      => 'Congresso — foto da galeria',
	'page-admin-evento-form.php:colab_logo'   => 'Congresso — logo de parceiro',
	'page-admin-rede-form.php:avatar'         => 'Rede — avatar',
	'admin-institucional.php:diretoria'       => 'Diretoria — foto',
	'admin-institucional.php:conselho_fiscal' => 'Conselho Fiscal — foto',
	'admin-institucional.php:apoio_permanente' => 'Apoio Permanente — logo',
	'admin-institucional.php:memorial'        => 'Memorial — retrato',
);

/** Diferença tolerada entre a proporção do tamanho ideal e a do min_w/min_h.
 *
 * Não é zero porque o min_w/min_h é arredondado para pixel inteiro: a capa do
 * congresso é 3:2 e está declarada como 520 × 347, que dá 1,4986 em vez de
 * 1,5. Meio por cento cobre o arredondamento e ainda pega um 4:5 trocado por
 * 3:4 (que diferem em 6%).
 */
const TOLERANCIA_PROPORCAO = 0.005;

/* =========================================================================
 * 1. LER O CÓDIGO
 * ========================================================================= */

/**
 * Lê um literal de array PHP sem executá-lo, com o tokenizador da própria
 * linguagem. Devolve só os pares `'chave' => escalar`; chaves cujo valor é
 * uma variável (`$ibdmar_capa_id`) ou outra expressão são ignoradas, e um
 * valor embrulhado em `__( '…', 'ibdmar' )` devolve a string de dentro.
 *
 * Usar o tokenizador, e não uma expressão regular, é o que faz isto aguentar
 * vírgula a mais, quebra de linha no meio do argumento e aspas dentro da
 * frase. E, ao contrário de um eval, não roda nada do que lê.
 *
 * @param array $tokens Saída de token_get_all() do arquivo inteiro.
 * @param int   $i      Índice do '(' que abre o array. Avança até o ')' par.
 * @return array<string, string|int>
 */
function ler_array_literal( array $tokens, int $i, ?int &$fim = null ): array {
	$profundidade = 0;
	$pares        = array();
	$chave        = null;
	$esperando    = false;

	for ( $n = count( $tokens ); $i < $n; $i++ ) {
		$t = $tokens[ $i ];

		if ( '(' === $t || '[' === $t ) {
			$profundidade++;
			continue;
		}

		if ( ')' === $t || ']' === $t ) {
			$profundidade--;
			if ( 0 === $profundidade ) {
				$fim = $i;
				return $pares;
			}
			continue;
		}

		if ( is_array( $t ) && in_array( $t[0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
			continue;
		}

		// Só o nível de cima interessa: 'ratio' => '3/2' e companhia. Um
		// array aninhado (nenhum hoje) ficaria de fora em vez de confundir
		// as chaves dele com as de cá.
		if ( $profundidade > 1 ) {
			// Dentro de __( '…', 'ibdmar' ): a primeira string é o texto.
			if ( $esperando && is_array( $t ) && T_CONSTANT_ENCAPSED_STRING === $t[0] ) {
				$pares[ $chave ] = trim( $t[1], "'\"" );
				$chave           = null;
				$esperando       = false;
			}
			continue;
		}

		if ( is_array( $t ) && T_DOUBLE_ARROW === $t[0] ) {
			$esperando = null !== $chave;
			continue;
		}

		if ( ',' === $t ) {
			$chave     = null;
			$esperando = false;
			continue;
		}

		if ( $esperando ) {
			if ( is_array( $t ) && T_CONSTANT_ENCAPSED_STRING === $t[0] ) {
				$pares[ $chave ] = trim( $t[1], "'\"" );
			} elseif ( is_array( $t ) && T_LNUMBER === $t[0] ) {
				$pares[ $chave ] = (int) $t[1];
			} elseif ( is_array( $t ) && T_STRING === $t[0] && in_array( strtolower( $t[1] ), array( '__', 'esc_html__', 'esc_attr__' ), true ) ) {
				// Entra no __( … ): a string vem no próximo nível.
				continue;
			} else {
				// Variável ou expressão: este campo não tem valor literal aqui.
				$chave = null;
			}
			$esperando = false;
			continue;
		}

		if ( is_array( $t ) && T_CONSTANT_ENCAPSED_STRING === $t[0] ) {
			$chave = trim( $t[1], "'\"" );
		}
	}

	$fim = $i;
	return $pares;
}

/**
 * Os campos declarados nas chamadas de campo-midia dos formulários do painel.
 *
 * @return array<int, array<string, mixed>>
 */
function campos_dos_formularios(): array {
	$achados = array();
	$arquivos = glob( RAIZ . '/wp-content/themes/ibdmar/page-admin-*.php' );
	sort( $arquivos );

	foreach ( $arquivos as $arquivo ) {
		$tokens = token_get_all( (string) file_get_contents( $arquivo ) );

		for ( $i = 0, $n = count( $tokens ); $i < $n; $i++ ) {
			$t = $tokens[ $i ];

			if ( ! is_array( $t ) || T_CONSTANT_ENCAPSED_STRING !== $t[0] ) {
				continue;
			}

			if ( false === strpos( $t[1], 'template-parts/admin/campo-midia' ) ) {
				continue;
			}

			// Achada a chamada: o array de argumentos é o próximo '(' depois
			// do 'null' que vem como segundo parâmetro.
			for ( $j = $i + 1; $j < $n; $j++ ) {
				if ( '(' === $tokens[ $j ] ) {
					$campo = ler_array_literal( $tokens, $j );
					if ( isset( $campo['name'] ) ) {
						$campo['origem'] = basename( $arquivo );
						$campo['chave']  = basename( $arquivo ) . ':' . $campo['name'];
						$achados[]       = $campo;
					}
					break;
				}
				// 'array' e 'null' são palavras pelo caminho; qualquer outra
				// coisa que não seja espaço significa que a chamada acabou.
				if ( is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], array( T_WHITESPACE, T_STRING, T_ARRAY, T_COMMENT ), true ) ) {
					continue;
				}
				if ( ',' === $tokens[ $j ] ) {
					continue;
				}
				break;
			}
		}
	}

	return $achados;
}

/**
 * Os campos declarados nos `'preview' => array( … )` de
 * inc/admin-institucional.php. A chave de cada um é o slug do cadastro
 * (diretoria, memorial…), que é a chave do array que contém o preview.
 *
 * @return array<int, array<string, mixed>>
 */
function campos_do_institucional(): array {
	$arquivo = RAIZ . '/wp-content/themes/ibdmar/inc/admin-institucional.php';
	$tokens  = token_get_all( (string) file_get_contents( $arquivo ) );
	$achados = array();
	$slug    = null;

	for ( $i = 0, $n = count( $tokens ); $i < $n; $i++ ) {
		$t = $tokens[ $i ];

		if ( ! is_array( $t ) || T_CONSTANT_ENCAPSED_STRING !== $t[0] ) {
			continue;
		}

		$texto = trim( $t[1], "'\"" );

		// Guarda a última chave vista que parece slug de cadastro: é a do
		// array dentro do qual o 'preview' seguinte está.
		if ( preg_match( '/^[a-z][a-z_]+$/', $texto ) && 'preview' !== $texto ) {
			for ( $k = $i + 1; $k < $n; $k++ ) {
				if ( is_array( $tokens[ $k ] ) && T_WHITESPACE === $tokens[ $k ][0] ) {
					continue;
				}
				if ( is_array( $tokens[ $k ] ) && T_DOUBLE_ARROW === $tokens[ $k ][0] ) {
					// 'slug' => array( … ) — é um cadastro.
					for ( $m = $k + 1; $m < $n; $m++ ) {
						if ( is_array( $tokens[ $m ] ) && T_WHITESPACE === $tokens[ $m ][0] ) {
							continue;
						}
						if ( is_array( $tokens[ $m ] ) && T_ARRAY === $tokens[ $m ][0] ) {
							$slug = $texto;
						}
						break;
					}
				}
				break;
			}
			continue;
		}

		if ( 'preview' !== $texto || null === $slug ) {
			continue;
		}

		for ( $j = $i + 1; $j < $n; $j++ ) {
			if ( '(' === $tokens[ $j ] ) {
				$campo           = ler_array_literal( $tokens, $j );
				$campo['origem'] = basename( $arquivo );
				$campo['name']   = $slug;
				$campo['chave']  = basename( $arquivo ) . ':' . $slug;
				$achados[]       = $campo;
				break;
			}
			if ( is_array( $tokens[ $j ] ) && in_array( $tokens[ $j ][0], array( T_WHITESPACE, T_ARRAY, T_DOUBLE_ARROW ), true ) ) {
				continue;
			}
			break;
		}
	}

	return $achados;
}

/* =========================================================================
 * 2. ENTENDER O 'DESTINO' E CONFERIR
 * ========================================================================= */

/** Para o script com uma mensagem. Nunca devolve uma tabela pela metade. */
function parar( string $mensagem ): never {
	fwrite( STDERR, "ERRO: {$mensagem}\n" );
	exit( 1 );
}

/**
 * Lê a frase do campo e devolve a linha da tabela: proporção e tamanho
 * recomendado, nas palavras do próprio painel.
 *
 * @param array $campo Campo lido do código.
 * @return array{nome: string, proporcao: string, recomendado: string}
 */
function linha_da_tabela( array $campo ): array {
	$chave   = (string) $campo['chave'];
	$destino = (string) ( $campo['destino'] ?? '' );

	if ( ! isset( NOMES[ $chave ] ) ) {
		parar(
			"campo de imagem sem nome na tabela: {$chave}.\n" .
			"       Acrescente-o em NOMES, no topo de docs/manual/gerar-tabela-imagens.php."
		);
	}

	if ( '' === $destino ) {
		parar( "o campo {$chave} não declara 'destino' — sem ele não há o que dizer na tabela." );
	}

	$nome  = NOMES[ $chave ];
	$min_w = (int) ( $campo['min_w'] ?? 0 );
	$min_h = (int) ( $campo['min_h'] ?? 0 );

	// Logo: não tem proporção fixa, o que importa é a altura. O painel diz
	// "70 px de altura, sem corte"; a recomendação é o dobro, para tela
	// retina, e PNG por causa do fundo transparente.
	if ( preg_match( '/(\d+)\s*px de altura, sem corte/u', $destino, $m ) ) {
		return array(
			'nome'        => $nome,
			'proporcao'   => 'livre',
			'recomendado' => 'PNG transparente, altura ≥ ' . ( (int) $m[1] * 2 ) . ' px',
		);
	}

	if ( ! preg_match( '/ideal\s+([\d]+)\s*×\s*([\d]+)\s*px/u', $destino, $m ) ) {
		parar(
			"não achei o tamanho ideal no 'destino' do campo {$chave}.\n" .
			"       Esperava \"ideal 1200 × 800 px\" (com × de multiplicação) ou\n" .
			"       \"90 px de altura, sem corte\" para logo. O texto é:\n" .
			"       \"{$destino}\""
		);
	}

	$ideal_w = (int) $m[1];
	$ideal_h = (int) $m[2];

	if ( ! preg_match( '/(retrato|paisagem|quadrado)\s+(\d+):(\d+)/u', $destino, $p ) ) {
		parar(
			"não achei a proporção no 'destino' do campo {$chave}.\n" .
			"       Esperava \"paisagem 3:2\", \"retrato 4:5\" ou \"quadrado 1:1\". O texto é:\n" .
			"       \"{$destino}\""
		);
	}

	$forma      = $p[1];
	$prop_texto = $p[2] . ':' . $p[3];
	$prop_valor = (int) $p[2] / (int) $p[3];

	// Três conferências. Cada uma pega um jeito diferente de a frase e os
	// números se desencontrarem — que é justamente o que acontece quando
	// alguém mexe num e esquece do outro.
	$proporcao_ideal = $ideal_w / $ideal_h;

	if ( abs( $proporcao_ideal - $prop_valor ) > TOLERANCIA_PROPORCAO ) {
		parar(
			"no campo {$chave}, a frase diz {$prop_texto} mas o tamanho ideal\n" .
			"       {$ideal_w} × {$ideal_h} px dá " . round( $proporcao_ideal, 3 ) . ". Um dos dois está errado."
		);
	}

	if ( $min_w > 0 && $min_h > 0 ) {
		$proporcao_minima = $min_w / $min_h;
		if ( abs( $proporcao_ideal - $proporcao_minima ) > TOLERANCIA_PROPORCAO ) {
			parar(
				"no campo {$chave}, o tamanho ideal {$ideal_w} × {$ideal_h} px não tem a mesma\n" .
				"       proporção do mínimo declarado ({$min_w} × {$min_h} px). Um dos dois está errado."
			);
		}

		if ( $ideal_w < $min_w || $ideal_h < $min_h ) {
			parar(
				"no campo {$chave}, o tamanho ideal {$ideal_w} × {$ideal_h} px é MENOR que o\n" .
				"       mínimo {$min_w} × {$min_h} px que o painel exige para a imagem não borrar."
			);
		}
	}

	// Medida em pixel se escreve sem separador de milhar: "1080 × 1350 px",
	// como está no painel e em toda a documentação do projeto.
	return array(
		'nome'        => $nome,
		'proporcao'   => $prop_texto . ' (' . $forma . ')',
		'recomendado' => $ideal_w . ' × ' . $ideal_h . ' px',
	);
}

/**
 * Todas as linhas, na ordem de NOMES.
 *
 * @return array<int, array{nome: string, proporcao: string, recomendado: string}>
 */
function montar_tabela(): array {
	$campos = array_merge( campos_dos_formularios(), campos_do_institucional() );
	$por_chave = array();

	foreach ( $campos as $campo ) {
		// O formulário do institucional repassa o preview por variável, então
		// a chamada de lá não tem valores literais: os números estão na
		// configuração, que já foi lida. Pular evita uma linha vazia.
		if ( ! isset( $campo['destino'] ) ) {
			continue;
		}
		$por_chave[ (string) $campo['chave'] ] = $campo;
	}

	// A conferência nos dois sentidos. A de baixo (nome esperado que sumiu do
	// código) é a óbvia; esta aqui é a que pega o caso mais comum: alguém
	// acrescenta um campo de upload numa tela e a tabela continua montando
	// as 11 linhas de sempre, sem a nova. Sem este laço, o campo novo some
	// da documentação em silêncio — que é exatamente o problema que este
	// script existe para não ter.
	$sem_nome = array_diff( array_keys( $por_chave ), array_keys( NOMES ) );

	if ( $sem_nome ) {
		parar(
			"campo de imagem no painel que não está na tabela: " . implode( ', ', $sem_nome ) . ".\n" .
			"       Acrescente-o em NOMES, no topo de docs/manual/gerar-tabela-imagens.php,\n" .
			"       com o nome que a equipe vai ler na tabela (ex.: 'Rede — avatar')."
		);
	}

	$linhas = array();

	foreach ( array_keys( NOMES ) as $chave ) {
		if ( ! isset( $por_chave[ $chave ] ) ) {
			parar(
				"a tabela espera o campo {$chave}, que não existe mais no código.\n" .
				"       Se o campo foi removido do painel, tire-o de NOMES."
			);
		}
		$linhas[] = linha_da_tabela( $por_chave[ $chave ] );
	}

	return $linhas;
}

/* =========================================================================
 * 3. ESCREVER NOS DOCUMENTOS
 * ========================================================================= */

const MARCA_INICIO = 'TABELA-IMAGENS:INICIO';
const MARCA_FIM    = 'TABELA-IMAGENS:FIM';

function tabela_html( array $linhas ): string {
	$saida = "\t\t\t\t\t<tbody>\n";

	foreach ( $linhas as $l ) {
		$saida .= sprintf(
			"\t\t\t\t\t\t<tr><td>%s</td><td>%s</td><td class=\"num\">%s</td></tr>\n",
			htmlspecialchars( $l['nome'], ENT_QUOTES, 'UTF-8' ),
			htmlspecialchars( $l['proporcao'], ENT_QUOTES, 'UTF-8' ),
			htmlspecialchars( $l['recomendado'], ENT_QUOTES, 'UTF-8' )
		);
	}

	return $saida . "\t\t\t\t\t</tbody>";
}

function tabela_markdown( array $linhas ): string {
	$saida = "| Onde a imagem aparece | Proporção | **Mande assim** |\n|---|---|---|\n";

	foreach ( $linhas as $l ) {
		$saida .= sprintf( "| **%s** | %s | **%s** |\n", $l['nome'], $l['proporcao'], $l['recomendado'] );
	}

	return rtrim( $saida, "\n" );
}

/**
 * Troca o que está entre os marcadores. Devolve o texto novo, ou para se os
 * marcadores não estiverem lá — escrever a tabela num lugar errado do arquivo
 * seria pior do que não escrever.
 */
function substituir_entre_marcadores( string $texto, string $novo, string $arquivo ): string {
	$padrao = '/(' . preg_quote( MARCA_INICIO, '/' ) . '.*?\n)(.*?)(\n[^\n]*' . preg_quote( MARCA_FIM, '/' ) . ')/s';

	if ( ! preg_match( $padrao, $texto ) ) {
		parar(
			"não achei os marcadores em {$arquivo}.\n" .
			'       O arquivo precisa ter um comentário com ' . MARCA_INICIO . ' e outro com ' . MARCA_FIM . '.'
		);
	}

	return preg_replace_callback(
		$padrao,
		static fn( array $m ): string => $m[1] . $novo . $m[3],
		$texto
	);
}

/* =========================================================================
 * 4. RODAR
 * ========================================================================= */

$modo = $argv[1] ?? '--escrever';

if ( ! in_array( $modo, array( '--escrever', '--conferir', '--mostrar' ), true ) ) {
	fwrite( STDERR, "Uso: php docs/manual/gerar-tabela-imagens.php [--escrever|--conferir|--mostrar]\n" );
	exit( 2 );
}

$linhas = montar_tabela();

if ( '--mostrar' === $modo ) {
	echo tabela_markdown( $linhas ), "\n";
	exit( 0 );
}

$alvos = array(
	RAIZ . '/docs/manual/manual-painel.html' => tabela_html( $linhas ),
	RAIZ . '/GUIA-IMAGENS.md'                => tabela_markdown( $linhas ),
);

$desatualizados = array();

foreach ( $alvos as $caminho => $tabela ) {
	$atual = (string) file_get_contents( $caminho );
	$novo  = substituir_entre_marcadores( $atual, $tabela, basename( $caminho ) );

	if ( $atual === $novo ) {
		echo basename( $caminho ) . ": já está em dia.\n";
		continue;
	}

	if ( '--conferir' === $modo ) {
		$desatualizados[] = basename( $caminho );
		continue;
	}

	file_put_contents( $caminho, $novo );
	echo basename( $caminho ) . ": tabela atualizada.\n";
}

if ( $desatualizados ) {
	fwrite(
		STDERR,
		"\nERRO: a tabela de imagens está desatualizada em: " . implode( ', ', $desatualizados ) . ".\n" .
		"      Algum campo de imagem do painel mudou e os documentos ficaram para trás.\n" .
		"      Rode `php docs/manual/gerar-tabela-imagens.php` e inclua o resultado no commit.\n"
	);
	exit( 1 );
}

echo count( $linhas ) . " campos de imagem lidos do código.\n";
