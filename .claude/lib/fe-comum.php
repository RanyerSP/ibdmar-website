<?php
/**
 * Biblioteca comum dos verificadores de front-end das skills (.claude/skills/fe-*).
 *
 * Por que existe: cada skill tem um script `verificar-*.php` que faz a parte
 * MECÂNICA da conferência — o que é possível decidir lendo o arquivo, sem
 * opinião. O que sobra (se o contraste real passa no fundo real, se o texto
 * faz sentido em 4 idiomas, se o componente é o certo para o caso) fica para
 * a leitura do agente, que é quem lê o relatório destes scripts.
 *
 * Os scripts NUNCA alteram arquivo nenhum: só leem e imprimem achados.
 *
 * Saída e código de saída:
 *   0 = nenhum achado, ou só achados de severidade "aviso"
 *   1 = pelo menos um achado de severidade "erro"
 *   2 = erro de uso do próprio script (pasta não encontrada etc.)
 *
 * Opções aceitas por todos os scripts:
 *   --diff[=<ref>]   confere só os arquivos mudados em relação a <ref>
 *                    (padrão: origin/main) — é o modo usado antes de abrir PR
 *   --json           imprime os achados em JSON em vez de texto
 *   --ajuda          explica o que o script confere
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 2 );
}

/** Raiz do repositório (este arquivo fica em .claude/lib/). */
function fe_raiz(): string {
	return dirname( __DIR__, 2 );
}

/** Pasta do tema, onde vive todo o front-end. */
function fe_tema(): string {
	return fe_raiz() . '/wp-content/themes/ibdmar';
}

/**
 * Caminho curto, relativo à raiz do repo — é assim que os achados são
 * mostrados, para o caminho caber na linha e ser clicável no editor.
 */
function fe_curto( string $caminho ): string {
	$raiz = fe_raiz() . '/';
	return str_starts_with( $caminho, $raiz ) ? substr( $caminho, strlen( $raiz ) ) : $caminho;
}

/** Lê as opções da linha de comando. */
function fe_opcoes( array $argv ): array {
	$opcoes = array(
		'diff' => null,   // null = conferir tudo; string = ref do git
		'json' => false,
		'ajuda' => false,
	);

	foreach ( array_slice( $argv, 1 ) as $arg ) {
		if ( '--json' === $arg ) {
			$opcoes['json'] = true;
		} elseif ( '--ajuda' === $arg || '--help' === $arg || '-h' === $arg ) {
			$opcoes['ajuda'] = true;
		} elseif ( '--diff' === $arg ) {
			$opcoes['diff'] = 'origin/main';
		} elseif ( str_starts_with( $arg, '--diff=' ) ) {
			$opcoes['diff'] = substr( $arg, 7 );
		}
	}

	return $opcoes;
}

/**
 * Arquivos a conferir.
 *
 * Sem --diff: todos os arquivos do tema que casam com as extensões.
 * Com --diff: só os que mudaram em relação à ref, o que torna a conferência
 * instantânea e o relatório sobre o SEU trabalho, não sobre o site inteiro.
 *
 * @param string[] $extensoes ex.: array('css'), array('php'), array('php','js')
 * @return string[] caminhos absolutos, já filtrados para existirem
 */
function fe_arquivos( array $extensoes, ?string $diff = null ): array {
	$tema = fe_tema();

	if ( ! is_dir( $tema ) ) {
		fwrite( STDERR, "Pasta do tema não encontrada: {$tema}\n" );
		exit( 2 );
	}

	if ( null !== $diff ) {
		$lista = fe_arquivos_do_diff( $diff );
	} else {
		$lista = array();
		$iterador = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $tema, FilesystemIterator::SKIP_DOTS )
		);
		foreach ( $iterador as $arquivo ) {
			$lista[] = $arquivo->getPathname();
		}
	}

	$extensoes = array_map( 'strtolower', $extensoes );

	$filtrados = array();
	foreach ( $lista as $caminho ) {
		if ( ! is_file( $caminho ) ) {
			continue;
		}
		// Só front-end: o que está dentro do tema.
		if ( ! str_starts_with( $caminho, $tema . '/' ) ) {
			continue;
		}
		if ( ! in_array( strtolower( pathinfo( $caminho, PATHINFO_EXTENSION ) ), $extensoes, true ) ) {
			continue;
		}
		$filtrados[] = $caminho;
	}

	sort( $filtrados );
	return $filtrados;
}

/**
 * Arquivos mudados em relação a uma ref do git (caminhos absolutos).
 *
 * Usa `git diff --name-only <ref>...HEAD` mais os arquivos ainda não
 * commitados — porque o momento de rodar isso é justamente enquanto a
 * mudança está na mão, antes do commit.
 */
