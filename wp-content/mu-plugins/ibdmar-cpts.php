<?php
/**
 * Plugin Name: IBDMar — CPTs, Taxonomias e REST
 * Description: Registra os Custom Post Types, taxonomias, campos ACF e endpoints REST do site headless do IBDMar. Ver IDM/wordpress-data-model.md.
 *
 * 2026-08-31: arquivo unificado a partir de 2 versões que divergiram por ser
 * mantido fora do repo (ver README) — a que rodava no Local/foi criada por
 * Claude/Ranyer (tinha o CPT `membro_rede` da página Rede + campos extras de
 * Podcast/Associado) e a que o Marcelo versionou pela 1ª vez em
 * `add-mu-plugin-schema` (743c4b9, 30/08 — tinha rate-limit de login,
 * dedupe de e-mail case-insensitive e fallback de idioma no newsletter, que
 * o Local não tinha). Por pedido do Ranyer, as mudanças do Marcelo têm
 * preferência nos pontos em que as duas versões configuravam a mesma coisa
 * de formas diferentes (ex.: `field_pub_pdf` — aqui ficou a versão dele,
 * mais abrangente: "Revista ou Livro", não só "Livro"). O `membro_rede`
 * (CPT + campos) foi mantido porque é aditivo — o Marcelo nunca mexeu nele,
 * só nunca chegou a ter essa versão do arquivo. Confirmado 2026-08-31 que
 * homolog está rodando a versão do Marcelo (sem `membro_rede` —
 * wp-admin/edit.php?post_type=membro_rede dava "Invalid post type") e que
 * não há posts órfãos (0 linhas em wp_posts), então não há dado a recuperar,
 * só o CPT a re-registrar.
 *
 * Testando este merge no Local apareceu um 3º conflito que a análise
 * original não tinha pego (só dá pra ver rodando): o rate-limit de login
 * do Marcelo duplicava — literalmente com o mesmo nome de constante — a
 * proteção que o tema já tem em `inc/auth-security.php` desde 2026-08-26
 * (commit c9d3fdd), quebrando o admin com "Constant ... already defined".
 * Resolvido removendo a camada duplicada daqui (ver comentário na função
 * `ibdmar_login`) — a proteção continua ativa, só que só no tema, que é
 * quem primeiro a implementou e cobre esse endpoint automaticamente.
 */

defined('ABSPATH') || exit;

// ============================================================
// CORS — libera a REST API pra um frontend em outra origem
// ============================================================

/**
 * Ajustar essa lista quando o domínio final do front for definido.
 * As portas de dev (5173 Vite, 3000 genérico) facilitam desenvolvimento local.
 */
define('IBDMAR_CORS_ORIGINS', [
    'https://ibdmar.org',
    'https://www.ibdmar.org',
    'https://homolog.ibdmar.org',
    'http://localhost:3000',
    'http://localhost:5173',
]);

function ibdmar_enviar_headers_cors()
{
    $origin = get_http_origin();

    if ($origin && in_array($origin, IBDMAR_CORS_ORIGINS, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type');
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }
}

// Preflight: o navegador manda OPTIONS antes de POST/PUT com header Authorization
// (usado pelo Application Passwords). Precisa responder antes do roteamento do REST,
// com status 2xx, senão o preflight falha mesmo com os headers certos.
add_action('init', function () {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS' && strpos($_SERVER['REQUEST_URI'] ?? '', '/wp-json/') !== false) {
        ibdmar_enviar_headers_cors();
        status_header(204);
        exit;
    }
}, 0);

add_action('rest_api_init', function () {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', function ($served) {
        ibdmar_enviar_headers_cors();
        return $served;
    });
}, 1);

// ============================================================
// CUSTOM POST TYPES
// ============================================================

