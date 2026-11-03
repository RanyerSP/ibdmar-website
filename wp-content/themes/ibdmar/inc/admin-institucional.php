<?php
/**
 * Telas "Institucional" — os 8 CPTs de lista simples que sobraram do
 * build-out administrativo (Diretoria, Conselho Fiscal, Apoios
 * Permanentes, Memoriais, Áreas de Atuação, Benefícios de Associado,
 * Portarias, Comunicados). Nenhum tinha tela própria (só wp-admin
 * genérico). Como todos têm o mesmo formato — título + 1-3 campos simples
 * (texto/url/select/data/arquivo) + capa opcional + ordem opcional — uma
 * tela única com config por tipo evita clonar 8 pares quase idênticos de
 * list/form (Ranyer's project rule: "componentizado, reaproveitado, não
 * duplicado por página").
 *
 * Um único par de páginas reais cobre os 8: /administrativo/institucional/
 * (lista, ?tipo=X escolhe o CPT) e .../formulario/ (?tipo=X&post_id=Y).
 *
 * IMPORTANTE: nenhum desses CPTs tem post_status draft/publish real na
 * leitura pública (page-instituto.php/page-associados.php usam
 * get_posts() puro, que já filtra só 'publish') — por isso não existe
 * pill de Rascunho/Publicado aqui, mesmo padrão de page-admin-rede.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_institucional_config() {
	return array(
		'diretoria'           => array(
			'label'          => __( 'Diretoria', 'ibdmar' ),
			'label_singular' => __( 'Membro da Diretoria', 'ibdmar' ),
			'thumbnail'      => true,
			// Foto no card de pessoa (.ibdmar-people-card__photo,
			// assets/css/subpage.css): 342x220 na grade de 4 colunas.
			'preview'        => array( 'ratio' => '3/2', 'largura' => 342, 'min_w' => 684, 'min_h' => 456, 'destino' => __( 'Foto no card da Diretoria em /instituto/ — padrão paisagem 3:2, ideal 1200 × 800 px', 'ibdmar' ) ),
			'editor'         => false,
			'has_ordem'      => true,
			'fields'         => array(
				array( 'name' => 'cargo', 'label' => __( 'Cargo', 'ibdmar' ), 'type' => 'text', 'required' => true ),
				array( 'name' => 'link_lattes', 'label' => __( 'Link Lattes', 'ibdmar' ), 'type' => 'url' ),
			),
		),
		'conselho_fiscal'     => array(
			'label'          => __( 'Conselho Fiscal', 'ibdmar' ),
			'label_singular' => __( 'Membro do Conselho Fiscal', 'ibdmar' ),
			'thumbnail'      => true,
			'preview'        => array( 'ratio' => '3/2', 'largura' => 342, 'min_w' => 684, 'min_h' => 456, 'destino' => __( 'Foto no card do Conselho Fiscal em /instituto/ — padrão paisagem 3:2, ideal 1200 × 800 px', 'ibdmar' ) ),
			'editor'         => false,
			'has_ordem'      => true,
			'fields'         => array(
				array(
					'name'    => 'tipo',
					'label'   => __( 'Tipo', 'ibdmar' ),
					'type'    => 'select',
					'choices' => array( 'titular' => __( 'Titular', 'ibdmar' ), 'suplente' => __( 'Suplente', 'ibdmar' ) ),
				),
			),
		),
		'apoio_permanente'    => array(
			'label'          => __( 'Apoios Permanentes', 'ibdmar' ),
			'label_singular' => __( 'Apoio Permanente', 'ibdmar' ),
			'thumbnail'      => true,
			// Logo com object-fit:contain (.ibdmar-support-card__logo): aparece
			// inteira, sem corte, numa faixa de 70px de altura.
			'preview'        => array( 'ratio' => '227/70', 'fit' => 'contain', 'min_w' => 227, 'min_h' => 70, 'destino' => __( 'Logo na faixa de apoiadores em /instituto/ — 70 px de altura, sem corte', 'ibdmar' ) ),
			'editor'         => false,
			'has_ordem'      => true,
			'fields'         => array(),
		),
		'memorial'            => array(
			'label'          => __( 'Memoriais', 'ibdmar' ),
			'label_singular' => __( 'Memorial', 'ibdmar' ),
			'thumbnail'      => true,
			// Retrato quadrado de 200px (assets/css/memorial.css).
			'preview'        => array( 'ratio' => '1/1', 'shape' => 'circle', 'min_w' => 400, 'min_h' => 400, 'destino' => __( 'Retrato na página do Memorial — padrão quadrado 1:1, ideal 800 × 800 px, rosto centralizado (o círculo corta os cantos)', 'ibdmar' ) ),
			// (2026-10-21) Até aqui o painel gravava 'subtitulo_memorial' (campo
			// do mu-plugin) e o post_content — e single-memorial.php não mostra
			// nenhum dos dois: lê os campos do tema (inc/acf-fields.php,
			// grupo do Memorial). O painel agora edita exatamente o que a
			// página mostra. 'fallback' preenche o formulário com o valor
			// antigo enquanto o novo campo estiver vazio, para não sumir o
			// subtítulo que já tinha sido digitado.
			'editor'         => false,
			'has_ordem'      => false,
			'fields'         => array(
				array( 'name' => 'subtitulo', 'label' => __( 'Cargo / Título · Instituição (período)', 'ibdmar' ), 'type' => 'text', 'fallback' => 'subtitulo_memorial' ),
				array( 'name' => 'texto_homenagem', 'label' => __( 'Texto de homenagem (saudação breve)', 'ibdmar' ), 'type' => 'textarea' ),
				array( 'name' => 'trajetoria_texto', 'label' => __( 'Trajetória', 'ibdmar' ), 'type' => 'wysiwyg' ),
				array( 'name' => 'legado_texto', 'label' => __( 'Contribuições e Legado', 'ibdmar' ), 'type' => 'wysiwyg' ),
				array( 'name' => 'citacao_texto', 'label' => __( 'Citação de homenagem', 'ibdmar' ), 'type' => 'textarea' ),
				array( 'name' => 'citacao_atribuicao', 'label' => __( 'Atribuição da citação', 'ibdmar' ), 'type' => 'text' ),
			),
		),
		'area_atuacao'        => array(
			'label'          => __( 'Áreas de Atuação', 'ibdmar' ),
			'label_singular' => __( 'Área de Atuação', 'ibdmar' ),
			'thumbnail'      => false,
			'editor'         => true,
			'has_ordem'      => true,
			'fields'         => array(
				array( 'name' => 'icone', 'label' => __( 'Ícone (nome no design system)', 'ibdmar' ), 'type' => 'text' ),
			),
		),
		'beneficio_associado' => array(
			'label'          => __( 'Benefícios de Associado', 'ibdmar' ),
			'label_singular' => __( 'Benefício de Associado', 'ibdmar' ),
			'thumbnail'      => false,
			'editor'         => true,
			'has_ordem'      => true,
			'fields'         => array(
				array( 'name' => 'icone', 'label' => __( 'Ícone (nome no design system)', 'ibdmar' ), 'type' => 'text' ),
			),
		),
		'portaria'            => array(
			'label'          => __( 'Portarias', 'ibdmar' ),
			'label_singular' => __( 'Portaria', 'ibdmar' ),
			'thumbnail'      => false,
			'editor'         => false,
			'has_ordem'      => false,
			'fields'         => array(
				array( 'name' => 'numero_portaria', 'label' => __( 'Número', 'ibdmar' ), 'type' => 'text', 'required' => true, 'placeholder' => __( 'Ex.: 03/2026', 'ibdmar' ) ),
				array( 'name' => 'data_publicacao', 'label' => __( 'Data de publicação', 'ibdmar' ), 'type' => 'date' ),
				array( 'name' => 'arquivo_pdf', 'label' => __( 'PDF assinado', 'ibdmar' ), 'type' => 'file' ),
			),
		),
		'comunicado'          => array(
			'label'          => __( 'Comunicados', 'ibdmar' ),
			'label_singular' => __( 'Comunicado', 'ibdmar' ),
			'thumbnail'      => false,
			'editor'         => false,
			'has_ordem'      => false,
			'fields'         => array(
				array( 'name' => 'data_publicacao', 'label' => __( 'Data de publicação', 'ibdmar' ), 'type' => 'date' ),
				array( 'name' => 'arquivo', 'label' => __( 'Arquivo (PDF)', 'ibdmar' ), 'type' => 'file' ),
			),
		),
		// Adicionado 2026-09-05 a pedido da Letícia (Instituto) — nova
		// página pública /parceiros/ (page-parceiros.php).
		'parceiro'            => array(
			'label'          => __( 'Parceiros', 'ibdmar' ),
			'label_singular' => __( 'Parceiro', 'ibdmar' ),
			'thumbnail'      => true,
			'editor'         => false,
			'has_ordem'      => true,
			'fields'         => array(
				array( 'name' => 'link_site', 'label' => __( 'Link do site', 'ibdmar' ), 'type' => 'url' ),
				array( 'name' => 'descricao', 'label' => __( 'Descrição curta', 'ibdmar' ), 'type' => 'text' ),
			),
		),
	);
}

function ibdmar_admin_institucional_save_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	// (2026-10-21) O tipo do CPT vem em 'ibdmar_tipo', não em 'tipo': o
	// Conselho Fiscal tem um campo ACF chamado 'tipo' (titular/suplente) e
	// os dois disputavam o mesmo nome no POST — o select sobrescrevia o
	// hidden, o handler recebia "titular" como CPT e nada era salvo.
	$ibdmar_tipo   = isset( $_POST['ibdmar_tipo'] ) ? sanitize_key( wp_unslash( $_POST['ibdmar_tipo'] ) ) : '';
	$ibdmar_config = ibdmar_institucional_config();

	if ( ! isset( $ibdmar_config[ $ibdmar_tipo ] ) || ! isset( $_POST['ibdmar_admin_institucional_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_institucional_nonce'] ) ), 'ibdmar_admin_institucional_save_' . $ibdmar_tipo ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/institucional/formulario/?tipo=' . $ibdmar_tipo . '&post_id=' . ibdmar_admin_post_id_bruto() ) );
	}

	$ibdmar_tipo_config = $ibdmar_config[ $ibdmar_tipo ];
	$ibdmar_post_id     = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$ibdmar_titulo      = isset( $_POST['titulo'] ) ? sanitize_text_field( wp_unslash( $_POST['titulo'] ) ) : '';
	$ibdmar_conteudo    = isset( $_POST['conteudo'] ) ? wp_kses_post( wp_unslash( $_POST['conteudo'] ) ) : '';

	if ( '' === $ibdmar_titulo ) {
		wp_safe_redirect( home_url( '/administrativo/institucional/formulario/?tipo=' . $ibdmar_tipo . '&post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
		exit;
	}

	$ibdmar_postarr = array(
		'post_type'   => $ibdmar_tipo,
		'post_title'  => $ibdmar_titulo,
		'post_status' => 'publish',
	);
	if ( $ibdmar_tipo_config['editor'] ) {
		$ibdmar_postarr['post_content'] = $ibdmar_conteudo;
	}

	$ibdmar_is_new = ! $ibdmar_post_id || $ibdmar_tipo !== get_post_type( $ibdmar_post_id );

	// Ver comentário equivalente em inc/admin-noticias.php: insere sempre
	// como rascunho primeiro pra atribuir o idioma Polylang antes de
	// publicar de fato, senão o hook de tradução automática do mu-plugin
	// (que roda em transition_post_status, durante o wp_insert_post) nunca
	// vê o idioma 'pt' já atribuído e desiste sem agendar a tradução.
	$ibdmar_status_final = $ibdmar_postarr['post_status'];
	if ( $ibdmar_is_new ) {
		$ibdmar_postarr['post_status'] = 'draft';
		$ibdmar_post_id                = wp_insert_post( $ibdmar_postarr, true );
	} else {
		$ibdmar_postarr['ID'] = $ibdmar_post_id;
		// (2026-10-21) Com erro (ex.: falha no banco), antes seguia como se
		// tivesse salvo e mostrava "salvo com sucesso". Agora volta ao
		// formulário com o aviso de erro; o rascunho local guarda o texto.
		if ( is_wp_error( wp_update_post( $ibdmar_postarr, true ) ) ) {
			wp_safe_redirect( home_url( '/administrativo/institucional/formulario/?tipo=' . $ibdmar_tipo . '&post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
			exit;
		}
	}

	if ( is_wp_error( $ibdmar_post_id ) || ! $ibdmar_post_id ) {
		wp_safe_redirect( home_url( '/administrativo/institucional/formulario/?tipo=' . $ibdmar_tipo . '&ibdmar_erro=1' ) );
		exit;
	}

	if ( $ibdmar_is_new && function_exists( 'pll_default_language' ) && function_exists( 'PLL' ) ) {
		PLL()->model->post->set_language( $ibdmar_post_id, pll_default_language() );
	}

	if ( $ibdmar_is_new && 'publish' === $ibdmar_status_final ) {
		wp_update_post( array( 'ID' => $ibdmar_post_id, 'post_status' => 'publish' ) );
	}

	if ( function_exists( 'update_field' ) ) {
		foreach ( $ibdmar_tipo_config['fields'] as $ibdmar_field ) {
			if ( 'file' === $ibdmar_field['type'] ) {
				if ( ! empty( $_FILES[ $ibdmar_field['name'] ]['name'] ) ) {
					$ibdmar_file_attach_id = ibdmar_admin_enviar_arquivo(
						$ibdmar_field['name'],
						$ibdmar_post_id,
						sprintf(
							/* translators: %s: rótulo do campo, ex.: "Portaria". */
							__( 'o arquivo de "%s"', 'ibdmar' ),
							$ibdmar_field['label']
						)
					);
					if ( $ibdmar_file_attach_id ) {
						update_field( $ibdmar_field['name'], $ibdmar_file_attach_id, $ibdmar_post_id );
					}
				}
				continue;
			}

			$ibdmar_raw = isset( $_POST[ $ibdmar_field['name'] ] ) ? wp_unslash( $_POST[ $ibdmar_field['name'] ] ) : '';
			if ( 'url' === $ibdmar_field['type'] ) {
				$ibdmar_value = esc_url_raw( $ibdmar_raw );
			} elseif ( 'textarea' === $ibdmar_field['type'] ) {
				// Quebras de linha preservadas (sanitize_text_field as apagaria).
				$ibdmar_value = sanitize_textarea_field( $ibdmar_raw );
			} elseif ( 'wysiwyg' === $ibdmar_field['type'] ) {
				$ibdmar_value = wp_kses_post( $ibdmar_raw );
			} elseif ( 'date' === $ibdmar_field['type'] ) {
				$ibdmar_value = str_replace( '-', '', sanitize_text_field( $ibdmar_raw ) );
			} else {
				$ibdmar_value = sanitize_text_field( $ibdmar_raw );
			}
			update_field( $ibdmar_field['name'], $ibdmar_value, $ibdmar_post_id );
		}
		if ( $ibdmar_tipo_config['has_ordem'] ) {
			$ibdmar_ordem = isset( $_POST['ordem'] ) ? absint( $_POST['ordem'] ) : 0;
			update_field( 'ordem', $ibdmar_ordem, $ibdmar_post_id );
		}
	}

	if ( $ibdmar_tipo_config['thumbnail'] && ! empty( $_FILES['capa']['name'] ) ) {
		$ibdmar_capa_attach_id = ibdmar_admin_enviar_arquivo( 'capa', $ibdmar_post_id, __( 'a capa', 'ibdmar' ) );
		if ( $ibdmar_capa_attach_id ) {
			set_post_thumbnail( $ibdmar_post_id, $ibdmar_capa_attach_id );
		}
	}

	wp_safe_redirect( home_url( '/administrativo/institucional/?tipo=' . $ibdmar_tipo . '&ibdmar_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_institucional_save', 'ibdmar_admin_institucional_save_handler' );

function ibdmar_admin_institucional_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	// (2026-10-21) 'ibdmar_tipo', mesmo nome do formulário de salvar (ver
	// acima). 'tipo' continua aceito para links gerados antes da mudança
	// que ainda estejam abertos em alguma aba.
	$ibdmar_tipo_bruto = isset( $_GET['ibdmar_tipo'] ) ? $_GET['ibdmar_tipo'] : ( $_GET['tipo'] ?? '' );
	$ibdmar_tipo       = is_string( $ibdmar_tipo_bruto ) ? sanitize_key( wp_unslash( $ibdmar_tipo_bruto ) ) : '';
	$ibdmar_post_id    = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;
	$ibdmar_config     = ibdmar_institucional_config();

	if ( ! isset( $ibdmar_config[ $ibdmar_tipo ] ) || ! $ibdmar_post_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_institucional_delete_' . $ibdmar_post_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( $ibdmar_tipo === get_post_type( $ibdmar_post_id ) ) {
		// (2026-11-01) A lista mostra uma linha por publicação, então o
		// "Excluir" leva as versões nos outros idiomas junto — senão elas
		// ficariam publicadas, sem nenhuma linha no painel para achá-las.
		// Ver ibdmar_admin_lixeira_com_traducoes() em inc/admin-traducoes.php.
		ibdmar_admin_lixeira_com_traducoes( $ibdmar_post_id );
	}

	wp_safe_redirect( home_url( '/administrativo/institucional/?tipo=' . $ibdmar_tipo . '&ibdmar_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_institucional_delete', 'ibdmar_admin_institucional_delete_handler' );