function fe_arquivos_do_diff( string $ref ): array {
	$raiz = fe_raiz();
	$ref_segura = escapeshellarg( $ref );

	// Se a ref não existe (clone raso, branch nova sem origin), cai para HEAD:
	// confere o que não está commitado, em vez de parar com erro.
	exec( "cd {$raiz} && git rev-parse --verify --quiet {$ref_segura}", $saida, $status );
	$base = ( 0 === $status ) ? $ref : 'HEAD';

	$base_segura = escapeshellarg( $base );
	$comandos = array(
		"cd {$raiz} && git diff --name-only --diff-filter=d {$base_segura}...HEAD 2>/dev/null",
		"cd {$raiz} && git diff --name-only --diff-filter=d 2>/dev/null",
		"cd {$raiz} && git diff --name-only --diff-filter=d --cached 2>/dev/null",
		"cd {$raiz} && git ls-files --others --exclude-standard 2>/dev/null",
	);

	$arquivos = array();
	foreach ( $comandos as $comando ) {
		$linhas = array();
		exec( $comando, $linhas );
		foreach ( $linhas as $linha ) {
			$linha = trim( $linha );
			if ( '' !== $linha ) {
				$arquivos[ $raiz . '/' . $linha ] = true;
			}
		}
	}

	return array_keys( $arquivos );
}

/**
 * Tira os comentários /* ... *​/ de um CSS, mas PRESERVA a quebra de linha, de
 * modo que o número de linha de cada achado continue sendo o número real do
 * arquivo. Sem isso, metade dos achados cairia dentro de comentário — o tema
 * documenta cada decisão de cor em comentário, com o hex no texto.
 */
function fe_css_sem_comentarios( string $css ): string {
	return preg_replace_callback(
		'#/\*.*?\*/#s',
		static fn( array $m ): string => str_repeat( "\n", substr_count( $m[0], "\n" ) ),
		$css
	);
}

/**
 * O mesmo para PHP: devolve o código sem comentários (preservando linhas),
 * usando o próprio analisador do PHP, não regex — um `//` dentro de uma
 * string ('https://...') não é comentário, e regex erraria isso.
 */
function fe_php_sem_comentarios( string $codigo ): string {
	$tokens = @token_get_all( $codigo );

	if ( ! is_array( $tokens ) ) {
		return $codigo;
	}

	$saida = '';
	foreach ( $tokens as $token ) {
		if ( is_array( $token ) && in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ) {
			$saida .= str_repeat( "\n", substr_count( $token[1], "\n" ) );
			continue;
		}
		$saida .= is_array( $token ) ? $token[1] : $token;
	}

	return $saida;
}

/**
 * Mascara os blocos PHP de um template para que o HTML possa ser lido por
 * regex sem tropeçar neles.
 *
 * Por que isso é necessário: num template, um atributo pode ter PHP dentro —
 *
 *   <img src="<?php echo esc_url( $x ); ?>" alt="">
 *
 * O `>` do `?>` fecha a tag antes da hora para qualquer regex do tipo
 * `<img[^>]*>`, e a conferência do alt="" passa longe dele. O contrário
 * também acontece: um `'<img'` escrito dentro de uma string PHP (como em
 * inc/imagens-conteudo.php, que monta HTML por regex) seria lido como tag de
 * verdade.
 *
 * A solução é trocar APENAS os caracteres `<` e `>` de dentro dos blocos PHP
 * por dois caracteres de controle (\x01 e \x02). Troca de um caractere por um
 * caractere: o arquivo continua do mesmo tamanho, as quebras de linha ficam no
 * lugar, e por isso todo deslocamento e todo número de linha continuam
 * valendo. O texto do PHP (esc_html, __(), o nome das variáveis) continua
 * legível, o que importa para saber se um trecho produz texto — e os blocos
 * seguem reconhecíveis, porque \x01 e \x02 não aparecem em HTML de verdade.
 */
const FE_ABRE = "\x01";
const FE_FECHA = "\x02";

function fe_mascarar_php( string $codigo ): string {
	return preg_replace_callback(
		'/<\?(?:php|=)?.*?(?:\?>|\z)/s',
		static fn( array $m ): string => strtr( $m[0], array( '<' => FE_ABRE, '>' => FE_FECHA ) ),
		$codigo
	);
}

/** Devolve um trecho mascarado à forma legível, para aparecer no relatório. */
function fe_desmascarar( string $trecho ): string {
	return strtr( $trecho, array( FE_ABRE => '<', FE_FECHA => '>' ) );
}

/** Tira os blocos PHP já mascarados, deixando só o HTML literal. */
function fe_sem_blocos_php( string $trecho ): string {
	return (string) preg_replace( '/' . FE_ABRE . '\?.*?(?:\?' . FE_FECHA . '|\z)/s', '', $trecho );
}

