<?php
/**
 * Migrações de uma vez só, rodadas sozinhas depois de cada deploy
 * (2026-10-27).
 *
 *   wp ibdmar pos-deploy [--executar] [--so=<id,...>] [--refazer=<id,...>]
 *
 * POR QUE EXISTE
 *
 * Até aqui, PR que trazia correção de dados (termos das traduções, miniaturas
 * dos vídeos, PDFs para a pasta privada...) vinha com uma lista de comandos
 * WP-CLI para alguém rodar no homolog depois do merge, um por um, pelo SSH ou
 * pelo workflow "Manutenção homolog". O dono pediu zero passos manuais depois
 * do merge: o workflow de deploy roda `wp ibdmar pos-deploy --executar` no
 * servidor logo depois de publicar, e este arquivo cuida do resto.
 *
 * COMO FUNCIONA
 *
 *  - Uma lista ORDENADA de migrações (ibdmar_pos_deploy_migracoes()), cada
 *    uma com id, descrição e a função que faz o trabalho. A função recebe
 *    $executar: false é simulação (só conta o que faria; os comandos que ela
 *    chama rodam no modo simulação deles).
 *  - Um registro do que já rodou, na opção 'ibdmar_pos_deploy_feitas' (sem
 *    autoload: só este comando lê): id => ['em' => data UTC, 'resumo' => ...].
 *    O que está no registro é pulado, com uma linha dizendo quando rodou.
 *  - Migração que falha (exceção, erro do WP-CLI, comando com código de
 *    saída diferente de 0) NÃO entra no registro: é tentada de novo no
 *    próximo deploy. As seguintes rodam mesmo assim, e o comando termina com
 *    código 1, para o workflow mostrar a falha.
 *  - Migração "adiada": não deu para concluir agora, mas não é erro (cota da
 *    tradução automática, função que outro PR ainda vai trazer, outra
 *    migração da qual ela depende). Também não entra no registro, e não faz
 *    o comando falhar.
 *  - --refazer=<id>: roda de novo uma que já está no registro (as outras
 *    pendentes rodam junto; com --so=<id>, só ela).
 *  - --so=<id,...>: roda só estas.
 *
 * PARA ACRESCENTAR UMA MIGRAÇÃO: um item novo NO FIM da lista, com um id que
 * nunca foi usado. Nunca trocar o id de uma que já rodou no homolog (ela
 * rodaria de novo). Toda migração tem de poder rodar duas vezes sem estrago
 * (o --refazer existe, e uma falha no meio faz o próximo deploy repetir o
 * que já tinha sido feito), como os comandos `wp ibdmar ...` que ela chama.
 *
 * Só roda no WP-CLI. Fora dele o arquivo sai logo no começo (o return
 * abaixo): o comando não é registrado, nenhum gancho é posto e as
 * constantes não são definidas. As funções, essas, ficam declaradas mesmo
 * assim (o PHP declara as funções de um arquivo ao compilá-lo, antes de
 * rodar a primeira linha), mas nada as chama numa visita ao site.
 * (Comentário corrigido em 2026-10-27: dizia que o site não carregava
 * nada disto.)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	return;
}

/** Registro das migrações já feitas (id => ['em' => ..., 'resumo' => ...]). */
const IBDMAR_POS_DEPLOY_OPCAO = 'ibdmar_pos_deploy_feitas';

WP_CLI::add_command(
	'ibdmar pos-deploy',
	'ibdmar_cli_pos_deploy',
	array(
		'shortdesc' => 'Roda as migrações de uma vez só que ainda não rodaram neste site (o deploy chama com --executar).',
		'synopsis'  => array(
			array(
				'type'        => 'flag',
				'name'        => 'executar',
				'optional'    => true,
				'description' => 'Roda e registra. Sem esta flag, só mostra o que cada migração pendente faria.',
			),
			array(
				'type'        => 'assoc',
				'name'        => 'so',
				'optional'    => true,
				'description' => 'Só estas migrações (ids separados por vírgula).',
			),
			array(
				'type'        => 'assoc',
				'name'        => 'refazer',
				'optional'    => true,
				'description' => 'Roda de novo esta(s) migração(ões), mesmo já registrada(s) (ids separados por vírgula).',
			),
		),
	)
);

/**
 * As migrações, na ordem em que rodam.
 *
 * 'depende': ids que precisam estar no registro antes desta rodar (na mesma
 * rodada, as anteriores já contam). Sem elas, a migração fica adiada.
 *
 * @return array[] Lista de ['id', 'descricao', 'callback', 'depende'].
 */
function ibdmar_pos_deploy_migracoes() {
	return array(
		array(
			'id'        => 'categorias-noticias',
			'descricao' => 'Editorias das notícias: nomes certos em EN/ES/FR, ligados ao português, e editoria nas notícias que estavam sem',
			'callback'  => 'ibdmar_pos_deploy_categorias_noticias',
		),
		array(
			'id'        => 'termos-traducoes',
			'descricao' => 'Traduções recebem os termos (editoria, tipo de publicação) que o original tem',
			// Sem as editorias da migração anterior, o corrigir-termos criaria
			// cada uma pela tradução automática — de onde vieram "the Sea" e
			// "¡Por la borda!".
			'depende'   => array( 'categorias-noticias' ),
			'callback'  => function ( $executar ) {
				// Termo que falhou (nome pela MyMemory, criação do termo) sai
				// como "FALHOU" na linha e "N falha(s)" num Warning, com
				// código 0.
				return ibdmar_pos_deploy_rodar_comando( 'ibdmar traducao corrigir-termos', $executar, array( 'adiar_se' => '/^Warning:|(?<!\d)[1-9]\d* falha/m' ) );
			},
		),
		array(
			'id'        => 'miniaturas-videos',
			'descricao' => 'Miniaturas do YouTube copiadas para a Mídia',
			'callback'  => function ( $executar ) {
				// Só a contagem de falhas ("N falha(s); rode de novo mais
				// tarde"), e não qualquer Warning: o comando também avisa de
				// vídeo com URL que não é do YouTube, o que não muda de um
				// deploy para o outro e deixaria a migração adiada para sempre.
				return ibdmar_pos_deploy_rodar_comando( 'ibdmar videos importar-miniaturas', $executar, array( 'adiar_se' => '/(?<!\d)[1-9]\d* falha/' ) );
			},
		),
		array(
			'id'        => 'privado-pdfs-livros',
			'descricao' => 'PDFs dos livros para a pasta privada',
			'callback'  => function ( $executar ) {
				return ibdmar_pos_deploy_rodar_comando( 'ibdmar privado mover-pdfs-livros', $executar );
			},
		),
		array(
			'id'        => 'privado-comprovantes',
			'descricao' => 'Comprovantes antigos de associado para a pasta privada',
			'callback'  => function ( $executar ) {
				return ibdmar_pos_deploy_rodar_comando( 'ibdmar privado mover-comprovantes-antigos', $executar );
			},
		),
		array(
			'id'        => 'base-campos-traducoes',
			'descricao' => 'Traduções antigas passam a acompanhar o original nos campos que não são texto (só os que já são iguais ao original)',
			'callback'  => function ( $executar ) {
				// (2026-10-27, revisão) Com --so-iguais: a referência só é
				// gravada nos campos em que a tradução já tem o mesmo valor do
				// original, e nada é copiado. Sem a flag, o comando copiava o
				// original por cima de tudo, inclusive do que foi escolhido à
				// mão para um idioma (o PDF ou a capa da edição em inglês, o
				// link do formulário em inglês), sem ninguém conferir antes. Os
				// campos diferentes ficam como estão e saem no log
				// (linhas "registrar #ID ... diferente (fica como está):
				// <campos>"), repetidos no fim para conferir. Se o mu-plugin no
				// servidor ainda não tiver a flag, o WP-CLI recusa o comando
				// (código 1) e a migração fica para o próximo deploy, em vez
				// de rodar sem ela.
				return ibdmar_pos_deploy_rodar_comando( 'ibdmar traducao registrar-base-campos --so-iguais', $executar, array( 'destacar' => '/diferente \(fica como está\):/' ) );
			},
		),
		array(
			'id'        => 'traduzir-paginas-senha',
			'descricao' => 'Páginas "Esqueci a senha" e "Nova senha" em EN/ES/FR, com o mesmo modelo de página',
			'callback'  => 'ibdmar_pos_deploy_paginas_senha',
		),
		array(
			'id'        => 'correcoes-traducoes',
			'descricao' => 'Correções de tradução automática conhecidas e marcas da MyMemory que vazaram para o texto',
			'callback'  => 'ibdmar_pos_deploy_correcoes_traducoes',
		),
		array(
			'id'        => 'litespeed-cache',
			'descricao' => 'Plugin LiteSpeed Cache ativo, com o cache de página ligado',
			'callback'  => 'ibdmar_pos_deploy_litespeed',
		),
		array(
			'id'        => 'capas-livros-tamanhos',
			'descricao' => 'Capas das publicações ganham os tamanhos que faltam (o de 400px do Catálogo de Livros)',
			'callback'  => 'ibdmar_pos_deploy_capas_tamanhos',
		),
		array(
			'id'        => 'painel-newsletter',
			'descricao' => 'Página /administrativo/newsletter/ do painel (tela Newsletter, só consulta)',
			'callback'  => 'ibdmar_pos_deploy_painel_newsletter',
		),
	);
}

/**
 * `wp ibdmar pos-deploy`.
 *
 * @param array $args       Posicionais (nenhum).
 * @param array $assoc_args Flags.
 */
