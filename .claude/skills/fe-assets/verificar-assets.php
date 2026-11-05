<?php
/**
 * Conferência mecânica dos assets do tema: CSS, JS, imagens e fontes.
 *
 * O que ele persegue é uma classe de erro que não aparece na tela de quem
 * desenvolve: o arquivo existe, o código está certo, e ele simplesmente não é
 * carregado naquela página — ou é carregado e pesa o que não devia. Em
 * wp_enqueue_scripts() do IBDMar cada CSS é ligado a uma condição de template,
 * e é fácil criar o arquivo e esquecer a condição.
 *
 * Não altera nada.
 */

require dirname( __DIR__, 2 ) . '/lib/fe-comum.php';

$opcoes = fe_opcoes( $argv );

if ( $opcoes['ajuda'] ) {
	fe_ajuda(
		'fe-assets — CSS, JS, imagens e fontes',
		<<<TXT

  1. CSS ou JS que ninguém carrega                [ERRO]
     O arquivo existe em assets/ e não aparece em inc/enqueue.php: na
     prática o estilo não se aplica a página nenhuma.

  2. Enfileiramento de arquivo inexistente        [ERRO]
     O inverso: enqueue.php aponta para um caminho que não existe. Dá 404
     no navegador e a página sai sem estilo.

  3. @import dentro de CSS                        [ERRO]
     Baixa em série e trava a renderização. O tema usa wp_enqueue_style
     com dependência em cadeia.

  4. Hero sem as três versões de imagem           [aviso]
     Toda foto de hero precisa de <nome>.webp, <nome>-desktop.webp e
     <nome>-mobile.webp — é o que ibdmar_hero_bg_style() procura.

  5. <img> sem width/height                       [aviso]
     Sem as medidas o navegador não reserva o espaço e a página pula
     quando a imagem chega.

  6. Imagem pesada em assets/images/              [aviso]
  7. Imagem ou fonte que ninguém usa              [aviso]
  8. Enfileiramento sem versão de cache           [aviso]
  9. Recurso externo (CDN, Google Fonts)          [aviso]
     O tema hospeda as próprias fontes, por desempenho e por LGPD.

TXT
	);
}

$achados = new FeAchados();
$tema = fe_tema();
$enqueue = $tema . '/inc/enqueue.php';

if ( ! is_readable( $enqueue ) ) {
	fwrite( STDERR, "inc/enqueue.php não encontrado — nada a conferir.\n" );
	exit( 2 );
}

$codigo_enqueue = (string) file_get_contents( $enqueue );
$linhas_enqueue = fe_linhas( $codigo_enqueue );

/** Todo o código do tema, para procurar referência a um arquivo. */
$todo_o_codigo = '';
foreach ( fe_arquivos( array( 'php', 'js', 'css' ) ) as $arquivo ) {
	$todo_o_codigo .= (string) file_get_contents( $arquivo ) . "\n";
}

/*
 * As conferências de inventário (asset órfão, hero sem variante, peso de
 * imagem, fonte sem uso, enqueue.php) olham o tema INTEIRO, porque uma
 * referência pode estar em arquivo que você não tocou. Isso é certo no modo
 * completo e atrapalha no modo --diff: elas repetiriam achados do histórico
 * num relatório que deveria falar só do seu trabalho.
 *
 * Então, em --diff, elas rodam apenas se a mudança tiver chegado perto: algum
 * arquivo em assets/, ou o próprio enqueue.php.
 */
$conferir_inventario = true;

if ( null !== $opcoes['diff'] ) {
	$conferir_inventario = false;
	foreach ( fe_arquivos_do_diff( $opcoes['diff'] ) as $mudado ) {
		if ( str_contains( $mudado, '/assets/' ) || str_ends_with( $mudado, '/inc/enqueue.php' ) ) {
			$conferir_inventario = true;
			break;
		}
	}
}

/* ---------------------------------------------------------------------------
 * Quais fotos são de hero.
 *
 * Elas chegam ao ibdmar_hero_bg_style() por dois caminhos, e os dois contam:
 *   - direto, com o nome escrito:  ibdmar_hero_bg_style( 'hero-home.jpg' )
 *     em template-parts/sections/hero-home.php;
 *   - por parâmetro: cada página passa 'image' => 'subpage-hero-rede.jpg' ao
 *     template-parts/sections/subpage-hero, que tem 'subpage-hero.jpg' como
 *     padrão.
 *
 * Procurar só pelo primeiro caminho encontrava uma foto de nove. Por isso a
 * coleta é por NOME: todo literal de arquivo .jpg/.png com "hero" no nome.
 * ------------------------------------------------------------------------- */