/** Lê um arquivo em linhas numeradas a partir de 1. */
function fe_linhas( string $conteudo ): array {
	$linhas = preg_split( '/\R/', $conteudo );
	return array_combine( range( 1, count( $linhas ) ), $linhas );
}

/**
 * Acumulador de achados.
 *
 * Severidade:
 *   'erro'  = quebra uma regra do projeto e sai do padrão de forma visível
 *             (ou invisível e pior: um var() inexistente vira zero)
 *   'aviso' = merece olhada humana, mas pode ter motivo documentado
 */
final class FeAchados {
	/** @var array<int,array<string,mixed>> */
	private array $achados = array();

	public function add(
		string $severidade,
		string $regra,
		string $arquivo,
		int $linha,
		string $mensagem,
		string $trecho = ''
	): void {
		$this->achados[] = array(
			'severidade' => $severidade,
			'regra'      => $regra,
			'arquivo'    => fe_curto( $arquivo ),
			'linha'      => $linha,
			'mensagem'   => $mensagem,
			'trecho'     => trim( fe_desmascarar( $trecho ) ),
		);
	}

	public function erro( string $regra, string $arquivo, int $linha, string $mensagem, string $trecho = '' ): void {
		$this->add( 'erro', $regra, $arquivo, $linha, $mensagem, $trecho );
	}

	public function aviso( string $regra, string $arquivo, int $linha, string $mensagem, string $trecho = '' ): void {
		$this->add( 'aviso', $regra, $arquivo, $linha, $mensagem, $trecho );
	}

	public function tem_erro(): bool {
		foreach ( $this->achados as $achado ) {
			if ( 'erro' === $achado['severidade'] ) {
				return true;
			}
		}
		return false;
	}

	public function total(): int {
		return count( $this->achados );
	}

	/**
	 * Imprime o relatório e devolve o código de saída.
	 *
	 * @param string $titulo    Nome da conferência, no cabeçalho.
	 * @param int    $conferidos Quantos arquivos foram lidos.
	 */
	public function relatorio( string $titulo, int $conferidos, bool $json = false ): int {
		if ( $json ) {
			echo json_encode(
				array(
					'conferencia' => $titulo,
					'arquivos'    => $conferidos,
					'achados'     => $this->achados,
				),
				JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
			), "\n";
			return $this->tem_erro() ? 1 : 0;
		}

		echo "\n{$titulo}\n";
		echo str_repeat( '=', mb_strlen( $titulo ) ), "\n";
		echo "Arquivos conferidos: {$conferidos}\n";

		if ( ! $this->achados ) {
			echo "\nNenhum achado. ✔\n";
			return 0;
		}

		// Agrupado por regra: o agente lê melhor 3 grupos de 10 do que 30
		// linhas soltas, e a correção costuma ser a mesma dentro do grupo.
		$por_regra = array();
		foreach ( $this->achados as $achado ) {
			$por_regra[ $achado['regra'] ][] = $achado;
		}

		$erros = 0;
		$avisos = 0;
		foreach ( $this->achados as $achado ) {
			'erro' === $achado['severidade'] ? $erros++ : $avisos++;
		}

		echo "Achados: {$erros} erro(s), {$avisos} aviso(s)\n";

		foreach ( $por_regra as $regra => $lista ) {
			$sev = 'aviso';
			foreach ( $lista as $achado ) {
				if ( 'erro' === $achado['severidade'] ) {
					$sev = 'erro';
					break;
				}
			}
			$marca = 'erro' === $sev ? '[ERRO] ' : '[aviso]';
			echo "\n{$marca} {$regra} (" . count( $lista ) . ")\n";
			echo '  ', $lista[0]['mensagem'], "\n";

			foreach ( $lista as $achado ) {
				echo "    {$achado['arquivo']}:{$achado['linha']}";
				if ( '' !== $achado['trecho'] ) {
					$trecho = mb_substr( preg_replace( '/\s+/', ' ', $achado['trecho'] ), 0, 110 );
					echo "  →  {$trecho}";
				}
				echo "\n";
			}
		}

		echo "\n";
		return $this->tem_erro() ? 1 : 0;
	}
}

/**
 * O arquivo gera tela do site público (quatro idiomas) ou tela da equipe?
 *
 * Esta diferença decide a conferência mais importante do script. O site
 * público é PT/EN/ES/FR e todo texto dele precisa de tradução. O painel
 * administrativo, os rótulos de campo do ACF e os rótulos de CPT do wp-admin
 * são telas da equipe do IBDMar, que trabalha em português: as chamadas __()
 * estão lá (custa nada e deixa a porta aberta), mas ninguém espera tradução.
 *
 * Sem essa separação o relatório teria ~656 avisos de painel afogando as duas
 * dezenas que são do site de verdade.
 */