function ibdmar_cli_pos_deploy( $args, $assoc_args ) {
	$executar    = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'executar', false );
	$migracoes   = ibdmar_pos_deploy_migracoes();
	$ids_validos = wp_list_pluck( $migracoes, 'id' );

	$so        = ibdmar_pos_deploy_lista_ids( $assoc_args, 'so' );
	$refazer   = ibdmar_pos_deploy_lista_ids( $assoc_args, 'refazer' );
	$invalidos = array_diff( array_merge( $so, $refazer ), $ids_validos );
	if ( $invalidos ) {
		WP_CLI::error( sprintf( 'Migração desconhecida: %s. As que existem: %s.', implode( ', ', $invalidos ), implode( ', ', $ids_validos ) ) );
	}

	$feitas = get_option( IBDMAR_POS_DEPLOY_OPCAO, array() );
	$feitas = is_array( $feitas ) ? $feitas : array();

	WP_CLI::log( $executar ? '== Pós-deploy: EXECUÇÃO ==' : '== Pós-deploy: SIMULAÇÃO — nada é gravado (use --executar para valer) ==' );

	$total    = count( $migracoes );
	$contagem = array(
		'feitas'   => array(),
		'puladas'  => array(),
		'adiadas'  => array(),
		'falharam' => array(),
	);

	foreach ( $migracoes as $posicao => $migracao ) {
		$id = $migracao['id'];
		if ( $so && ! in_array( $id, $so, true ) ) {
			continue;
		}

		$rotulo = sprintf( '[%d/%d] %s', $posicao + 1, $total, $id );

		if ( isset( $feitas[ $id ] ) && ! in_array( $id, $refazer, true ) ) {
			WP_CLI::log( sprintf( '%s — já feita em %s UTC, pulada (%s).', $rotulo, $feitas[ $id ]['em'] ?? '?', rtrim( (string) ( $feitas[ $id ]['resumo'] ?? '' ), '.' ) ) );
			$contagem['puladas'][] = $id;
			continue;
		}

		WP_CLI::log( '' );
		WP_CLI::log( sprintf( '%s — %s%s', $rotulo, $migracao['descricao'], isset( $feitas[ $id ] ) ? ' (refazendo)' : '' ) );

		$faltam = array_diff( isset( $migracao['depende'] ) ? (array) $migracao['depende'] : array(), array_keys( $feitas ) );
		if ( $faltam && $executar ) {
			WP_CLI::log( sprintf( '    => adiada: depende de %s, que ainda não foi feita.', implode( ', ', $faltam ) ) );
			$contagem['adiadas'][] = $id;
			continue;
		}
		if ( $faltam ) {
			// Na simulação a anterior não roda de verdade, então esta mostra o
			// que faria com os dados de agora.
			WP_CLI::log( sprintf( '    (depende de %s, que roda antes dela; a simulação mostra o estado de agora)', implode( ', ', $faltam ) ) );
		}

		try {
			$resultado = call_user_func( $migracao['callback'], $executar );
		} catch ( Throwable $e ) {
			WP_CLI::warning( sprintf( '%s falhou: %s', $id, $e->getMessage() ) );
			WP_CLI::log( '    => FALHOU — não registrada; o próximo deploy tenta de novo.' );
			$contagem['falharam'][] = $id;
			continue;
		}

		$resultado = is_array( $resultado ) ? $resultado : array( 'resumo' => (string) $resultado );
		$resumo    = isset( $resultado['resumo'] ) ? (string) $resultado['resumo'] : '';

		if ( ! empty( $resultado['adiar'] ) ) {
			WP_CLI::log( sprintf( '    => adiada: %s Não registrada; o próximo deploy tenta de novo.', $resumo ) );
			$contagem['adiadas'][] = $id;
			continue;
		}

		if ( ! $executar ) {
			WP_CLI::log( sprintf( '    => simulação: %s', $resumo ) );
			$contagem['feitas'][] = $id;
			continue;
		}

		// Gravado a cada migração, e não no fim: se o processo morrer mais
		// adiante (tempo do PHP, memória), o que já rodou não roda de novo.
		$feitas[ $id ] = array(
			'em'     => gmdate( 'Y-m-d H:i:s' ),
			'resumo' => $resumo,
		);
		update_option( IBDMAR_POS_DEPLOY_OPCAO, $feitas, false );
		WP_CLI::log( sprintf( '    => feita: %s', $resumo ) );
		$contagem['feitas'][] = $id;
	}

	WP_CLI::log( '' );
	WP_CLI::log(
		sprintf(
			'Resumo: %d %s, %d pulada(s) por já estar(em) feita(s), %d adiada(s)%s, %d falha(s)%s.',
			count( $contagem['feitas'] ),
			$executar ? 'feita(s) agora' : 'pendente(s) simulada(s)',
			count( $contagem['puladas'] ),
			count( $contagem['adiadas'] ),
			$contagem['adiadas'] ? ' (' . implode( ', ', $contagem['adiadas'] ) . ')' : '',
			count( $contagem['falharam'] ),
			$contagem['falharam'] ? ' (' . implode( ', ', $contagem['falharam'] ) . ')' : ''
		)
	);

	if ( $contagem['falharam'] ) {
		WP_CLI::error( sprintf( '%d migração(ões) falharam e ficam para o próximo deploy: %s.', count( $contagem['falharam'] ), implode( ', ', $contagem['falharam'] ) ) );
	}

	WP_CLI::success( $executar ? 'Pós-deploy concluído.' : 'Simulação concluída. Rode com --executar para valer.' );
}

/**
 * Ids de --so/--refazer, sem vazios e sem repetição.
 *
 * @param array  $assoc_args Flags do comando.
 * @param string $nome       Nome da flag.
 * @return string[]
 */
function ibdmar_pos_deploy_lista_ids( $assoc_args, $nome ) {
	$valor = isset( $assoc_args[ $nome ] ) ? (string) $assoc_args[ $nome ] : '';
	return array_values( array_unique( array_filter( array_map( 'trim', explode( ',', $valor ) ) ) ) );
}

/**
 * Linha de detalhe de uma migração, recuada sob o título dela.
 *
 * @param string $texto Texto.
 */
function ibdmar_pos_deploy_log( $texto ) {
	WP_CLI::log( '    ' . $texto );
}

/**
 * Roda um comando `wp ...` deste site no mesmo processo, mostra a saída dele
 * e devolve a última linha como resumo. Código de saída diferente de 0 é
 * falha (exceção).
 *
 * Com 'exit_error' => false, o WP_CLI::error() do comando vira código de
 * saída em vez de encerrar o processo. Mas uma exceção do PHP lá dentro
 * (TypeError, por exemplo) sai do runcommand() sem ele desfazer o que
 * preparou: a saída continuaria presa no logger de captura, e todo
 * WP_CLI::error() seguinte viraria exceção. O catch abaixo desfaz as duas
 * coisas, para as migrações seguintes rodarem e aparecerem no log.
 *
 * (2026-10-27, revisão) Dois ajustes por comando, em $opcoes:
 *  - 'adiar_se': expressão regular aplicada à saída inteira (stdout e
 *    stderr). Se casar, a migração fica ADIADA (não registrada, sem fazer o
 *    deploy falhar), com o resumo do comando. Para os comandos que avisam a
 *    falha com WP_CLI::warning() e terminam com código 0 (corrigir-termos,
 *    importar-miniaturas): sem isso, um termo ou miniatura que falhou pela
 *    cota da MyMemory ou pela rede ficava registrado como feito e nunca mais
 *    era tentado.
 *  - 'destacar': expressão regular; as linhas da saída que casam são
 *    repetidas no fim, sob um título, e contadas no resumo, para não se
 *    perderem no meio do log do deploy.
 *
 * @param string $comando  Comando sem o "wp" e sem --executar (pode ter
 *                         outras flags).
 * @param bool   $executar Acrescenta --executar.
 * @param array  $opcoes   'adiar_se' e 'destacar', ver acima.
 * @return string|array Resumo (última linha da saída), ou ['adiar' => true,
 *                      'resumo' => ...].
 * @throws RuntimeException Quando o comando falha.
 */
function ibdmar_pos_deploy_rodar_comando( $comando, $executar, $opcoes = array() ) {
	$linha  = $comando . ( $executar ? ' --executar' : '' );
	$logger = WP_CLI::get_logger();

	ibdmar_pos_deploy_log( '$ wp ' . $linha );

	try {
		$retorno = WP_CLI::runcommand(
			$linha,
			array(
				'return'     => 'all',
				'exit_error' => false,
				'launch'     => false,
			)
		);
	} catch ( Throwable $e ) {
		$preso    = WP_CLI::get_logger();
		$capturado = '';
		if ( $preso !== $logger ) {
			if ( $preso instanceof WP_CLI\Loggers\Execution ) {
				$preso->ob_end();
				$capturado = $preso->stdout . "\n" . $preso->stderr;
			}
			// Antes de mostrar: com o logger de captura ainda no lugar, a
			// saída voltaria para dentro dele.
			WP_CLI::set_logger( $logger );
		}
		ibdmar_pos_deploy_mostrar_saida( $capturado );
		// Propriedade privada do WP_CLI, sem método público para desligar.
		// setAccessible() só é preciso antes do PHP 8.1 (e é obsoleto no 8.5).
		$captura = new ReflectionProperty( 'WP_CLI', 'capture_exit' );
		if ( PHP_VERSION_ID < 80100 ) {
			$captura->setAccessible( true );
		}
		$captura->setValue( null, false );

		throw new RuntimeException( sprintf( '`wp %s` parou com %s: %s', $linha, get_class( $e ), $e->getMessage() ), 0, $e );
	}

	ibdmar_pos_deploy_mostrar_saida( $retorno->stdout );
	ibdmar_pos_deploy_mostrar_saida( $retorno->stderr );

	if ( 0 !== (int) $retorno->return_code ) {
		throw new RuntimeException( sprintf( '`wp %s` terminou com código %d.', $linha, (int) $retorno->return_code ) );
	}

	$linhas = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $retorno->stdout ) ) ) );
	$ultima = $linhas ? end( $linhas ) : 'sem saída';
	$resumo = preg_replace( '/^(Success|Warning):\s*/', '', $ultima );

	if ( ! empty( $opcoes['destacar'] ) ) {
		$destaques = preg_grep( $opcoes['destacar'], $linhas );
		if ( $destaques ) {
			ibdmar_pos_deploy_log( sprintf( '%d linha(s) para conferir à mão:', count( $destaques ) ) );
			foreach ( $destaques as $destaque ) {
				ibdmar_pos_deploy_log( '  ! ' . $destaque );
			}
			$resumo .= sprintf( ' [%d linha(s) para conferir à mão no log]', count( $destaques ) );
		}
	}

	if ( ! empty( $opcoes['adiar_se'] ) && preg_match( $opcoes['adiar_se'], $retorno->stdout . "\n" . $retorno->stderr ) ) {
		$avisos = array_values( array_filter( array_map( 'trim', explode( "\n", (string) $retorno->stderr ) ) ) );
		return array(
			'adiar'  => true,
			'resumo' => sprintf(
				'`wp %s` avisou falha (%s); o que deu certo fica, e o resto é tentado no próximo deploy.',
				$linha,
				rtrim( $avisos ? preg_replace( '/^Warning:\s*/', '', end( $avisos ) ) : $resumo, '.' )
			),
		);
	}

	return $resumo;
}

