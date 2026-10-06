<?php
/**
 * Registro do aceite da Política de Privacidade e dos Termos de Uso
 * (2026-10-02).
 *
 * O PROBLEMA QUE ISSO RESOLVE
 *
 * O cadastro (page-cadastro.php) exigia o checkbox "Li e aceito a Política de
 * Privacidade e os Termos de Uso" e, se não estivesse marcado, barrava o
 * envio — mas o aceite não era gravado em lugar nenhum. Ou seja: o site
 * obrigava a concordar e não guardava nenhuma prova de que a pessoa
 * concordou.
 *
 * O Art. 8º, §1º e §2º da LGPD diz que o consentimento deve ser fornecido por
 * escrito ou por outro meio que o demonstre, e que o ônus da prova de que foi
 * obtido cabe ao CONTROLADOR — o IBDMAR. Numa reclamação ("eu nunca autorizei
 * o uso dos meus dados"), não havia o que apresentar.
 *
 * E tem um detalhe que quase sempre passa batido: provar "clicou no
 * checkbox" não basta. É preciso provar O QUE a pessoa aceitou, porque o
 * texto da política muda com o tempo. Por isso o registro guarda também a
 * VERSÃO dos documentos no momento do aceite.
 *
 * COMO A VERSÃO É DETERMINADA
 *
 * A Política e os Termos são páginas normais do WordPress, e o WordPress já
 * guarda a data da última edição de cada página (post_modified). Essa data é
 * usada como número de versão — ninguém precisa lembrar de incrementar nada à
 * mão, e ela muda sozinha quando a equipe edita o texto.
 *
 * A data diz QUANDO o texto mudou, mas não QUAL era o texto. Desde
 * 2026-10-03 o registro guarda também, de cada documento:
 *
 *   - 'md5': a impressão digital (md5) do texto da página naquele momento.
 *     Qualquer cópia do texto (uma revisão, um backup, um PDF guardado pelo
 *     jurídico) pode ser conferida contra ela;
 *   - 'revisao': o ID da revisão do WordPress com exatamente esse texto, para
 *     a equipe achar o texto em Páginas > Revisões. Zero quando não há
 *     revisão igual (página criada direto no banco, revisões desligadas);
 *   - 'idioma': o idioma da página aceita. O cadastro linka a página no
 *     idioma em que a pessoa se cadastrou, quando existe tradução, e a
 *     portuguesa quando não existe. Hoje só existe a portuguesa.
 *
 * E, do aceite em si, a hora em UTC ('data_gmt', além de 'data' no fuso do
 * site) e o idioma do site no cadastro ('idioma').
 *
 * Registros anteriores a isso continuam válidos: só não têm esses campos, e
 * a leitura (ibdmar_aceite_resumo(), exportação) os trata como opcionais.
 *
 * SOBRE GRAVAR O IP
 *
 * O IP é, ele mesmo, um dado pessoal, e normalmente seria algo a evitar. Aqui
 * ele entra porque é justamente o que dá peso à prova do consentimento
 * (Art. 37: o controlador deve manter registro das operações). Em troca, ele
 * é tratado como todo o resto: aparece na exportação de dados do titular e é
 * apagado junto com o cadastro (ver inc/privacidade.php).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Onde o registro de aceite fica, no usuário (não no post 'associado'). */
const IBDMAR_META_ACEITE = 'ibdmar_aceite_termos';

/**
 * Documentos que o checkbox do cadastro cobre: slug da página => rótulo de
 * reserva, usado só se a página ainda não existir no WordPress.
 *
 * Os mesmos slugs linkados em page-cadastro.php e no rodapé.
 */
function ibdmar_aceite_documentos() {
	return array(
		'politica-de-privacidade' => __( 'Política de Privacidade', 'ibdmar' ),
		'termos-de-uso'           => __( 'Termos de Uso', 'ibdmar' ),
	);
}

/**
 * Grava o aceite de um usuário. Chamar logo depois de criar a conta, quando o
 * checkbox veio marcado.
 *
 * @param int    $user_id Usuário que aceitou.
 * @param string $origem  Onde o aceite aconteceu, para o caso de existir mais
 *                        de um ponto de coleta no futuro (hoje só 'cadastro').
 * @return array O registro gravado.
 */