$heroes_todos = array();
if ( preg_match_all( "/'([A-Za-z0-9_-]*hero[A-Za-z0-9_-]*\.(?:jpe?g|png))'/i", $todo_o_codigo, $m_heroes ) ) {
	$heroes_todos = array_values( array_unique( $m_heroes[1] ) );
}

/* ---------------------------------------------------------------------------
 * 1. CSS e JS que ninguém carrega.
 * ------------------------------------------------------------------------- */
foreach ( array( 'css', 'js' ) as $tipo ) {
	if ( ! $conferir_inventario ) {
		break;
	}
	foreach ( glob( $tema . "/assets/{$tipo}/*.{$tipo}" ) ?: array() as $arquivo ) {
		$nome = basename( $arquivo );

		if ( str_contains( $codigo_enqueue, $nome ) ) {
			continue;
		}

		/*
		 * fonts.css é referenciado por nome dentro do próprio enqueue.php, e
		 * style.css é o cabeçalho do tema, exigido pelo WordPress e nunca
		 * enfileirado. Fora desses, CSS fora do enqueue.php não chega ao
		 * navegador.
		 */
		$achados->erro(
			'asset que ninguém carrega',
			$arquivo,
			1,
			'O arquivo existe em assets/ mas o nome dele não aparece em inc/enqueue.php. Nenhuma página do site o carrega: o CSS não se aplica, o JS não roda, e nada no navegador avisa — a tela só fica sem estilo e parece um erro de CSS. Acrescente o arquivo em ibdmar_enqueue_assets(), dentro da condição de template que corresponde às telas que precisam dele (o arquivo tem um exemplo por tipo de página). Se o arquivo não é mais usado, apague: o deploy sincroniza com --delete e ele está sendo publicado no servidor sem motivo.',
			$nome
		);
	}
}

/* ---------------------------------------------------------------------------
 * 2. Enfileiramento apontando para arquivo inexistente.
 * ------------------------------------------------------------------------- */
