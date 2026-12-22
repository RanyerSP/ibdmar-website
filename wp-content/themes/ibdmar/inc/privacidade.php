<?php
/**
 * Direitos do titular dos dados — LGPD Art. 18 (2026-10-02).
 *
 * O PROBLEMA QUE ISSO RESOLVE
 *
 * O Art. 18 dá a qualquer pessoa o direito de saber o que o IBDMAR guarda
 * sobre ela, de corrigir o que está errado, de levar os dados embora num
 * formato que outro sistema leia, e de pedir que sejam apagados. Nada disso
 * existia: não havia como exportar, corrigir nem excluir.
 *
 * O WordPress já tem as ferramentas para isso em Ferramentas > Privacidade
 * (Exportar/Apagar dados pessoais) — mas elas só sabem o que os plugins e o
 * tema CONTAM a elas, por dois ganchos. Sem o que este arquivo registra, um
 * pedido de exportação saía com o e-mail e o nome da conta e mais nada: sem
 * CPF, sem telefone, sem as mensagens do Fale Conosco, sem a newsletter, sem
 * o registro de consentimento. Pior que não ter ferramenta: ter uma que
 * responde "é só isso" quando não é.
 *
 * ORGANIZAÇÃO
 *
 *   1. O que o site guarda sobre uma pessoa — uma função por fonte de dados,
 *      todas devolvendo a mesma forma. Fonte única: as ferramentas do
 *      WordPress (seção 2) e o autoatendimento da Minha Área (seção 3) leem
 *      daqui, então nenhuma das duas pode ficar desatualizada em relação à
 *      outra.
 *   2. Exportar e apagar pelo wp-admin (o caminho que a equipe usa quando
 *      alguém pede por e-mail ou por escrito).
 *   3. Autoatendimento na Minha Área: baixar os próprios dados, corrigir o
 *      telefone e pedir a exclusão.
 *
 * A BUSCA É SEMPRE PELO E-MAIL porque é assim que os ganchos do WordPress
 * funcionam (o titular é identificado pelo endereço), e porque as mensagens
 * do Fale Conosco e a newsletter não têm conta vinculada — só o e-mail.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* =========================================================================
 * 1. O QUE O SITE GUARDA SOBRE UMA PESSOA
 *
 * Cada função devolve um "grupo", nesta forma:
 *
 *   array(
 *     'id'        => 'ibdmar_associado',       // identificador técnico
 *     'label'     => 'Cadastro de associado',  // título na tela/arquivo
 *     'registros' => array(
 *       array(
 *         'item_id' => 'ibdmar-associado-7',   // um registro concreto
 *         'campos'  => array( 'CPF' => '000.000.000-00', ... ),
 *       ),
 *     ),
 *   )
 *
 * Grupo sem registros é devolvido com 'registros' vazio (e descartado por
 * quem monta a saída), para a lista de grupos ser sempre a mesma.
 * ========================================================================= */

/**
 * Todos os grupos de uma pessoa, de uma vez.
 *
 * $so_da_conta (2026-10-21) é para o autoatendimento da Minha Área (seção 3):
 * mensagens do Fale Conosco e inscrições na newsletter, que só têm o e-mail,
 * entram apenas se forem da conta (ver ibdmar_privacidade_registro_da_conta()).
 * As ferramentas do wp-admin (seção 2) continuam buscando só pelo e-mail: lá
 * o pedido é confirmado pelo próprio WordPress num link mandado para esse
 * e-mail, e a equipe confere.
 *
 * @param string $email       E-mail do titular.
 * @param int    $user_id     Conta WP, se já conhecida (evita buscar de novo).
 * @param bool   $so_da_conta Filtrar os registros que só têm e-mail (acima).
 * @return array Lista de grupos, só os que têm registros.
 */
function ibdmar_privacidade_grupos( $email, $user_id = 0, $so_da_conta = false ) {
	$ibdmar_email = sanitize_email( $email );

	if ( ! $user_id ) {
		$ibdmar_user = $ibdmar_email ? get_user_by( 'email', $ibdmar_email ) : false;
		$user_id     = $ibdmar_user ? (int) $ibdmar_user->ID : 0;
	}

	$ibdmar_grupos = array(
		ibdmar_privacidade_grupo_conta( $user_id ),
		ibdmar_privacidade_grupo_associado( $user_id ),
		ibdmar_privacidade_grupo_aceite( $user_id ),
		ibdmar_privacidade_grupo_mensagens( $ibdmar_email, $so_da_conta ? $user_id : 0 ),
		ibdmar_privacidade_grupo_newsletter( $ibdmar_email, $so_da_conta ? $user_id : 0 ),
	);

	return array_values(
		array_filter(
			$ibdmar_grupos,
			function ( $ibdmar_grupo ) {
				return ! empty( $ibdmar_grupo['registros'] );
			}
		)
	);
}

/**
 * Monta um grupo. Só para não repetir a estrutura em cada função abaixo.
 */
function ibdmar_privacidade_grupo( $id, $label, $registros = array() ) {
	return array(
		'id'        => $id,
		'label'     => $label,
		'registros' => $registros,
	);
}

/** Dados da conta de acesso. */
function ibdmar_privacidade_grupo_conta( $user_id ) {
	$ibdmar_grupo = ibdmar_privacidade_grupo( 'ibdmar_conta', __( 'Conta de acesso', 'ibdmar' ) );
	$ibdmar_user  = $user_id ? get_userdata( $user_id ) : false;

	if ( ! $ibdmar_user ) {
		return $ibdmar_grupo;
	}

	$ibdmar_grupo['registros'][] = array(
		'item_id' => 'ibdmar-conta-' . $user_id,
		'campos'  => array(
			__( 'Nome', 'ibdmar' )          => $ibdmar_user->display_name,
			__( 'E-mail', 'ibdmar' )        => $ibdmar_user->user_email,
			__( 'Conta criada em', 'ibdmar' ) => $ibdmar_user->user_registered,
		),
	);

	return $ibdmar_grupo;
}

/**
 * Todos os status de post registrados, lixeira inclusive.
 *
 * As buscas deste arquivo usam esta lista em vez de 'post_status' => 'any'
 * porque 'any' deixa de fora os status marcados como exclude_from_search, e
 * a lixeira ('trash') é um deles. Até 2026-10-03 era 'any': um cadastro ou
 * uma mensagem na lixeira não saía na exportação e continuava no banco
 * depois de o pedido de exclusão ser concluído. Para a LGPD, o que está na
 * lixeira ainda está guardado.
 *
 * @return string[]
 */
function ibdmar_privacidade_todos_status() {
	return array_values( get_post_stati() );
}