/**
 * Mostra a saída capturada de um comando, recuada.
 *
 * @param string $saida Texto.
 */
function ibdmar_pos_deploy_mostrar_saida( $saida ) {
	foreach ( explode( "\n", (string) $saida ) as $linha ) {
		if ( '' !== trim( $linha ) ) {
			ibdmar_pos_deploy_log( '  ' . rtrim( $linha ) );
		}
	}
}

/* =========================================================================
 * 1. categorias-noticias
 * ========================================================================= */

/**
 * Nome de cada editoria em EN/ES/FR, pelo slug do termo em português.
 *
 * Revisados à mão (2026-10-27): a tradução automática deu nomes como
 * "the Sea", "¡Por la borda!" e "à la mer" para o "Ao Mar!", e por isso as
 * editorias não passam mais por ela.
 *
 * @return array<string, array<string, string>>
 */
function ibdmar_pos_deploy_categorias_nomes() {
	return array(
		'radar-academico'         => array(
			'en' => 'Academic Radar',
			'es' => 'Radar Académico',
			'fr' => 'Radar Académique',
		),
		'panorama-internacional'  => array(
			'en' => 'International Outlook',
			'es' => 'Panorama Internacional',
			'fr' => 'Panorama International',
		),
		'panorama-nacional'       => array(
			'en' => 'National Outlook',
			'es' => 'Panorama Nacional',
			'fr' => 'Panorama National',
		),
		'institucional'           => array(
			'en' => 'Institutional',
			'es' => 'Institucional',
			'fr' => 'Institutionnel',
		),
		'e-o-mar-com-isso'        => array(
			'en' => 'What About the Sea?',
			'es' => '¿Y el Mar con Esto?',
			'fr' => 'Et la Mer dans Tout Ça ?',
		),
		'na-agenda'               => array(
			'en' => 'On the Agenda',
			'es' => 'En la Agenda',
			'fr' => "À l'Agenda",
		),
		'entre-linhas-e-ondas'    => array(
			'en' => 'Between Lines and Waves',
			'es' => 'Entre Líneas y Olas',
			'fr' => 'Entre Lignes et Vagues',
		),
		'oceano-de-oportunidades' => array(
			'en' => 'Ocean of Opportunities',
			'es' => 'Océano de Oportunidades',
			'fr' => "Océan d'Opportunités",
		),
		'ao-mar'                  => array(
			'en' => 'To the Sea!',
			'es' => '¡Al Mar!',
			'fr' => 'En Mer !',
		),
	);
}

/**
 * Notícias em português (slug do post) que ganham editoria, por slug da
 * editoria em português. Só acrescenta: a notícia que já tem outra editoria
 * fica com as duas.
 *
 * @return array<string, string[]>
 */
function ibdmar_pos_deploy_categorias_noticias_lista() {
	return array(
		'radar-academico' => array(
			'ibdmar-anuncia-vencedores-do-premio-de-tese-e-dissertacao-2026',
			'premio-ibdmar-de-tese-e-dissertacao-chega-a-fase-final-com-seis-trabalhos-selecionados',
			'ibdmar-divulga-homologacao-das-inscricoes-do-premio-de-teses-e-dissertacoes-2026',
			'premio-ibdmar-de-tese-e-dissertacao',
			'grupo-de-pesquisa-em-direito-do-mar-cedin-ibdmar',
		),
		'institucional'   => array(
			'newsletter-01-ibdmar-a-proa',
			'carta-de-apoio-a-candidatura-brasileira-ao-tribunal-internacional-do-direito-do-mar',
			'edital-de-convocacao-de-assembleia-eleitoral',
		),
		'na-agenda'       => array(
			'drafts-aprovados-para-o-ix-congresso-do-ibdmar',
			'divulgacao-conferencia-assidmer-e-iclos-the-sustainable-management-of-fisheries-and-marine-biodiversity-em-setembro-de-2025',
			'ix-congresso-do-instituto-brasileiro-de-direito-do-mar',
			'drafts-aprovados-para-apresentacao',
			'inscricoes-viii-congresso-do-ibdmar',
			'chamada-de-draft-e-artigo-viii-congresso-do-instituto-brasileiro-de-direito-do-mar-ibdmar',
			'viii-congresso-do-instituto-brasileiro-de-direito-do-mar',
		),
	);
}

/**
 * Termo da taxonomia pelo slug, em qualquer idioma ('lang' => '' desliga o
 * filtro do Polylang, que senão só procuraria no idioma da requisição).
 *
 * @param string $slug      Slug.
 * @param string $taxonomia Taxonomia.
 * @return WP_Term|null
 */
function ibdmar_pos_deploy_termo_por_slug( $slug, $taxonomia ) {
	$termos = get_terms(
		array(
			'taxonomy'   => $taxonomia,
			'slug'       => $slug,
			'hide_empty' => false,
			'lang'       => '',
		)
	);
	return ( $termos && ! is_wp_error( $termos ) ) ? $termos[0] : null;
}

/**
 * Nome do termo como texto (o WordPress guarda "&" como "&amp;").
 *
 * @param WP_Term $termo Termo.
 * @return string
 */
function ibdmar_pos_deploy_nome_termo( $termo ) {
	return html_entity_decode( (string) $termo->name, ENT_QUOTES, 'UTF-8' );
}

/**
 * Migração 'categorias-noticias'.
 *
 * (a) Para cada uma das 9 editorias em português, garante o termo de EN, ES
 *     e FR com o nome revisado e ligado a ela no Polylang. Termo do idioma
 *     que já está no grupo é renomeado, mantendo o slug (os links que já
 *     existem continuam valendo); o que falta é criado com o slug
 *     "<nome>-<idioma>", como a tradução automática faz desde 2026-10-26
 *     (ver ibdmar_termo_no_idioma(), no mu-plugin). Editoria em português
 *     ainda sem idioma no Polylang (criada pelo mu-plugin fora de uma tela
 *     do wp-admin) passa a ser do português: sem idioma, ela não aparece em
 *     nenhuma listagem filtrada por idioma.
 * (b) Dá a editoria às notícias em português da lista, pelo slug.
 * (c) As traduções dessas notícias ganham o termo do idioma na migração
 *     seguinte (termos-traducoes).
 *
 * @param bool $executar Grava (true) ou só mostra (false).
 * @return string Resumo.
 * @throws RuntimeException Quando algo não pôde ser feito (a migração fica
 *                          para o próximo deploy; o que já foi feito não é
 *                          refeito, porque cada passo confere antes).
 */
