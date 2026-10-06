<?php
/**
 * Campos ACF registrados por código (não pela UI do ACF) — ficam versionados
 * junto com o tema em vez de presos só no banco de dados. Cada grupo é
 * atrelado a um page template específico, então aparece sozinho no wp-admin
 * quando esse template é selecionado para uma página.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'acf_add_local_field_group' ) ) {
	return;
}

add_action( 'acf/init', 'ibdmar_acf_instituto_fields' );

function ibdmar_acf_instituto_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_instituto',
			'title'    => __( 'Instituto — Conteúdo', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_quem_somos',
					'label' => __( 'Quem Somos', 'ibdmar' ),
					'name'  => 'quem_somos_texto',
					'type'  => 'wysiwyg',
					'tabs'  => 'visual',
				),
				array(
					'key'   => 'field_ibdmar_historia',
					'label' => __( 'Nossa História', 'ibdmar' ),
					'name'  => 'historia_texto',
					'type'  => 'wysiwyg',
					'tabs'  => 'visual',
				),
				array(
					'key'   => 'field_ibdmar_missao',
					'label' => __( 'Nossa Missão', 'ibdmar' ),
					'name'  => 'missao_texto',
					'type'  => 'wysiwyg',
					'tabs'  => 'visual',
				),
				// "Pilares", "Diretoria", "Conselho Fiscal" e "Apoios Permanentes"
				// não são mais campos daqui — viraram CPTs próprios
				// (area_atuacao/diretoria do backend do Marcelo;
				// conselho_fiscal/apoio_permanente do tema), consultados
				// direto no template (page-instituto.php). Motivo: nenhum
				// ambiente (Local nem Hostinger) tem ACF PRO, e campo tipo
				// "repeater" não é editável pela equipe no wp-admin sem PRO
				// — decisão 2026-08-12, ver ibdmar-project memory.
				array(
					'key'   => 'field_ibdmar_contato_endereco',
					'label' => __( 'Endereço (Fale Conosco)', 'ibdmar' ),
					'name'  => 'contato_endereco',
					'type'  => 'text',
				),
				// O "E-mail (Fale Conosco)" saiu em 2026-10-06: o card de contato
				// mostra ibdmar_email_instituto() (inc/contact-form.php), o mesmo
				// endereço que recebe os avisos do formulário. Com o campo, a
				// página podia mostrar um e-mail diferente do que recebe as
				// mensagens, e mostrava (contato@ibdmar.org.br, que não existe).
			),
			'location' => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => 'page-instituto.php',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_conselho_fiscal_fields' );

function ibdmar_acf_conselho_fiscal_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_conselho_fiscal',
			'title'    => __( 'Conselho Fiscal — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'           => 'field_ibdmar_cf_tipo',
					'label'         => __( 'Tipo', 'ibdmar' ),
					'name'          => 'tipo',
					'type'          => 'select',
					'choices'       => array(
						'titular'  => __( 'Titular', 'ibdmar' ),
						'suplente' => __( 'Suplente', 'ibdmar' ),
					),
					'default_value' => 'titular',
				),
				array(
					'key'   => 'field_ibdmar_cf_ordem',
					'label' => __( 'Ordem de exibição', 'ibdmar' ),
					'name'  => 'ordem',
					'type'  => 'number',
					'default_value' => 0,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'conselho_fiscal',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_apoio_permanente_fields' );

function ibdmar_acf_apoio_permanente_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_apoio_permanente',
			'title'    => __( 'Apoio Permanente — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_apoio_ordem',
					'label' => __( 'Ordem de exibição', 'ibdmar' ),
					'name'  => 'ordem',
					'type'  => 'number',
					'default_value' => 0,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'apoio_permanente',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_parceiro_fields' );

function ibdmar_acf_parceiro_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_parceiro',
			'title'    => __( 'Parceiro — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_parceiro_link',
					'label' => __( 'Link do site', 'ibdmar' ),
					'name'  => 'link_site',
					'type'  => 'url',
				),
				array(
					'key'   => 'field_ibdmar_parceiro_descricao',
					'label' => __( 'Descrição curta', 'ibdmar' ),
					'name'  => 'descricao',
					'type'  => 'text',
				),
				array(
					'key'           => 'field_ibdmar_parceiro_ordem',
					'label'         => __( 'Ordem de exibição', 'ibdmar' ),
					'name'          => 'ordem',
					'type'          => 'number',
					'default_value' => 0,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'parceiro',
					),
				),
			),
		)
	);
}

// Livro/Episódio ACF field groups removidos 2026-08-15 — 'livro'/'episodio'
// não são mais registrados pelo tema, o CPT real 'publicacao' do backend do
// Marcelo já cobre autor/duracao/edicao_volume/link_externo. Ver
// ibdmar-project memory (unificação de Publicações).

add_action( 'acf/init', 'ibdmar_acf_evento_fields' );

function ibdmar_acf_evento_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_evento',
			// "Local" e as datas reais (data_inicio/data_fim/link_inscricao) já
			// vêm do grupo ACF do backend (group_evento, mu-plugin do Marcelo) —
			// não redeclarar aqui. "Ano" fica como legado/fallback: os 3
			// congressos reais já semeados só tinham o ano (texto do Figma, sem
			// data exata), então continua servindo pra quem não tiver
			// data_inicio preenchida ainda.
			'title'    => __( 'Evento — Detalhes (extra do tema)', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_evento_ano',
					'label' => __( 'Ano (legado — usar Data de início quando possível)', 'ibdmar' ),
					'name'  => 'ano',
					'type'  => 'text',
				),
				array(
					// "gallery" (múltiplas fotos num campo só) é recurso do
					// ACF PRO, que este projeto não tem — a galeria usa a
					// mídia nativa anexada ao post (o uploader "Adicionar
					// mídia" da tela de edição já anexa automaticamente).
					'key'     => 'field_ibdmar_evento_galeria_msg',
					'label'   => __( 'Galeria de fotos', 'ibdmar' ),
					'name'    => 'galeria_fotos_instrucoes',
					'type'    => 'message',
					'message' => __( 'Envie as fotos pelo botão "Adicionar mídia" desta tela de edição — elas aparecem automaticamente na galeria do evento, sem precisar de um campo separado.', 'ibdmar' ),
				),
				// "Documentos do evento" e "Colaborações Temporárias" viraram
				// CPTs próprios (evento_documento / evento_colaboracao),
				// ligados a este evento por um campo de relacionamento —
				// mesmo motivo do Conselho Fiscal/Apoios: repeater não é
				// editável sem ACF PRO. Ver ibdmar-project memory.
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'evento',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_evento_documento_fields' );

function ibdmar_acf_evento_documento_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_evento_documento',
			'title'    => __( 'Documento do Evento — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'           => 'field_ibdmar_evdoc_arquivo',
					'label'         => __( 'Arquivo (PDF)', 'ibdmar' ),
					'name'          => 'arquivo',
					'type'          => 'file',
					'return_format' => 'array',
					'required'      => 1,
				),
				array(
					'key'           => 'field_ibdmar_evdoc_evento',
					'label'         => __( 'Evento', 'ibdmar' ),
					'name'          => 'evento',
					'type'          => 'post_object',
					'post_type'     => array( 'evento' ),
					'required'      => 1,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'evento_documento',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_evento_colaboracao_fields' );

function ibdmar_acf_evento_colaboracao_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_evento_colaboracao',
			'title'    => __( 'Colaboração do Evento — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'       => 'field_ibdmar_evcolab_evento',
					'label'     => __( 'Evento', 'ibdmar' ),
					'name'      => 'evento',
					'type'      => 'post_object',
					'post_type' => array( 'evento' ),
					'required'  => 1,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'evento_colaboracao',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_rede_fields' );

function ibdmar_acf_rede_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_rede',
			'title'    => __( 'Rede — Conteúdo', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_rede_sobre',
					'label' => __( 'Sobre a Rede', 'ibdmar' ),
					'name'  => 'sobre_rede_texto',
					'type'  => 'wysiwyg',
					'tabs'  => 'visual',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => 'page-rede.php',
					),
				),
			),
		)
	);
}

// Campos de 'membro_rede' não são mais registrados aqui — o CPT e seus
// campos ACF (pais/descricao/link_site) agora vêm do mu-plugin do Marcelo
// (adicionado 2026-08-12 a pedido do Ranyer). Ver ibdmar-project memory.

add_action( 'acf/init', 'ibdmar_acf_associados_fields' );

function ibdmar_acf_associados_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_associados',
			'title'    => __( 'Associados — Conteúdo', 'ibdmar' ),
			'fields'   => array(
				// "Benefícios de ser associado" não é mais campo daqui — virou
				// o CPT real 'beneficio_associado' do backend (consultado
				// direto em page-associados.php). "Como se associar" é
				// sempre um processo fixo de 4 etapas (não uma lista que
				// cresce) — 4 pares de campo em vez de repeater, que não é
				// editável sem ACF PRO (nenhum ambiente tem).
				array(
					'key'   => 'field_ibdmar_passo1_titulo',
					'label' => __( 'Passo 1 — Título', 'ibdmar' ),
					'name'  => 'passo1_titulo',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_passo1_desc',
					'label' => __( 'Passo 1 — Descrição', 'ibdmar' ),
					'name'  => 'passo1_descricao',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_passo2_titulo',
					'label' => __( 'Passo 2 — Título', 'ibdmar' ),
					'name'  => 'passo2_titulo',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_passo2_desc',
					'label' => __( 'Passo 2 — Descrição', 'ibdmar' ),
					'name'  => 'passo2_descricao',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_passo3_titulo',
					'label' => __( 'Passo 3 — Título', 'ibdmar' ),
					'name'  => 'passo3_titulo',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_passo3_desc',
					'label' => __( 'Passo 3 — Descrição', 'ibdmar' ),
					'name'  => 'passo3_descricao',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_passo4_titulo',
					'label' => __( 'Passo 4 — Título', 'ibdmar' ),
					'name'  => 'passo4_titulo',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_passo4_desc',
					'label' => __( 'Passo 4 — Descrição', 'ibdmar' ),
					'name'  => 'passo4_descricao',
					'type'  => 'text',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => 'page-associados.php',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_estatuto_fields' );

function ibdmar_acf_estatuto_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_estatuto',
			'title'    => __( 'Estatuto e Portarias — Conteúdo', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_estatuto_intro',
					'label' => __( 'Texto introdutório', 'ibdmar' ),
					'name'  => 'estatuto_intro_texto',
					'type'  => 'wysiwyg',
					'tabs'  => 'visual',
				),
				array(
					'key'           => 'field_ibdmar_estatuto_arquivo',
					'label'         => __( 'Arquivo do Estatuto (PDF)', 'ibdmar' ),
					'name'          => 'estatuto_arquivo',
					'type'          => 'file',
					'return_format' => 'array',
				),
				// "Portarias" numeradas e "Comunicados" (sem número) não são
				// mais campo daqui — o real 'portaria' vem do backend do
				// Marcelo, e "comunicado" virou um CPT próprio do tema
				// (mesmo motivo do Conselho Fiscal: repeater não é editável
				// sem ACF PRO). Ambos consultados direto em page-estatuto.php.
			),
			'location' => array(
				array(
					array(
						'param'    => 'page_template',
						'operator' => '==',
						'value'    => 'page-estatuto.php',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_comunicado_fields' );

function ibdmar_acf_comunicado_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_comunicado',
			'title'    => __( 'Comunicado — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'           => 'field_ibdmar_comunicado_data',
					'label'         => __( 'Data de publicação', 'ibdmar' ),
					'name'          => 'data_publicacao',
					'type'          => 'date_picker',
					'return_format' => 'Ymd',
				),
				array(
					'key'           => 'field_ibdmar_comunicado_arquivo',
					'label'         => __( 'Arquivo (PDF)', 'ibdmar' ),
					'name'          => 'arquivo',
					'type'          => 'file',
					'return_format' => 'array',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'comunicado',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_memorial_fields' );

function ibdmar_acf_memorial_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_memorial',
			'title'    => __( 'Memorial — Conteúdo', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_memorial_subtitulo',
					'label' => __( 'Cargo / Título · Instituição (período)', 'ibdmar' ),
					'name'  => 'subtitulo',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_memorial_homenagem',
					'label' => __( 'Texto de homenagem (saudação breve)', 'ibdmar' ),
					'name'  => 'texto_homenagem',
					'type'  => 'textarea',
				),
				// "Trajetória" e "Contribuições e Legado" eram repeaters
				// (parágrafo a parágrafo / contribuição a contribuição), mas
				// nenhum ambiente tem ACF PRO — viram um campo de texto rico
				// cada, onde a equipe escreve os parágrafos/itens formatados
				// livremente (com títulos em negrito, se quiser simular os
				// cards). Ver ibdmar-project memory, decisão 2026-08-12.
				array(
					'key'  => 'field_ibdmar_memorial_trajetoria_texto',
					'label' => __( 'Trajetória', 'ibdmar' ),
					'name'  => 'trajetoria_texto',
					'type'  => 'wysiwyg',
					'tabs'  => 'visual',
				),
				array(
					'key'  => 'field_ibdmar_memorial_legado_texto',
					'label' => __( 'Contribuições e Legado', 'ibdmar' ),
					'name'  => 'legado_texto',
					'type'  => 'wysiwyg',
					'tabs'  => 'visual',
				),
				array(
					'key'   => 'field_ibdmar_memorial_citacao',
					'label' => __( 'Citação de homenagem', 'ibdmar' ),
					'name'  => 'citacao_texto',
					'type'  => 'textarea',
				),
				array(
					'key'   => 'field_ibdmar_memorial_citacao_atrib',
					'label' => __( 'Atribuição da citação', 'ibdmar' ),
					'name'  => 'citacao_atribuicao',
					'type'  => 'text',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'memorial',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_mensagem_contato_fields' );

function ibdmar_acf_mensagem_contato_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_mensagem_contato',
			'title'    => __( 'Mensagem — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_msg_nome',
					'label' => __( 'Nome', 'ibdmar' ),
					'name'  => 'nome',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_msg_email',
					'label' => __( 'E-mail', 'ibdmar' ),
					'name'  => 'email',
					'type'  => 'email',
				),
				array(
					'key'   => 'field_ibdmar_msg_assunto',
					'label' => __( 'Assunto', 'ibdmar' ),
					'name'  => 'assunto',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_msg_mensagem',
					'label' => __( 'Mensagem', 'ibdmar' ),
					'name'  => 'mensagem',
					'type'  => 'textarea',
				),
				array(
					'key'           => 'field_ibdmar_msg_respondida',
					'label'         => __( 'Já respondida?', 'ibdmar' ),
					'name'          => 'respondida',
					'type'          => 'true_false',
					'default_value' => 0,
					'ui'            => 1,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'mensagem_contato',
					),
				),
			),
		)
	);
}