/**
 * Todos os posts 'associado' ligados a uma conta.
 *
 * Diferente de ibdmar_get_associado_post() (inc/associado.php), que serve a
 * Minha Área e por isso devolve só um e só os status visíveis: aqui entra
 * qualquer status, lixeira inclusive (ver ibdmar_privacidade_todos_status()).
 *
 * @return WP_Post[]
 */
function ibdmar_privacidade_posts_associado( $user_id ) {
	if ( ! $user_id ) {
		return array();
	}

	return get_posts(
		array(
			'post_type'      => 'associado',
			'post_status'    => ibdmar_privacidade_todos_status(),
			'posts_per_page' => -1,
			'meta_key'       => 'usuario_vinculado',
			'meta_value'     => $user_id,
			'lang'           => '',
		)
	);
}

/** Cadastro de associado: CPF, telefone, categoria, datas. */
function ibdmar_privacidade_grupo_associado( $user_id ) {
	$ibdmar_grupo = ibdmar_privacidade_grupo( 'ibdmar_associado', __( 'Cadastro de associado', 'ibdmar' ) );

	if ( ! function_exists( 'get_field' ) ) {
		return $ibdmar_grupo;
	}

	foreach ( ibdmar_privacidade_posts_associado( $user_id ) as $ibdmar_post ) {
		$ibdmar_cpf         = get_field( 'cpf', $ibdmar_post->ID );
		$ibdmar_comprovante = get_field( 'comprovante', $ibdmar_post->ID );

		$ibdmar_grupo['registros'][] = array(
			'item_id' => 'ibdmar-associado-' . $ibdmar_post->ID,
			'campos'  => array(
				__( 'Nome no cadastro', 'ibdmar' )  => $ibdmar_post->post_title,
				__( 'CPF', 'ibdmar' )               => $ibdmar_cpf ? ibdmar_formatar_cpf( $ibdmar_cpf ) : '',
				__( 'Nacionalidade', 'ibdmar' )     => ibdmar_nacionalidades()[ ibdmar_nacionalidade_do_associado( $ibdmar_post->ID ) ],
				__( 'Telefone', 'ibdmar' )          => (string) get_field( 'telefone', $ibdmar_post->ID ),
				__( 'Categoria', 'ibdmar' )         => (string) get_field( 'categoria_associado', $ibdmar_post->ID ),
				__( 'Número do associado', 'ibdmar' ) => (string) get_field( 'numero_associado', $ibdmar_post->ID ),
				__( 'Associado desde', 'ibdmar' )   => (string) get_field( 'associado_desde', $ibdmar_post->ID ),
				__( 'Anuidade válida até', 'ibdmar' ) => (string) get_field( 'anuidade_validade', $ibdmar_post->ID ),
				__( 'Status de pagamento', 'ibdmar' ) => (string) get_field( 'status_pagamento', $ibdmar_post->ID ),
				// O arquivo em si não vai na exportação (é um binário); o que
				// vai é a informação de que ele existe e quando foi enviado.
				// O associado baixa o arquivo pela própria Minha Área.
				__( 'Comprovante anexado', 'ibdmar' ) => $ibdmar_comprovante ? __( 'Sim', 'ibdmar' ) : __( 'Não', 'ibdmar' ),
				__( 'Situação do cadastro', 'ibdmar' ) => $ibdmar_post->post_status,
				__( 'Cadastro criado em', 'ibdmar' ) => $ibdmar_post->post_date,
			),
		);
	}

	return $ibdmar_grupo;
}

/** Registro do aceite da Política de Privacidade (ver inc/consentimento.php). */
function ibdmar_privacidade_grupo_aceite( $user_id ) {
	$ibdmar_grupo    = ibdmar_privacidade_grupo( 'ibdmar_aceite', __( 'Consentimento registrado', 'ibdmar' ) );
	$ibdmar_registro = $user_id ? ibdmar_aceite_registro( $user_id ) : array();

	if ( empty( $ibdmar_registro['data'] ) ) {
		return $ibdmar_grupo;
	}

	// Os campos de data_gmt, idioma, md5 e revisão só existem nos registros
	// a partir de 2026-10-03 (ver inc/consentimento.php); nos anteriores
	// ficam vazios e saem da exportação. "Aceite em" é a hora no fuso atual
	// do site, calculada da data_gmt quando ela existe (ver
	// ibdmar_aceite_quando()).
	$ibdmar_campos = array(
		__( 'Aceite em', 'ibdmar' )         => ibdmar_aceite_quando( $ibdmar_registro, 'Y-m-d H:i:s' ),
		__( 'Aceite em (UTC)', 'ibdmar' )   => isset( $ibdmar_registro['data_gmt'] ) ? $ibdmar_registro['data_gmt'] : '',
		__( 'Idioma do site', 'ibdmar' )    => isset( $ibdmar_registro['idioma'] ) ? $ibdmar_registro['idioma'] : '',
		__( 'Onde', 'ibdmar' )              => isset( $ibdmar_registro['origem'] ) ? $ibdmar_registro['origem'] : '',
		__( 'IP registrado', 'ibdmar' )     => isset( $ibdmar_registro['ip'] ) ? $ibdmar_registro['ip'] : '',
	);

	foreach ( ( isset( $ibdmar_registro['documentos'] ) ? (array) $ibdmar_registro['documentos'] : array() ) as $ibdmar_doc ) {
		if ( empty( $ibdmar_doc['titulo'] ) ) {
			continue;
		}
		/* translators: %s: nome do documento aceito. */
		$ibdmar_campos[ sprintf( __( 'Versão aceita — %s', 'ibdmar' ), $ibdmar_doc['titulo'] ) ] =
			isset( $ibdmar_doc['versao'] ) ? $ibdmar_doc['versao'] : '';

		$ibdmar_texto = array();
		if ( ! empty( $ibdmar_doc['idioma'] ) ) {
			/* translators: %s: idioma da página aceita. */
			$ibdmar_texto[] = sprintf( __( 'idioma %s', 'ibdmar' ), $ibdmar_doc['idioma'] );
		}
		if ( ! empty( $ibdmar_doc['md5'] ) ) {
			$ibdmar_texto[] = 'md5 ' . $ibdmar_doc['md5'];
		}
		if ( ! empty( $ibdmar_doc['revisao'] ) ) {
			/* translators: %d: ID da revisão da página. */
			$ibdmar_texto[] = sprintf( __( 'revisão %d', 'ibdmar' ), $ibdmar_doc['revisao'] );
		}
		/* translators: %s: nome do documento aceito. */
		$ibdmar_campos[ sprintf( __( 'Texto aceito — %s', 'ibdmar' ), $ibdmar_doc['titulo'] ) ] = implode( '; ', $ibdmar_texto );
	}

	$ibdmar_grupo['registros'][] = array(
		'item_id' => 'ibdmar-aceite-' . $user_id,
		'campos'  => $ibdmar_campos,
	);

	return $ibdmar_grupo;
}