function ibdmar_pos_deploy_categorias_noticias( $executar ) {
	if ( ! function_exists( 'pll_get_term_translations' ) || ! function_exists( 'pll_save_term_translations' ) ) {
		throw new RuntimeException( 'Polylang não está ativo.' );
	}

	$taxonomia = 'categoria_noticia';
	if ( ! taxonomy_exists( $taxonomia ) ) {
		throw new RuntimeException( "A taxonomia {$taxonomia} não existe (o mu-plugin ibdmar-cpts.php carregou?)." );
	}

	$pt       = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : 'pt';
	$verbo    = $executar ? '' : 'simulação: ';
	$erros    = array();
	$termos_pt = array();
	$conta    = array(
		'criados'     => 0,
		'renomeados'  => 0,
		'idioma_pt'   => 0,
		'atribuidas'  => 0,
		'ja_tinham'   => 0,
		'inexistentes' => 0,
	);

	// (a) Termos.
	foreach ( ibdmar_pos_deploy_categorias_nomes() as $slug_pt => $nomes ) {
		$termo_pt = ibdmar_pos_deploy_termo_por_slug( $slug_pt, $taxonomia );
		if ( ! $termo_pt ) {
			$erros[] = "editoria em português \"{$slug_pt}\" não existe";
			continue;
		}

		$idioma_termo = (string) pll_get_term_language( $termo_pt->term_id );
		if ( '' === $idioma_termo ) {
			ibdmar_pos_deploy_log( sprintf( '%s"%s" (#%d) estava sem idioma: passa a ser %s.', $verbo, $slug_pt, $termo_pt->term_id, $pt ) );
			if ( $executar ) {
				pll_set_term_language( $termo_pt->term_id, $pt );
			}
			$conta['idioma_pt']++;
		} elseif ( $pt !== $idioma_termo ) {
			// O slug é de um termo de outro idioma: vale o português do grupo.
			$id_pt = (int) pll_get_term( $termo_pt->term_id, $pt );
			$termo_pt = $id_pt ? get_term( $id_pt, $taxonomia ) : null;
			if ( ! $termo_pt || is_wp_error( $termo_pt ) ) {
				$erros[] = "\"{$slug_pt}\" é um termo em {$idioma_termo}, sem termo em português no grupo";
				continue;
			}
		}
		$termos_pt[ $slug_pt ] = (int) $termo_pt->term_id;

		$grupo           = pll_get_term_translations( $termo_pt->term_id );
		$grupo[ $pt ]    = (int) $termo_pt->term_id;
		$grupo_mudou     = false;

		foreach ( $nomes as $idioma => $nome ) {
			$id_existente = isset( $grupo[ $idioma ] ) ? (int) $grupo[ $idioma ] : 0;
			$existente    = $id_existente ? get_term( $id_existente, $taxonomia ) : null;

			// Sem termo do idioma no grupo: um com o slug que seria criado
			// (sobra de uma rodada anterior, ou da tradução automática) é
			// reaproveitado, se for do mesmo idioma e não estiver ligado a
			// outra editoria.
			if ( ! $existente || is_wp_error( $existente ) ) {
				$existente = null;
				$slug_novo = sanitize_title( $nome ) . '-' . $idioma;
				$por_slug  = ibdmar_pos_deploy_termo_por_slug( $slug_novo, $taxonomia );
				if ( $por_slug ) {
					$idioma_slug = (string) pll_get_term_language( $por_slug->term_id );
					$grupo_slug  = pll_get_term_translations( $por_slug->term_id );
					$outro_pt    = isset( $grupo_slug[ $pt ] ) && (int) $grupo_slug[ $pt ] !== (int) $termo_pt->term_id;
					if ( ( '' === $idioma_slug || $idioma === $idioma_slug ) && ! $outro_pt ) {
						$existente = $por_slug;
						if ( '' === $idioma_slug && $executar ) {
							pll_set_term_language( $por_slug->term_id, $idioma );
						}
						$grupo[ $idioma ] = (int) $por_slug->term_id;
						$grupo_mudou      = true;
						ibdmar_pos_deploy_log( sprintf( '%s%s/%s: "%s" (#%d, slug %s) já existia solto e passa a ser a tradução.', $verbo, $slug_pt, $idioma, ibdmar_pos_deploy_nome_termo( $por_slug ), $por_slug->term_id, $por_slug->slug ) );
					} else {
						$erros[] = sprintf( '%s/%s: o slug %s já é do termo #%d (%s), de outra editoria ou idioma', $slug_pt, $idioma, $slug_novo, $por_slug->term_id, $idioma_slug ? $idioma_slug : 'sem idioma' );
						continue;
					}
				}
			}

			if ( $existente ) {
				$nome_atual = ibdmar_pos_deploy_nome_termo( $existente );
				if ( $nome_atual === $nome ) {
					continue;
				}
				ibdmar_pos_deploy_log( sprintf( '%s%s/%s: renomeia "%s" → "%s" (#%d, slug %s mantido).', $verbo, $slug_pt, $idioma, $nome_atual, $nome, $existente->term_id, $existente->slug ) );
				$conta['renomeados']++;
				if ( $executar ) {
					// Só o nome: sem 'slug', o WordPress mantém o atual.
					$feito = wp_update_term( $existente->term_id, $taxonomia, array( 'name' => wp_slash( $nome ) ) );
					if ( is_wp_error( $feito ) ) {
						$erros[] = sprintf( '%s/%s: não deu para renomear #%d: %s', $slug_pt, $idioma, $existente->term_id, $feito->get_error_message() );
					}
				}
				continue;
			}

			$slug_novo = sanitize_title( $nome ) . '-' . $idioma;
			ibdmar_pos_deploy_log( sprintf( '%s%s/%s: cria "%s" (slug %s).', $verbo, $slug_pt, $idioma, $nome, $slug_novo ) );
			$conta['criados']++;
			if ( ! $executar ) {
				continue;
			}
			// Slug explícito: sem ele, o WordPress recusa um nome igual ao de
			// outro termo da taxonomia ("Institucional" em espanhol).
			$criado = wp_insert_term( wp_slash( $nome ), $taxonomia, array( 'slug' => $slug_novo ) );
			if ( is_wp_error( $criado ) ) {
				$erros[] = sprintf( '%s/%s: não deu para criar "%s": %s', $slug_pt, $idioma, $nome, $criado->get_error_message() );
				continue;
			}
			// Idioma antes do vínculo: pll_save_term_translations() liga pelo
			// idioma de cada termo.
			pll_set_term_language( (int) $criado['term_id'], $idioma );
			$grupo[ $idioma ] = (int) $criado['term_id'];
			$grupo_mudou      = true;
		}

		if ( $grupo_mudou && $executar ) {
			pll_save_term_translations( $grupo );
		}
	}

	// (b) Notícias em português sem a editoria.
	foreach ( ibdmar_pos_deploy_categorias_noticias_lista() as $slug_pt => $slugs_noticias ) {
		if ( empty( $termos_pt[ $slug_pt ] ) ) {
			continue; // Erro já registrado acima.
		}
		$termo_id = $termos_pt[ $slug_pt ];

		foreach ( $slugs_noticias as $slug_noticia ) {
			$ids = get_posts(
				array(
					'post_type'      => 'noticia',
					'name'           => $slug_noticia,
					'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'lang'           => '',
				)
			);
			$ids = array_values(
				array_filter(
					$ids,
					function ( $id ) use ( $pt ) {
						return pll_get_post_language( $id ) === $pt;
					}
				)
			);

			if ( ! $ids ) {
				ibdmar_pos_deploy_log( sprintf( 'notícia "%s" não existe em português — pulada.', $slug_noticia ) );
				$conta['inexistentes']++;
				continue;
			}

			foreach ( $ids as $id ) {
				$tem = wp_get_post_terms( $id, $taxonomia, array( 'fields' => 'ids' ) );
				$tem = is_wp_error( $tem ) ? array() : array_map( 'intval', $tem );
				if ( in_array( $termo_id, $tem, true ) ) {
					$conta['ja_tinham']++;
					continue;
				}
				ibdmar_pos_deploy_log( sprintf( '%s#%d "%s" recebe a editoria %s.', $verbo, $id, $slug_noticia, $slug_pt ) );
				$conta['atribuidas']++;
				if ( $executar ) {
					$feito = wp_set_object_terms( $id, array( $termo_id ), $taxonomia, true );
					if ( is_wp_error( $feito ) ) {
						$erros[] = sprintf( '#%d: não deu para atribuir %s: %s', $id, $slug_pt, $feito->get_error_message() );
					}
				}
			}
		}
	}

	foreach ( $erros as $erro ) {
		WP_CLI::warning( $erro );
	}

	$resumo = sprintf(
		'%d termo(s) %s, %d %s, %d editoria(s) sem idioma %s; %d notícia(s) %s a editoria, %d já tinham, %d slug(s) de notícia inexistente(s)',
		$conta['criados'],
		$executar ? 'criado(s)' : 'a criar',
		$conta['renomeados'],
		$executar ? 'renomeado(s)' : 'a renomear',
		$conta['idioma_pt'],
		$executar ? 'passaram a português' : 'a passar para português',
		$conta['atribuidas'],
		$executar ? 'receberam' : 'receberiam',
		$conta['ja_tinham'],
		$conta['inexistentes']
	);

	if ( $erros ) {
		throw new RuntimeException( sprintf( '%d problema(s) (avisos acima). %s.', count( $erros ), $resumo ) );
	}

	return $resumo . '.';
}

/* =========================================================================
 * 7. traduzir-paginas-senha
 * ========================================================================= */

/**
 * Página em português pelo slug. get_page_by_path() não passa pelo filtro
 * de idioma do Polylang; se o slug for de uma tradução, vale o original.
 *
 * @param string $slug Slug em português.
 * @return WP_Post|null
 */
function ibdmar_pos_deploy_pagina_pt( $slug ) {
	$pagina = get_page_by_path( $slug );
	if ( ! $pagina ) {
		return null;
	}
	$pt = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : 'pt';
	if ( pll_get_post_language( $pagina->ID ) !== $pt ) {
		$id_pt  = (int) pll_get_post( $pagina->ID, $pt );
		$pagina = $id_pt ? get_post( $id_pt ) : null;
	}
	return $pagina;
}

/**
 * Migração 'traduzir-paginas-senha'.
 *
 * As duas páginas ficam fora da tradução automática (são "tela do sistema",
 * ver ibdmar_traducao_motivo_exclusao() no mu-plugin), e por isso /en/, /es/
 * e /fr/ caíam na página em português. Aqui elas são traduzidas uma vez pela
 * mesma função do "Traduzir agora" (ibdmar_executar_traducao_agendada()),
 * que não aplica essa exclusão e só cria os idiomas que faltam.
 *
 * Atenção ao que fica pendente: a mesma exclusão vale para o retry diário,
 * que APAGA a marca de pendência dessas páginas em vez de traduzi-las. Por
 * isso, se a cota da MyMemory acabar no meio, a migração fica adiada (não
 * registrada) e o próximo deploy completa — não dá para contar com o retry.
 *
 * O modelo de página: ibdmar_criar_traducao_post() copia o _wp_page_template
 * do original quando ele tem um. Sem ele, o WordPress abre a página em
 * português pelo slug (page-esqueci-senha.php), e a tradução, com outro
 * slug, cairia no index.php. Aqui toda tradução das duas fica com o modelo
 * do original, ou com o page-<slug>.php do tema quando o original não tem.
 *
 * @param bool $executar Grava (true) ou só mostra (false).
 * @return array|string Resumo, ou ['adiar' => true, 'resumo' => ...].
 * @throws RuntimeException Quando a função de tradução não existe.
 */
