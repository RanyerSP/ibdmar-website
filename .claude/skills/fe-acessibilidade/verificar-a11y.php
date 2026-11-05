<?php
/**
 * Conferência mecânica de acessibilidade nos templates e no CSS do tema.
 *
 * Confere o que dá para decidir lendo o arquivo. O que depende de ver a tela
 * (contraste real, tamanho do alvo de toque, ordem de leitura) fica para a
 * leitura do agente — ver SKILL.md.
 *
 * Não altera nada.
 */

require dirname( __DIR__, 2 ) . '/lib/fe-comum.php';

$opcoes = fe_opcoes( $argv );

if ( $opcoes['ajuda'] ) {
	fe_ajuda(
		'fe-acessibilidade — conferência de acessibilidade',
		<<<TXT

Nos templates .php do tema:

  1. <img> sem atributo alt                        [ERRO]
  2. Link ou botão sem nome acessível              [ERRO]
     Só ícone dentro, sem aria-label e sem texto: o leitor de tela anuncia
     "link" e nada mais.
  3. aria-hidden="true" em elemento focável        [ERRO]
     Sem tabindex="-1" ele continua no Tab, mas sem nome nenhum — o pior
     dos dois mundos. Ver o padrão correto em card-noticia.php.
  4. tabindex positivo                             [ERRO]
     Reordena o Tab da página inteira.
  5. Campo de formulário sem rótulo                [aviso]
  6. Mais de um <h1>, ou salto de nível de título  [aviso]
  7. Texto de link vago ("clique aqui")            [aviso]
  8. <table> sem <th>                              [aviso]

No CSS:

  9. outline: none / 0 sem foco alternativo        [ERRO]
     Apaga o anel de foco: quem navega por teclado perde o lugar na tela.
 10. animação sem bloco prefers-reduced-motion     [aviso]

TXT
	);
}

$achados = new FeAchados();

$php_conferir = fe_arquivos( array( 'php' ), $opcoes['diff'] );
$css_conferir = fe_arquivos( array( 'css' ), $opcoes['diff'] );

/** Sinais de que um trecho produz texto visível/anunciável. */
function fe_produz_texto( string $trecho ): bool {
	$sinais = array(
		'esc_html', 'esc_attr', '_e(', '__(', 'the_title', 'get_the_title',
		'the_content', 'get_the_date', 'the_date', 'bloginfo', 'the_excerpt',
		'screen-reader-text', 'aria-label', 'the_field', 'get_field',
		'single_cat_title', 'post_type_archive_title', 'number_format',
	);
	foreach ( $sinais as $sinal ) {
		if ( str_contains( $trecho, $sinal ) ) {
			return true;
		}
	}

	// Link que envolve uma imagem: o alt da imagem É o nome do link. Só vale
	// se o alt tem conteúdo — alt="" marca imagem decorativa e deixaria o
	// link sem nome nenhum.
	if ( preg_match( '/<img\b[^>]*\balt\s*=\s*["\'][^"\']+["\']/i', $trecho ) ) {
		return true;
	}

	// Texto escrito direto no HTML, fora de bloco PHP.
	$sem_php = fe_sem_blocos_php( $trecho );
	$sem_tags = strip_tags( $sem_php );
	$sem_entidades = html_entity_decode( $sem_tags, ENT_QUOTES, 'UTF-8' );

	return (bool) preg_match( '/\p{L}{2,}/u', $sem_entidades );
}