/**
 * Inscrições da newsletter de um e-mail.
 *
 * Busca exata pelo e-mail em minúsculas porque é assim que o endpoint da
 * newsletter grava, sempre (strtolower antes de inserir, ver o mu-plugin). Com
 * o valor gravado padronizado, a comparação exata é correta e usa o índice de
 * postmeta.
 *
 * @return WP_Post[]
 */
function ibdmar_privacidade_newsletter_por_email( $email ) {
	if ( ! $email ) {
		return array();
	}

	return get_posts(
		array(
			'post_type'      => 'assinante_newsletter',
			'post_status'    => ibdmar_privacidade_todos_status(),
			'posts_per_page' => -1,
			'lang'           => '',
			'meta_key'       => 'email', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- busca pontual, só a pedido do titular.
			'meta_value'     => strtolower( $email ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- idem.
		)
	);
}

/**
 * Mensagens do Fale Conosco de um e-mail.
 *
 * Aqui a comparação é feita em PHP, sem meta_query, de propósito — e é a
 * única busca do arquivo assim. O motivo:
 *
 * O Fale Conosco só passou a gravar o e-mail em minúsculas em 2026-10-02
 * (inc/contact-form.php); as mensagens anteriores estão como a pessoa digitou,
 * "Joao@Exemplo.com" entre elas. Uma comparação SQL acerta essas por
 * acidente, porque a collation padrão do MySQL no WordPress ignora
 * maiúsculas — mas é acidente: num banco com collation sensível a caixa
 * (_bin, _cs) a consulta não acha nada, sem erro nenhum, e o pedido de
 * exclusão "conclui" deixando os dados da pessoa no banco. Esse é o tipo de
 * falha que ninguém percebe até alguém reclamar.
 *
 * strcasecmp em PHP não depende de banco nenhum. O custo é carregar as
 * mensagens para filtrar: aceitável, porque isso roda só quando um titular
 * pede exportação ou exclusão (raro, e disparado por pessoa, não por página),
 * e porque errar aqui é pior do que ser lento.
 *
 * @return WP_Post[]
 */
function ibdmar_privacidade_mensagens_por_email( $email ) {
	if ( ! $email ) {
		return array();
	}

	$ibdmar_todas = get_posts(
		array(
			'post_type'      => 'mensagem_contato',
			'post_status'    => ibdmar_privacidade_todos_status(),
			'posts_per_page' => -1,
			'lang'           => '',
		)
	);

	$ibdmar_do_titular = array();
	foreach ( $ibdmar_todas as $ibdmar_post ) {
		if ( 0 === strcasecmp( (string) get_post_meta( $ibdmar_post->ID, 'email', true ), $email ) ) {
			$ibdmar_do_titular[] = $ibdmar_post;
		}
	}

	return $ibdmar_do_titular;
}

/**
 * Desde quando esta conta provou ser de quem lê o e-mail dela — em GMT,
 * 'Y-m-d H:i:s', para comparar com post_date_gmt (2026-10-21).
 *
 * O cadastro é aberto: alguém pode criar uma conta com o e-mail de outra
 * pessoa. Até 2026-10-21 a senha era escolhida por quem cadastrava, e se a
 * dona clicasse no link de confirmação (ou se a conta fosse de antes da
 * confirmação de e-mail), quem cadastrou entrava numa conta "com" aquele
 * e-mail. Hoje a senha só é criada depois do link (ver
 * ibdmar_processar_verificacao_email()), mas contas antigas seguem como
 * eram. Buscando só pelo e-mail, a
 * exportação da Minha Área entregaria a essa pessoa as mensagens do Fale
 * Conosco e a newsletter da verdadeira dona do endereço, de antes de a conta
 * existir.
 *
 * Regra: vale a hora da confirmação do e-mail (IBDMAR_META_EMAIL_OK_EM, em
 * inc/auth-security.php, gravada desde 2026-10-21); sem ela (conta
 * confirmada antes disso, conta anterior à confirmação de e-mail, conta da
 * equipe), a hora de criação da conta. Antes disso, não há nada que ligue o
 * registro à conta além do endereço.
 *
 * @param int $user_id Conta.
 * @return string
 */
function ibdmar_privacidade_conta_desde( $user_id ) {
	$ibdmar_confirmado = (int) get_user_meta( $user_id, IBDMAR_META_EMAIL_OK_EM, true );
	if ( $ibdmar_confirmado ) {
		return gmdate( 'Y-m-d H:i:s', $ibdmar_confirmado );
	}

	$ibdmar_user = get_userdata( $user_id );
	return $ibdmar_user ? (string) $ibdmar_user->user_registered : '';
}

/**
 * Uma mensagem ou inscrição encontrada pelo e-mail é desta conta?
 *
 * Sim se foi feita com a conta logada (post_author: o Fale Conosco grava pelo
 * admin-post.php, que já sabe quem está logado; conta não confirmada não
 * consegue entrar) ou se é posterior a ibdmar_privacidade_conta_desde(). Sem
 * data de referência, não é.
 *
 * @param WP_Post $post    Mensagem ou inscrição.
 * @param int     $user_id Conta.
 * @return bool
 */
function ibdmar_privacidade_registro_da_conta( $post, $user_id ) {
	if ( (int) $post->post_author === (int) $user_id ) {
		return true;
	}

	$ibdmar_desde = ibdmar_privacidade_conta_desde( $user_id );

	return '' !== $ibdmar_desde && '0000-00-00 00:00:00' !== $post->post_date_gmt && $post->post_date_gmt >= $ibdmar_desde;
}

/**
 * Mensagens enviadas pelo Fale Conosco.
 *
 * @param string $email   E-mail do titular.
 * @param int    $user_id Com uma conta, só as dela (ibdmar_privacidade_registro_da_conta()).
 */
function ibdmar_privacidade_grupo_mensagens( $email, $user_id = 0 ) {
	$ibdmar_grupo = ibdmar_privacidade_grupo( 'ibdmar_mensagens', __( 'Mensagens pelo Fale Conosco', 'ibdmar' ) );

	foreach ( ibdmar_privacidade_mensagens_por_email( $email ) as $ibdmar_post ) {
		if ( $user_id && ! ibdmar_privacidade_registro_da_conta( $ibdmar_post, $user_id ) ) {
			continue;
		}
		$ibdmar_grupo['registros'][] = array(
			'item_id' => 'ibdmar-mensagem-' . $ibdmar_post->ID,
			'campos'  => array(
				__( 'Enviada em', 'ibdmar' ) => $ibdmar_post->post_date,
				__( 'Nome', 'ibdmar' )       => (string) get_post_meta( $ibdmar_post->ID, 'nome', true ),
				__( 'E-mail', 'ibdmar' )     => (string) get_post_meta( $ibdmar_post->ID, 'email', true ),
				__( 'Assunto', 'ibdmar' )    => (string) get_post_meta( $ibdmar_post->ID, 'assunto', true ),
				__( 'Mensagem', 'ibdmar' )   => (string) get_post_meta( $ibdmar_post->ID, 'mensagem', true ),
			),
		);
	}

	return $ibdmar_grupo;
}

/**
 * Inscrição na newsletter.
 *
 * @param string $email   E-mail do titular.
 * @param int    $user_id Com uma conta, só as dela (ibdmar_privacidade_registro_da_conta()).
 */
function ibdmar_privacidade_grupo_newsletter( $email, $user_id = 0 ) {
	$ibdmar_grupo = ibdmar_privacidade_grupo( 'ibdmar_newsletter', __( 'Inscrição na newsletter', 'ibdmar' ) );

	foreach ( ibdmar_privacidade_newsletter_por_email( $email ) as $ibdmar_post ) {
		if ( $user_id && ! ibdmar_privacidade_registro_da_conta( $ibdmar_post, $user_id ) ) {
			continue;
		}
		// Situação e prova do consentimento (2026-10-21): desde a confirmação
		// por e-mail, a inscrição guarda quando, de que IP e com que versão
		// da Política de Privacidade a pessoa aceitou, e quando confirmou
		// (mu-plugin, ibdmar_newsletter_registro_consentimento()). Inscrições
		// antigas não têm esses dados; os campos vazios saem do arquivo.
		$ibdmar_consentimento = get_post_meta( $ibdmar_post->ID, 'consentimento', true );
		$ibdmar_consentimento = is_array( $ibdmar_consentimento ) ? $ibdmar_consentimento : array();
		$ibdmar_confirmacao   = get_post_meta( $ibdmar_post->ID, 'confirmacao', true );
		$ibdmar_confirmacao   = is_array( $ibdmar_confirmacao ) ? $ibdmar_confirmacao : array();
		$ibdmar_politica      = (array) ( $ibdmar_consentimento['documentos']['politica-de-privacidade'] ?? array() );
		// (2026-10-29) Descadastro pelo link da newsletter (mu-plugin,
		// ibdmar_newsletter_descadastrar()): a inscrição fica em 'draft' com a
		// meta 'descadastro' (hora e IP). Se a pessoa se inscreveu de novo
		// depois, a meta fica como o último cancelamento e a situação segue o
		// status atual.
		$ibdmar_descadastro = get_post_meta( $ibdmar_post->ID, 'descadastro', true );
		$ibdmar_descadastro = is_array( $ibdmar_descadastro ) ? $ibdmar_descadastro : array();
		if ( 'publish' === $ibdmar_post->post_status ) {
			$ibdmar_situacao = __( 'Confirmada', 'ibdmar' );
		} elseif ( 'pending' === $ibdmar_post->post_status ) {
			$ibdmar_situacao = __( 'Aguardando confirmação', 'ibdmar' );
		} else {
			$ibdmar_situacao = $ibdmar_descadastro ? __( 'Inscrição cancelada', 'ibdmar' ) : __( 'Inativa', 'ibdmar' );
		}

		$ibdmar_grupo['registros'][] = array(
			'item_id' => 'ibdmar-newsletter-' . $ibdmar_post->ID,
			'campos'  => array(
				__( 'E-mail', 'ibdmar' )                         => (string) get_post_meta( $ibdmar_post->ID, 'email', true ),
				__( 'Nome', 'ibdmar' )                           => (string) get_post_meta( $ibdmar_post->ID, 'nome', true ),
				__( 'Idioma', 'ibdmar' )                         => (string) get_post_meta( $ibdmar_post->ID, 'idioma', true ),
				__( 'Inscrito em', 'ibdmar' )                    => (string) get_post_meta( $ibdmar_post->ID, 'data_inscricao', true ),
				__( 'Situação', 'ibdmar' )                       => $ibdmar_situacao,
				__( 'Consentimento em', 'ibdmar' )               => $ibdmar_consentimento ? ibdmar_aceite_quando( $ibdmar_consentimento, 'd/m/Y H:i' ) : '',
				__( 'IP do consentimento', 'ibdmar' )            => (string) ( $ibdmar_consentimento['ip'] ?? '' ),
				__( 'Navegador', 'ibdmar' )                      => (string) ( $ibdmar_consentimento['navegador'] ?? '' ),
				__( 'Política de Privacidade aceita', 'ibdmar' ) => trim( ( $ibdmar_politica['titulo'] ?? '' ) . ' — ' . ( $ibdmar_politica['versao'] ?? '' ) . ' — ' . ( $ibdmar_politica['md5'] ?? '' ), ' —' ),
				__( 'Confirmada em', 'ibdmar' )                  => $ibdmar_confirmacao ? ibdmar_aceite_quando( $ibdmar_confirmacao, 'd/m/Y H:i' ) : '',
				__( 'IP da confirmação', 'ibdmar' )              => (string) ( $ibdmar_confirmacao['ip'] ?? '' ),
				__( 'Inscrição cancelada em', 'ibdmar' )         => $ibdmar_descadastro ? ibdmar_aceite_quando( $ibdmar_descadastro, 'd/m/Y H:i' ) : '',
				__( 'IP do cancelamento', 'ibdmar' )             => (string) ( $ibdmar_descadastro['ip'] ?? '' ),
			),
		);

		// (2026-10-29, revisão) Pedido novo de uma inscrição cancelada, ainda
		// sem confirmação (mu-plugin, ibdmar_assinar_newsletter()), e os
		// registros que um pedido confirmado substituiu
		// ('historico_consentimento', ibdmar_newsletter_arquivar_consentimento()).
		$ibdmar_ultimo  = count( $ibdmar_grupo['registros'] ) - 1;
		$ibdmar_pedido  = get_post_meta( $ibdmar_post->ID, 'pedido_pendente', true );
		if ( is_array( $ibdmar_pedido ) && ! empty( $ibdmar_pedido['consentimento'] ) ) {
			$ibdmar_grupo['registros'][ $ibdmar_ultimo ]['campos'][ __( 'Pedido de inscrição aguardando confirmação', 'ibdmar' ) ] = ibdmar_privacidade_newsletter_registro_texto(
				array(
					'nome'          => $ibdmar_pedido['nome'] ?? '',
					'idioma'        => $ibdmar_pedido['idioma'] ?? '',
					'consentimento' => $ibdmar_pedido['consentimento'],
				)
			);
		}
		$ibdmar_historico = get_post_meta( $ibdmar_post->ID, 'historico_consentimento', true );
		foreach ( is_array( $ibdmar_historico ) ? array_values( $ibdmar_historico ) : array() as $ibdmar_i => $ibdmar_antes ) {
			/* translators: %d: número do registro anterior (1 = o mais antigo) */
			$ibdmar_grupo['registros'][ $ibdmar_ultimo ]['campos'][ sprintf( __( 'Registro anterior %d', 'ibdmar' ), $ibdmar_i + 1 ) ] = ibdmar_privacidade_newsletter_registro_texto( (array) $ibdmar_antes );
		}
	}

	return $ibdmar_grupo;
}

/**
 * Uma linha de texto com um registro de inscrição na newsletter (o pedido
 * que espera confirmação ou um registro anterior, 2026-10-29): nome,
 * idioma, consentimento, confirmação e cancelamento, com hora e IP, e
 * quando foi substituído.
 *
 * @param array $registro Chaves: nome, idioma, consentimento, confirmacao, descadastro, arquivado_gmt.
 * @return string
 */
function ibdmar_privacidade_newsletter_registro_texto( $registro ) {
	$ibdmar_partes = array();
	foreach ( array( 'nome' => __( 'Nome', 'ibdmar' ), 'idioma' => __( 'Idioma', 'ibdmar' ) ) as $ibdmar_chave => $ibdmar_rotulo ) {
		if ( ! empty( $registro[ $ibdmar_chave ] ) ) {
			$ibdmar_partes[] = $ibdmar_rotulo . ': ' . $registro[ $ibdmar_chave ];
		}
	}
	$ibdmar_momentos = array(
		'consentimento' => __( 'Consentimento em', 'ibdmar' ),
		'confirmacao'   => __( 'Confirmada em', 'ibdmar' ),
		'descadastro'   => __( 'Inscrição cancelada em', 'ibdmar' ),
	);
	foreach ( $ibdmar_momentos as $ibdmar_chave => $ibdmar_rotulo ) {
		if ( empty( $registro[ $ibdmar_chave ] ) || ! is_array( $registro[ $ibdmar_chave ] ) ) {
			continue;
		}
		$ibdmar_ip       = (string) ( $registro[ $ibdmar_chave ]['ip'] ?? '' );
		$ibdmar_partes[] = $ibdmar_rotulo . ': ' . ibdmar_aceite_quando( $registro[ $ibdmar_chave ], 'd/m/Y H:i' ) . ( '' !== $ibdmar_ip ? ' (IP ' . $ibdmar_ip . ')' : '' );
	}
	if ( ! empty( $registro['arquivado_gmt'] ) ) {
		/* translators: %s: data e hora em que o registro foi substituído */
		$ibdmar_partes[] = sprintf( __( 'substituído em %s', 'ibdmar' ), ibdmar_aceite_quando( array( 'data_gmt' => $registro['arquivado_gmt'] ), 'd/m/Y H:i' ) );
	}

	return implode( '; ', $ibdmar_partes );
}

/* =========================================================================
 * 2. FERRAMENTAS NATIVAS DO WORDPRESS (Ferramentas > Privacidade)
 * ========================================================================= */

/**
 * Exportação. O WordPress chama cada "exporter" registrado, junta tudo num
 * .zip e manda para o titular.
 *
 * Um só exporter para as cinco fontes: o volume por pessoa é de um punhado de
 * registros, então não há o que paginar ('done' => true sempre).
 */
add_filter( 'wp_privacy_personal_data_exporters', 'ibdmar_registrar_exportador' );
function ibdmar_registrar_exportador( $exportadores ) {
	$exportadores['ibdmar'] = array(
		'exporter_friendly_name' => __( 'Dados do site do IBDMAR', 'ibdmar' ),
		'callback'               => 'ibdmar_exportar_dados',
	);

	return $exportadores;
}

/**
 * @param string $email E-mail do titular.
 * @param int    $pagina Paginação do WordPress (não usada, ver acima).
 * @return array No formato que o WordPress espera.
 */
function ibdmar_exportar_dados( $email, $pagina = 1 ) {
	$ibdmar_itens = array();

	foreach ( ibdmar_privacidade_grupos( $email ) as $ibdmar_grupo ) {
		foreach ( $ibdmar_grupo['registros'] as $ibdmar_registro ) {
			// O WordPress quer os campos como lista de array('name','value'),
			// e não como nome => valor.
			$ibdmar_dados = array();
			foreach ( $ibdmar_registro['campos'] as $ibdmar_nome => $ibdmar_valor ) {
				if ( '' === $ibdmar_valor || null === $ibdmar_valor ) {
					continue; // campo vazio só poluiria o relatório.
				}
				$ibdmar_dados[] = array(
					'name'  => $ibdmar_nome,
					'value' => $ibdmar_valor,
				);
			}

			if ( ! $ibdmar_dados ) {
				continue;
			}

			$ibdmar_itens[] = array(
				'group_id'    => $ibdmar_grupo['id'],
				'group_label' => $ibdmar_grupo['label'],
				'item_id'     => $ibdmar_registro['item_id'],
				'data'        => $ibdmar_dados,
			);
		}
	}

	return array(
		'data' => $ibdmar_itens,
		'done' => true,
	);
}

/**
 * Exclusão. O WordPress chama cada "eraser" registrado quando a equipe
 * confirma um pedido em Ferramentas > Privacidade > Apagar dados pessoais.
 */
add_filter( 'wp_privacy_personal_data_erasers', 'ibdmar_registrar_apagadores' );
function ibdmar_registrar_apagadores( $apagadores ) {
	$apagadores['ibdmar-associado'] = array(
		'eraser_friendly_name' => __( 'Cadastro de associado (IBDMAR)', 'ibdmar' ),
		'callback'             => 'ibdmar_apagar_associado',
	);
	$apagadores['ibdmar-mensagens'] = array(
		'eraser_friendly_name' => __( 'Mensagens pelo Fale Conosco (IBDMAR)', 'ibdmar' ),
		'callback'             => 'ibdmar_apagar_mensagens',
	);
	$apagadores['ibdmar-newsletter'] = array(
		'eraser_friendly_name' => __( 'Inscrição na newsletter (IBDMAR)', 'ibdmar' ),
		'callback'             => 'ibdmar_apagar_newsletter',
	);

	return $apagadores;
}

/**
 * Cadastro de associado.
 *
 * ATENÇÃO — ESTA É UMA DECISÃO JURÍDICA, NÃO TÉCNICA, e está aqui para a
 * equipe conferir com quem cuida do jurídico do Instituto:
 *
 * O Art. 18 §1º não é absoluto: o Art. 16 permite guardar dado pessoal
 * depois do fim do tratamento quando há obrigação legal ou regulatória. O
 * histórico de associação e de pagamento de anuidade de uma associação civil
 * entra nessa exceção (obrigações contábeis e fiscais, e o próprio Estatuto),
 * e por isso NÃO é apagado automaticamente aqui.
 *
 * O que este apagador faz:
 *   - APAGA o CPF e o telefone — identificadores que o cadastro usa para
 *     identificar a pessoa, e que não são a prova contábil do pagamento;
 *   - APAGA o IP do registro de consentimento, mantendo a data e a versão
 *     aceita (a prova continua de pé sem precisar do endereço de rede);
 *   - MANTÉM o registro de associação em si (número, categoria, datas, status
 *     de pagamento) e o comprovante, e DIZ isso ao WordPress
 *     ('items_retained' => true + mensagem), que mostra o aviso na tela do
 *     pedido. A equipe decide caso a caso se exclui o resto à mão.
 *
 * Se o jurídico entender que o cadastro inteiro deve sair, é só trocar o
 * trecho marcado em ibdmar_privacidade_anonimizar_associado() (logo abaixo)
 * por wp_delete_post( $post_id, true ). O comprovante sai junto (ver a seção
 * 5 de inc/comprovante.php). A mesma regra vale para a conta excluída direto
 * em Usuários (ibdmar_privacidade_conta_excluida()).
 */
function ibdmar_apagar_associado( $email, $pagina = 1 ) {
	$ibdmar_resposta = array(
		'items_removed'  => false,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);

	$ibdmar_user = get_user_by( 'email', sanitize_email( $email ) );

	if ( ! $ibdmar_user ) {
		return $ibdmar_resposta;
	}

	foreach ( ibdmar_privacidade_posts_associado( $ibdmar_user->ID ) as $ibdmar_post ) {
		if ( ibdmar_privacidade_anonimizar_associado( $ibdmar_post->ID ) ) {
			$ibdmar_resposta['items_removed'] = true;
		}

		$ibdmar_resposta['items_retained'] = true;
		$ibdmar_resposta['messages'][]     = sprintf(
			/* translators: %d: número do cadastro de associado. */
			__( 'Cadastro de associado #%d: CPF e telefone apagados. O histórico de associação (número, categoria, datas, status de pagamento) e o comprovante foram mantidos por obrigação contábil/fiscal (LGPD Art. 16, I) — avalie caso a caso se devem ser excluídos.', 'ibdmar' ),
			$ibdmar_post->ID
		);
	}

	// IP do consentimento: sai. Data e versão ficam, senão o Instituto perde a
	// prova de que o tratamento foi autorizado enquanto durou.
	$ibdmar_registro = ibdmar_aceite_registro( $ibdmar_user->ID );
	if ( ! empty( $ibdmar_registro['ip'] ) ) {
		$ibdmar_registro['ip'] = '';
		update_user_meta( $ibdmar_user->ID, IBDMAR_META_ACEITE, $ibdmar_registro );
		$ibdmar_resposta['items_removed'] = true;
		$ibdmar_resposta['messages'][]    = __( 'IP do registro de consentimento apagado; a data e a versão aceita foram mantidas como prova do consentimento (LGPD Art. 8º §2º).', 'ibdmar' );
	}

	return $ibdmar_resposta;
}

/**
 * A regra do apagador para um cadastro de associado (ver o docblock de
 * ibdmar_apagar_associado()): sai o que identifica a pessoa, fica o histórico
 * contábil. Num lugar só para o apagador e a exclusão de conta não divergirem.
 *
 * @return bool Se apagou alguma coisa.
 */
function ibdmar_privacidade_anonimizar_associado( $post_id ) {
	// --- trecho a trocar se o cadastro inteiro puder sair (ver docblock de ibdmar_apagar_associado) ---
	if ( ! function_exists( 'update_field' ) ) {
		return false;
	}

	update_field( 'cpf', '', $post_id );
	update_field( 'telefone', '', $post_id );

	return true;
	// --- fim do trecho ---
}

/**
 * Conta excluída direto em Usuários (2026-12-22, revisão do site).
 *
 * O cadastro de associado não tem autor (é criado no cadastro público, sem
 * ninguém logado) e não guarda e-mail: o único vínculo com a pessoa é a meta
 * usuario_vinculado. Quando um Administrador exclui a conta sem passar antes
 * por Ferramentas > Privacidade > Apagar dados pessoais, o WordPress não mexe
 * no cadastro, e o CPF e o telefone ficavam guardados sem dono; um pedido
 * posterior pelo e-mail voltava "sem dados", embora eles existissem.
 *
 * Aqui, um instante antes de a conta sumir (delete_user roda antes da
 * exclusão), o cadastro recebe a mesma regra do apagador. O histórico de
 * associação continua no painel de associados para a equipe decidir, como no
 * pedido pelo e-mail.
 */
add_action( 'delete_user', 'ibdmar_privacidade_conta_excluida' );
function ibdmar_privacidade_conta_excluida( $user_id ) {
	foreach ( ibdmar_privacidade_posts_associado( (int) $user_id ) as $ibdmar_post ) {
		ibdmar_privacidade_anonimizar_associado( $ibdmar_post->ID );
	}
}

/** Mensagens do Fale Conosco: saem inteiras, não há o que reter. */
function ibdmar_apagar_mensagens( $email, $pagina = 1 ) {
	$ibdmar_resposta = array(
		'items_removed'  => false,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);

	foreach ( ibdmar_privacidade_mensagens_por_email( sanitize_email( $email ) ) as $ibdmar_post ) {
		// true: apaga de verdade, sem passar pela lixeira — mandar para a
		// lixeira deixaria o dado no banco e o pedido estaria mentindo.
		wp_delete_post( $ibdmar_post->ID, true );
		$ibdmar_resposta['items_removed'] = true;
	}

	return $ibdmar_resposta;
}

/**
 * Newsletter: sai inteira, em qualquer status — a descadastrada (2026-10-29,
 * 'draft' com o registro do cancelamento) inclusive. Se houver um envio em
 * andamento, a inscrição apagada é pulada na vez dela (inc/newsletter-envio.php
 * confere cada inscrito na hora do e-mail).
 */
function ibdmar_apagar_newsletter( $email, $pagina = 1 ) {
	$ibdmar_resposta = array(
		'items_removed'  => false,
		'items_retained' => false,
		'messages'       => array(),
		'done'           => true,
	);

	foreach ( ibdmar_privacidade_newsletter_por_email( sanitize_email( $email ) ) as $ibdmar_post ) {
		wp_delete_post( $ibdmar_post->ID, true );
		$ibdmar_resposta['items_removed'] = true;
	}

	return $ibdmar_resposta;
}

/* =========================================================================
 * 3. AUTOATENDIMENTO NA MINHA ÁREA
 *
 * A seção 2 atende quem escreve pedindo. Esta seção deixa o associado
 * resolver sozinho, que é o que o Art. 18 chama de "facilitado": acesso e
 * portabilidade (baixar), correção (telefone) e exclusão (pedido).
 * ========================================================================= */

/**
 * Endereço do download dos próprios dados, com nonce.
 *
 * O nonce não é o que protege o dado (quem baixa já está logado e só recebe o
 * que é dele); ele impede que outro site faça o navegador de quem está logado
 * disparar o download sem querer.
 */
function ibdmar_meus_dados_url() {
	return wp_nonce_url( add_query_arg( 'ibdmar_meus_dados', '1', home_url( '/' ) ), 'ibdmar_meus_dados' );
}

/**
 * Entrega os dados do próprio usuário logado em JSON.
 *
 * JSON porque o Art. 18, V pede formato "de uso comum e interoperável" — ou
 * seja, que outro sistema consiga ler, não um PDF para a pessoa olhar.
 */
add_action( 'template_redirect', 'ibdmar_meus_dados_download' );
function ibdmar_meus_dados_download() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- o nonce é conferido abaixo, depois de saber que o pedido é este.
	if ( empty( $_GET['ibdmar_meus_dados'] ) ) {
		return;
	}

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) );
		exit;
	}

	if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'ibdmar_meus_dados' ) ) {
		wp_safe_redirect( add_query_arg( 'ibdmar_dados', 'expirado', ibdmar_nav_translated_url( 'minha-area', '/minha-area/' ) ) );
		exit;
	}

	$ibdmar_user = wp_get_current_user();

	$ibdmar_saida = array(
		'titular'    => $ibdmar_user->user_email,
		'gerado_em'  => current_time( 'mysql' ),
		'origem'     => home_url( '/' ),
		'observacao' => __( 'Exportação dos dados pessoais mantidos pelo IBDMAR sobre o titular identificado acima (LGPD Art. 18, II e V).', 'ibdmar' ),
		// Ver ibdmar_privacidade_conta_desde(): o que é de antes da conta sai
		// só a pedido, pela equipe, com confirmação pelo e-mail.
		'aviso'      => __( 'Mensagens do Fale Conosco e inscrições na newsletter feitas com este e-mail antes da criação ou da confirmação desta conta não entram neste arquivo. Para recebê-las, escreva ao IBDMAR.', 'ibdmar' ),
		'grupos'     => array(),
	);

	// true: mensagens e newsletter só da conta (ibdmar_privacidade_registro_da_conta()).
	foreach ( ibdmar_privacidade_grupos( $ibdmar_user->user_email, $ibdmar_user->ID, true ) as $ibdmar_grupo ) {
		$ibdmar_registros = array();
		foreach ( $ibdmar_grupo['registros'] as $ibdmar_registro ) {
			$ibdmar_registros[] = array_filter(
				$ibdmar_registro['campos'],
				function ( $ibdmar_valor ) {
					return '' !== $ibdmar_valor && null !== $ibdmar_valor;
				}
			);
		}

		$ibdmar_saida['grupos'][] = array(
			'grupo'     => $ibdmar_grupo['label'],
			'registros' => $ibdmar_registros,
		);
	}

	$ibdmar_json = wp_json_encode( $ibdmar_saida, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Length: ' . strlen( $ibdmar_json ) );
	header( 'Content-Disposition: attachment; filename="meus-dados-ibdmar-' . gmdate( 'Y-m-d' ) . '.json"' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex, nofollow' );

	echo $ibdmar_json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON já codificado por wp_json_encode(); escapar de novo corromperia o arquivo.
	exit;
}

/**
 * Correção do telefone pelo próprio associado (Art. 18, III).
 *
 * Só o telefone: e-mail é o login (mudar exige confirmar o novo endereço,
 * ver seção 4 de inc/auth-security.php), e CPF e nome identificam a pessoa
 * perante o Instituto — os dois passam pela equipe, e a tela diz isso.
 */
add_action( 'admin_post_ibdmar_minha_area_telefone', 'ibdmar_minha_area_telefone_handler' );
function ibdmar_minha_area_telefone_handler() {
	$ibdmar_destino = ibdmar_nav_translated_url( 'minha-area', '/minha-area/' );

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) );
		exit;
	}

	if (
		! isset( $_POST['ibdmar_telefone_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_telefone_nonce'] ) ), 'ibdmar_minha_area_telefone' )
	) {
		wp_safe_redirect( add_query_arg( 'ibdmar_dados', 'expirado', $ibdmar_destino ) );
		exit;
	}

	$ibdmar_associado = ibdmar_get_associado_post( get_current_user_id() );

	// A pessoa só pode corrigir o próprio cadastro: o post vem de
	// ibdmar_get_associado_post(), que busca pelo usuário logado — nenhum ID
	// chega pelo formulário, então não há o que trocar na requisição.
	if ( ! $ibdmar_associado || ! function_exists( 'update_field' ) ) {
		wp_safe_redirect( add_query_arg( 'ibdmar_dados', 'erro', $ibdmar_destino ) );
		exit;
	}

	$ibdmar_telefone = isset( $_POST['telefone'] ) ? sanitize_text_field( wp_unslash( $_POST['telefone'] ) ) : '';
	$ibdmar_telefone = trim( $ibdmar_telefone );

	// Vazio é permitido (apagar o próprio telefone também é um direito).
	if ( '' !== $ibdmar_telefone && ! ibdmar_telefone_valido( $ibdmar_telefone ) ) {
		wp_safe_redirect( add_query_arg( 'ibdmar_dados', 'telefone-invalido', $ibdmar_destino ) );
		exit;
	}

	update_field( 'telefone', $ibdmar_telefone, $ibdmar_associado->ID );

	wp_safe_redirect( add_query_arg( 'ibdmar_dados', 'telefone-salvo', $ibdmar_destino ) );
	exit;
}