if ( $conferir_inventario && preg_match_all( "#'(/assets/[^']+\.(?:css|js))'#", $codigo_enqueue, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
	foreach ( $m as $grupo ) {
		$caminho = $grupo[1][0];
		if ( file_exists( $tema . $caminho ) ) {
			continue;
		}
		$achados->erro(
			'enfileiramento de arquivo inexistente',
			$enqueue,
			substr_count( substr( $codigo_enqueue, 0, $grupo[0][1] ), "\n" ) + 1,
			'O enqueue.php aponta para um arquivo que não existe na pasta. O navegador pede, recebe 404 e a página sai sem aquele estilo ou sem aquele script. Como ibdmar_asset_version() usa filemtime() e o arquivo não existe, a versão cai no 0.1.0 fixo e o navegador passa a guardar em cache até isso.',
			$caminho
		);
	}
}

/* ---------------------------------------------------------------------------
 * 3, 8, 9: dentro do CSS e do enqueue.
 * ------------------------------------------------------------------------- */
foreach ( fe_arquivos( array( 'css' ), $opcoes['diff'] ) as $arquivo ) {
	$css = fe_css_sem_comentarios( (string) file_get_contents( $arquivo ) );

	foreach ( fe_linhas( $css ) as $n => $linha ) {
		if ( preg_match( '/@import\b/', $linha ) ) {
			$achados->erro(
				'@import dentro de CSS',
				$arquivo,
				$n,
				'@import só é descoberto depois que o navegador baixou e leu o arquivo que o contém, então os dois downloads acontecem em série e a renderização espera os dois. O tema resolve isso com wp_enqueue_style() e dependência em cadeia (cada handle depende do anterior, ver o laço no fim de ibdmar_enqueue_assets()), o que deixa o navegador baixar tudo em paralelo mantendo a ordem de aplicação.',
				trim( $linha )
			);
		}

		if ( preg_match( '#url\(\s*[\'"]?(https?:)?//#i', $linha ) ) {
			$achados->aviso(
				'recurso externo no CSS',
				$arquivo,
				$n,
				'O arquivo busca um recurso em outro domínio. O tema hospeda as próprias fontes em assets/fonts/ (ver fonts.css) por dois motivos: desempenho — uma conexão a menos antes do primeiro texto aparecer — e LGPD, porque pedir um arquivo a um terceiro entrega o IP de quem visita sem consentimento. É a mesma razão pela qual o mapa do rodapé e o script da Hostinger só carregam depois do aceite de cookies. Baixe o arquivo para assets/ ou carregue-o depois do consentimento, como faz assets/js/cookie-consent.js.',
				trim( $linha )
			);
		}
	}
}

// 8. Enfileiramento sem versão: o navegador guarda a versão antiga em cache.
if ( $conferir_inventario && preg_match_all( '/wp_enqueue_(style|script)\s*\(/', $codigo_enqueue, $m, PREG_OFFSET_CAPTURE | PREG_SET_ORDER ) ) {
	foreach ( $m as $grupo ) {
		$pos = $grupo[0][1];
		$trecho = substr( $codigo_enqueue, $pos, 600 );
		$linha = substr_count( substr( $codigo_enqueue, 0, $pos ), "\n" ) + 1;

		if ( str_contains( $trecho, 'ibdmar_asset_version' ) ) {
			continue;
		}

		$achados->aviso(
			'enfileiramento sem versão de cache',
			$enqueue,
			$linha,
			'A chamada não passa ibdmar_asset_version( $caminho ) como versão. Essa função usa filemtime(), então a URL do arquivo muda sozinha a cada edição e o navegador de quem já visitou busca a versão nova. Sem ela, você publica a correção e continua vendo o arquivo antigo — e, pior, quem visita também, por horas ou dias, sem nenhuma forma de saber disso.',
			trim( mb_substr( preg_replace( '/\s+/', ' ', $trecho ), 0, 80 ) )
		);
	}
}

/* ---------------------------------------------------------------------------
 * 4. Hero: as três versões da foto.
 * ------------------------------------------------------------------------- */
$imagens_dir = $tema . '/assets/images/';

if ( $conferir_inventario && $heroes_todos ) {
	foreach ( $heroes_todos as $imagem ) {
		if ( ! file_exists( $imagens_dir . $imagem ) ) {
			$achados->erro(
				'foto de hero inexistente',
				$imagens_dir . $imagem,
				1,
				'Um hero pede esta foto e o arquivo não está em assets/images/. O hero sai sem fundo — e, como é fundo de CSS, nada aparece no console.',
				$imagem
			);
			continue;
		}

		$faltando = array();
		foreach ( array( '.webp' => 'mesmo recorte em WebP', '-desktop.webp' => '1920px de largura', '-mobile.webp' => 'recorte de celular' ) as $sufixo => $para_que ) {
			$variante = preg_replace( '/\.(jpe?g|png)$/i', $sufixo, $imagem );
			if ( $variante !== $imagem && ! file_exists( $imagens_dir . $variante ) ) {
				$faltando[] = basename( (string) $variante ) . " ({$para_que})";
			}
		}

		if ( $faltando ) {
			$achados->aviso(
				'hero sem as três versões',
				$imagens_dir . $imagem,
				1,
				'ibdmar_hero_bg_style() procura três versões de cada foto de hero e usa a que existir: "<nome>.webp" (mesmo recorte, WebP), "<nome>-desktop.webp" (1920px de largura) e "<nome>-mobile.webp" (recorte de celular). Faltando uma, nada quebra — o navegador cai no arquivo grande —, só que a economia se perde, e ela é grande: na Home o celular desceu de 2,4 MB para ~190 KB e o notebook comum de 1,5 MB para 381 KB. Gere as três em qualidade 88. Ver o comentário de ibdmar_hero_bg_style() em inc/enqueue.php e o GUIA-IMAGENS.md.',
				$imagem . '  →  falta ' . implode( ', ', $faltando )
			);
		}
	}
}

/* ---------------------------------------------------------------------------
 * 6 e 7: peso e uso das imagens e fontes.
 * ------------------------------------------------------------------------- */
const FE_PESO_AVISO = 500 * 1024;

/*
 * Nomes-base das fotos de hero. A foto original de um hero é pesada DE
 * PROPÓSITO: ela é a versão de tela larga e retina, e quem não tem essa tela
 * recebe a -desktop (1920px) ou a -mobile. Avisar do peso dela seria pedir
 * para desfazer a otimização que já existe — então, quando o conjunto das três
 * variantes está completo, o peso não é achado. Se faltar variante, quem avisa
 * é a conferência 4, que é o problema de verdade.
 */
$heroes = array();
foreach ( $heroes_todos as $imagem_hero ) {
	$base_hero = (string) preg_replace( '/\.(jpe?g|png)$/i', '', $imagem_hero );
	$completo = file_exists( $imagens_dir . $base_hero . '-desktop.webp' )
		&& file_exists( $imagens_dir . $base_hero . '-mobile.webp' );
	if ( $completo ) {
		$heroes[ $base_hero ] = true;
	}
}

foreach ( glob( $imagens_dir . '*' ) ?: array() as $arquivo ) {
	if ( ! $conferir_inventario ) {
		break;
	}
	if ( ! is_file( $arquivo ) ) {
		continue;
	}

	$nome = basename( $arquivo );
	$tamanho = (int) filesize( $arquivo );

	// As variantes de hero são buscadas por nome montado em PHP, não escritas
	// no código — procura o nome-base delas.
	$base = (string) preg_replace( '/(-mobile|-desktop)?\.(webp|jpe?g|png)$/i', '', $nome );
	$usada = str_contains( $todo_o_codigo, $nome ) || str_contains( $todo_o_codigo, $base );

	if ( ! $usada ) {
		$achados->aviso(
			'imagem que ninguém usa',
			$arquivo,
			1,
			'O nome deste arquivo não aparece em nenhum PHP, CSS ou JS do tema. O deploy sincroniza a pasta inteira com rsync, então ele está sendo publicado no servidor sem servir para nada. Confirme (pode ser referência montada em PHP que a busca por texto não enxerga) e, se realmente não serve, apague.',
			$nome . ' (' . fe_tamanho( $tamanho ) . ')'
		);
		continue;
	}

	// Foto de hero com as três variantes prontas: peso esperado.
	if ( isset( $heroes[ $base ] ) ) {
		continue;
	}

	if ( $tamanho > FE_PESO_AVISO ) {
		$achados->aviso(
			'imagem pesada',
			$arquivo,
			1,
			'Acima de ~500 KB a imagem domina o tempo até a primeira tela no celular, onde boa parte do público está. Caminhos, do mais eficaz ao menos: gerar WebP (comprime foto muito melhor que JPEG na mesma qualidade visual — na Home foram 2,4 MB → 1,5 MB), gerar a versão -desktop de 1920px e a -mobile, e só então mexer na qualidade. Foto de hero tem as três variantes previstas; imagem de conteúdo entra pelo painel e passa pelos tamanhos do WordPress.',
			$nome . ' — ' . fe_tamanho( $tamanho )
		);
	}
}

foreach ( glob( $tema . '/assets/fonts/*.woff2' ) ?: array() as $arquivo ) {
	if ( ! $conferir_inventario ) {
		break;
	}
	$nome = basename( $arquivo );
	if ( ! str_contains( $todo_o_codigo, $nome ) && ! str_contains( $todo_o_codigo, pathinfo( $nome, PATHINFO_FILENAME ) ) ) {
		$achados->aviso(
			'fonte que ninguém usa',
			$arquivo,
			1,
			'Nenhum @font-face de fonts.css nem o preload de inc/enqueue.php menciona este arquivo. Fonte não usada é peso publicado sem função.',
			$nome . ' (' . fe_tamanho( (int) filesize( $arquivo ) ) . ')'
		);
	}
}

/* ---------------------------------------------------------------------------
 * 5. <img> sem width/height.
 * ------------------------------------------------------------------------- */
foreach ( fe_arquivos( array( 'php' ), $opcoes['diff'] ) as $arquivo ) {
	/*
	 * Só tela pública. No painel, a pré-visualização do upload mostra um
	 * arquivo cujas medidas ninguém conhece antes de a pessoa escolhê-lo, e o
	 * pulo de layout numa tela de trabalho interna não tem o mesmo custo que
	 * numa página de leitura.
	 */
	if ( ! fe_publico( $arquivo ) ) {
		continue;
	}

	$codigo = fe_mascarar_php( fe_php_sem_comentarios( (string) file_get_contents( $arquivo ) ) );

	if ( ! preg_match_all( '/<img\b[^>]*>/is', $codigo, $m, PREG_OFFSET_CAPTURE ) ) {
		continue;
	}

	foreach ( $m[0] as $achado ) {
		list( $tag, $offset ) = $achado;

		if ( preg_match( '/\bwidth\s*=/i', $tag ) && preg_match( '/\bheight\s*=/i', $tag ) ) {
			continue;
		}

		$achados->aviso(
			'<img> sem width/height',
			$arquivo,
			substr_count( substr( $codigo, 0, $offset ), "\n" ) + 1,
			'Sem width e height o navegador não sabe quanto espaço reservar antes da imagem chegar: o texto é desenhado, a imagem aparece e empurra tudo para baixo. Quem está lendo perde a linha, e quem ia clicar num botão clica no que pulou para o lugar dele. Os dois atributos podem ser as medidas reais do arquivo mesmo que o CSS mostre outro tamanho — o navegador usa a proporção entre eles. ibdmar_moldura() e wp_get_attachment_image() já fazem isso; <img> escrito à mão não.',
			trim( mb_substr( preg_replace( '/\s+/', ' ', $tag ), 0, 90 ) )
		);
	}
}

exit(
	$achados->relatorio(
		'fe-assets — CSS, JS, imagens e fontes',
		count( fe_arquivos( array( 'css', 'js', 'php' ), $opcoes['diff'] ) ),
		$opcoes['json']
	)
);