function fe_publico( string $arquivo ): bool {
	$nome = basename( $arquivo );

	if ( str_contains( $arquivo, '/template-parts/admin/' ) ) {
		return false;
	}

	if ( str_starts_with( $nome, 'admin-' ) || str_starts_with( $nome, 'page-admin-' ) ) {
		return false;
	}

	// Telas e definições que só aparecem no wp-admin.
	return ! in_array(
		$nome,
		array( 'acf-fields.php', 'translation-audit.php', 'post-types.php', 'pos-deploy.php' ),
		true
	);
}


/**
 * Faixas do arquivo que montam dados para scripts DO PAINEL.
 *
 * Caso real: inc/enqueue.php é um arquivo do site público, mas as ~22 frases
 * do wp_localize_script( 'ibdmar-admin-form-guard', ... ) e do
 * 'ibdmar-admin-upload-preview' são da interface do painel — tela da equipe,
 * em português. Sem isso elas apareceriam como "falta traduzir", e são o
 * maior grupo de falso positivo do script.
 *
 * Reconhece pelo handle: wp_localize_script cujo primeiro argumento tem
 * "admin" no nome.
 *
 * @return array<int,array{0:int,1:int}> pares [início, fim] de deslocamento
 */
function fe_faixas_painel( string $codigo ): array {
	$faixas = array();

	if ( ! preg_match_all( '/\bwp_localize_script\s*\(/', $codigo, $m, PREG_OFFSET_CAPTURE ) ) {
		return $faixas;
	}

	foreach ( $m[0] as $achado ) {
		$pos_abre = $achado[1] + strlen( $achado[0] ) - 1;
		$fim = fe_fim_da_chamada( $codigo, $pos_abre );
		if ( null === $fim ) {
			continue;
		}
		$argumentos = fe_argumentos( $codigo, $pos_abre );
		$handle = null === $argumentos ? null : fe_valor_literal( $argumentos[0] ?? '' );
		if ( null !== $handle && str_contains( $handle, 'admin' ) ) {
			$faixas[] = array( $pos_abre, $fim );
		}
	}

	return $faixas;
}

/** Deslocamento do parêntese que fecha a chamada aberta em $pos_abre. */
function fe_fim_da_chamada( string $codigo, int $pos_abre ): ?int {
	$tamanho = strlen( $codigo );
	$profundidade = 0;
	$aspas = null;

	for ( $i = $pos_abre; $i < $tamanho; $i++ ) {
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
 * Tamanho de arquivo em texto legível.
 *
 * O WordPress tem size_format() para isso, mas estes scripts rodam em PHP
 * puro, sem o WordPress carregado — chamar uma função do WP aqui é erro fatal.
 */
function fe_tamanho( int $bytes ): string {
	if ( $bytes >= 1048576 ) {
		return number_format( $bytes / 1048576, 1, ',', '.' ) . ' MB';
	}
	if ( $bytes >= 1024 ) {
		return number_format( $bytes / 1024, 0, ',', '.' ) . ' KB';
	}
	return $bytes . ' B';
}

/**
 * O projeto marca exceção consciente com `phpcs:ignore <Sniff> -- motivo`, e
 * os scripts respeitam isso: uma exceção já revisada e documentada não deve
 * voltar a aparecer no relatório a cada rodada.
 *
 * Ex.: inc/comprovante.php reusa de propósito o texto 'Invalid post ID.' do
 * próprio WordPress, sem domínio, para herdar a tradução do core — e diz isso
 * num phpcs:ignore WordPress.WP.I18n.MissingArgDomain.
 *
 * Olha a linha e as duas acima, porque a anotação às vezes fica na linha de
 * cima quando a linha do código está cheia.
 *
 * @param array  $linhas_bruto Linhas do arquivo COM os comentários.
 * @param int    $linha        Linha do achado.
 * @param string $padrao       Trecho do nome do sniff, ex.: 'I18n', 'EscapeOutput'.
 */
function fe_tem_phpcs_ignore( array $linhas_bruto, int $linha, string $padrao ): bool {
	for ( $i = max( 1, $linha - 2 ); $i <= $linha; $i++ ) {
		$texto = $linhas_bruto[ $i ] ?? '';
		if ( str_contains( $texto, 'phpcs:ignore' ) && str_contains( $texto, $padrao ) ) {
			return true;
		}
	}
	return false;
}

/** Imprime o texto de --ajuda e sai. */
function fe_ajuda( string $titulo, string $texto ): void {
	echo "\n{$titulo}\n", str_repeat( '=', mb_strlen( $titulo ) ), "\n", $texto, "\n";
	echo "Opções: --diff[=<ref>]  --json  --ajuda\n\n";
	exit( 0 );
}
