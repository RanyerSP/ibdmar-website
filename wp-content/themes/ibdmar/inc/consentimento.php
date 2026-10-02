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
	$ibdmar_registro = array(
		'data'       => current_time( 'mysql' ),
		'ip'         => function_exists( 'ibdmar_client_ip' ) ? ibdmar_client_ip() : '',
		'origem'     => (string) $origem,
		'documentos' => array(),
	);

	foreach ( ibdmar_aceite_documentos() as $ibdmar_slug => $ibdmar_rotulo ) {
		$ibdmar_pagina = get_page_by_path( $ibdmar_slug );

		$ibdmar_registro['documentos'][ $ibdmar_slug ] = array(
			// Título e ID reais quando a página existe; se a equipe ainda não
			// publicou a página, o registro guarda ao menos o que foi linkado.
			'titulo' => $ibdmar_pagina ? get_the_title( $ibdmar_pagina ) : $ibdmar_rotulo,
			'id'     => $ibdmar_pagina ? (int) $ibdmar_pagina->ID : 0,
			'versao' => $ibdmar_pagina ? $ibdmar_pagina->post_modified : '',
		);
	}

	update_user_meta( $user_id, IBDMAR_META_ACEITE, $ibdmar_registro );

	return $ibdmar_registro;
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
 * Frase pronta para a tela do painel, do tipo:
 * "Aceitou em 02/10/2026 às 14:35 (IP 203.0.113.9) — Política de
 *  Privacidade (versão de 01/09/2026), Termos de Uso (versão de 12/08/2026)."
 *
 * Devolve '' quando não há registro, para a tela poder mostrar o aviso de
 * "sem aceite registrado" em vez de uma frase vazia.
 */
function ibdmar_aceite_resumo( $user_id ) {
	$ibdmar_registro = ibdmar_aceite_registro( $user_id );

	if ( empty( $ibdmar_registro['data'] ) ) {
		return '';
	}

	$ibdmar_quando = date_i18n( 'd/m/Y H:i', strtotime( $ibdmar_registro['data'] ) );

	$ibdmar_frase = empty( $ibdmar_registro['ip'] )
		? sprintf( /* translators: %s: data e hora do aceite. */ __( 'Aceitou em %s', 'ibdmar' ), $ibdmar_quando )
		: sprintf(
			/* translators: 1: data e hora do aceite, 2: endereço IP. */
			__( 'Aceitou em %1$s (IP %2$s)', 'ibdmar' ),
			$ibdmar_quando,
			$ibdmar_registro['ip']
		);

	$ibdmar_partes = array();
	foreach ( ( isset( $ibdmar_registro['documentos'] ) ? (array) $ibdmar_registro['documentos'] : array() ) as $ibdmar_doc ) {
		if ( empty( $ibdmar_doc['titulo'] ) ) {
			continue;
		}
		$ibdmar_partes[] = empty( $ibdmar_doc['versao'] )
			? $ibdmar_doc['titulo']
			: sprintf(
				/* translators: 1: nome do documento, 2: data da versão aceita. */
				__( '%1$s (versão de %2$s)', 'ibdmar' ),
				$ibdmar_doc['titulo'],
				date_i18n( 'd/m/Y', strtotime( $ibdmar_doc['versao'] ) )
			);
	}

	return $ibdmar_partes
		? $ibdmar_frase . ' — ' . implode( ', ', $ibdmar_partes ) . '.'
		: $ibdmar_frase . '.';
}