/**
 * Telefone aceito na Minha Área: de 8 a 15 dígitos, com '+' opcional no
 * começo. 15 é o máximo do padrão internacional (E.164, código do país
 * incluído) e 8 cobre um número local sem DDD. Até 2026-10-03 eram só 10 ou
 * 11 dígitos, o que recusava o telefone de associado de fora do Brasil.
 *
 * A pontuação usual (espaço, parênteses, ponto, hífen) é aceita e o campo é
 * gravado como a pessoa digitou, igual ao cadastro. Letras e outros símbolos
 * não, e o '+' só no começo.
 *
 * @param string $telefone Telefone já sem espaços nas pontas.
 * @return bool
 */
function ibdmar_telefone_valido( $telefone ) {
	$telefone = (string) $telefone;

	if ( strlen( $telefone ) > 30 || ! preg_match( '/^\+?[0-9 ().\-]+$/', $telefone ) ) {
		return false;
	}

	$ibdmar_digitos = strlen( preg_replace( '/\D/', '', $telefone ) );

	return $ibdmar_digitos >= 8 && $ibdmar_digitos <= 15;
}

/**
 * Pedido de exclusão dos próprios dados (Art. 18, VI).
 *
 * Em vez de inventar uma fila de pedidos, usa a do próprio WordPress: o
 * pedido aparece em Ferramentas > Privacidade > Apagar dados pessoais, onde a
 * equipe o conclui — e aí rodam os apagadores da seção 2 deste arquivo. É o
 * mesmo caminho de quem pede por e-mail, então existe um lugar só para olhar.
 *
 * O pedido não passa pelo e-mail de confirmação do WordPress porque quem
 * clicou está logado naquela conta, e é isso que o e-mail serviria para
 * provar. Ele é criado como pendente, como o WordPress cria qualquer pedido,
 * e confirmado na hora pelo mesmo gancho que o link do e-mail dispara
 * ('user_request_action_confirmed', em wp-login.php?action=confirmaction).
 * O WordPress tem dois callbacks nesse gancho (wp-includes/default-filters.php,
 * funções em wp-includes/user.php):
 *
 *   - _wp_privacy_account_request_confirmed(): grava a data da confirmação
 *     (_wp_user_request_confirmed_timestamp, a coluna "Confirmado" da lista)
 *     e muda o status para request-confirmed. Só age em pedido pendente;
 *   - _wp_privacy_send_request_confirmation_notification(): manda o aviso
 *     "Action Confirmed" para o e-mail filtrado por
 *     'user_request_confirmed_email_to' (abaixo: IBDMAR_EMAIL_CONTATO).
 *
 * Até 2026-10-03 o status era trocado com wp_update_post(), que não dispara o
 * gancho: o pedido aparecia sem data de confirmação e ninguém era avisado.
 */
