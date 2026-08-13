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
				array(
					'key'          => 'field_ibdmar_pilares',
					'label'        => __( 'Pilares', 'ibdmar' ),
					'name'         => 'pilares',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar pilar', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'   => 'field_ibdmar_pilar_titulo',
							'label' => __( 'Título', 'ibdmar' ),
							'name'  => 'titulo',
							'type'  => 'text',
						),
						array(
							'key'   => 'field_ibdmar_pilar_descricao',
							'label' => __( 'Descrição', 'ibdmar' ),
							'name'  => 'descricao',
							'type'  => 'text',
						),
					),
				),
				array(
					'key'          => 'field_ibdmar_diretoria',
					'label'        => __( 'Diretoria', 'ibdmar' ),
					'name'         => 'diretoria',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar membro da diretoria', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'          => 'field_ibdmar_diretoria_foto',
							'label'        => __( 'Foto', 'ibdmar' ),
							'name'         => 'foto',
							'type'         => 'image',
							'return_format' => 'id',
							'preview_size' => 'medium',
						),
						array(
							'key'   => 'field_ibdmar_diretoria_nome',
							'label' => __( 'Nome', 'ibdmar' ),
							'name'  => 'nome',
							'type'  => 'text',
						),
						array(
							'key'   => 'field_ibdmar_diretoria_cargo',
							'label' => __( 'Cargo', 'ibdmar' ),
							'name'  => 'cargo',
							'type'  => 'text',
						),
					),
				),
				array(
					'key'          => 'field_ibdmar_conselho',
					'label'        => __( 'Conselho Fiscal', 'ibdmar' ),
					'name'         => 'conselho_fiscal',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar membro do conselho', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'   => 'field_ibdmar_conselho_nome',
							'label' => __( 'Nome', 'ibdmar' ),
							'name'  => 'nome',
							'type'  => 'text',
						),
						array(
							'key'           => 'field_ibdmar_conselho_tipo',
							'label'         => __( 'Tipo', 'ibdmar' ),
							'name'          => 'tipo',
							'type'          => 'select',
							'choices'       => array(
								'titular'  => __( 'Titular', 'ibdmar' ),
								'suplente' => __( 'Suplente', 'ibdmar' ),
							),
							'default_value' => 'titular',
						),
					),
				),
				array(
					'key'   => 'field_ibdmar_contato_endereco',
					'label' => __( 'Endereço (Fale Conosco)', 'ibdmar' ),
					'name'  => 'contato_endereco',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_contato_email',
					'label' => __( 'E-mail (Fale Conosco)', 'ibdmar' ),
					'name'  => 'contato_email',
					'type'  => 'email',
				),
				array(
					'key'          => 'field_ibdmar_apoios',
					'label'        => __( 'Apoios Permanentes', 'ibdmar' ),
					'name'         => 'apoios',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar apoio', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'           => 'field_ibdmar_apoio_logo',
							'label'         => __( 'Logo', 'ibdmar' ),
							'name'          => 'logo',
							'type'          => 'image',
							'return_format' => 'id',
							'preview_size'  => 'medium',
						),
						array(
							'key'   => 'field_ibdmar_apoio_nome',
							'label' => __( 'Nome', 'ibdmar' ),
							'name'  => 'nome',
							'type'  => 'text',
						),
					),
				),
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

add_action( 'acf/init', 'ibdmar_acf_livro_fields' );

function ibdmar_acf_livro_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_livro',
			'title'    => __( 'Livro — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_livro_autor',
					'label' => __( 'Autor(es)', 'ibdmar' ),
					'name'  => 'autor',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_livro_link',
					'label' => __( 'Link para comprar', 'ibdmar' ),
					'name'  => 'link_comprar',
					'type'  => 'url',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'livro',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_episodio_fields' );

function ibdmar_acf_episodio_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_episodio',
			'title'    => __( 'Episódio — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_ep_numero',
					'label' => __( 'Número do episódio (ex.: EP 12)', 'ibdmar' ),
					'name'  => 'numero_episodio',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_ep_convidado',
					'label' => __( 'Descrição do convidado', 'ibdmar' ),
					'name'  => 'convidado_descricao',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_ep_spotify',
					'label' => __( 'Link do Spotify', 'ibdmar' ),
					'name'  => 'link_spotify',
					'type'  => 'url',
				),
				array(
					'key'   => 'field_ibdmar_ep_youtube',
					'label' => __( 'Link do YouTube', 'ibdmar' ),
					'name'  => 'link_youtube',
					'type'  => 'url',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'episodio',
					),
				),
			),
		)
	);
}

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
					'key'          => 'field_ibdmar_evento_galeria',
					'label'        => __( 'Galeria de fotos', 'ibdmar' ),
					'name'         => 'galeria_fotos',
					'type'         => 'gallery',
					'return_format' => 'id',
				),
				array(
					'key'          => 'field_ibdmar_evento_docs',
					'label'        => __( 'Documentos do evento', 'ibdmar' ),
					'name'         => 'documentos',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar documento', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'   => 'field_ibdmar_doc_titulo',
							'label' => __( 'Título', 'ibdmar' ),
							'name'  => 'titulo',
							'type'  => 'text',
						),
						array(
							'key'           => 'field_ibdmar_doc_arquivo',
							'label'         => __( 'Arquivo (PDF)', 'ibdmar' ),
							'name'          => 'arquivo',
							'type'          => 'file',
							'return_format' => 'array',
						),
					),
				),
				array(
					'key'          => 'field_ibdmar_evento_colab',
					'label'        => __( 'Colaborações Temporárias', 'ibdmar' ),
					'name'         => 'colaboracoes',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar colaboração', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'           => 'field_ibdmar_colab_logo',
							'label'         => __( 'Logo', 'ibdmar' ),
							'name'          => 'logo',
							'type'          => 'image',
							'return_format' => 'id',
							'preview_size'  => 'medium',
						),
						array(
							'key'   => 'field_ibdmar_colab_nome',
							'label' => __( 'Nome', 'ibdmar' ),
							'name'  => 'nome',
							'type'  => 'text',
						),
					),
				),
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