function ibdmar_pos_deploy_paginas_senha( $executar ) {
	if ( ! function_exists( 'pll_get_post_translations' ) ) {
		throw new RuntimeException( 'Polylang não está ativo.' );
	}

	$idiomas  = defined( 'IBDMAR_TRANSLATE_TARGET_LANGS' ) ? IBDMAR_TRANSLATE_TARGET_LANGS : array( 'en', 'es', 'fr' );
	$verbo    = $executar ? '' : 'simulação: ';
	$faltando = array();
	$partes   = array();

	foreach ( array( 'esqueci-senha', 'nova-senha' ) as $slug ) {
		$pagina = ibdmar_pos_deploy_pagina_pt( $slug );
		if ( ! $pagina ) {
			ibdmar_pos_deploy_log( sprintf( 'página "%s" não existe em português — nada a traduzir.', $slug ) );
			$partes[] = "{$slug}: não existe";
			continue;
		}

		$grupo  = array_filter( pll_get_post_translations( $pagina->ID ) );
		$faltam = array_values( array_diff( $idiomas, array_keys( $grupo ) ) );

		if ( $faltam && ! $executar ) {
			ibdmar_pos_deploy_log( sprintf( 'simulação: #%d "%s" seria traduzida para %s (MyMemory).', $pagina->ID, $slug, implode( ', ', $faltam ) ) );
		} elseif ( $faltam && defined( 'IBDMAR_TRADUCAO_DESATIVADA' ) && IBDMAR_TRADUCAO_DESATIVADA ) {
			ibdmar_pos_deploy_log( sprintf( '#%d "%s": falta %s, mas a tradução automática está desligada (IBDMAR_TRADUCAO_DESATIVADA).', $pagina->ID, $slug, implode( ', ', $faltam ) ) );
		} elseif ( $faltam ) {
			if ( ! function_exists( 'ibdmar_executar_traducao_agendada' ) ) {
				throw new RuntimeException( 'ibdmar_executar_traducao_agendada() não existe (o mu-plugin ibdmar-cpts.php carregou?).' );
			}
			ibdmar_pos_deploy_log( sprintf( '#%d "%s": traduzindo para %s...', $pagina->ID, $slug, implode( ', ', $faltam ) ) );
			$rodou = ibdmar_executar_traducao_agendada( $pagina->ID );
			if ( false === $rodou ) {
				ibdmar_pos_deploy_log( '    outra rodada de tradução deste post está em andamento.' );
			}
			$grupo  = array_filter( pll_get_post_translations( $pagina->ID ) );
			$faltam = array_values( array_diff( $idiomas, array_keys( $grupo ) ) );
			$marca  = (string) get_post_meta( $pagina->ID, '_ibdmar_traducao_pendente', true );
			ibdmar_pos_deploy_log(
				$faltam
					? sprintf( '    ainda falta %s (marca de pendência: "%s"; provavelmente a cota da MyMemory).', implode( ', ', $faltam ), $marca )
					: '    todos os idiomas criados.'
			);
		}

		if ( $faltam ) {
			$faltando[ $slug ] = $faltam;
		}

		// Modelo de página igual ao do original em todas as traduções.
		$modelo = (string) get_page_template_slug( $pagina );
		if ( '' === $modelo && file_exists( get_template_directory() . '/page-' . $slug . '.php' ) ) {
			$modelo = 'page-' . $slug . '.php';
		}
		foreach ( $grupo as $idioma => $traducao_id ) {
			if ( (int) $traducao_id === (int) $pagina->ID || '' === $modelo ) {
				continue;
			}
			$atual = (string) get_post_meta( $traducao_id, '_wp_page_template', true );
			if ( $atual === $modelo ) {
				continue;
			}
			ibdmar_pos_deploy_log( sprintf( '%s#%d (%s) passa a usar o modelo %s (tinha "%s").', $verbo, $traducao_id, $idioma, $modelo, $atual ) );
			if ( $executar ) {
				update_post_meta( $traducao_id, '_wp_page_template', $modelo );
			}
		}

		$partes[] = sprintf( '%s: %s', $slug, implode( ', ', array_map( 'strtoupper', array_keys( $grupo ) ) ) );
	}

	$resumo = 'idiomas de cada página — ' . implode( '; ', $partes );
	if ( $faltando && $executar ) {
		$pendentes = array();
		foreach ( $faltando as $slug => $faltam ) {
			$pendentes[] = $slug . ' sem ' . implode( '/', $faltam );
		}
		return array(
			'adiar'  => true,
			'resumo' => sprintf( '%s (%s).', implode( ', ', $pendentes ), $resumo ),
		);
	}

	return $resumo . '.';
}

/* =========================================================================
 * 8. correcoes-traducoes
 * ========================================================================= */

/**
 * Trocas literais (maiúsculas e minúsculas contam) nas traduções. A chave
 * '*' vale para os três idiomas: o nome do instituto em inglês aparece
 * citado também em textos em espanhol e francês.
 *
 * Só palavra inteira (2026-10-27, revisão): a troca não pega o trecho no
 * meio de outra palavra — sem isso, "L'emploi de la mer territoriale" virava
 * "L'empdroit de la mer territoriale", e "hypothèse et de thèse" entrava na
 * troca de "thèse et de thèse". Ver ibdmar_pos_deploy_trocar().
 *
 * 'fr-loi' fica à parte e só vale com a condição de
 * ibdmar_pos_deploy_loi_permitida(): "loi de la mer" é a tradução errada de
 * "direito do mar", mas também a certa de "Lei do Mar" (o PL 6.969/2013) e
 * de "projeto de lei do mar". Em francês, "loi" é feminino e "droit"
 * masculino: trocar só a expressão deixaria "sur la droit de la mer" e "de
 * la droit de la mer". Por isso as formas com artigo vêm antes ("la loi" →
 * "le droit", "de la loi" → "du droit", "à la loi" → "au droit"); a chave
 * mais longa é tentada primeiro, e a troca sem artigo só pega o que sobrar.
 *
 * @return array<string, array<string, string>>
 */
function ibdmar_pos_deploy_correcoes_trocas() {
	return array(
		'*'      => array(
			'Brazilian Institute of Sea Law'            => 'Brazilian Institute for the Law of the Sea',
			'Brazilian Institute of the Law of the Sea' => 'Brazilian Institute for the Law of the Sea',
		),
		'es'     => array(
			'Tesis y Tesis' => 'Tesis y Disertación',
			'tesis y tesis' => 'tesis y disertación',
		),
		'fr'     => array(
			'thèse et de thèse' => 'thèse et de mémoire',
			'Thèse et de thèse' => 'Thèse et de mémoire',
		),
		'fr-loi' => array(
			'de la loi de la mer' => 'du droit de la mer',
			'De la loi de la mer' => 'Du droit de la mer',
			'de la Loi de la mer' => 'du Droit de la mer',
			'à la loi de la mer'  => 'au droit de la mer',
			'À la loi de la mer'  => 'Au droit de la mer',
			'à la Loi de la mer'  => 'au Droit de la mer',
			'la loi de la mer'    => 'le droit de la mer',
			'La loi de la mer'    => 'Le droit de la mer',
			'la Loi de la mer'    => 'le Droit de la mer',
			'La Loi de la mer'    => 'Le Droit de la mer',
			'loi de la mer'       => 'droit de la mer',
			'Loi de la mer'       => 'Droit de la mer',
		),
	);
}

/**
 * Se as trocas de 'fr-loi' valem para um campo, pelo campo correspondente do
 * original em português: ele tem de falar em "direito do mar" (o que a
 * máquina traduziu errado como "loi de la mer") e não pode falar em "lei do
 * mar", "projeto de lei" nem "PL" (aí "loi" pode ser a tradução certa).
 * Comparado sem HTML e com os espaços (inclusive o &nbsp;) normalizados.
 *
 * @param string $texto_pt Campo do original.
 * @return string '' quando vale; senão, o motivo (para o log).
 */
function ibdmar_pos_deploy_loi_permitida( $texto_pt ) {
	$texto = html_entity_decode( wp_strip_all_tags( (string) $texto_pt ), ENT_QUOTES, 'UTF-8' );
	$limpo = preg_replace( '/[\s\x{00A0}]+/u', ' ', $texto );
	$texto = null === $limpo ? $texto : $limpo;

	if ( '' === trim( $texto ) ) {
		return 'o campo do original em português está vazio';
	}
	if ( false === stripos( $texto, 'direito do mar' ) ) {
		return 'o original em português não fala em "direito do mar"';
	}
	if ( preg_match( '/lei do mar|projeto de lei|\bPL\b/i', $texto ) ) {
		return 'o original em português fala em lei do mar, projeto de lei ou PL';
	}
	return '';
}

/**
 * Aplica as trocas como o strtr() (da esquerda para a direita, a chave mais
 * longa primeiro em cada posição, sem trocar de novo o que já foi trocado),
 * só em palavra inteira, e conta quantas vezes cada uma entrou, para o log:
 * com chaves que se sobrepõem ("la loi de la mer" e "loi de la mer"), contar
 * cada chave no texto original contaria a mesma ocorrência duas vezes.
 *
 * "Palavra inteira": antes e depois do trecho não pode haver letra nem
 * número em nenhuma língua (\p{L}, \p{N}, com o modificador /u). Texto com
 * byte UTF-8 inválido não passa pelo /u: a função devolve null, e quem chama
 * deixa o campo como está e avisa no log.
 *
 * @param string $texto    Texto.
 * @param array  $trocas   De => para.
 * @param array  $contagem Saída: de => vezes.
 * @return string|null Texto trocado, ou null se o texto não é UTF-8 válido.
 */
function ibdmar_pos_deploy_trocar( $texto, $trocas, &$contagem ) {
	if ( '' === $texto || ! $trocas ) {
		return $texto;
	}
	$chaves = array_keys( $trocas );
	usort(
		$chaves,
		function ( $a, $b ) {
			return strlen( $b ) - strlen( $a );
		}
	);
	$regex = '/(?<![\p{L}\p{N}])(?:' . implode(
		'|',
		array_map(
			function ( $chave ) {
				return preg_quote( $chave, '/' );
			},
			$chaves
		)
	) . ')(?![\p{L}\p{N}])/u';

	$novo = preg_replace_callback(
		$regex,
		function ( $achado ) use ( $trocas, &$contagem ) {
			$contagem[ $achado[0] ] = ( isset( $contagem[ $achado[0] ] ) ? $contagem[ $achado[0] ] : 0 ) + 1;
			return $trocas[ $achado[0] ];
		},
		$texto
	);

	return $novo;
}