function ibdmar_registrar_aceite( $user_id, $origem = 'cadastro' ) {
	$ibdmar_idioma = ibdmar_aceite_idioma();

	$ibdmar_registro = array(
		'data'       => current_time( 'mysql' ),
		'data_gmt'   => current_time( 'mysql', true ),
		'idioma'     => $ibdmar_idioma,
		'ip'         => function_exists( 'ibdmar_client_ip' ) ? ibdmar_client_ip() : '',
		'origem'     => (string) $origem,
		'documentos' => array(),
	);

	foreach ( ibdmar_aceite_documentos() as $ibdmar_slug => $ibdmar_rotulo ) {
		$ibdmar_pagina = ibdmar_aceite_pagina( $ibdmar_slug, $ibdmar_idioma );

		$ibdmar_doc = array(
			// Título e ID reais quando a página existe; se a equipe ainda não
			// publicou a página, o registro guarda ao menos o que foi linkado.
			'titulo' => $ibdmar_pagina ? get_the_title( $ibdmar_pagina ) : $ibdmar_rotulo,
			'id'     => $ibdmar_pagina ? (int) $ibdmar_pagina->ID : 0,
			'versao' => $ibdmar_pagina ? $ibdmar_pagina->post_modified : '',
		);

		if ( $ibdmar_pagina ) {
			$ibdmar_doc['idioma']  = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $ibdmar_pagina->ID ) : '';
			$ibdmar_doc['md5']     = md5( (string) $ibdmar_pagina->post_content );
			$ibdmar_doc['revisao'] = ibdmar_aceite_revisao( $ibdmar_pagina );
		}

		$ibdmar_registro['documentos'][ $ibdmar_slug ] = $ibdmar_doc;
	}

	update_user_meta( $user_id, IBDMAR_META_ACEITE, $ibdmar_registro );

	return $ibdmar_registro;
}

/**
 * Idioma do site no momento do cadastro: o do Polylang (pt, en, es, fr), ou
 * o locale do WordPress se o Polylang não estiver ativo.
 *
 * @return string
 */
function ibdmar_aceite_idioma() {
	if ( function_exists( 'pll_current_language' ) ) {
		$ibdmar_idioma = pll_current_language();
		if ( $ibdmar_idioma ) {
			return (string) $ibdmar_idioma;
		}
	}

	return (string) get_locale();
}

/**
 * Página de um documento legal no idioma do cadastro; a portuguesa quando
 * não há tradução publicada. É a mesma página que o checkbox do cadastro
 * linka (page-cadastro.php), para o registro apontar para o texto que a
 * pessoa teve à frente.
 *
 * @param string $slug   Slug da página em português.
 * @param string $idioma Slug do idioma no Polylang; '' para o atual.
 * @return WP_Post|null
 */
function ibdmar_aceite_pagina( $slug, $idioma = '' ) {
	$ibdmar_pagina = get_page_by_path( $slug );

	if ( ! $ibdmar_pagina || ! function_exists( 'pll_get_post' ) ) {
		return $ibdmar_pagina;
	}

	$ibdmar_idioma    = $idioma ? $idioma : ibdmar_aceite_idioma();
	$ibdmar_traduzida = pll_get_post( $ibdmar_pagina->ID, $ibdmar_idioma );

	if ( $ibdmar_traduzida && 'publish' === get_post_status( $ibdmar_traduzida ) ) {
		return get_post( $ibdmar_traduzida );
	}

	return $ibdmar_pagina;
}

/**
 * Endereço do documento legal para o checkbox do cadastro: a mesma página
 * que ibdmar_registrar_aceite() registra.
 *
 * @param string $slug Slug da página em português.
 * @return string
 */
function ibdmar_aceite_url( $slug ) {
	$ibdmar_pagina = ibdmar_aceite_pagina( $slug );

	return $ibdmar_pagina ? get_permalink( $ibdmar_pagina ) : home_url( '/' . $slug . '/' );
}

/**
 * ID da revisão com exatamente o texto atual da página, ou 0.
 *
 * O WordPress grava uma revisão a cada vez que a página é salva, e a mais
 * recente tem o texto que está no ar. Mesmo assim o texto é comparado: uma
 * página importada direto no banco ou editada com as revisões desligadas não
 * tem revisão igual, e nesse caso vale só o md5.
 *
 * @param WP_Post $pagina Página do documento.
 * @return int
 */
function ibdmar_aceite_revisao( $pagina ) {
	$ibdmar_revisoes = wp_get_post_revisions( $pagina, array( 'posts_per_page' => 1 ) );
	$ibdmar_ultima   = $ibdmar_revisoes ? reset( $ibdmar_revisoes ) : null;

	if ( $ibdmar_ultima && (string) $ibdmar_ultima->post_content === (string) $pagina->post_content ) {
		return (int) $ibdmar_ultima->ID;
	}

	return 0;
}

/**
 * Lê o registro de aceite de um usuário.
 *
 * @return array Registro, ou array() se a conta é anterior a este recurso
 *               (nesse caso não há aceite registrado — e dizer isso é mais
 *               honesto do que inventar uma data).
 */