add_action( 'acf/init', 'ibdmar_acf_membro_rede_fields' );

function ibdmar_acf_membro_rede_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_membro_rede',
			'title'    => __( 'Membro da Rede — Detalhes', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'   => 'field_ibdmar_membro_pais',
					'label' => __( 'País', 'ibdmar' ),
					'name'  => 'pais',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_membro_descricao',
					'label' => __( 'Descrição', 'ibdmar' ),
					'name'  => 'descricao',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_ibdmar_membro_link',
					'label' => __( 'Link do site', 'ibdmar' ),
					'name'  => 'link_site',
					'type'  => 'url',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'membro_rede',
					),
				),
			),
		)
	);
}

add_action( 'acf/init', 'ibdmar_acf_associados_fields' );

function ibdmar_acf_associados_fields() {
	acf_add_local_field_group(
		array(
			'key'      => 'group_ibdmar_associados',
			'title'    => __( 'Associados — Conteúdo', 'ibdmar' ),
			'fields'   => array(
				array(
					'key'          => 'field_ibdmar_beneficios',
					'label'        => __( 'Benefícios de ser associado', 'ibdmar' ),
					'name'         => 'beneficios',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar benefício', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'           => 'field_ibdmar_beneficio_icone',
							'label'         => __( 'Ícone', 'ibdmar' ),
							'name'          => 'icone',
							'type'          => 'select',
							'choices'       => array(
								'graduation-cap' => __( 'Formatura (Eventos)', 'ibdmar' ),
								'document'       => __( 'Documento (Publicações)', 'ibdmar' ),
								'people'         => __( 'Pessoas (Rede)', 'ibdmar' ),
								'badge'          => __( 'Selo (Certificação)', 'ibdmar' ),
							),
							'default_value' => 'graduation-cap',
						),
						array(
							'key'   => 'field_ibdmar_beneficio_titulo',
							'label' => __( 'Título', 'ibdmar' ),
							'name'  => 'titulo',
							'type'  => 'text',
						),
						array(
							'key'   => 'field_ibdmar_beneficio_descricao',
							'label' => __( 'Descrição', 'ibdmar' ),
							'name'  => 'descricao',
							'type'  => 'text',
						),
					),
				),
				array(
					'key'          => 'field_ibdmar_passos',
					'label'        => __( 'Como se associar (passos)', 'ibdmar' ),
					'name'         => 'passos',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar passo', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'   => 'field_ibdmar_passo_titulo',
							'label' => __( 'Título', 'ibdmar' ),
							'name'  => 'titulo',
							'type'  => 'text',
						),
						array(
							'key'   => 'field_ibdmar_passo_descricao',
							'label' => __( 'Descrição', 'ibdmar' ),
							'name'  => 'descricao',
							'type'  => 'text',
						),
					),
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
				array(
					'key'          => 'field_ibdmar_portarias',
					'label'        => __( 'Portarias e Comunicados', 'ibdmar' ),
					'name'         => 'portarias',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar portaria/comunicado', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'   => 'field_ibdmar_portaria_titulo',
							'label' => __( 'Título', 'ibdmar' ),
							'name'  => 'titulo',
							'type'  => 'text',
						),
						array(
							'key'   => 'field_ibdmar_portaria_data',
							'label' => __( 'Data (ex.: 12 mai 2025)', 'ibdmar' ),
							'name'  => 'data',
							'type'  => 'text',
						),
						array(
							'key'           => 'field_ibdmar_portaria_arquivo',
							'label'         => __( 'Arquivo (PDF)', 'ibdmar' ),
							'name'          => 'arquivo',
							'type'          => 'file',
							'return_format' => 'array',
						),
					),
				),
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
				array(
					'key'          => 'field_ibdmar_memorial_trajetoria',
					'label'        => __( 'Trajetória', 'ibdmar' ),
					'name'         => 'trajetoria',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar parágrafo', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'   => 'field_ibdmar_memorial_trajetoria_paragrafo',
							'label' => __( 'Parágrafo', 'ibdmar' ),
							'name'  => 'paragrafo',
							'type'  => 'textarea',
						),
					),
				),
				array(
					'key'          => 'field_ibdmar_memorial_legado',
					'label'        => __( 'Contribuições e Legado', 'ibdmar' ),
					'name'         => 'legado',
					'type'         => 'repeater',
					'layout'       => 'table',
					'button_label' => __( 'Adicionar contribuição', 'ibdmar' ),
					'sub_fields'   => array(
						array(
							'key'   => 'field_ibdmar_memorial_legado_titulo',
							'label' => __( 'Título', 'ibdmar' ),
							'name'  => 'titulo',
							'type'  => 'text',
						),
						array(
							'key'   => 'field_ibdmar_memorial_legado_descricao',
							'label' => __( 'Descrição', 'ibdmar' ),
							'name'  => 'descricao',
							'type'  => 'text',
						),
					),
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