foreach ( $php_conferir as $arquivo ) {
	$bruto = (string) file_get_contents( $arquivo );
	/*
	 * Sem comentários (um exemplo de HTML comentado não é HTML da página) e
	 * com os blocos PHP mascarados, para o fecha-PHP não encerrar as tags
	 * antes da hora. Ver fe_mascarar_php() em .claude/lib/fe-comum.php.
	 */
	$codigo = fe_mascarar_php( fe_php_sem_comentarios( $bruto ) );
	$linhas = fe_linhas( $codigo );

	// Trechos cobertos por <label>…</label>: um campo dentro de um deles já
	// está rotulado, mesmo sem for="".
	$faixas_label = array();
	if ( preg_match_all( '/<label\b.*?<\/label>/is', $codigo, $m_label, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m_label[0] as $achado_label ) {
			$faixas_label[] = array( $achado_label[1], $achado_label[1] + strlen( $achado_label[0] ) );
		}
	}
	$dentro_de_label = static function ( int $offset ) use ( $faixas_label ): bool {
		foreach ( $faixas_label as list( $inicio, $fim ) ) {
			if ( $offset >= $inicio && $offset <= $fim ) {
				return true;
			}
		}
		return false;
	};

	/** Descobre em que linha um deslocamento de caractere cai. */
	$linha_de = static function ( int $offset ) use ( $codigo ): int {
		return substr_count( substr( $codigo, 0, $offset ), "\n" ) + 1;
	};

	/* 1. <img> sem alt. ------------------------------------------------- */
	if ( preg_match_all( '/<img\b[^>]*>/is', $codigo, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $achado ) {
			list( $tag, $offset ) = $achado;
			if ( ! preg_match( '/\balt\s*=/i', $tag ) ) {
				$achados->erro(
					'<img> sem alt',
					$arquivo,
					$linha_de( $offset ),
					'Todo <img> precisa de alt. Imagem que informa: alt descreve a informação. Imagem decorativa: alt="" (vazio, mas presente) — assim o leitor de tela a pula em vez de ler o nome do arquivo. Sem o atributo, ele lê a URL inteira em voz alta.',
					$tag
				);
			}
		}
	}

	/* 2. Link/botão sem nome acessível. --------------------------------- */
	if ( preg_match_all( '/<(a|button)\b([^>]*)>(.*?)<\/\1>/is', $codigo, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$tag_nome = $grupo[1][0];
			$atributos = $grupo[2][0];
			$conteudo = $grupo[3][0];
			$offset = $grupo[0][1];

			$tem_rotulo = (bool) preg_match( '/\baria-label(ledby)?\s*=/i', $atributos );
			if ( $tem_rotulo || fe_produz_texto( $conteudo ) ) {
				continue;
			}

			// Link decorativo já tirado da árvore de acessibilidade: correto,
			// é o padrão de card-noticia.php (a imagem repete o link do título).
			if ( preg_match( '/\baria-hidden\s*=\s*["\']?true/i', $atributos )
				&& preg_match( '/\btabindex\s*=\s*["\']?-1/i', $atributos ) ) {
				continue;
			}

			$achados->erro(
				'link/botão sem nome acessível',
				$arquivo,
				$linha_de( $offset ),
				'O elemento é focável mas não tem nome: o leitor de tela anuncia só "link" ou "botão". Resolva de um destes jeitos: (a) aria-label com o texto da ação, como o .ibdmar-card-noticia__arrow faz; (b) um <span class="screen-reader-text"> com o texto dentro; ou (c) se o elemento só repete um link que já existe ao lado, tire-o da árvore com aria-hidden="true" tabindex="-1" — o padrão do link da imagem em card-noticia.php.',
				'<' . $tag_nome . $atributos . '>'
			);
		}
	}

	/* 3. aria-hidden em elemento focável sem tabindex="-1". ------------- */
	if ( preg_match_all( '/<(a|button|input|select|textarea)\b([^>]*)>/is', $codigo, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$atributos = $grupo[2][0];
			if ( preg_match( '/\baria-hidden\s*=\s*["\']?true/i', $atributos )
				&& ! preg_match( '/\btabindex\s*=\s*["\']?-1/i', $atributos ) ) {
				$achados->erro(
					'aria-hidden em elemento focável',
					$arquivo,
					$linha_de( $grupo[0][1] ),
					'aria-hidden="true" esconde o elemento do leitor de tela, mas NÃO o tira da ordem do Tab. Quem navega por teclado para num elemento que não tem nome nenhum. Acrescente tabindex="-1" junto, como em card-noticia.php.',
					'<' . $grupo[1][0] . $atributos . '>'
				);
			}
		}
	}

	/* 4. tabindex positivo. --------------------------------------------- */
	if ( preg_match_all( '/\btabindex\s*=\s*["\']?([1-9]\d*)/i', $codigo, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$achados->erro(
				'tabindex positivo',
				$arquivo,
				$linha_de( $grupo[0][1] ),
				'tabindex maior que zero tira o elemento da ordem natural e o joga para a frente de TODO o resto da página, inclusive do header. Use só 0 (entra na ordem natural) ou -1 (sai do Tab, mas pode receber foco por código). A ordem certa se resolve mudando a ordem no HTML.',
				$grupo[0][0]
			);
		}
	}

	/* 5. Campo de formulário sem rótulo. -------------------------------- */
	// IDs que têm <label for="..."> no mesmo arquivo.
	$rotulados = array();
	if ( preg_match_all( '/<label\b[^>]*\bfor\s*=\s*["\']([^"\']+)["\']/i', $codigo, $m ) ) {
		foreach ( $m[1] as $id ) {
			$rotulados[ $id ] = true;
		}
	}

	if ( preg_match_all( '/<(input|select|textarea)\b([^>]*)>/is', $codigo, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$tag_nome = $grupo[1][0];
			$atributos = $grupo[2][0];

			// Campos sem rótulo por natureza.
			if ( preg_match( '/\btype\s*=\s*["\']?(hidden|submit|button|reset|image)/i', $atributos ) ) {
				continue;
			}
			if ( preg_match( '/\baria-label(ledby)?\s*=/i', $atributos ) ) {
				continue;
			}

			// <label>texto <input></label>: já rotulado, sem precisar de for="".
			if ( $dentro_de_label( $grupo[0][1] ) ) {
				continue;
			}

			$tem_id = preg_match( '/\bid\s*=\s*["\']([^"\']+)["\']/i', $atributos, $id_m );
			if ( $tem_id && isset( $rotulados[ $id_m[1] ] ) ) {
				continue;
			}
			/*
			 * id montado em PHP — id="<?php echo $x; ..." —, caso em que o
			 * for="" do label também é dinâmico e não há como casar os dois
			 * por texto. Fica para a conferência à mão.
			 *
			 * (O fecha-PHP não aparece escrito aqui de propósito: dentro de um
			 * comentário de uma linha ele encerraria este arquivo.)
			 */
			if ( $tem_id && preg_match( '/[' . FE_ABRE . FE_FECHA . ']|\$|\?php|\?=/', $id_m[1] ) ) {
				continue;
			}

			$achados->aviso(
				'campo sem rótulo',
				$arquivo,
				$linha_de( $grupo[0][1] ),
				'O campo não tem <label for="..."> apontando para o id dele, nem aria-label. Sem rótulo ligado, o leitor de tela anuncia só o tipo do campo, e o clique no texto não foca o campo. placeholder NÃO é rótulo: ele desaparece quando a pessoa começa a digitar. Se o rótulo está montado em PHP ou envolve o campo (<label>texto <input></label>), confira à mão — o script não enxerga esses dois casos.',
				'<' . $tag_nome . ' ' . trim( mb_substr( preg_replace( '/\s+/', ' ', $atributos ), 0, 90 ) )
			);
		}
	}

	/* 6. Títulos: mais de um h1 e saltos de nível. ---------------------- */
	if ( preg_match_all( '/<h([1-6])\b/i', $codigo, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		$niveis = array();
		foreach ( $m as $grupo ) {
			// [nível, linha, deslocamento]
			$niveis[] = array( (int) $grupo[1][0], $linha_de( $grupo[0][1] ), $grupo[0][1] );
		}

		$h1 = array_values( array_filter( $niveis, static fn( array $x ): bool => 1 === $x[0] ) );
		if ( count( $h1 ) > 1 ) {
			foreach ( array_slice( $h1, 1 ) as $i => $extra ) {
				/*
				 * Dois h1 em ramos diferentes de um if/else de template não
				 * saem na mesma página — é o caso do index.php, que tem um h1
				 * no ramo is_singular() e outro no ramo de listagem. Se há um
				 * else/elseif entre os dois, não há nada a relatar.
				 */
				$anterior_h1 = $h1[ $i ];
				$miolo = substr( $codigo, $anterior_h1[2], $extra[2] - $anterior_h1[2] );
				if ( preg_match( '/\b(else|elseif)\b/', fe_desmascarar( $miolo ) ) ) {
					continue;
				}

				$achados->aviso(
					'mais de um <h1>',
					$arquivo,
					$extra[1],
					'A página deve ter um <h1> só: é o título da página para o leitor de tela e para o Google. Dois h1 no mesmo template normalmente significam que um deles devia ser h2. Confira se os dois caem na mesma tela — um pode estar dentro de um if de template.',
					'<h1>'
				);
			}
		}

		$anterior = null;
		foreach ( $niveis as list( $nivel, $linha_n ) ) {
			if ( null !== $anterior && $nivel > $anterior + 1 ) {
				$achados->aviso(
					'salto de nível de título',
					$arquivo,
					$linha_n,
					"Título pulou de h{$anterior} para h{$nivel}. Quem usa leitor de tela navega pela lista de títulos, e um nível faltando quebra a hierarquia — parece que falta uma seção. O tamanho na tela vem da CLASSE, não do nível: use o nível certo e ajuste o visual pelo CSS, como card-noticia.php faz com o parâmetro heading_level. Em arquivo que é só um pedaço de página (template-parts), o nível de cima pode estar em outro arquivo — confira antes.",
					"h{$anterior} → h{$nivel}"
				);
			}
			$anterior = $nivel;
		}
	}

	/* 7. Texto de link vago. -------------------------------------------- */
	$vagos = array( 'clique aqui', 'clica aqui', 'aqui', 'leia mais', 'saiba mais', 'ver mais', 'mais', 'link', 'veja' );
	if ( preg_match_all( '/<a\b[^>]*>(.*?)<\/a>/is', $codigo, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
		foreach ( $m as $grupo ) {
			$texto = $grupo[1][0];
			// Pega só o texto literal das chamadas de tradução, que é onde o
			// texto do link realmente está neste tema.
			if ( ! preg_match( '/(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*[\'"]([^\'"]+)[\'"]/', $texto, $t ) ) {
				continue;
			}
			$limpo = mb_strtolower( trim( $t[1] ) );
			$limpo = rtrim( $limpo, " .!…\u{2026}" );
			if ( in_array( $limpo, $vagos, true ) ) {
				$achados->aviso(
					'texto de link vago',
					$arquivo,
					$linha_de( $grupo[0][1] ),
					'Leitor de tela oferece a lista de links da página fora do contexto do parágrafo. Uma lista de dez "Leia mais" não diz nada. Troque pelo destino ("Ler a notícia completa", "Ver todos os eventos") ou acrescente a parte invisível num <span class="screen-reader-text">.',
					$t[1]
				);
			}
		}
	}

	/* 8. <table> sem <th>. ---------------------------------------------- */
	if ( preg_match_all( '/<table\b.*?<\/table>/is', $codigo, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $achado ) {
			list( $tabela, $offset ) = $achado;
			// role="presentation" (ou "none") declara que a tabela é só
			// diagramação, não dado — é a prática correta no HTML de e-mail,
			// onde tabela ainda é a única forma confiável de layout. O leitor
			// de tela a ignora como tabela, e aí <th> não faz falta.
			if ( preg_match( '/<table\b[^>]*\brole\s*=\s*["\']?(presentation|none)/i', $tabela ) ) {
				continue;
			}
			if ( ! preg_match( '/<th\b/i', $tabela ) ) {
				$achados->aviso(
					'<table> sem <th>',
					$arquivo,
					$linha_de( $offset ),
					'Tabela de dados sem <th> é lida célula por célula, sem dizer de que coluna cada valor é — numa listagem de 8 colunas, ninguém acompanha. Use <th scope="col"> no cabeçalho. Se a tabela só serve para posicionar coisas na tela (não é dado), troque por CSS grid.',
					mb_substr( preg_replace( '/\s+/', ' ', $tabela ), 0, 80 )
				);
			}
		}
	}
}

/* ---------------------------------------------------------------------------
 * CSS
 * ------------------------------------------------------------------------- */
foreach ( $css_conferir as $arquivo ) {
	$css = fe_css_sem_comentarios( (string) file_get_contents( $arquivo ) );
	$linhas = fe_linhas( $css );

	$tem_animacao = false;
	$tem_reduced_motion = str_contains( $css, 'prefers-reduced-motion' );

	foreach ( $linhas as $n => $linha ) {
		/* 9. outline removido. ------------------------------------------ */
		if ( preg_match( '/(?<![\w-])outline\s*:\s*(none|0)\b/i', $linha, $m ) ) {
			// Aceitável quando a mesma regra põe outro indicador de foco
			// (box-shadow ou borda): olha as 6 linhas seguintes.
			$janela = '';
			for ( $i = $n; $i <= min( $n + 6, count( $linhas ) ); $i++ ) {
				$janela .= $linhas[ $i ] . "\n";
				if ( str_contains( $linhas[ $i ], '}' ) && $i > $n ) {
					break;
				}
			}
			$tem_substituto = (bool) preg_match( '/(box-shadow|border(-\w+)?)\s*:/i', $janela );

			if ( $tem_substituto ) {
				$achados->aviso(
					'outline removido com substituto',
					$arquivo,
					$n,
					'O outline foi apagado e há box-shadow/border na mesma regra, que pode ser o indicador de foco substituto. Confira duas coisas: se o substituto aparece só no :focus-visible (e não sempre) e se ele tem 3:1 de contraste com o fundo. O anel padrão do tema é outline: 2px solid var(--color-interactive-focus), em base.css.',
					trim( $linha )
				);
			} else {
				$achados->erro(
					'outline removido',
					$arquivo,
					$n,
					'Apagar o outline sem pôr outro indicador deixa quem navega por teclado sem saber onde está na página — o cursor vira invisível. O tema define o anel padrão em base.css (outline: 2px solid var(--color-interactive-focus); outline-offset: 2px) para a, button, input, textarea e select. Se o anel está feio nesse elemento, redesenhe o foco, não o apague.',
					trim( $linha )
				);
			}
		}

		if ( preg_match( '/(?<![\w-])(animation|transition)\s*:/i', $linha ) ) {
			$tem_animacao = true;
		}
	}

	/* 10. Animação sem respeitar prefers-reduced-motion. ---------------- */
	if ( $tem_animacao && ! $tem_reduced_motion && preg_match( '/(?<![\w-])animation\s*:/i', $css ) ) {
		$achados->aviso(
			'animação sem prefers-reduced-motion',
			$arquivo,
			1,
			'O arquivo tem animação e nenhum bloco @media (prefers-reduced-motion: reduce). Movimento na tela provoca náusea e enxaqueca em parte das pessoas, e o sistema operacional delas já avisa isso — basta respeitar. home.css e header.css já têm o bloco; copie o padrão de lá. Transição curta de cor ou opacidade não precisa; o que precisa é movimento, escala e rotação.',
			basename( $arquivo )
		);
	}
}

exit(
	$achados->relatorio(
		'fe-acessibilidade — templates e CSS',
		count( $php_conferir ) + count( $css_conferir ),
		$opcoes['json']
	)
);