function ibdmar_aceite_registro( $user_id ) {
	$ibdmar_registro = $user_id ? get_user_meta( (int) $user_id, IBDMAR_META_ACEITE, true ) : '';

	return is_array( $ibdmar_registro ) ? $ibdmar_registro : array();
}

/**
 * Hora do aceite no fuso que o site tem agora, no formato pedido.
 *
 * Usa a 'data_gmt' quando o registro tem (desde 2026-10-03). A 'data' sai no
 * fuso que o site tinha na hora do aceite, e até 2026-10-06 o homolog estava
 * em UTC: a hora aparecia 3 horas à frente da de Brasília, e continuaria
 * assim nos registros antigos depois de o fuso mudar. Registro sem
 * 'data_gmt' sai com a 'data' como foi gravada.
 *
 * @param array  $registro Registro de ibdmar_aceite_registro().
 * @param string $formato  Formato de data do PHP, ex.: 'd/m/Y H:i'.
 * @return string '' quando o registro não tem data.
 */
function ibdmar_aceite_quando( $registro, $formato ) {
	if ( ! empty( $registro['data_gmt'] ) ) {
		$ibdmar_momento = date_create_immutable( (string) $registro['data_gmt'], new DateTimeZone( 'UTC' ) );
		if ( $ibdmar_momento ) {
			return wp_date( $formato, $ibdmar_momento->getTimestamp() );
		}
	}

	return empty( $registro['data'] ) ? '' : date_i18n( $formato, strtotime( (string) $registro['data'] ) );
}

/**
 * Frase pronta para a tela do painel, do tipo:
 * "Aceitou em 02/10/2026 às 14:35 (IP 203.0.113.9), site em PT — Política
 *  de Privacidade (versão de 01/09/2026, texto 1a2b3c4d), Termos de Uso
 *  (versão de 12/08/2026, texto 5e6f7a8b)."
 *
 * O idioma e o "texto" (começo do md5) só aparecem nos registros que os têm
 * (desde 2026-10-03); os anteriores saem como antes.
 *
 * Devolve '' quando não há registro, para a tela poder mostrar o aviso de
 * "sem aceite registrado" em vez de uma frase vazia.
 */
function ibdmar_aceite_resumo( $user_id ) {
	$ibdmar_registro = ibdmar_aceite_registro( $user_id );

	if ( empty( $ibdmar_registro['data'] ) ) {
		return '';
	}

	$ibdmar_quando = ibdmar_aceite_quando( $ibdmar_registro, 'd/m/Y H:i' );

	$ibdmar_frase = empty( $ibdmar_registro['ip'] )
		? sprintf( /* translators: %s: data e hora do aceite. */ __( 'Aceitou em %s', 'ibdmar' ), $ibdmar_quando )
		: sprintf(
			/* translators: 1: data e hora do aceite, 2: endereço IP. */
			__( 'Aceitou em %1$s (IP %2$s)', 'ibdmar' ),
			$ibdmar_quando,
			$ibdmar_registro['ip']
		);

	if ( ! empty( $ibdmar_registro['idioma'] ) ) {
		/* translators: %s: idioma do site no cadastro, ex.: PT. */
		$ibdmar_frase .= sprintf( __( ', site em %s', 'ibdmar' ), strtoupper( (string) $ibdmar_registro['idioma'] ) );
	}

	$ibdmar_partes = array();
	foreach ( ( isset( $ibdmar_registro['documentos'] ) ? (array) $ibdmar_registro['documentos'] : array() ) as $ibdmar_doc ) {
		if ( empty( $ibdmar_doc['titulo'] ) ) {
			continue;
		}

		$ibdmar_detalhes = array();
		if ( ! empty( $ibdmar_doc['versao'] ) ) {
			/* translators: %s: data da versão aceita. */
			$ibdmar_detalhes[] = sprintf( __( 'versão de %s', 'ibdmar' ), date_i18n( 'd/m/Y', strtotime( $ibdmar_doc['versao'] ) ) );
		}
		if ( ! empty( $ibdmar_doc['md5'] ) ) {
			/* translators: %s: começo do md5 do texto aceito. */
			$ibdmar_detalhes[] = sprintf( __( 'texto %s', 'ibdmar' ), substr( (string) $ibdmar_doc['md5'], 0, 8 ) );
		}

		$ibdmar_partes[] = $ibdmar_detalhes
			? $ibdmar_doc['titulo'] . ' (' . implode( ', ', $ibdmar_detalhes ) . ')'
			: $ibdmar_doc['titulo'];
	}

	return $ibdmar_partes
		? $ibdmar_frase . ' — ' . implode( ', ', $ibdmar_partes ) . '.'
		: $ibdmar_frase . '.';
}