/**
 * Marca da MyMemory que vazou para o texto traduzido (<x id="1"/>,
 * <g id="2">...</g>): o texto em volta costuma estar truncado ou fora de
 * ordem, então só traduzir de novo resolve.
 */
const IBDMAR_POS_DEPLOY_MARCA_MYMEMORY = '#<x id="\d+"\s*/>|</?g id="\d+">#';

/**
 * Migração 'correcoes-traducoes'.
 *
 * 1. Em toda tradução (en/es/fr) dos tipos traduzidos: título, texto, resumo
 *    (post_excerpt) e o campo ACF 'resumo' recebem as trocas de
 *    ibdmar_pos_deploy_correcoes_trocas(). O slug nunca muda (o
 *    wp_update_post() poderia acrescentar "-2" a um slug repetido entre
 *    idiomas; se mudar, volta o de antes). Sem kses, com wp_slash(): o kses
 *    tiraria os iframes de vídeo do texto, e o wp_update_post() tira uma
 *    camada de barras do que recebe.
 *    A referência da tradução automática (_ibdmar_trad_base) do campo
 *    corrigido é atualizada para o texto novo, se o campo ainda era o que a
 *    máquina gerou: a correção não conta como edição de uma pessoa, e a
 *    tradução continua acompanhando o original. Campo que uma pessoa já
 *    tinha editado continua contando como editado.
 *    (2026-10-27, revisão) Só palavra inteira, e as trocas de "loi de la
 *    mer" só quando o campo correspondente do original diz "direito do mar"
 *    (ver ibdmar_pos_deploy_loi_permitida()). O campo em que uma troca foi
 *    pulada sai no fim do log, para conferir à mão, e o texto dele não vira
 *    referência da tradução automática, mesmo que outra troca tenha entrado.
 * 2. Traduções com marca da MyMemory no título ou no texto, e a /fr/ da
 *    newsletter 01 se tiver ficado com o título em inglês (igual ao da /en/),
 *    são marcadas para o retry diário traduzir título e texto de novo
 *    (ibdmar_traducao_forcar_ressincronizar(), do mu-plugin). Sem essa
 *    função ainda no ar, a migração fica adiada (as trocas já feitas não se
 *    repetem: o texto corrigido não tem mais o que trocar).
 *
 * @param bool $executar Grava (true) ou só mostra (false).
 * @return array|string Resumo, ou ['adiar' => true, 'resumo' => ...].
 * @throws RuntimeException Quando alguma gravação falha.
 */