add_action('init', function () {

    register_post_type('noticia', [
        'labels' => [
            'name' => 'Notícias',
            'singular_name' => 'Notícia',
            'add_new_item' => 'Adicionar Notícia',
            'edit_item' => 'Editar Notícia',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'noticia',
        'menu_icon' => 'dashicons-media-text',
        'supports' => ['title', 'editor', 'thumbnail'],
        'has_archive' => true,
    ]);

    register_post_type('diretoria', [
        'labels' => [
            'name' => 'Diretoria',
            'singular_name' => 'Membro da Diretoria',
            'add_new_item' => 'Adicionar Membro',
            'edit_item' => 'Editar Membro',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'diretoria',
        'menu_icon' => 'dashicons-groups',
        'supports' => ['title', 'thumbnail'],
        'has_archive' => false,
    ]);

    register_post_type('memorial', [
        'labels' => [
            'name' => 'Memoriais',
            'singular_name' => 'Memorial',
            'add_new_item' => 'Adicionar Memorial',
            'edit_item' => 'Editar Memorial',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'memorial',
        'menu_icon' => 'dashicons-awards',
        'supports' => ['title', 'editor', 'thumbnail'],
        'has_archive' => false,
    ]);

    register_post_type('publicacao', [
        'labels' => [
            'name' => 'Publicações',
            'singular_name' => 'Publicação',
            'add_new_item' => 'Adicionar Publicação',
            'edit_item' => 'Editar Publicação',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'publicacao',
        'menu_icon' => 'dashicons-book-alt',
        'supports' => ['title', 'editor', 'thumbnail'],
        'has_archive' => true,
    ]);

    register_post_type('video', [
        'labels' => [
            'name' => 'Vídeos',
            'singular_name' => 'Vídeo',
            'add_new_item' => 'Adicionar Vídeo',
            'edit_item' => 'Editar Vídeo',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'video',
        'menu_icon' => 'dashicons-video-alt3',
        'supports' => ['title', 'thumbnail'],
        'has_archive' => true,
    ]);

    register_post_type('evento', [
        'labels' => [
            'name' => 'Eventos',
            'singular_name' => 'Evento',
            'add_new_item' => 'Adicionar Evento',
            'edit_item' => 'Editar Evento',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'evento',
        'menu_icon' => 'dashicons-calendar-alt',
        'supports' => ['title', 'editor', 'thumbnail'],
        'has_archive' => true,
    ]);

    register_post_type('area_atuacao', [
        'labels' => [
            'name' => 'Áreas de Atuação',
            'singular_name' => 'Área de Atuação',
            'add_new_item' => 'Adicionar Área de Atuação',
            'edit_item' => 'Editar Área de Atuação',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'area_atuacao',
        'menu_icon' => 'dashicons-flag',
        'supports' => ['title', 'editor'],
        'has_archive' => false,
    ]);

    register_post_type('beneficio_associado', [
        'labels' => [
            'name' => 'Benefícios de Associado',
            'singular_name' => 'Benefício de Associado',
            'add_new_item' => 'Adicionar Benefício',
            'edit_item' => 'Editar Benefício',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'beneficio_associado',
        'menu_icon' => 'dashicons-star-filled',
        'supports' => ['title', 'editor'],
        'has_archive' => false,
    ]);

    register_post_type('portaria', [
        'labels' => [
            'name' => 'Portarias',
            'singular_name' => 'Portaria',
            'add_new_item' => 'Adicionar Portaria',
            'edit_item' => 'Editar Portaria',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'portaria',
        'menu_icon' => 'dashicons-media-document',
        'supports' => ['title', 'editor'],
        'has_archive' => true,
    ]);

    register_post_type('associado', [
        'labels' => [
            'name' => 'Associados',
            'singular_name' => 'Associado',
            'add_new_item' => 'Adicionar Associado',
            'edit_item' => 'Editar Associado',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_rest' => false,
        'menu_icon' => 'dashicons-id-alt',
        'supports' => ['title', 'thumbnail'],
        'has_archive' => false,
    ]);

    // Adicionado por Claude a pedido do Ranyer, 2026-08-12: o frontend já
    // tem a página "Rede" (instituições parceiras internacionais) pronta,
    // mas não havia CPT nenhum pra isso no backend. Segue o mesmo padrão
    // dos outros CPTs deste arquivo (nada de repeater/gallery, tudo
    // compatível com ACF free). Fields abaixo, junto dos outros
    // acf_add_local_field_group(). Restaurado no merge de 2026-08-31 (não
    // existia na versão que o Marcelo capturou — ver nota no topo do arquivo).
    register_post_type('membro_rede', [
        'labels' => [
            'name' => 'Membros da Rede',
            'singular_name' => 'Membro da Rede',
            'add_new_item' => 'Adicionar Membro da Rede',
            'edit_item' => 'Editar Membro da Rede',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rest_base' => 'membro_rede',
        'menu_icon' => 'dashicons-networking',
        'supports' => ['title', 'thumbnail'],
        'has_archive' => false,
    ]);

    register_post_type('assinante_newsletter', [
        'labels' => [
            'name' => 'Assinantes da Newsletter',
            'singular_name' => 'Assinante',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_rest' => false,
        'menu_icon' => 'dashicons-email',
        'supports' => ['title'],
        'capabilities' => [
            'create_posts' => 'do_not_allow',
        ],
        'map_meta_cap' => true,
    ]);
});

// ============================================================
// TAXONOMIAS
// ============================================================

add_action('init', function () {

    register_taxonomy('categoria_noticia', ['noticia'], [
        'labels' => [
            'name' => 'Categorias de Notícia',
            'singular_name' => 'Categoria',
        ],
        'hierarchical' => true,
        'show_in_rest' => true,
        'rest_base' => 'categoria_noticia',
    ]);

    register_taxonomy('tipo_publicacao', ['publicacao'], [
        'labels' => [
            'name' => 'Tipos de Publicação',
            'singular_name' => 'Tipo de Publicação',
        ],
        'hierarchical' => true,
        'show_in_rest' => true,
        'rest_base' => 'tipo_publicacao',
    ]);

    register_taxonomy('tipo_video', ['video'], [
        'labels' => [
            'name' => 'Tipos de Vídeo',
            'singular_name' => 'Tipo de Vídeo',
        ],
        'hierarchical' => true,
        'show_in_rest' => true,
        'rest_base' => 'tipo_video',
    ]);
});

add_action('init', function () {
    $termos_iniciais = [
        'categoria_noticia' => [
            'Panorama Internacional', 'Radar Acadêmico', 'Panorama Nacional', 'Institucional',
            'Ao Mar!', 'E o Mar com isso?', 'Na Agenda', 'Entre Linhas e Ondas', 'Oceano de Oportunidades',
        ],
        'tipo_publicacao' => ['Podcast', 'Revista', 'Livro'],
        'tipo_video' => ['Palestra', 'Debate', 'Aula Aberta'],
    ];

    foreach ($termos_iniciais as $taxonomy => $termos) {
        foreach ($termos as $termo) {
            if (!term_exists($termo, $taxonomy)) {
                wp_insert_term($termo, $taxonomy);
            }
        }
    }
}, 20);

// ============================================================
// CAMPOS ACF (code-first, local field groups)
// ============================================================

add_action('acf/init', function () {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group([
        'key' => 'group_noticia',
        'title' => 'Detalhes da Notícia',
        'fields' => [
            ['key' => 'field_noticia_resumo', 'label' => 'Resumo', 'name' => 'resumo', 'type' => 'textarea', 'rows' => 2],
            ['key' => 'field_noticia_tempo_leitura', 'label' => 'Tempo de leitura (min)', 'name' => 'tempo_leitura', 'type' => 'number'],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'noticia']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_diretoria',
        'title' => 'Detalhes do Membro',
        'fields' => [
            ['key' => 'field_diretoria_cargo', 'label' => 'Cargo', 'name' => 'cargo', 'type' => 'text', 'required' => 1],
            ['key' => 'field_diretoria_lattes', 'label' => 'Link Lattes', 'name' => 'link_lattes', 'type' => 'url'],
            ['key' => 'field_diretoria_ordem', 'label' => 'Ordem de exibição', 'name' => 'ordem', 'type' => 'number', 'default_value' => 0],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'diretoria']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_memorial',
        'title' => 'Detalhes do Memorial',
        'fields' => [
            ['key' => 'field_memorial_subtitulo', 'label' => 'Subtítulo do memorial', 'name' => 'subtitulo_memorial', 'type' => 'text', 'instructions' => 'Ex.: "Marotta Rangel Memorial"'],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'memorial']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_publicacao',
        'title' => 'Detalhes da Publicação',
        'fields' => [
            ['key' => 'field_pub_link', 'label' => 'Link externo', 'name' => 'link_externo', 'type' => 'url'],
            ['key' => 'field_pub_duracao', 'label' => 'Duração (Podcast)', 'name' => 'duracao', 'type' => 'text', 'instructions' => 'Preencher só se o tipo (taxonomia) for Podcast'],
            ['key' => 'field_pub_numero_episodio', 'label' => 'Número do episódio (Podcast)', 'name' => 'numero_episodio', 'type' => 'number', 'instructions' => 'Preencher só se o tipo (taxonomia) for Podcast'],
            ['key' => 'field_pub_link_youtube', 'label' => 'Link do YouTube (Podcast)', 'name' => 'link_youtube', 'type' => 'url', 'instructions' => 'Preencher só se o tipo (taxonomia) for Podcast'],
            ['key' => 'field_pub_link_spotify', 'label' => 'Link do Spotify (Podcast)', 'name' => 'link_spotify', 'type' => 'url', 'instructions' => 'Opcional — preencher só se o tipo (taxonomia) for Podcast. Se vazio, usa o link fixo do programa (botão "Ouvir no Spotify").'],
            ['key' => 'field_pub_edicao', 'label' => 'Edição/Volume (Revista)', 'name' => 'edicao_volume', 'type' => 'text', 'instructions' => 'Preencher só se o tipo (taxonomia) for Revista'],
            ['key' => 'field_pub_autor', 'label' => 'Autor (Livro)', 'name' => 'autor', 'type' => 'text', 'instructions' => 'Preencher só se o tipo (taxonomia) for Livro'],
            ['key' => 'field_pub_pdf', 'label' => 'PDF', 'name' => 'arquivo_pdf', 'type' => 'file', 'return_format' => 'url', 'instructions' => 'Preencher só se o tipo (taxonomia) for Revista ou Livro'],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'publicacao']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_video',
        'title' => 'Detalhes do Vídeo',
        'fields' => [
            ['key' => 'field_video_url', 'label' => 'URL do YouTube', 'name' => 'url_youtube', 'type' => 'oembed', 'required' => 1],
            ['key' => 'field_video_duracao', 'label' => 'Duração', 'name' => 'duracao', 'type' => 'text'],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'video']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_evento',
        'title' => 'Detalhes do Evento',
        'fields' => [
            ['key' => 'field_evento_inicio', 'label' => 'Data de início', 'name' => 'data_inicio', 'type' => 'date_picker', 'return_format' => 'Ymd'],
            ['key' => 'field_evento_fim', 'label' => 'Data de término', 'name' => 'data_fim', 'type' => 'date_picker', 'return_format' => 'Ymd'],
            ['key' => 'field_evento_local', 'label' => 'Local', 'name' => 'local', 'type' => 'text'],
            ['key' => 'field_evento_inscricao', 'label' => 'Link de inscrição', 'name' => 'link_inscricao', 'type' => 'url'],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'evento']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_area_atuacao',
        'title' => 'Detalhes da Área de Atuação',
        'fields' => [
            ['key' => 'field_area_icone', 'label' => 'Ícone', 'name' => 'icone', 'type' => 'text', 'instructions' => 'Nome do ícone no design system (ex.: pilar-pesquisa).'],
            ['key' => 'field_area_ordem', 'label' => 'Ordem de exibição', 'name' => 'ordem', 'type' => 'number', 'default_value' => 0],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'area_atuacao']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_beneficio_associado',
        'title' => 'Detalhes do Benefício',
        'fields' => [
            ['key' => 'field_beneficio_icone', 'label' => 'Ícone', 'name' => 'icone', 'type' => 'text', 'instructions' => 'Nome do ícone no design system (ex.: beneficio-eventos).'],
            ['key' => 'field_beneficio_ordem', 'label' => 'Ordem de exibição', 'name' => 'ordem', 'type' => 'number', 'default_value' => 0],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'beneficio_associado']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_portaria',
        'title' => 'Detalhes da Portaria',
        'fields' => [
            ['key' => 'field_portaria_numero', 'label' => 'Número', 'name' => 'numero_portaria', 'type' => 'text', 'instructions' => 'Ex.: 03/2026', 'required' => 1],
            ['key' => 'field_portaria_data', 'label' => 'Data de publicação', 'name' => 'data_publicacao', 'type' => 'date_picker', 'return_format' => 'Ymd'],
            ['key' => 'field_portaria_pdf', 'label' => 'PDF assinado', 'name' => 'arquivo_pdf', 'type' => 'file', 'return_format' => 'url'],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'portaria']]],
        'show_in_rest' => 1,
    ]);

    // Restaurado no merge de 2026-08-31 — não existia na versão do Marcelo
    // (ver nota no topo do arquivo), aditivo, não conflita com nada que ele mudou.
    acf_add_local_field_group([
        'key' => 'group_membro_rede',
        'title' => 'Detalhes do Membro da Rede',
        'fields' => [
            ['key' => 'field_membro_rede_pais', 'label' => 'País', 'name' => 'pais', 'type' => 'text'],
            ['key' => 'field_membro_rede_descricao', 'label' => 'Descrição', 'name' => 'descricao', 'type' => 'text'],
            ['key' => 'field_membro_rede_link', 'label' => 'Link do site', 'name' => 'link_site', 'type' => 'url'],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'membro_rede']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_associado',
        'title' => 'Detalhes do Associado',
        'fields' => [
            [
                'key' => 'field_associado_categoria',
                'label' => 'Categoria',
                'name' => 'categoria_associado',
                'type' => 'select',
                'choices' => ['fundador' => 'Fundador', 'efetivo' => 'Efetivo', 'emerito' => 'Emérito', 'colaboradora' => 'Colaboradora'],
                'required' => 1,
                'instructions' => 'Fundador/Efetivo/Emérito: pessoa física, Art. 5º do Estatuto. Colaboradora: pessoa jurídica, Art. 11º — participa da Assembleia por representante, sem direito a voto.',
            ],
            [
                'key' => 'field_associado_status_pagamento',
                'label' => 'Status de pagamento',
                'name' => 'status_pagamento',
                'type' => 'select',
                'choices' => ['adimplente' => 'Adimplente', 'inadimplente' => 'Inadimplente'],
                'required' => 1,
                'instructions' => 'Atualizado manualmente até haver integração com plataforma de pagamento (Jira D2).',
            ],
            [
                'key' => 'field_associado_usuario',
                'label' => 'Usuário vinculado',
                'name' => 'usuario_vinculado',
                'type' => 'user',
                'instructions' => 'Conta WP que este associado usa pra logar e ver o próprio status.',
            ],
            ['key' => 'field_associado_cpf', 'label' => 'CPF', 'name' => 'cpf', 'type' => 'text'],
            ['key' => 'field_associado_telefone', 'label' => 'Telefone', 'name' => 'telefone', 'type' => 'text'],
            ['key' => 'field_associado_numero', 'label' => 'Número do associado', 'name' => 'numero_associado', 'type' => 'text', 'instructions' => 'Preenchido pela equipe na aprovação.'],
            ['key' => 'field_associado_desde', 'label' => 'Associado desde', 'name' => 'associado_desde', 'type' => 'date_picker', 'return_format' => 'Ymd'],
            ['key' => 'field_associado_anuidade', 'label' => 'Anuidade válida até', 'name' => 'anuidade_validade', 'type' => 'date_picker', 'return_format' => 'Ymd'],
            ['key' => 'field_associado_comprovante', 'label' => 'Comprovante', 'name' => 'comprovante', 'type' => 'file', 'return_format' => 'array', 'instructions' => 'O associado só vê o botão "Baixar comprovante" na Minha Área quando este campo estiver preenchido.'],
        ],
        'location' => [[['param' => 'post_type', 'operator' => '==', 'value' => 'associado']]],
        'show_in_rest' => 1,
    ]);

    acf_add_local_field_group([
        'key' => 'group_home_settings',
        'title' => 'Configurações da Home',
        'fields' => [
            ['key' => 'field_home_hero_tagline', 'label' => 'Hero — tagline', 'name' => 'hero_tagline', 'type' => 'text'],
            ['key' => 'field_home_hero_titulo', 'label' => 'Hero — título', 'name' => 'hero_titulo', 'type' => 'text'],
            ['key' => 'field_home_hero_desc', 'label' => 'Hero — descrição', 'name' => 'hero_desc', 'type' => 'textarea'],
        ],
        'location' => [[['param' => 'page', 'operator' => '==', 'value' => 'configuracoes-home']]],
        'show_in_rest' => 1,
    ]);
});

/**
 * A regra nativa "page" do ACF espera o ID do post. Aqui reinterpretamos o
 * valor como slug ('configuracoes-home'), pra poder fixar a regra em código
 * antes de a página existir no wp-admin.
 */
add_filter('acf/location/rule_match/page', function ($match, $rule, $options) {
    if (empty($options['post_id']) || is_numeric($rule['value'])) {
        return $match;
    }

    $slug = get_post_field('post_name', $options['post_id']);
    $match = ($slug === $rule['value']);

    return $rule['operator'] === '!=' ? !$match : $match;
}, 10, 3);

// ============================================================
// FILTRO DE IDIOMA NA REST API (Polylang)
// ============================================================

add_action('rest_api_init', function () {
    $cpts_traduzidos = ['noticia', 'diretoria', 'memorial', 'publicacao', 'video', 'evento', 'page', 'area_atuacao', 'portaria', 'beneficio_associado', 'membro_rede'];

    foreach ($cpts_traduzidos as $post_type) {
        add_filter("rest_{$post_type}_query", 'ibdmar_filtrar_query_por_idioma', 10, 2);
    }
});

function ibdmar_filtrar_query_por_idioma($args, $request)
{
    $lang = $request->get_param('lang');

    if ($lang && function_exists('pll_languages_list') && in_array($lang, pll_languages_list(), true)) {
        $args['lang'] = $lang;
    }

    return $args;
}

// ============================================================
// CAMPOS REST EXTRAS: nomes de taxonomia resolvidos
// ============================================================

/**
 * Evita o front precisar de uma segunda chamada (_embed ou /wp/v2/{taxonomia}/{id})
 * só pra saber o nome da categoria/tipo — já devolve resolvido no payload do post.
 */
add_action('rest_api_init', function () {
    $mapa = [
        'noticia' => ['taxonomy' => 'categoria_noticia', 'field' => 'categoria_noticia_nome'],
        'publicacao' => ['taxonomy' => 'tipo_publicacao', 'field' => 'tipo_publicacao_nome'],
        'video' => ['taxonomy' => 'tipo_video', 'field' => 'tipo_video_nome'],
    ];

    foreach ($mapa as $post_type => $config) {
        register_rest_field($post_type, $config['field'], [
            'get_callback' => function ($post) use ($config) {
                $termos = get_the_terms($post['id'], $config['taxonomy']);

                if (!$termos || is_wp_error($termos)) {
                    return [];
                }

                return array_map(function ($termo) {
                    return [
                        'id' => $termo->term_id,
                        'name' => $termo->name,
                        'slug' => $termo->slug,
                    ];
                }, $termos);
            },
            'schema' => [
                'type' => 'array',
                'context' => ['view'],
            ],
        ]);
    }
});

// ============================================================
// ENDPOINT: LOGIN (emite Application Password pro front)
// ============================================================

add_action('rest_api_init', function () {
    register_rest_route('ibdmar/v1', '/login', [
        'methods' => 'POST',
        'callback' => 'ibdmar_login',
        'permission_callback' => '__return_true',
        'args' => [
            'username' => ['required' => true, 'type' => 'string'],
            'password' => ['required' => true, 'type' => 'string'],
        ],
    ]);
});

/**
 * Application Passwords só pode ser gerada manualmente em /wp-admin/profile.php
 * por padrão — sem uso num front estático. Este endpoint valida usuário/senha
 * e devolve uma Application Password nova, pra guardar no front e usar como
 * "Authorization: Basic base64(username:token)" nas chamadas seguintes
 * (inclui /associado/me e os endpoints nativos wp/v2/* de quem tiver permissão).
 *
 * Rate-limit por IP: o Marcelo tinha adicionado uma camada própria aqui
 * (transient, 5 tentativas/5min), mas ela duplicava — com o mesmo nome de
 * constante, `IBDMAR_LOGIN_MAX_TENTATIVAS`, causando warning de redeclaração —
 * a proteção que o tema já tem em `inc/auth-security.php` (filtro nativo
 * `authenticate`, adicionado 2026-08-26, commit c9d3fdd). Como esta função
 * chama `wp_authenticate()` diretamente, ela já passa pelo filtro do tema e
 * já fica protegida sem precisar de nada extra aqui — por isso a camada
 * redundante foi removida no merge de 2026-08-31 (achado testando no Local).
 */
function ibdmar_login(WP_REST_Request $request)
{
    if (!class_exists('WP_Application_Passwords') || !wp_is_application_passwords_available()) {
        return new WP_Error('application_passwords_indisponivel', 'Application Passwords não está disponível neste site (exige HTTPS).', ['status' => 500]);
    }

    $username = sanitize_user($request->get_param('username'));
    $password = $request->get_param('password');

    $user = wp_authenticate($username, $password);

    if (is_wp_error($user)) {
        return new WP_Error('credenciais_invalidas', 'Usuário ou senha inválidos.', ['status' => 401]);
    }

    $nome_app = 'ibdmar-front';

    // Reaproveita o slot existente pra não acumular uma Application Password nova a cada login
    // (a senha em si só fica disponível em texto puro no momento da criação, por isso recria).
    $existentes = WP_Application_Passwords::get_user_application_passwords($user->ID);
    foreach ($existentes as $app_password) {
        if ($app_password['name'] === $nome_app) {
            WP_Application_Passwords::delete_application_password($user->ID, $app_password['uuid']);
            break;
        }
    }

    $criada = WP_Application_Passwords::create_new_application_password($user->ID, ['name' => $nome_app]);

    if (is_wp_error($criada)) {
        return new WP_Error('erro_ao_gerar_token', 'Não foi possível gerar o token de acesso.', ['status' => 500]);
    }

    [$token] = $criada;

    return [
        'token' => $token,
        'user' => [
            'id' => $user->ID,
            'name' => $user->display_name,
            'roles' => array_values($user->roles),
        ],
    ];
}

// ============================================================
// ENDPOINT: ASSINATURA DE NEWSLETTER
// ============================================================

add_action('rest_api_init', function () {
    register_rest_route('ibdmar/v1', '/newsletter', [
        'methods' => 'POST',
        'callback' => 'ibdmar_assinar_newsletter',
        'permission_callback' => '__return_true',
        'args' => [
            'email' => ['required' => true, 'type' => 'string'],
            'lang' => ['required' => false, 'type' => 'string', 'default' => 'pt'],
        ],
    ]);
});

function ibdmar_assinar_newsletter(WP_REST_Request $request)
{
    // strtolower antes do dedupe: "Fulano@x.com" e "fulano@x.com" são o mesmo
    // endereço, mas o match de título do get_posts abaixo é exato/case-sensitive.
    $email = strtolower(sanitize_email($request->get_param('email')));
    $lang = sanitize_text_field($request->get_param('lang'));

    if (!is_email($email)) {
        return new WP_Error('email_invalido', 'E-mail inválido.', ['status' => 400]);
    }

    if (function_exists('pll_languages_list') && !in_array($lang, pll_languages_list(), true)) {
        $lang = 'pt';
    }

    $ja_inscrito = get_posts([
        'post_type' => 'assinante_newsletter',
        'title' => $email,
        'post_status' => 'publish',
        'posts_per_page' => 1,
        'fields' => 'ids',
    ]);
    if (!empty($ja_inscrito)) {
        return new WP_Error('email_duplicado', 'Este e-mail já está inscrito.', ['status' => 409]);
    }

    $post_id = wp_insert_post([
        'post_type' => 'assinante_newsletter',
        'post_title' => $email,
        'post_status' => 'publish',
        'meta_input' => [
            'email' => $email,
            'idioma' => $lang,
            'data_inscricao' => current_time('mysql'),
        ],
    ], true);

    if (is_wp_error($post_id)) {
        return new WP_Error('erro_ao_salvar', 'Não foi possível salvar a inscrição.', ['status' => 500]);
    }

    return ['success' => true];
}

// ============================================================
// ENDPOINT: DADOS DO ASSOCIADO LOGADO
// ============================================================

add_action('rest_api_init', function () {
    register_rest_route('ibdmar/v1', '/associado/me', [
        'methods' => 'GET',
        'callback' => 'ibdmar_associado_me',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);
});

function ibdmar_associado_me(WP_REST_Request $request)
{
    $post_ids = get_posts([
        'post_type' => 'associado',
        'meta_key' => 'usuario_vinculado',
        'meta_value' => get_current_user_id(),
        'posts_per_page' => 1,
        'fields' => 'ids',
    ]);

    if (empty($post_ids)) {
        return new WP_Error('associado_nao_encontrado', 'Nenhum cadastro de associado vinculado a este usuário.', ['status' => 404]);
    }

    $post_id = $post_ids[0];

    return [
        'nome' => get_the_title($post_id),
        'categoria' => get_field('categoria_associado', $post_id),
        'status_pagamento' => get_field('status_pagamento', $post_id),
        'foto' => get_the_post_thumbnail_url($post_id, 'medium'),
    ];
}