add_action( 'admin_post_ibdmar_minha_area_exclusao', 'ibdmar_minha_area_exclusao_handler' );
function ibdmar_minha_area_exclusao_handler() {
	$ibdmar_destino = ibdmar_nav_translated_url( 'minha-area', '/minha-area/' );

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) );
		exit;
	}

	if (
		! isset( $_POST['ibdmar_exclusao_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_exclusao_nonce'] ) ), 'ibdmar_minha_area_exclusao' )
	) {
		wp_safe_redirect( add_query_arg( 'ibdmar_dados', 'expirado', $ibdmar_destino ) );
		exit;
	}

	$ibdmar_user      = wp_get_current_user();
	$ibdmar_pedido_id = wp_create_user_request( $ibdmar_user->user_email, 'remove_personal_data' );

	if ( is_wp_error( $ibdmar_pedido_id ) ) {
		// 'duplicate_request': já existe um pedido aberto para este e-mail.
		$ibdmar_status = 'duplicate_request' === $ibdmar_pedido_id->get_error_code()
			? 'exclusao-repetida'
			: 'erro';
		wp_safe_redirect( add_query_arg( 'ibdmar_dados', $ibdmar_status, $ibdmar_destino ) );
		exit;
	}

	// Mesmo gancho do link de confirmação (wp-login.php?action=confirmaction).
	do_action( 'user_request_action_confirmed', $ibdmar_pedido_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- gancho do próprio WordPress.

	wp_safe_redirect( add_query_arg( 'ibdmar_dados', 'exclusao-pedida', $ibdmar_destino ) );
	exit;
}