function ibdmar_pos_deploy_correcoes_traducoes( $executar ) {
	if ( ! function_exists( 'pll_get_post_language' ) ) {
		throw new RuntimeException( 'Polylang não está ativo.' );
	}

	$idiomas = defined( 'IBDMAR_TRANSLATE_TARGET_LANGS' ) ? IBDMAR_TRANSLATE_TARGET_LANGS : array( 'en', 'es', 'fr' );
	$tipos   = function_exists( 'ibdmar_traducao_tipos_publicos' ) ? ibdmar_traducao_tipos_publicos() : array_values( array_filter( get_post_types( array( 'public' => true ) ), 'pll_is_translated_post_type' ) );
	$trocas  = ibdmar_pos_deploy_correcoes_trocas();
	$verbo   = $executar ? '' : 'simulação: ';
	$rotulos = array(
		'post_title'   => 'título',
		'post_content' => 'texto',
		'post_excerpt' => 'resumo do post',
		'acf:resumo'   => 'campo resumo',
	);

	$ids = get_posts(
		array(
			'post_type'      => $tipos,
			'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'lang'           => implode( ',', $idiomas ),
		)
	);

	$erros          = array();
	$corrigidos     = 0;
	$ressincronizar = array();
	$para_conferir  = array();

	foreach ( $ids as $id ) {
		$idioma = (string) pll_get_post_language( $id );
		if ( ! in_array( $idioma, $idiomas, true ) ) {
			continue;
		}
		$post  = get_post( $id );
		$lista = array_merge( $trocas['*'], isset( $trocas[ $idioma ] ) ? $trocas[ $idioma ] : array() );
		$loi   = ( 'fr' === $idioma ) ? $trocas['fr-loi'] : array();

		$antes = array(
			'post_title'   => (string) $post->post_title,
			'post_content' => (string) $post->post_content,
			'post_excerpt' => (string) $post->post_excerpt,
		);
		$resumo_acf = get_post_meta( $id, 'resumo', true );
		if ( is_string( $resumo_acf ) && '' !== $resumo_acf ) {
			$antes['acf:resumo'] = $resumo_acf;
		}

		$novos    = array();
		$detalhes = array();
		$pulados  = array(); // Campos com 'fr-loi' pulado: ficam sem referência nova.
		foreach ( $antes as $campo => $valor ) {
			$lista_campo = $lista;

			// 'fr-loi' só com o aval do campo correspondente do original.
			$achados_loi = array();
			if ( $loi && null !== ibdmar_pos_deploy_trocar( $valor, $loi, $achados_loi ) && $achados_loi ) {
				$motivo = ibdmar_pos_deploy_loi_permitida( ibdmar_pos_deploy_campo_original( $id, $campo ) );
				if ( '' === $motivo ) {
					$lista_campo = array_merge( $lista, $loi );
				} else {
					$pulados[ $campo ] = true;
					$para_conferir[]   = sprintf(
						'#%d %s "%s", %s: "%s" ×%d não trocado — %s. Conferir à mão.',
						$id,
						$idioma,
						ibdmar_pos_deploy_titulo( $post ),
						$rotulos[ $campo ],
						implode( '", "', array_keys( $achados_loi ) ),
						array_sum( $achados_loi ),
						$motivo
					);
				}
			}

			$vezes = array();
			$novo  = ibdmar_pos_deploy_trocar( $valor, $lista_campo, $vezes );
			if ( null === $novo ) {
				$para_conferir[] = sprintf( '#%d %s, %s: texto com UTF-8 inválido, nenhuma troca feita. Conferir à mão.', $id, $idioma, $rotulos[ $campo ] );
				continue;
			}
			if ( $novo === $valor ) {
				continue;
			}
			$novos[ $campo ] = $novo;
			foreach ( $vezes as $de => $quantas ) {
				$detalhes[] = sprintf( '%s: "%s" → "%s" ×%d', $rotulos[ $campo ], $de, $lista_campo[ $de ], $quantas );
			}
		}

		if ( $novos ) {
			$corrigidos++;
			ibdmar_pos_deploy_log( sprintf( '%s#%d %s "%s" — %s', $verbo, $id, $idioma, ibdmar_pos_deploy_titulo( $post ), implode( '; ', $detalhes ) ) );
			if ( $executar ) {
				$erro = ibdmar_pos_deploy_gravar_correcao( $post, $antes, $novos, array_keys( $pulados ) );
				if ( $erro ) {
					$erros[] = sprintf( '#%d: %s', $id, $erro );
				}
			}
		}

		$titulo_texto = ( isset( $novos['post_title'] ) ? $novos['post_title'] : $antes['post_title'] ) . "\n" . ( isset( $novos['post_content'] ) ? $novos['post_content'] : $antes['post_content'] );
		if ( preg_match( IBDMAR_POS_DEPLOY_MARCA_MYMEMORY, $titulo_texto ) ) {
			$ressincronizar[ $id ] = 'marca da MyMemory no título ou no texto';
		}
	}

	// A /fr/ da newsletter 01 nasceu com o título da /en/.
	$newsletter = get_posts(
		array(
			'post_type'      => 'noticia',
			'name'           => 'newsletter-01-ibdmar-a-proa',
			'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'lang'           => function_exists( 'pll_default_language' ) ? (string) pll_default_language() : 'pt',
		)
	);
	if ( $newsletter ) {
		$grupo = pll_get_post_translations( $newsletter[0]->ID );
		if ( ! empty( $grupo['fr'] ) && ! empty( $grupo['en'] ) ) {
			$titulo_fr = trim( html_entity_decode( get_post_field( 'post_title', $grupo['fr'] ), ENT_QUOTES, 'UTF-8' ) );
			$titulo_en = trim( html_entity_decode( get_post_field( 'post_title', $grupo['en'] ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' !== $titulo_fr && $titulo_fr === $titulo_en ) {
				$ressincronizar[ (int) $grupo['fr'] ] = 'título em francês igual ao da versão em inglês';
			}
		}
	}

	$adiar    = false;
	$marcados = 0;
	$pt       = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : 'pt';
	foreach ( $ressincronizar as $id => $motivo ) {
		$post = get_post( $id );
		ibdmar_pos_deploy_log( sprintf( '%s#%d %s "%s" — %s: título e texto marcados para traduzir de novo.', $verbo, $id, pll_get_post_language( $id ), ibdmar_pos_deploy_titulo( $post ), $motivo ) );

		// Casos em que a marca não faria nada, e que não mudam de um deploy
		// para o outro: ficam no log e não seguram a migração.
		$original_id = (int) pll_get_post( $id, $pt );
		$original    = ( $original_id && $original_id !== (int) $id ) ? get_post( $original_id ) : null;
		$fora        = ( $original && function_exists( 'ibdmar_traducao_motivo_exclusao' ) ) ? ibdmar_traducao_motivo_exclusao( $original ) : '';
		if ( ! $original || '' !== $fora ) {
			ibdmar_pos_deploy_log( sprintf( '    não marcada: %s — corrigir à mão.', $original ? "o original #{$original_id} está fora da tradução automática ({$fora})" : 'sem original em português' ) );
			continue;
		}
		if ( ! $executar ) {
			continue;
		}
		if ( ! function_exists( 'ibdmar_traducao_forcar_ressincronizar' ) ) {
			$adiar = true;
			continue;
		}
		$marcado = ibdmar_traducao_forcar_ressincronizar( $id, array( 'post_title', 'post_content' ) );
		if ( is_wp_error( $marcado ) ) {
			$erros[] = sprintf( '#%d: não deu para marcar: %s', $id, $marcado->get_error_message() );
		} elseif ( false === $marcado ) {
			// Com o original e a exclusão conferidos acima, o que sobra é
			// outra rodada traduzindo o original agora: tenta no próximo deploy.
			ibdmar_pos_deploy_log( sprintf( '    não deu para marcar agora (o original #%d está sendo traduzido em outra rodada).', $original_id ) );
			$adiar = true;
		} else {
			$marcados++;
		}
	}

	if ( $para_conferir ) {
		ibdmar_pos_deploy_log( sprintf( '%d campo(s) para conferir à mão:', count( $para_conferir ) ) );
		foreach ( $para_conferir as $linha ) {
			ibdmar_pos_deploy_log( '  ! ' . $linha );
		}
	}

	foreach ( $erros as $erro ) {
		WP_CLI::warning( $erro );
	}

	$resumo = sprintf(
		'%d tradução(ões) %s, %d %s para traduzir de novo, %d campo(s) para conferir à mão',
		$corrigidos,
		$executar ? 'corrigida(s)' : 'a corrigir',
		$executar ? $marcados : count( $ressincronizar ),
		$executar ? 'marcada(s)' : 'a marcar',
		count( $para_conferir )
	);

	if ( $erros ) {
		throw new RuntimeException( sprintf( '%d problema(s) (avisos acima). %s.', count( $erros ), $resumo ) );
	}
	if ( $adiar ) {
		return array(
			'adiar'  => true,
			'resumo' => sprintf(
				'%s; %s. As trocas já gravadas não se repetem; as marcas que faltam ficam para o próximo deploy.',
				$resumo,
				function_exists( 'ibdmar_traducao_forcar_ressincronizar' ) ? 'parte das marcas esbarrou em outra rodada de tradução' : 'ibdmar_traducao_forcar_ressincronizar() ainda não existe no mu-plugin'
			),
		);
	}

	return $resumo . '.';
}

/**
 * Grava as trocas de uma tradução. Devolve '' ou a mensagem de erro.
 *
 * @param WP_Post  $post     Tradução.
 * @param array    $antes    Valores de antes, por campo.
 * @param array    $novos    Valores corrigidos, por campo.
 * @param string[] $sem_base Campos em que alguma troca foi pulada (ficam
 *                           para conferir à mão): o texto gravado não vira
 *                           a referência da tradução automática.
 * @return string
 */
function ibdmar_pos_deploy_gravar_correcao( $post, $antes, $novos, $sem_base = array() ) {
	$dados = array_intersect_key( $novos, array_flip( array( 'post_title', 'post_content', 'post_excerpt' ) ) );

	if ( $dados ) {
		kses_remove_filters();
		try {
			$gravado = wp_update_post( wp_slash( array( 'ID' => $post->ID ) + $dados ), true );
		} finally {
			kses_init();
		}
		if ( is_wp_error( $gravado ) ) {
			return $gravado->get_error_message();
		}

		// O slug fica o que era, mesmo que o WordPress tenha achado outro
		// igual (em outro idioma) e acrescentado "-2".
		$slug_agora = get_post_field( 'post_name', $post->ID );
		if ( $slug_agora !== $post->post_name ) {
			global $wpdb;
			$wpdb->update( $wpdb->posts, array( 'post_name' => $post->post_name ), array( 'ID' => $post->ID ) );
			clean_post_cache( $post->ID );
			ibdmar_pos_deploy_log( sprintf( '    slug voltou de "%s" para "%s".', $slug_agora, $post->post_name ) );
		}
	}

	if ( isset( $novos['acf:resumo'] ) ) {
		// update_post_meta() tira uma camada de barras do valor.
		update_post_meta( $post->ID, 'resumo', wp_slash( $novos['acf:resumo'] ) );
	}

	ibdmar_pos_deploy_atualizar_base( $post->ID, $antes, array_diff( array_keys( $novos ), $sem_base ) );

	return '';
}

/**
 * Atualiza, na referência da tradução automática, o texto "gerado" dos
 * campos corrigidos que ainda eram o que a máquina tinha gravado (ver
 * ibdmar_traducao_gravar_base() no mu-plugin). Tradução sem referência
 * (feita à mão, ou antes de 2026-10-09) fica como está.
 *
 * @param int      $traducao_id Tradução.
 * @param array    $antes       Valores de antes, por campo.
 * @param string[] $campos      Campos corrigidos.
 */
function ibdmar_pos_deploy_atualizar_base( $traducao_id, $antes, $campos ) {
	$base = get_post_meta( $traducao_id, '_ibdmar_trad_base', true );
	if ( ! is_array( $base ) || ! function_exists( 'ibdmar_traducao_campos_texto' ) ) {
		return;
	}

	$depois = ibdmar_traducao_campos_texto( $traducao_id );
	$mudou  = false;
	foreach ( $campos as $campo ) {
		if ( ! isset( $base[ $campo ]['gerado'], $depois[ $campo ], $antes[ $campo ] ) ) {
			continue; // post_excerpt não tem referência.
		}
		if ( md5( (string) $antes[ $campo ] ) !== $base[ $campo ]['gerado'] ) {
			continue; // Uma pessoa já tinha editado: continua editado.
		}
		$base[ $campo ]['gerado'] = md5( (string) $depois[ $campo ] );
		$mudou                    = true;
	}

	if ( $mudou ) {
		update_post_meta( $traducao_id, '_ibdmar_trad_base', $base );
	}
}

/**
 * Valor de um campo (post_title, post_content, post_excerpt, acf:resumo) no
 * original em português de uma tradução; '' sem original.
 *
 * @param int    $traducao_id Tradução.
 * @param string $campo       Campo.
 * @return string
 */
function ibdmar_pos_deploy_campo_original( $traducao_id, $campo ) {
	$pt          = function_exists( 'pll_default_language' ) ? (string) pll_default_language() : 'pt';
	$original_id = (int) pll_get_post( $traducao_id, $pt );
	if ( ! $original_id || $original_id === (int) $traducao_id ) {
		return '';
	}
	if ( 'acf:resumo' === $campo ) {
		$valor = get_post_meta( $original_id, 'resumo', true );
		return is_string( $valor ) ? $valor : '';
	}
	return (string) get_post_field( $campo, $original_id, 'raw' );
}

/**
 * Título curto para as linhas do log.
 *
 * @param WP_Post $post Post.
 * @return string
 */
function ibdmar_pos_deploy_titulo( $post ) {
	return mb_strimwidth( html_entity_decode( (string) $post->post_title, ENT_QUOTES, 'UTF-8' ), 0, 60, '…', 'UTF-8' );
}

/* =========================================================================
 * 9. litespeed-cache
 * ========================================================================= */

/**
 * Migração 'litespeed-cache'.
 *
 * A Hostinger roda LiteSpeed, e o tema já está preparado para o cache de
 * página (as telas com formulário pedem para ficar fora dele, ver
 * ibdmar_formularios_fora_do_cache() em inc/protecao-site.php). No teste de
 * carga de 09/10, sem cache, 13% das respostas a 20 pedidos por segundo
 * foram "Erro de banco de dados".
 *
 * Instalar não é com o tema (plugin de terceiro fica fora do repo): se o
 * plugin não está no servidor, a migração registra isso e conta como feita.
 * Instalado e inativo: ativa (a ativação do próprio plugin escreve as regras
 * dele no .htaccess, e o cache de página vem ligado por padrão). Ativo com o
 * cache desligado (opção 'litespeed.conf.cache' = 0, nome que o plugin monta
 * em Root::name()): liga pelo comando do próprio plugin, que regrava as
 * regras junto; gravar só a opção deixaria o .htaccess desatualizado.
 *
 * @param bool $executar Grava (true) ou só mostra (false).
 * @return string|array Resumo, ou ['adiar' => true, 'resumo' => ...] sem
 *                      .htaccess na raiz.
 * @throws RuntimeException Quando a ativação falha.
 */
function ibdmar_pos_deploy_litespeed( $executar ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';

	$arquivo = 'litespeed-cache/litespeed-cache.php';
	$plugins = get_plugins();
	if ( ! isset( $plugins[ $arquivo ] ) ) {
		ibdmar_pos_deploy_log( 'LiteSpeed Cache não instalado — nada feito.' );
		return 'LiteSpeed Cache não instalado — nada feito.';
	}
	$versao = isset( $plugins[ $arquivo ]['Version'] ) ? $plugins[ $arquivo ]['Version'] : '?';

	$partes = array();
	if ( ! is_plugin_active( $arquivo ) ) {
		// (2026-10-27, revisão) Só com um .htaccess na raiz deste WordPress.
		// Versões antigas do plugin procuravam o .htaccess pastas acima
		// quando não achavam um na raiz, e o homolog mora dentro da pasta do
		// site em produção (Drupal): a ativação poderia gravar as regras de
		// cache no .htaccess do site principal.
		$htaccess = ABSPATH . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			ibdmar_pos_deploy_log( sprintf( 'LiteSpeed Cache %s instalado e inativo, mas não há %s: não ativa (o plugin poderia gravar no .htaccess de uma pasta acima).', $versao, $htaccess ) );
			return array(
				'adiar'  => true,
				'resumo' => sprintf( 'sem %s, o LiteSpeed Cache não foi ativado; crie o arquivo (Configurações → Links permanentes → Salvar o cria) e o próximo deploy ativa.', $htaccess ),
			);
		}
		ibdmar_pos_deploy_log( sprintf( '%sLiteSpeed Cache %s instalado e inativo: ativa.', $executar ? '' : 'simulação: ', $versao ) );
		if ( ! $executar ) {
			return sprintf( 'ativaria o LiteSpeed Cache %s', $versao );
		}
		$ativado = activate_plugin( $arquivo );
		if ( is_wp_error( $ativado ) ) {
			throw new RuntimeException( 'não deu para ativar o LiteSpeed Cache: ' . $ativado->get_error_message() );
		}
		$partes[] = sprintf( 'LiteSpeed Cache %s ativado', $versao );
	} else {
		$partes[] = sprintf( 'LiteSpeed Cache %s já estava ativo', $versao );
	}

	// Sem a opção (plugin recém-ativado, que ainda não gravou as dele), vale o
	// padrão do plugin, que é ligado.
	$cache = get_option( 'litespeed.conf.cache', null );
	if ( null === $cache || (int) $cache > 0 ) {
		ibdmar_pos_deploy_log( sprintf( 'cache de página: ligado%s.', null === $cache ? ' (padrão do plugin)' : '' ) );
		$partes[] = 'cache de página ligado';
		return implode( '; ', $partes ) . '.';
	}

	ibdmar_pos_deploy_log( sprintf( '%scache de página desligado (litespeed.conf.cache = %s): liga.', $executar ? '' : 'simulação: ', var_export( $cache, true ) ) );
	if ( ! $executar ) {
		return implode( '; ', $partes ) . '; ligaria o cache de página';
	}
	ibdmar_pos_deploy_rodar_comando( 'litespeed-option set cache 1', false );
	if ( (int) get_option( 'litespeed.conf.cache', 0 ) < 1 ) {
		throw new RuntimeException( 'o LiteSpeed Cache não ligou o cache de página (litespeed.conf.cache continua 0).' );
	}
	$partes[] = 'cache de página ligado agora';

	return implode( '; ', $partes ) . '.';
}

/* =========================================================================
 * 10. capas-livros-tamanhos
 * ========================================================================= */

/**
 * Migração 'capas-livros-tamanhos'.
 *
 * O Catálogo de Livros passou a montar a capa com srcset (page-livros.php),
 * e o tamanho de 400px ('ibdmar-400', inc/setup.php) é o que serve ao card
 * no computador. Imagem enviada antes de o tamanho existir não o tem; esta
 * migração o gera para as capas das publicações (todas as línguas usam o
 * mesmo anexo), com wp_update_image_subsizes(), que só cria os tamanhos que
 * faltam e não mexe nos que existem nem no original. Capa mais estreita que
 * 400px não ganha o tamanho (o WordPress não amplia) e é pulada.
 *
 * @param bool $executar Grava (true) ou só mostra (false).
 * @return string Resumo.
 * @throws RuntimeException Quando a geração falha para alguma capa.
 */
function ibdmar_pos_deploy_capas_tamanhos( $executar ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tamanho = 'ibdmar-400';
	if ( ! has_image_size( $tamanho ) ) {
		throw new RuntimeException( "o tamanho de imagem {$tamanho} não está registrado (inc/setup.php)." );
	}
	$largura_tamanho = (int) wp_get_additional_image_sizes()[ $tamanho ]['width'];

	$publicacoes = get_posts(
		array(
			'post_type'      => 'publicacao',
			'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'lang'           => '',
		)
	);
	$anexos = array_unique( array_filter( array_map( 'get_post_thumbnail_id', $publicacoes ) ) );

	$verbo  = $executar ? '' : 'simulação: ';
	$erros  = array();
	$conta  = array(
		'gerados'    => 0,
		'ja_tinham'  => 0,
		'estreitas'  => 0,
	);
	foreach ( $anexos as $anexo_id ) {
		$meta = wp_get_attachment_metadata( $anexo_id );
		if ( ! wp_attachment_is_image( $anexo_id ) || ! is_array( $meta ) ) {
			continue;
		}
		if ( ! empty( $meta['sizes'][ $tamanho ] ) ) {
			$conta['ja_tinham']++;
			continue;
		}
		if ( (int) ( $meta['width'] ?? 0 ) <= $largura_tamanho ) {
			$conta['estreitas']++;
			continue;
		}

		ibdmar_pos_deploy_log( sprintf( '%s#%d %s (%dx%d): gera os tamanhos que faltam.', $verbo, $anexo_id, wp_basename( (string) ( $meta['file'] ?? '' ) ), (int) $meta['width'], (int) $meta['height'] ) );
		if ( ! $executar ) {
			$conta['gerados']++;
			continue;
		}
		$resultado = wp_update_image_subsizes( $anexo_id );
		if ( is_wp_error( $resultado ) ) {
			$erros[] = sprintf( '#%d: %s', $anexo_id, $resultado->get_error_message() );
		} elseif ( empty( $resultado['sizes'][ $tamanho ] ) ) {
			// (2026-10-27, revisão) Sem editor de imagem (GD/Imagick) que
			// abra o arquivo, ou com o original sumido do disco, a função
			// devolve os metadados de antes em vez de um erro. Só conta como
			// feito com o tamanho de fato nos metadados.
			$erros[] = sprintf( '#%d: o tamanho %s não foi gerado (o original está no disco? o servidor abre esse formato?)', $anexo_id, $tamanho );
		} else {
			$conta['gerados']++;
		}
	}

	foreach ( $erros as $erro ) {
		WP_CLI::warning( $erro );
	}

	$resumo = sprintf(
		'%d capa(s) %s, %d já tinham, %d mais estreita(s) que %dpx',
		$conta['gerados'],
		$executar ? 'com tamanhos gerados' : 'a gerar',
		$conta['ja_tinham'],
		$conta['estreitas'],
		$largura_tamanho
	);
	if ( $erros ) {
		throw new RuntimeException( sprintf( '%d problema(s) (avisos acima). %s.', count( $erros ), $resumo ) );
	}

	return $resumo . '.';
}

/* =========================================================================
 * 11. painel-newsletter
 * ========================================================================= */

/**
 * Migração 'painel-newsletter' (2026-11-03).
 *
 * Toda tela do painel é uma Página do WordPress filha de /administrativo/,
 * com o modelo page-admin-*.php: o modelo sozinho não cria o endereço (ver
 * o README). As que já existiam foram criadas à mão no wp-admin; a da tela
 * Newsletter (page-admin-newsletter.php) vem daqui, para não sobrar passo
 * manual depois do merge.
 *
 * Sem a página /administrativo/newsletter/ publicada, o item Newsletter do
 * menu continua abrindo a lista do wp-admin (template-parts/admin/sidebar.php),
 * então o painel não quebra se esta migração ficar para o próximo deploy.
 *
 * Cria a página (título "Newsletter", publicada, em português, comentários
 * fechados) se não existir. Se alguém já criou à mão, só confere o modelo e
 * o status. Pode rodar de novo sem estrago. A tradução automática deixa a
 * página de fora ('tela do sistema', ver ibdmar_traducao_motivo_exclusao()
 * no mu-plugin), e o sitemap e os buscadores também
 * (ibdmar_modelos_privados(), inc/protecao-site.php, pega todo
 * page-admin-*.php).
 *
 * @param bool $executar Grava (true) ou só mostra (false).
 * @return string Resumo.
 * @throws RuntimeException Sem a página /administrativo/, ou se a criação falhar.
 */
function ibdmar_pos_deploy_painel_newsletter( $executar ) {
	$modelo = 'page-admin-newsletter.php';
	$verbo  = $executar ? '' : 'simulação: ';

	$pai = ibdmar_pos_deploy_pagina_pt( 'administrativo' );
	if ( ! $pai ) {
		throw new RuntimeException( 'a página /administrativo/ (mãe das telas do painel) não existe.' );
	}

	$pagina = get_page_by_path( 'administrativo/newsletter' );
	if ( $pagina ) {
		$corrigir = array();
		if ( get_page_template_slug( $pagina ) !== $modelo ) {
			$corrigir[] = sprintf( 'modelo "%s" → %s', get_page_template_slug( $pagina ), $modelo );
			if ( $executar ) {
				update_post_meta( $pagina->ID, '_wp_page_template', $modelo );
			}
		}
		if ( 'publish' !== $pagina->post_status ) {
			$corrigir[] = sprintf( 'status "%s" → publish', $pagina->post_status );
			if ( $executar ) {
				wp_update_post(
					array(
						'ID'          => $pagina->ID,
						'post_status' => 'publish',
					)
				);
			}
		}
		foreach ( $corrigir as $linha ) {
			ibdmar_pos_deploy_log( $verbo . '#' . $pagina->ID . ': ' . $linha );
		}

		return sprintf( 'a página #%d (/administrativo/newsletter/) já existia%s.', $pagina->ID, $corrigir ? ', ' . $verbo . count( $corrigir ) . ' correção(ões)' : ', nada a mudar' );
	}

	if ( ! $executar ) {
		return sprintf( 'simulação: criaria /administrativo/newsletter/ (filha da #%d, modelo %s).', $pai->ID, $modelo );
	}

	$id = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_title'     => 'Newsletter',
			'post_name'      => 'newsletter',
			'post_parent'    => (int) $pai->ID,
			'post_status'    => 'publish',
			'post_author'    => (int) $pai->post_author,
			'post_content'   => '',
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
			// Pela meta e não por 'page_template': esse confere o modelo na
			// lista de modelos do tema guardada em cache, e no primeiro
			// pós-deploy depois do merge o modelo novo pode ainda não estar nela.
			'meta_input'     => array( '_wp_page_template' => $modelo ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( 'a página não foi criada: ' . $id->get_error_message() );
	}
	if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
		pll_set_post_language( $id, pll_default_language() );
	}

	$criada = get_post( $id );
	if ( ! $criada || 'newsletter' !== $criada->post_name ) {
		// Slug ocupado por um anexo filho de /administrativo/ (uma página
		// com esse slug teria sido achada acima): o WordPress põe "-2". A
		// página vai para a lixeira, para o próximo deploy não criar outra
		// "-3", e a migração falha para alguém ver.
		wp_trash_post( $id );
		throw new RuntimeException( sprintf( 'a página #%d saiu com o slug "%s", não "newsletter", e foi para a lixeira.', $id, $criada ? $criada->post_name : '?' ) );
	}

	return sprintf( 'criada a página #%d, /administrativo/newsletter/ (modelo %s).', $id, $modelo );
}