/**
 * Aviso de pedido confirmado vai para a caixa da equipe, não para o e-mail do
 * administrador do WordPress (Configurações > Geral), que é de quem mantém o
 * site. Vale para todo pedido confirmado: o da Minha Área e o de quem
 * confirma pelo link do e-mail do WordPress.
 */
add_filter( 'user_request_confirmed_email_to', 'ibdmar_pedido_privacidade_email_equipe' );
function ibdmar_pedido_privacidade_email_equipe( $email ) {
	if ( defined( 'IBDMAR_EMAIL_CONTATO' ) && is_email( IBDMAR_EMAIL_CONTATO ) ) {
		return IBDMAR_EMAIL_CONTATO;
	}

	return $email;
}

/**
 * Texto do aviso no topo da Minha Área depois de uma dessas ações.
 *
 * @param string $status Valor de ?ibdmar_dados=.
 * @return array array( 'texto' => ..., 'erro' => bool ), ou array() se não há aviso.
 */
function ibdmar_minha_area_aviso( $status ) {
	$ibdmar_avisos = array(
		'telefone-salvo'    => array( __( 'Telefone atualizado.', 'ibdmar' ), false ),
		'telefone-invalido' => array( __( 'Telefone inválido. Informe de 8 a 15 dígitos, com DDD ou com o código do país (ex.: +55 21 99999-9999).', 'ibdmar' ), true ),
		'exclusao-pedida'   => array( __( 'Pedido de exclusão registrado. A equipe do IBDMAR vai analisá-lo e responder para o seu e-mail.', 'ibdmar' ), false ),
		'exclusao-repetida' => array( __( 'Já existe um pedido de exclusão em andamento para a sua conta.', 'ibdmar' ), false ),
		'expirado'          => array( __( 'Sessão expirada, tente novamente.', 'ibdmar' ), true ),
		'erro'              => array( __( 'Não foi possível concluir. Tente novamente.', 'ibdmar' ), true ),
	);

	if ( ! isset( $ibdmar_avisos[ $status ] ) ) {
		return array();
	}

	return array(
		'texto' => $ibdmar_avisos[ $status ][0],
		'erro'  => $ibdmar_avisos[ $status ][1],
	);
}
