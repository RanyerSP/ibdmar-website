<?php
/**
 * Plugin Name: IBDMar — CPTs, Taxonomias e REST
 * Description: Registra os Custom Post Types, taxonomias, campos ACF e endpoints REST do site headless do IBDMar. Ver IDM/wordpress-data-model.md.
 *
 * 2026-08-31: reconciliado com a versão que rodava em RanyerSP/ibdmar-website
 * (PR #2, `wp-content/mu-plugins/ibdmar-cpts.php`) — este arquivo tinha
 * ficado pra trás e não tinha o CPT `membro_rede` (+ campos), nem
 * `field_pub_link_spotify`, e ainda carregava um rate-limit de login que
 * duplicava (mesma constante) a proteção que o tema já faz em
 * `inc/auth-security.php` desde 26/08 — removido daqui por esse motivo (o
 * endpoint /login, que usava esse rate-limit, também saiu, em 2026-09-29 —
 * ver seção "SENHAS DE APLICATIVO" abaixo). Ver también o PR aberto em
 * RanyerSP/ibdmar-website com a mesma reconciliação + a seção de tradução
 * automática abaixo.
 */

defined('ABSPATH') || exit;

// ============================================================
// CONFIGURAÇÃO — e-mail institucional
// ============================================================

/**
 * Ficam aqui, e não no wp-config.php do servidor, para valer igual no Local,
 * no homolog e na produção sem passo manual em cada um. Cada constante só é
 * criada se ainda não existir: o wp-config.php é lido antes dos mu-plugins,
 * então um define() lá continua mandando (ex.: no Local, para os avisos não
 * irem para a caixa real).
 *
 * IBDMAR_EMAIL_CONTATO: recebe o aviso de cada mensagem nova do Fale Conosco
 * (tema, inc/contact-form.php).
 *
 * IBDMAR_MYMEMORY_EMAIL: vai junto em cada pedido à MyMemory (parâmetro "de")
 * e sobe a cota da tradução automática de 5.000 para 50.000 caracteres por
 * dia. Só é lida dentro de ibdmar_mymemory_traduzir_pedaco(), na hora de
 * traduzir, então basta estar definida aqui.
 *
 * IBDMAR_SMTP_USUARIO: caixa da Hostinger que envia os e-mails do site.
 * A senha dela, IBDMAR_SMTP_SENHA, fica só no wp-config.php do servidor,
 * nunca no repositório. Ver a seção "E-MAIL — envio autenticado" abaixo.
 */
if (!defined('IBDMAR_EMAIL_CONTATO')) {
    define('IBDMAR_EMAIL_CONTATO', 'contato@ibdmar.org');
}
if (!defined('IBDMAR_MYMEMORY_EMAIL')) {
    define('IBDMAR_MYMEMORY_EMAIL', IBDMAR_EMAIL_CONTATO);
}
if (!defined('IBDMAR_SMTP_USUARIO')) {
    define('IBDMAR_SMTP_USUARIO', IBDMAR_EMAIL_CONTATO);
}

// ============================================================
// CONFIGURAÇÃO — editor de arquivos do wp-admin
// ============================================================

/**
 * Desliga o editor de arquivos de tema e de plugin do wp-admin (2026-10-08).
 * Com ele ligado, quem descobrisse a senha de um Administrador podia trocar o
 * PHP do site pelo navegador. Ninguém da equipe usa: o código entra pelo
 * GitHub, e o deploy sobrescreve o tema a cada merge. Instalar e atualizar
 * plugins continua valendo (isso seria o DISALLOW_FILE_MODS). Mesma regra das
 * constantes acima: um define() no wp-config.php continua mandando.
 */
if (!defined('DISALLOW_FILE_EDIT')) {
    define('DISALLOW_FILE_EDIT', true);
}

// ============================================================
// CONFIGURAÇÃO — cookie de idioma do Polylang
// ============================================================

/**
 * Sem o cookie pll_language (2026-10-09). O Polylang gravava esse cookie em
 * toda página, e resposta que grava cookie não entra em cache de página: no
 * teste de 09/10 todas as páginas saíam sem cache (x-hcdn-cache-status:
 * DYNAMIC), e a 20 pedidos por segundo 13% das respostas foram "Erro de banco
 * de dados". O idioma vem do endereço (/en/, /es/, /fr/), e o site não
 * redireciona a página inicial pelo idioma do navegador (conferido em 09/10),
 * então o cookie não muda nada para o visitante. Os mu-plugins carregam antes
 * do Polylang, que lê esta constante ao iniciar. Um define() no wp-config.php
 * continua mandando.
 */
if (!defined('PLL_COOKIE')) {
    define('PLL_COOKIE', false);
}

// ============================================================
// REGRAS DE ENDEREÇO — refeitas uma vez por versão
// ============================================================

/**
 * O WordPress guarda as regras que traduzem um endereço (/en/video/...) em
 * consulta e só as refaz quando alguém salva Configurações → Links
 * permanentes, o que pede Administrador. Em 09/10 o homolog não tinha as
 * regras dos vídeos em inglês, espanhol e francês: /en/video/ e as 12 páginas
 * de vídeo traduzidas davam 404, mas o mesmo vídeo abria por
 * /?video=...&lang=en, e na cópia de teste, com o mesmo código, /en/video/
 * abria.
 *
 * Esta rotina refaz as regras uma vez por valor de IBDMAR_REGRAS_VERSAO, na
 * primeira vez que alguém da equipe (Editor ou Administrador) abre o wp-admin
 * depois do deploy: no wp-admin, como na tela Links permanentes, o Polylang
 * monta as regras com os prefixos de idioma. Para pedir de novo (por exemplo,
 * depois da virada para ibdmar.org), basta trocar a data.
 *
 * Não refazer as regras fora do wp-admin: na cópia de teste, em 09/10,
 * flush_rewrite_rules() chamado numa página do site gerou 464 regras e
 * nenhuma com prefixo de idioma (todo /en/, /es/ e /fr/ deixaria de abrir);
 * pelo wp-admin, 861, com todos os tipos nos três idiomas.
 */
define('IBDMAR_REGRAS_VERSAO', '2026-10-09');

add_action('admin_init', function () {
    if (wp_doing_ajax() || IBDMAR_REGRAS_VERSAO === get_option('ibdmar_regras_versao') || !current_user_can('edit_others_posts')) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('ibdmar_regras_versao', IBDMAR_REGRAS_VERSAO, false);
}, 99);

// ============================================================
// E-MAIL — envio autenticado pela caixa do Instituto
// ============================================================

/**
 * Até 2026-10-08 o site enviava pela função de e-mail do servidor, com o
 * remetente padrão do WordPress (wordpress@ + endereço do site). A mensagem
 * saía pela retransmissão da Hostinger sem a assinatura (DKIM) do ibdmar.org,
 * e o DMARC do domínio reprovava: no teste de 08/10 (redefinição de senha,
 * Gmail), o SPF passou só para srv1198.main-hosting.eu, não havia DKIM e o
 * DMARC deu fail. Só chegava porque o DMARC do ibdmar.org está em p=none.
 *
 * Com IBDMAR_SMTP_SENHA definida no wp-config.php, todo e-mail do site
 * (confirmação de cadastro, esqueci a senha, aviso do Fale Conosco) sai
 * autenticado na caixa IBDMAR_SMTP_USUARIO pelo servidor de envio da
 * Hostinger, que assina com o DKIM do domínio, e o remetente passa a ser essa
 * caixa. Sem a senha, o envio continua como antes.
 *
 * O nome do remetente é sempre "IBDMAR" (2026-10-09), com ou sem a senha:
 * antes aparecia "WordPress" na caixa de entrada de quem recebia.
 *
 * O servidor de envio só aceita remetente igual à caixa autenticada, por isso
 * o From é sempre ela (mesmo que algum envio peça outro). Quem escreveu pelo
 * Fale Conosco continua no Reply-To; nos outros e-mails, se a caixa não for a
 * IBDMAR_EMAIL_CONTATO, a resposta vai para IBDMAR_EMAIL_CONTATO.
 *
 * Se um dia instalarem um plugin de SMTP, esta seção sai.
 */
function ibdmar_smtp_ativo()
{
    return defined('IBDMAR_SMTP_SENHA') && '' !== (string) IBDMAR_SMTP_SENHA && is_email(IBDMAR_SMTP_USUARIO);
}

add_action('phpmailer_init', function ($phpmailer) {
    if (!ibdmar_smtp_ativo()) {
        return;
    }

    $phpmailer->isSMTP();
    $phpmailer->Host = 'smtp.hostinger.com';
    $phpmailer->Port = 465;
    $phpmailer->SMTPSecure = 'ssl';
    $phpmailer->SMTPAuth = true;
    $phpmailer->Username = IBDMAR_SMTP_USUARIO;
    $phpmailer->Password = IBDMAR_SMTP_SENHA;
    // Sem resposta do servidor em 15 s, o envio falha (wp_mail_failed) em vez
    // de segurar quem mandou o formulário pelos 5 minutos padrão.
    $phpmailer->Timeout = 15;
    // Envelope (Return-Path) na mesma caixa: o SPF passa a ser o do ibdmar.org.
    $phpmailer->Sender = IBDMAR_SMTP_USUARIO;

    if (!$phpmailer->getReplyToAddresses() && strtolower(IBDMAR_SMTP_USUARIO) !== strtolower(IBDMAR_EMAIL_CONTATO)) {
        $phpmailer->addReplyTo(IBDMAR_EMAIL_CONTATO);
    }
}, 99);

add_filter('wp_mail_from', function ($email) {
    return ibdmar_smtp_ativo() ? IBDMAR_SMTP_USUARIO : $email;
}, 99);

add_filter('wp_mail_from_name', function () {
    return 'IBDMAR';
}, 99);

// ============================================================
// CORS — libera a REST API pra um frontend em outra origem
// ============================================================

/**
 * Origens que podem ler a REST API de outro domínio, inclusive com login.
 * Já cobre o domínio final (ibdmar.org, com e sem www) e o homolog. O próprio
 * site chamando a própria API (ex.: newsletter.js) é mesma origem e não
 * depende desta lista — o navegador não checa CORS nesse caso. Por isso o
 * Local (ibdmar-local.local) não precisa estar aqui.
 * As portas de dev (5173 Vite, 3000 genérico) facilitam desenvolvimento local.
 *
 * (2026-10-21) As portas de dev só entram fora de produção. Até aqui valiam
 * também no homolog e no domínio final, com Allow-Credentials: qualquer
 * página servida em localhost:3000/5173 na máquina de quem está logado no
 * site (um projeto qualquer de dev, por exemplo) lia a REST API com a sessão
 * dessa pessoa. wp_get_environment_type() vem do WP_ENVIRONMENT_TYPE do
 * wp-config.php; sem ele, o WordPress assume 'production'.
 *
 * (2026-10-21) Também quando o endereço do site termina em ".local", o
 * padrão do Local (by Flywheel) — ibdmar-local.local, na máquina de
 * desenvolvimento. O Local não define WP_ENVIRONMENT_TYPE, e as portas de dev
 * ficavam de fora até alguém lembrar de editar o wp-config.php de lá. ".local"
 * é reservado para a rede local (RFC 6762) e não existe na internet: o
 * homolog e o domínio final nunca caem nesta regra.
 */
$ibdmar_cors_origens = [
    'https://ibdmar.org',
    'https://www.ibdmar.org',
    'https://homolog.ibdmar.org',
];
$ibdmar_cors_host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (in_array(wp_get_environment_type(), ['local', 'development'], true) || '.local' === substr($ibdmar_cors_host, -6)) {
    $ibdmar_cors_origens[] = 'http://localhost:3000';
    $ibdmar_cors_origens[] = 'http://localhost:5173';
}
define('IBDMAR_CORS_ORIGINS', $ibdmar_cors_origens);
unset($ibdmar_cors_origens, $ibdmar_cors_host);

function ibdmar_enviar_headers_cors()
{
    $origin = get_http_origin();

    if ($origin && in_array($origin, IBDMAR_CORS_ORIGINS, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type');
        header('Access-Control-Allow-Credentials: true');
    }

    // A resposta muda conforme o Origin (com ou sem os headers acima), então
    // um cache no meio do caminho precisa separar por Origin. O core já fazia
    // isso; como o filtro do core sai (ver rest_api_init abaixo), fica aqui.
    if (!headers_sent()) {
        header('Vary: Origin', false);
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

// Troca o CORS do core pela whitelist acima. O rest_send_cors_headers() do
// core devolve Access-Control-Allow-Origin com a origem que vier, qualquer uma,
// junto com Allow-Credentials: true.
//
// A prioridade importa: o core só pendura o rest_send_cors_headers no filtro
// dentro de rest_api_default_filters(), que roda em rest_api_init prioridade 10
// (wp-includes/default-filters.php). Até 2026-10-03 isto rodava na prioridade
// 1: o remove_filter vinha antes do add_filter do core, não removia nada, e o
// core seguia ecoando qualquer Origin. Tem que ser maior que 10.
add_action('rest_api_init', function () {
    remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
    add_filter('rest_pre_serve_request', function ($served) {
        ibdmar_enviar_headers_cors();
        return $served;
    });
}, 15);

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
        // 2026-10-02: controle de acesso explícito, igual ao que
        // 'assinante_newsletter' já faz abaixo. 'public' => false esconde o
        // CPT do site e da REST API, mas NÃO governa o /wp-admin/: com
        // 'show_ui' => true o menu "Associados" aparece para qualquer papel
        // com 'edit_posts' (Colaborador e Autor, inclusive), e sem
        // 'map_meta_cap' a permissão de abrir um cadastro específico fica no
        // mapeamento padrão do WordPress em vez de numa regra nossa.
        // 'map_meta_cap' => true faz o WP conferir autoria/capacidade a cada
        // post; 'create_posts' => 'do_not_allow' tira o "+ Adicionar", que
        // nunca deveria existir aqui (um associado só nasce pelo cadastro
        // público, que precisa de um usuário WP vinculado — ver
        // page-cadastro.php e inc/admin-associados.php). Não afeta o painel
        // nem o cadastro: wp_insert_post()/wp_update_post() são chamadas
        // diretas, que não passam por capacidade, e as telas do painel já
        // exigem ibdmar_pode_usar_painel() ('edit_others_posts').
        // 2026-10-03: 'edit_posts' => 'edit_others_posts'. Sem isso o menu
        // "Associados" e a lista com os nomes continuavam abrindo para
        // Colaborador e Autor (o WordPress mostra o menu e a lista para quem
        // tem a capacidade 'edit_posts' do CPT, que por padrão é a
        // 'edit_posts' de todo mundo que escreve). Agora é a mesma regra do
        // painel: Editor e Administrador. 'map_meta_cap' => true continua
        // necessário: com 'capabilities' preenchido o WordPress o deixa
        // false, e aí abrir um cadastro pede a capacidade 'edit_post'
        // literal, que nenhum papel tem (WP_Post_Type::set_props()).
        'capabilities' => [
            'create_posts' => 'do_not_allow',
            'edit_posts' => 'edit_others_posts',
        ],
        'map_meta_cap' => true,
    ]);

    // Adicionado por Claude a pedido do Ranyer, 2026-08-12: o frontend já
    // tem a página "Rede" (instituições parceiras internacionais) pronta,
    // mas não havia CPT nenhum pra isso no backend. Segue o mesmo padrão
    // dos outros CPTs deste arquivo (nada de repeater/gallery, tudo
    // compatível com ACF free). Restaurado aqui na reconciliação de
    // 2026-08-31 — tinha ficado de fora desta cópia (ver header do arquivo).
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
        // (2026-10-21) 'edit_posts' => 'edit_others_posts', pelo mesmo motivo
        // do `associado` acima: sem isso o menu "Assinantes da Newsletter",
        // com o e-mail de cada assinante no título, abria para Colaborador e
        // Autor. Fica só para Editor e Administrador.
        'capabilities' => [
            'create_posts' => 'do_not_allow',
            'edit_posts' => 'edit_others_posts',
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
    // Basta criar os termos uma vez. Até 2026-09-29 isto rodava term_exists()
    // para cada termo da lista em TODA requisição do site (uma ou duas
    // consultas ao banco por termo); a opção marca que já foi feito. Para
    // incluir um termo novo na lista, subir $versao.
    $versao = 1;
    if ((int) get_option('ibdmar_termos_iniciais_versao') >= $versao) {
        return;
    }

    $termos_iniciais = [
        'categoria_noticia' => [
            'Panorama Internacional', 'Radar Acadêmico', 'Panorama Nacional', 'Institucional',
            'Ao Mar!', 'E o Mar com isso?', 'Na Agenda', 'Entre Linhas e Ondas', 'Oceano de Oportunidades',
        ],
        'tipo_publicacao' => ['Podcast', 'Revista', 'Livro'],
        'tipo_video' => ['Palestra', 'Debate', 'Aula Aberta'],
    ];

    $todos_ok = true;
    foreach ($termos_iniciais as $taxonomy => $termos) {
        foreach ($termos as $termo) {
            if (!term_exists($termo, $taxonomy) && is_wp_error(wp_insert_term($termo, $taxonomy))) {
                $todos_ok = false; // tenta de novo na próxima requisição
            }
        }
    }

    if ($todos_ok) {
        update_option('ibdmar_termos_iniciais_versao', $versao);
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

    // Restaurado na reconciliação de 2026-08-31 — não existia nesta cópia
    // (ver header do arquivo), aditivo, não conflita com nada mais aqui.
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
            // 2026-10-09: o CPF é obrigatório só para brasileiros (ver
            // ibdmar_nacionalidades() no tema). Vazio = cadastro anterior,
            // conta como brasileira.
            [
                'key' => 'field_associado_nacionalidade',
                'label' => 'Nacionalidade',
                'name' => 'nacionalidade',
                'type' => 'select',
                'choices' => ['brasileira' => 'Brasileira', 'estrangeira' => 'Outra (CPF não obrigatório)'],
                'default_value' => 'brasileira',
                'instructions' => 'O CPF é obrigatório só para brasileiros.',
            ],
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
// SENHAS DE APLICATIVO "ibdmar-front" (desativadas)
// ============================================================

/**
 * Até 2026-09-29 existia aqui o endpoint público POST /ibdmar/v1/login, do
 * front estático que nunca foi ao ar: recebia usuário e senha e devolvia uma
 * Application Password nova ("ibdmar-front") — credencial que não expira e
 * vale para toda a REST API com as permissões do usuário (de um
 * administrador, inclusive). O tema renderiza tudo no servidor e nada mais o
 * chamava; saiu junto com o GET /ibdmar/v1/associado/me, que só servia a
 * esse front.
 *
 * Tirar o endpoint não invalida as senhas que ele já emitiu. Em vez de
 * apagá-las do banco, este gancho recusa qualquer autenticação feita com uma
 * senha de aplicativo chamada "ibdmar-front". Senhas de aplicativo criadas à
 * mão no perfil do usuário (com outros nomes) continuam funcionando.
 */
add_action('wp_authenticate_application_password_errors', function ($error, $user, $item) {
    if (isset($item['name']) && 'ibdmar-front' === $item['name']) {
        $error->add('ibdmar_front_desativado', 'Esta senha de aplicativo foi desativada.');
    }
}, 10, 3);

// ============================================================
// ENDPOINT: ASSINATURA DE NEWSLETTER
// ============================================================

/**
 * (2026-10-21) Confirmação por e-mail (double opt-in) e prova do
 * consentimento. Até aqui o POST publicava a inscrição na hora, para qualquer
 * endereço: qualquer pessoa inscrevia o e-mail de outra, e nada mostrava quem
 * consentiu, quando, nem com qual Política de Privacidade à frente. Pelo
 * Art. 8º, §2º da LGPD, provar o consentimento é obrigação do IBDMAR (o mesmo
 * motivo do registro de aceite do cadastro, no tema, inc/consentimento.php).
 *
 * Agora:
 *   1. O POST grava a inscrição como 'pending' (na lista do wp-admin sai
 *      "— Pendente", e a coluna "Confirmação" diz desde quando), com a prova
 *      do consentimento na meta 'consentimento' (hora, IP, navegador, idioma
 *      e versão da Política de Privacidade, ver
 *      ibdmar_newsletter_registro_consentimento()) e o hash de um token novo.
 *   2. Manda para o endereço um link que vale IBDMAR_NEWSLETTER_VALIDADE,
 *      depois de responder (ver ibdmar_newsletter_enviar_fila()).
 *   3. O link abre uma página com o botão "Confirmar inscrição"; o botão
 *      publica a inscrição, grava a meta 'confirmacao' (hora e IP) e leva à
 *      página inicial no idioma da inscrição com
 *      ?ibdmar_newsletter=confirmada, ou =invalida se o link não vale mais
 *      (ver ibdmar_confirmar_newsletter()).
 *   4. A limpeza diária apaga de vez a inscrição que ficou pendente por mais
 *      de IBDMAR_NEWSLETTER_LIMPEZA desde o último e-mail.
 *   5. (2026-10-29) Cada newsletter leva um link de descadastro (ver
 *      ibdmar_newsletter_descadastro_url() e ibdmar_newsletter_descadastrar()):
 *      a inscrição vira 'draft' com a meta 'descadastro' (hora e IP). Pedir
 *      de novo pelo rodapé reaproveita o mesmo post: o pedido fica em
 *      'pedido_pendente' e só vale depois de confirmado pelo e-mail, quando
 *      o registro anterior vai para 'historico_consentimento'.
 *
 * Inscrito é só quem está 'publish'. A pendente não recebe a newsletter, mas
 * é dado pessoal do mesmo jeito: a exportação e a exclusão de dados do tema
 * (inc/privacidade.php) já buscam em todos os status. A descadastrada
 * ('draft' com 'descadastro') também.
 *
 * As inscrições publicadas antes desta data não têm 'consentimento' nem
 * 'confirmacao'; a coluna mostra "Sem confirmação registrada".
 */
define('IBDMAR_NEWSLETTER_VALIDADE', 7 * DAY_IN_SECONDS);
define('IBDMAR_NEWSLETTER_LIMPEZA', 30 * DAY_IN_SECONDS);
// Intervalo mínimo entre dois e-mails de confirmação para o mesmo endereço,
// para o formulário não virar um jeito de encher a caixa de alguém (o limite
// por IP continua valendo antes disto). Mesmo intervalo do reenvio da
// confirmação do cadastro (IBDMAR_EMAIL_REENVIO_INTERVALO, no tema).
define('IBDMAR_NEWSLETTER_REENVIO_INTERVALO', 15 * MINUTE_IN_SECONDS);

add_action('rest_api_init', function () {
    register_rest_route('ibdmar/v1', '/newsletter', [
        'methods' => 'POST',
        'callback' => 'ibdmar_assinar_newsletter',
        'permission_callback' => '__return_true',
        'args' => [
            'email' => ['required' => true, 'type' => 'string'],
            'nome' => ['required' => false, 'type' => 'string', 'default' => ''],
            'lang' => ['required' => false, 'type' => 'string', 'default' => 'pt'],
        ],
    ]);
});

function ibdmar_assinar_newsletter(WP_REST_Request $request)
{
    // Até 10 pedidos por hora a partir do mesmo IP, com os contadores do tema
    // (seção 3 de inc/auth-security.php — mesma dependência do tema que o
    // rate-limit de login já tinha, ver cabeçalho deste arquivo). Sem o tema
    // ativo, o endpoint segue funcionando, só sem o limite.
    if (function_exists('ibdmar_limite_atingido')) {
        if (ibdmar_limite_atingido('newsletter', 10)) {
            return new WP_Error('limite_excedido', 'Muitas tentativas. Tente de novo mais tarde.', ['status' => 429]);
        }
        ibdmar_limite_registrar('newsletter', HOUR_IN_SECONDS);
    }

    // strtolower antes do dedupe: "Fulano@x.com" e "fulano@x.com" são o mesmo
    // endereço, mas o match de título do get_posts abaixo é exato/case-sensitive.
    $email = strtolower(sanitize_email($request->get_param('email')));
    $nome = sanitize_text_field($request->get_param('nome'));
    $lang = sanitize_text_field($request->get_param('lang'));

    if (!is_email($email)) {
        return new WP_Error('email_invalido', 'E-mail inválido.', ['status' => 400]);
    }

    if (function_exists('pll_languages_list') && !in_array($lang, pll_languages_list(), true)) {
        $lang = 'pt';
    }

    // (2026-10-21) Também as pendentes, que ainda esperam a confirmação. Se
    // houver as duas (dois pedidos no mesmo instante, um deles já
    // confirmado), vale a confirmada.
    // (2026-10-29) E as em rascunho (descadastradas pelo link da newsletter,
    // ver ibdmar_newsletter_descadastrar(), ou tiradas pela equipe), por
    // último na ordem: o pedido reaproveita o mesmo post. Um post só por
    // endereço é o que faz o link de descadastro de uma newsletter antiga
    // continuar valendo depois de uma nova inscrição (o link leva o ID do
    // post): com um post novo a cada inscrição, quem clicasse num e-mail
    // antigo cancelaria a inscrição velha e seguiria recebendo pela nova.
    // Lixeira fica de fora: foi a equipe que tirou, e o pedido cria outro.
    // (2026-10-29, revisão) A busca ignora maiúsculas
    // (ibdmar_newsletter_posts_do_email()): o título é comparado exato, e o
    // resultado dependia da collation do banco.
    $existentes = ibdmar_newsletter_posts_do_email($email, ['publish', 'pending', 'draft']);
    $confirmadas = wp_list_filter($existentes, ['post_status' => 'publish']);
    $pendentes = wp_list_filter($existentes, ['post_status' => 'pending']);
    $existente = $confirmadas ? reset($confirmadas) : ($pendentes ? reset($pendentes) : ($existentes[0] ?? null));

    if ($existente && 'publish' === $existente->post_status) {
        // Já inscrito: responde igual a uma inscrição nova. Até 2026-09-29
        // respondia 409 "Este e-mail já está inscrito", o que deixava qualquer
        // um descobrir se um endereço assina a newsletter. (2026-10-21) E não
        // manda e-mail nenhum: a inscrição já está confirmada.
        return ['success' => true];
    }

    if ($existente) {
        // (2026-10-21) Pendente: pediu de novo (o primeiro e-mail não chegou,
        // ou o link venceu). Vai um link novo, que derruba o anterior, no
        // máximo um a cada IBDMAR_NEWSLETTER_REENVIO_INTERVALO. Dentro do
        // intervalo, a resposta é a mesma, sem e-mail.
        if (get_transient('ibdmar_newsletter_reenvio_' . $existente->ID)) {
            return ['success' => true];
        }
        $post_id = $existente->ID;

        // (2026-10-29, revisão) Em rascunho: o pedido novo fica à parte, na
        // meta 'pedido_pendente' (nome, idioma e a prova do consentimento
        // deste pedido), e o post continua 'draft', com o nome, o idioma, o
        // consentimento, a confirmação e o descadastro de antes intactos.
        // Qualquer um digita um e-mail no rodapé: um pedido que ninguém
        // confirmou não pode reescrever o registro de quem é dono do
        // endereço (a prova do consentimento e da revogação, LGPD Art. 8º).
        // Só a confirmação pelo link (ibdmar_confirmar_newsletter()) aplica o
        // pedido, e aí o que havia antes vai para 'historico_consentimento'.
        // Sem confirmação, a limpeza diária tira o pedido e o post fica como
        // estava (ibdmar_limpar_newsletter_pendente()). O mesmo para uma
        // pendente que já foi confirmada um dia (a equipe a pôs em 'pending'
        // à mão): o registro dela também é prova de consentimento.
        if ('draft' === $existente->post_status
            || get_post_meta($post_id, 'confirmacao', true)
            || get_post_meta($post_id, 'descadastro', true)) {
            update_post_meta($post_id, 'pedido_pendente', wp_slash([
                'nome' => $nome,
                'idioma' => $lang,
                'consentimento' => ibdmar_newsletter_registro_consentimento($lang),
            ]));
            ibdmar_newsletter_agendar_confirmacao($post_id, $email);

            return ['success' => true];
        }

        update_post_meta($post_id, 'nome', wp_slash($nome));
        update_post_meta($post_id, 'idioma', $lang);
    } else {
        // (2026-10-21) wp_slash(): wp_insert_post() e o meta_input tiram uma
        // camada de barras do que recebem (esperam dados no formato de $_POST).
        // Sem isso, um nome com "\" perdia a barra.
        // (2026-10-21) 'pending' até a confirmação, e com a post_date_gmt
        // explícita: num post 'pending' sem ela o WordPress grava
        // 0000-00-00, e a exportação da Minha Área (tema,
        // ibdmar_privacidade_registro_da_conta()) compara essa data.
        $agora_gmt = current_time('mysql', true);
        $post_id = wp_insert_post(wp_slash([
            'post_type' => 'assinante_newsletter',
            'post_title' => $email,
            'post_status' => 'pending',
            'post_date' => get_date_from_gmt($agora_gmt),
            'post_date_gmt' => $agora_gmt,
            'meta_input' => [
                'email' => $email,
                // O formulário do rodapé sempre pediu o nome, mas até 2026-09-29
                // o script não o enviava e ele se perdia.
                'nome' => $nome,
                'idioma' => $lang,
                'data_inscricao' => current_time('mysql'),
            ],
        ]), true);

        if (is_wp_error($post_id)) {
            return new WP_Error('erro_ao_salvar', 'Não foi possível salvar a inscrição.', ['status' => 500]);
        }
    }

    // A prova vale para o pedido cujo link vai no e-mail: num reenvio, ela é
    // regravada junto com o link novo.
    update_post_meta($post_id, 'consentimento', wp_slash(ibdmar_newsletter_registro_consentimento($lang)));

    // (2026-10-21, revisão) O e-mail sai depois que a resposta foi embora
    // (ver ibdmar_newsletter_enviar_fila()), e a resposta é a mesma em todos
    // os casos. Antes, só a inscrição nova ou pendente esperava o servidor de
    // e-mail (segundos) e só ela podia voltar com erro 500 se o envio
    // falhasse: pelo tempo ou pelo erro, quem testasse endereços sabia quais
    // já estavam confirmados. Falha de envio vai para o error_log.
    ibdmar_newsletter_agendar_confirmacao($post_id, $email);

    return ['success' => true];
}

/**
 * (2026-10-21) IP de quem fez o pedido: o ibdmar_client_ip() do tema
 * (inc/auth-security.php, que lê só REMOTE_ADDR — ver lá por quê), ou o
 * mesmo cálculo se o tema não estiver ativo. Só é chamada dentro de ganchos,
 * quando o tema já carregou (os mu-plugins carregam antes dele).
 */
function ibdmar_newsletter_ip()
{
    if (function_exists('ibdmar_client_ip')) {
        return ibdmar_client_ip();
    }

    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';

    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'desconhecido';
}

/**
 * (2026-10-21) Prova do consentimento de uma inscrição, no mesmo formato do
 * registro de aceite do cadastro (ibdmar_registrar_aceite(), no tema
 * inc/consentimento.php: data, data_gmt, idioma, ip, origem, documentos),
 * mais o navegador. A função do tema em si não serve, porque grava no
 * usuário, e a newsletter não tem conta; as que ela usa para achar a
 * Política de Privacidade no idioma da inscrição (ibdmar_aceite_pagina()) e a
 * revisão com o texto aceito (ibdmar_aceite_revisao()) são reaproveitadas.
 * Sem o tema, fica a página portuguesa e o md5 do texto, sem a revisão.
 *
 * Só a Política de Privacidade: é o que o checkbox do rodapé ("Li e aceito a
 * Política de Privacidade", footer.php) cobre.
 */
function ibdmar_newsletter_registro_consentimento($lang)
{
    $slug = 'politica-de-privacidade';
    $pagina = function_exists('ibdmar_aceite_pagina') ? ibdmar_aceite_pagina($slug, $lang) : get_page_by_path($slug);

    $documento = [
        'titulo' => $pagina ? get_the_title($pagina) : __('Política de Privacidade', 'ibdmar'),
        'id' => $pagina ? (int) $pagina->ID : 0,
        'versao' => $pagina ? $pagina->post_modified : '',
    ];
    if ($pagina) {
        $documento['idioma'] = function_exists('pll_get_post_language') ? (string) pll_get_post_language($pagina->ID) : '';
        $documento['md5'] = md5((string) $pagina->post_content);
        $documento['revisao'] = function_exists('ibdmar_aceite_revisao') ? ibdmar_aceite_revisao($pagina) : 0;
    }

    // Até 255 bytes: basta para identificar o navegador, e o cabeçalho vem de
    // quem faz o pedido, do tamanho que ele quiser. (2026-10-21, revisão)
    // mb_strcut() e não substr(): o corte no meio de uma letra acentuada
    // deixava UTF-8 inválido, e o banco recusava a meta inteira (a prova do
    // consentimento não era gravada). Sem mbstring, o mb_substr() do
    // WordPress corta por letra.
    $navegador = sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT'] ?? ''));
    $navegador = function_exists('mb_strcut') ? mb_strcut($navegador, 0, 255, 'UTF-8') : mb_substr($navegador, 0, 255);

    return [
        'data' => current_time('mysql'),
        'data_gmt' => current_time('mysql', true),
        'idioma' => $lang,
        'ip' => ibdmar_newsletter_ip(),
        'navegador' => $navegador,
        'origem' => 'newsletter',
        'documentos' => [$slug => $documento],
    ];
}

/**
 * (2026-10-21) Locale do WordPress (en_US, fr_FR...) de um idioma do
 * Polylang pelo slug (en, fr...). Vazio sem Polylang ou slug desconhecido.
 */
function ibdmar_newsletter_locale($slug)
{
    if ('' === $slug || !function_exists('pll_languages_list')) {
        return '';
    }
    $slugs = pll_languages_list(['fields' => 'slug']);
    $locales = pll_languages_list(['fields' => 'locale']);
    $i = array_search($slug, (array) $slugs, true);

    return false === $i || empty($locales[$i]) ? '' : (string) $locales[$i];
}

/**
 * (2026-10-21) Gera um token novo para a inscrição (o anterior deixa de
 * valer), guarda só o hash dele e a hora, e manda o link de confirmação.
 * Mesmo esquema e mesmo estilo de e-mail (texto simples) da confirmação do
 * cadastro (ibdmar_iniciar_verificacao_email(), no tema). Devolve false se o
 * wp_mail() falhou.
 *
 * (2026-10-21, revisão) O link aponta para a página inicial no idioma da
 * inscrição (ibdmar_newsletter_inicio()): a página de confirmação (ver
 * ibdmar_newsletter_pagina_confirmar()) sai no idioma do endereço.
 */
function ibdmar_newsletter_enviar_confirmacao($post_id, $email)
{
    $token = wp_generate_password(32, false);
    update_post_meta($post_id, '_ibdmar_newsletter_token', wp_hash($token));
    update_post_meta($post_id, '_ibdmar_newsletter_token_em', time());

    $link = add_query_arg(
        [
            'ibdmar_confirmar_newsletter' => rawurlencode($token),
            'id' => (int) $post_id,
        ],
        ibdmar_newsletter_inicio((string) ibdmar_newsletter_idioma_pedido($post_id))
    );

    // (2026-10-21) No idioma em que a pessoa se inscreveu. Na API REST o tema
    // ainda não carregou as traduções (ibdmar_load_textdomain() roda no
    // gancho 'wp', que a API não dispara), então o e-mail saía sempre em
    // português: aqui troca o idioma e carrega o .mo do tema só para montar a
    // mensagem, e desfaz em seguida.
    $locale = ibdmar_newsletter_locale((string) ibdmar_newsletter_idioma_pedido($post_id));
    $trocou = $locale && function_exists('switch_to_locale') && switch_to_locale($locale);
    unload_textdomain('ibdmar');
    if ($locale) {
        load_textdomain('ibdmar', get_template_directory() . '/languages/' . $locale . '.mo');
    }

    $assunto = __('Confirme sua inscrição na newsletter — IBDMAR', 'ibdmar');
    $corpo = sprintf(
        /* translators: 1: link de confirmação, 2: número de dias que o link vale */
        __("Olá,\n\nRecebemos um pedido para inscrever este e-mail na IBDMAR à Proa, a newsletter do Instituto Brasileiro de Direito do Mar. Para confirmar, clique no link abaixo (ele vale por %2\$d dias):\n\n%1\$s\n\nSe você não fez este pedido, ignore esta mensagem: sem a confirmação, este e-mail não entra na lista.", 'ibdmar'),
        esc_url_raw($link),
        (int) (IBDMAR_NEWSLETTER_VALIDADE / DAY_IN_SECONDS)
    );

    unload_textdomain('ibdmar');
    if ($trocou) {
        restore_previous_locale();
    }

    return (bool) wp_mail($email, $assunto, $corpo);
}

/**
 * (2026-10-21, revisão) Página inicial no idioma $idioma (slug do Polylang),
 * ou a do idioma padrão sem Polylang ou com idioma desconhecido.
 */
function ibdmar_newsletter_inicio($idioma)
{
    if (function_exists('pll_home_url') && function_exists('pll_languages_list') && in_array($idioma, pll_languages_list(), true)) {
        return pll_home_url($idioma);
    }

    return home_url('/');
}

/**
 * (2026-10-21, revisão) Põe o e-mail de confirmação na fila do fim do pedido
 * (ibdmar_newsletter_enviar_fila()). O intervalo de reenvio começa a contar
 * aqui, e não depois do envio: dois pedidos seguidos não mandam dois e-mails.
 */
function ibdmar_newsletter_agendar_confirmacao($post_id, $email)
{
    set_transient('ibdmar_newsletter_reenvio_' . (int) $post_id, 1, IBDMAR_NEWSLETTER_REENVIO_INTERVALO);
    $GLOBALS['ibdmar_newsletter_fila'][(int) $post_id] = $email;
}

/**
 * (2026-10-21, revisão) Manda os e-mails da fila no fim do pedido, depois de
 * entregar a resposta: fastcgi_finish_request() (PHP-FPM) ou
 * litespeed_finish_request() (LiteSpeed, o servidor da Hostinger) fecham a
 * conexão com o navegador, e o PHP segue para falar com o servidor de e-mail
 * (até 15 s, ver phpmailer_init no topo do arquivo) sem ninguém esperando.
 * Sem nenhuma das duas (o servidor embutido do PHP, por exemplo), o envio
 * acontece ali mesmo, como antes. Pelo WP-Cron, não: ele só roda numa visita
 * seguinte (ou, com DISABLE_WP_CRON, quando o cron do servidor chamar), e o
 * link podia demorar a chegar para quem acabou de pedir.
 *
 * Prioridade 1000: depois do wp_ob_end_flush_all() do WordPress (1), que
 * esvazia os buffers de saída. Envio que falhou vai para o error_log e libera
 * o intervalo de reenvio, para um novo pedido tentar de novo na hora.
 */
add_action('shutdown', 'ibdmar_newsletter_enviar_fila', 1000);

function ibdmar_newsletter_enviar_fila()
{
    $fila = $GLOBALS['ibdmar_newsletter_fila'] ?? [];
    $GLOBALS['ibdmar_newsletter_fila'] = [];
    if (!$fila) {
        return;
    }

    ignore_user_abort(true);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    }

    foreach ($fila as $post_id => $email) {
        if (!ibdmar_newsletter_enviar_confirmacao($post_id, $email)) {
            delete_transient('ibdmar_newsletter_reenvio_' . (int) $post_id);
            error_log("IBDMar: falha ao enviar o e-mail de confirmação da newsletter (inscrição {$post_id}).");
        }
    }
}

/**
 * (2026-10-21) Clique no link de confirmação
 * (/?ibdmar_confirmar_newsletter=<token>&id=<post>). Em template_redirect,
 * para o Polylang já ter montado os endereços por idioma (pll_home_url()) e o
 * tema já ter carregado as traduções (ibdmar_load_textdomain(), no gancho
 * 'wp', que roda antes), e na prioridade 1, antes do redirect_canonical() do
 * WordPress (10).
 *
 * (2026-10-21, revisão) Abrir o link (GET) não confirma mais nada: mostra uma
 * página com o botão "Confirmar inscrição", e só o envio desse botão (POST,
 * com o mesmo token e id) publica a inscrição. Os filtros de e-mail das
 * empresas (Safe Links da Microsoft, Proofpoint...) abrem cada link da
 * mensagem antes da pessoa, e com o GET confirmando, qualquer inscrição feita
 * com o e-mail de outra pessoa numa empresa assim se confirmava sozinha — e a
 * prova gravada era o IP do filtro. Sem formulário de nonce: o segredo é o
 * próprio token.
 *
 * Link certo e no prazo: GET mostra a página, POST publica e grava
 * 'confirmacao'. O hash do token fica depois da confirmação, de propósito: um
 * segundo clique no mesmo link cai de novo em "confirmada", e não em
 * "inválida". Link errado, vencido, de inscrição apagada ou de uma pendente
 * que recebeu link mais novo: "invalida" — pedir de novo pelo rodapé manda
 * outro link.
 *
 * (2026-10-21, revisão) O idioma da inscrição só decide o destino quando o
 * token confere. Com token errado, o destino é a página inicial no idioma do
 * próprio endereço aberto: antes, ir para /en/ ou /fr/ dizia, a quem
 * testasse IDs com qualquer token, quais eram inscrições e em que idioma.
 */
add_action('template_redirect', 'ibdmar_confirmar_newsletter', 1);

function ibdmar_confirmar_newsletter()
{
    $por_post = 'POST' === ($_SERVER['REQUEST_METHOD'] ?? '') && isset($_POST['ibdmar_confirmar_newsletter']);
    if (!$por_post && !isset($_GET['ibdmar_confirmar_newsletter'])) {
        return;
    }
    $dados = $por_post ? $_POST : $_GET;

    $token = sanitize_text_field(wp_unslash($dados['ibdmar_confirmar_newsletter']));
    $post = get_post(absint($dados['id'] ?? 0));
    if ($post && 'assinante_newsletter' !== $post->post_type) {
        $post = null;
    }

    $hash = $post ? (string) get_post_meta($post->ID, '_ibdmar_newsletter_token', true) : '';
    $token_confere = '' !== $token && '' !== $hash && hash_equals($hash, wp_hash($token));

    // Nenhum cache guarda esta resposta: cada link tem de chegar ao PHP.
    nocache_headers();

    if ($token_confere && 'publish' === $post->post_status) {
        ibdmar_newsletter_redirecionar('confirmada', (string) get_post_meta($post->ID, 'idioma', true));
    }

    // (2026-10-29, revisão) Ou um rascunho com pedido novo à espera
    // ('pedido_pendente', ver ibdmar_assinar_newsletter()).
    $pedido = get_post_meta($post ? $post->ID : 0, 'pedido_pendente', true);
    $aguardando = $post && ('pending' === $post->post_status || ('draft' === $post->post_status && is_array($pedido) && $pedido));
    $no_prazo = $token_confere
        && $aguardando
        && time() - (int) get_post_meta($post->ID, '_ibdmar_newsletter_token_em', true) <= IBDMAR_NEWSLETTER_VALIDADE;
    if (!$no_prazo) {
        ibdmar_newsletter_redirecionar('invalida', function_exists('pll_current_language') ? (string) pll_current_language() : '');
    }

    if (!$por_post) {
        ibdmar_newsletter_pagina_confirmar($post, $token);
        exit;
    }

    // (2026-10-29, revisão) Pedido novo de um rascunho: o que valia antes
    // (nome, idioma, consentimento, confirmação, descadastro) vai para o
    // histórico, e só então o pedido passa a valer. A meta 'descadastro'
    // sai do registro vivo: com ela, o filtro abaixo
    // (ibdmar_newsletter_bloquear_republicar()) barraria esta inscrição no
    // wp-admin, e a coluna diria "Descadastrado".
    if (is_array($pedido) && $pedido) {
        ibdmar_newsletter_arquivar_consentimento($post->ID);
        update_post_meta($post->ID, 'nome', wp_slash((string) ($pedido['nome'] ?? '')));
        update_post_meta($post->ID, 'idioma', (string) ($pedido['idioma'] ?? ''));
        update_post_meta($post->ID, 'consentimento', wp_slash((array) ($pedido['consentimento'] ?? [])));
        delete_post_meta($post->ID, 'descadastro');
        delete_post_meta($post->ID, 'pedido_pendente');
    }

    update_post_meta($post->ID, 'confirmacao', [
        'data' => current_time('mysql'),
        'data_gmt' => current_time('mysql', true),
        'ip' => ibdmar_newsletter_ip(),
    ]);
    // wp_publish_post() grava o status direto no banco, sem passar pelo
    // filtro wp_insert_post_data: a confirmação pelo link é o único caminho
    // que publica uma inscrição descadastrada.
    wp_publish_post($post);

    ibdmar_newsletter_redirecionar('confirmada', (string) get_post_meta($post->ID, 'idioma', true));
}

/**
 * (2026-10-29, revisão) Idioma do pedido que espera confirmação: o do
 * 'pedido_pendente' de um rascunho que pediu de novo, ou a meta 'idioma'.
 * É o idioma do e-mail de confirmação, do link e da página que ele abre.
 */
function ibdmar_newsletter_idioma_pedido($post_id)
{
    $pedido = get_post_meta($post_id, 'pedido_pendente', true);
    if (is_array($pedido) && !empty($pedido['idioma'])) {
        return (string) $pedido['idioma'];
    }

    return (string) get_post_meta($post_id, 'idioma', true);
}

/**
 * (2026-10-29, revisão) Guarda em 'historico_consentimento' (lista, do mais
 * antigo para o mais novo) o registro que está para ser substituído por um
 * pedido novo confirmado: nome, idioma, consentimento, confirmação e
 * descadastro, com a hora em que foi arquivado. A exportação de dados do
 * tema (inc/privacidade.php) mostra o histórico.
 */
function ibdmar_newsletter_arquivar_consentimento($post_id)
{
    $registro = ['arquivado_gmt' => current_time('mysql', true)];
    foreach (['nome', 'idioma', 'data_inscricao', 'consentimento', 'confirmacao', 'descadastro'] as $chave) {
        $valor = get_post_meta($post_id, $chave, true);
        if ('' !== $valor && [] !== $valor && null !== $valor) {
            $registro[$chave] = $valor;
        }
    }
    $historico = get_post_meta($post_id, 'historico_consentimento', true);
    $historico = is_array($historico) ? $historico : [];
    $historico[] = $registro;
    update_post_meta($post_id, 'historico_consentimento', wp_slash($historico));
}

/** Leva à página inicial no $idioma com ?ibdmar_newsletter=$aviso (o aviso sai em front-page.php, no tema). */
function ibdmar_newsletter_redirecionar($aviso, $idioma)
{
    wp_safe_redirect(add_query_arg('ibdmar_newsletter', $aviso, ibdmar_newsletter_inicio($idioma)), 303);
    exit;
}

/**
 * (2026-10-21, revisão) A página do GET: cabeçalho e rodapé do site, o
 * endereço que vai ser inscrito e o botão que confirma (POST para a página
 * inicial do idioma da inscrição, de novo com token e id). Fora dos
 * buscadores e de qualquer cache.
 */
function ibdmar_newsletter_pagina_confirmar($post, $token)
{
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    add_filter('wp_robots', 'wp_robots_no_robots');
    add_filter('pre_get_document_title', function () {
        return __('Confirmar inscrição na newsletter', 'ibdmar') . ' – IBDMAR';
    });

    get_header();
    ?>
    <section class="ibdmar-container" style="padding-block: var(--sp-48);">
        <h1><?php esc_html_e('Confirmar inscrição na newsletter', 'ibdmar'); ?></h1>
        <p>
            <?php
            printf(
                /* translators: %s: e-mail que vai ser inscrito */
                esc_html__('Falta um passo para %s receber a IBDMAR à Proa, a newsletter do Instituto Brasileiro de Direito do Mar: clique no botão abaixo.', 'ibdmar'),
                '<strong>' . esc_html($post->post_title) . '</strong>'
            );
            ?>
        </p>
        <form method="post" action="<?php echo esc_url(ibdmar_newsletter_inicio((string) ibdmar_newsletter_idioma_pedido($post->ID))); ?>">
            <input type="hidden" name="ibdmar_confirmar_newsletter" value="<?php echo esc_attr($token); ?>">
            <input type="hidden" name="id" value="<?php echo (int) $post->ID; ?>">
            <button type="submit" class="ibdmar-btn ibdmar-btn--primary"><?php esc_html_e('Confirmar inscrição', 'ibdmar'); ?></button>
        </form>
        <p><?php esc_html_e('Se você não pediu esta inscrição, feche esta página: sem a confirmação, o e-mail não entra na lista.', 'ibdmar'); ?></p>
    </section>
    <?php
    get_footer();
}

/**
 * (2026-10-29) E-mail de uma inscrição: a meta 'email' (gravada sempre em
 * minúsculas, ver ibdmar_assinar_newsletter()) ou, sem ela, o título, que é
 * o mesmo endereço.
 */
function ibdmar_newsletter_email($post)
{
    $post = get_post($post);
    if (!$post) {
        return '';
    }
    $email = (string) get_post_meta($post->ID, 'email', true);

    return strtolower('' !== $email ? $email : $post->post_title);
}

/**
 * (2026-10-29, revisão) Inscrições de um endereço, sem diferença de
 * maiúsculas, pela meta 'email' ou pelo título (inscrições antigas podem ter
 * só um dos dois, e com maiúsculas). As mais novas primeiro.
 *
 * @param string   $email  Endereço.
 * @param string[] $status Status aceitos.
 * @return WP_Post[]
 */
function ibdmar_newsletter_posts_do_email($email, $status)
{
    global $wpdb;

    $email = strtolower(trim((string) $email));
    $status = array_values(array_filter((array) $status, 'is_string'));
    if ('' === $email || !$status) {
        return [];
    }

    $marcadores = implode(', ', array_fill(0, count($status), '%s'));
    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- os marcadores são só "%s" repetidos.
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT DISTINCT p.ID FROM {$wpdb->posts} p
         LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = 'email'
         WHERE p.post_type = 'assinante_newsletter' AND p.post_status IN ($marcadores)
           AND (LOWER(p.post_title) = %s OR LOWER(m.meta_value) = %s)
         ORDER BY p.post_date_gmt DESC, p.ID DESC",
        array_merge($status, [$email, $email])
    ));

    return array_values(array_filter(array_map('get_post', $ids)));
}

/**
 * (2026-10-29) Token do link de descadastro: os 32 primeiros caracteres do
 * HMAC-SHA256 de "<id>|<e-mail em minúsculas>" com o sal 'auth' do
 * wp-config.php. Não fica gravado em lugar nenhum: é recalculado para
 * conferir. Diferente do token da confirmação, não vence: o link vai em
 * cada newsletter, e descadastro que para de funcionar é o que a LGPD
 * (Art. 8º, §5º: revogação por "procedimento gratuito e facilitado") e os
 * provedores (Gmail e Yahoo pedem descadastro em um clique a quem envia em
 * volume) não aceitam. Trocar o AUTH_SALT derruba os links já enviados; a
 * newsletter seguinte leva links novos.
 */
function ibdmar_newsletter_descadastro_token($post_id, $email)
{
    return substr(hash_hmac('sha256', (int) $post_id . '|' . strtolower((string) $email), wp_salt('auth')), 0, 32);
}

/**
 * (2026-10-29) Link de descadastro de uma inscrição, para o rodapé da
 * newsletter e o cabeçalho List-Unsubscribe (tema, inc/newsletter-envio.php).
 * A base é a página inicial no idioma da inscrição
 * (ibdmar_newsletter_inicio(), a mesma do link de confirmação): o Polylang
 * tira o idioma do endereço, e a página do descadastro sai no idioma da
 * pessoa, com cabeçalho e rodapé do site nesse idioma. Em português é o
 * home_url('/?ibdmar_descadastrar=<id>&t=<token>'). Vazio se o post não é
 * uma inscrição.
 */
function ibdmar_newsletter_descadastro_url($post_id)
{
    $post = get_post($post_id);
    if (!$post || 'assinante_newsletter' !== $post->post_type) {
        return '';
    }

    return add_query_arg(
        [
            'ibdmar_descadastrar' => (int) $post->ID,
            't' => ibdmar_newsletter_descadastro_token($post->ID, ibdmar_newsletter_email($post)),
        ],
        ibdmar_newsletter_inicio((string) get_post_meta($post->ID, 'idioma', true))
    );
}

/**
 * (2026-10-29) Link de descadastro (/?ibdmar_descadastrar=<id>&t=<token>).
 * Mesmo esquema da confirmação (ibdmar_confirmar_newsletter()): em
 * template_redirect, prioridade 1, e fora de qualquer cache.
 *
 *   - GET mostra uma página com o botão "Cancelar inscrição" e não muda
 *     nada: os filtros de e-mail das empresas abrem cada link da mensagem
 *     antes da pessoa (ver o comentário da confirmação), e com o GET
 *     descadastrando, a newsletter de quem trabalha numa empresa assim se
 *     cancelaria sozinha.
 *   - POST no mesmo endereço descadastra: o botão da página e o
 *     "Cancelar inscrição" que o Gmail, o Yahoo e a Apple mostram ao lado do
 *     remetente, que manda um POST com o corpo List-Unsubscribe=One-Click
 *     (RFC 8058, ver o cabeçalho List-Unsubscribe-Post da newsletter). Sem
 *     nonce, de propósito: o provedor não tem sessão no site, e o segredo é
 *     o próprio token.
 *
 * Descadastrar = status 'draft' + meta 'descadastro' (data, data_gmt, ip,
 * origem 'pagina' ou 'one-click'), e o token de confirmação some. Por que
 * 'draft' e não a lixeira:
 *   - a lixeira se esvazia sozinha (EMPTY_TRASH_DAYS, 30 dias) e levaria o
 *     registro de que a pessoa revogou o consentimento, que é a prova de que
 *     o pedido foi atendido; a exclusão de dados (tema, inc/privacidade.php)
 *     continua apagando tudo quando a pessoa pede;
 *   - o rascunho aparece na lista do wp-admin com "Descadastrado em …" na
 *     coluna Confirmação, e não escondido na lixeira;
 *   - só 'publish' recebe a newsletter, e o envio confere o status na hora
 *     de mandar cada e-mail (ibdmar_newsletter_envio_processar(), no tema);
 *   - não volta a 'publish' por engano: o "Publicar" do wp-admin num
 *     descadastrado é barrado (ibdmar_newsletter_bloquear_republicar(),
 *     logo abaixo), o link de confirmação antigo dá "inválido" (o token
 *     sumiu), e um novo pedido pelo rodapé fica à parte, em
 *     'pedido_pendente', até ser confirmado pelo e-mail
 *     (ibdmar_assinar_newsletter()).
 *
 * (2026-10-29, revisão) O POST descadastra todas as inscrições do mesmo
 * endereço (ibdmar_newsletter_descadastrar_email()).
 *
 * Token errado, inscrição apagada ou que não existe: a mesma mensagem
 * genérica, que não diz se o ID existe.
 */
add_action('template_redirect', 'ibdmar_newsletter_descadastrar', 1);

function ibdmar_newsletter_descadastrar()
{
    if (!isset($_GET['ibdmar_descadastrar'])) {
        return;
    }

    // Nenhum cache guarda esta resposta: cada link tem de chegar ao PHP.
    nocache_headers();
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    do_action('litespeed_control_set_nocache', 'ibdmar: descadastro da newsletter');

    $post = get_post(absint($_GET['ibdmar_descadastrar']));
    if ($post && 'assinante_newsletter' !== $post->post_type) {
        $post = null;
    }
    $token = sanitize_text_field(wp_unslash($_GET['t'] ?? ''));
    $token_confere = $post && '' !== $token
        && hash_equals(ibdmar_newsletter_descadastro_token($post->ID, ibdmar_newsletter_email($post)), $token);

    if (!$token_confere) {
        ibdmar_newsletter_pagina_descadastro('invalido', null);
        exit;
    }

    $por_post = 'POST' === ($_SERVER['REQUEST_METHOD'] ?? '');
    $descadastrada = 'draft' === $post->post_status && get_post_meta($post->ID, 'descadastro', true);

    if ($por_post) {
        $um_clique = isset($_POST['List-Unsubscribe']) && 'One-Click' === sanitize_text_field(wp_unslash($_POST['List-Unsubscribe']));
        ibdmar_newsletter_descadastrar_email(ibdmar_newsletter_email($post), $um_clique ? 'one-click' : 'pagina', $post->ID);
        $descadastrada = true;
    }

    ibdmar_newsletter_pagina_descadastro($por_post || $descadastrada ? 'cancelada' : 'confirmar', $post);
    exit;
}

/**
 * (2026-10-29, revisão) Descadastra o ENDEREÇO, e não só o post do link:
 * toda inscrição confirmada ou pendente com o mesmo e-mail (sem diferença de
 * maiúsculas) vira 'draft' com a meta 'descadastro'. Dado antigo pode ter
 * duas inscrições do mesmo endereço, e com só a do link cancelada a pessoa
 * seguiria recebendo pela outra. O rascunho que já estava descadastrado não
 * é regravado (vale a hora do primeiro pedido: recarregar a página ou o
 * provedor repetir o POST não muda nada); o rascunho que esperava a
 * confirmação de um pedido novo perde o pedido. Na lixeira (a equipe tirou)
 * não há o que cancelar.
 *
 * @param string $email  Endereço.
 * @param string $origem 'pagina' ou 'one-click'.
 * @param int    $via    Post do link usado (fica no registro das outras).
 */
function ibdmar_newsletter_descadastrar_email($email, $origem, $via)
{
    $registro = [
        'data' => current_time('mysql'),
        'data_gmt' => current_time('mysql', true),
        'ip' => ibdmar_newsletter_ip(),
        'origem' => $origem,
    ];

    foreach (ibdmar_newsletter_posts_do_email($email, ['publish', 'pending', 'draft']) as $inscricao) {
        delete_post_meta($inscricao->ID, '_ibdmar_newsletter_token');
        delete_post_meta($inscricao->ID, 'pedido_pendente');
        if ('draft' === $inscricao->post_status && get_post_meta($inscricao->ID, 'descadastro', true)) {
            continue;
        }
        update_post_meta($inscricao->ID, 'descadastro', $registro + ((int) $via !== (int) $inscricao->ID ? ['via' => (int) $via] : []));
        if ('draft' !== $inscricao->post_status) {
            wp_update_post(['ID' => $inscricao->ID, 'post_status' => 'draft']);
        }
    }
}

/**
 * (2026-10-29) A página do descadastro, no molde da página de confirmação
 * (ibdmar_newsletter_pagina_confirmar()): cabeçalho e rodapé do site, fora
 * dos buscadores. $estado: 'confirmar' (GET, com o botão), 'cancelada' ou
 * 'invalido' (com status 404, para o POST de um clique de um link inválido
 * não parecer atendido ao provedor).
 */
function ibdmar_newsletter_pagina_descadastro($estado, $post)
{
    add_filter('wp_robots', 'wp_robots_no_robots');
    add_filter('pre_get_document_title', function () {
        return __('Cancelar inscrição na newsletter', 'ibdmar') . ' – IBDMAR';
    });
    if ('invalido' === $estado) {
        status_header(404);
    }

    get_header();
    ?>
    <section class="ibdmar-container" style="padding-block: var(--sp-48);">
        <h1><?php esc_html_e('Cancelar inscrição na newsletter', 'ibdmar'); ?></h1>
        <?php if ('invalido' === $estado) : ?>
            <p>
                <?php
                printf(
                    /* translators: %s: e-mail de contato do IBDMAR */
                    esc_html__('Este link não é válido. Se você ainda recebe a newsletter, use o link do e-mail mais recente ou escreva para %s.', 'ibdmar'),
                    '<a href="' . esc_url('mailto:' . IBDMAR_EMAIL_CONTATO) . '">' . esc_html(IBDMAR_EMAIL_CONTATO) . '</a>'
                );
                ?>
            </p>
        <?php elseif ('cancelada' === $estado) : ?>
            <p><strong><?php esc_html_e('Inscrição cancelada.', 'ibdmar'); ?></strong></p>
            <p>
                <?php
                printf(
                    /* translators: %s: e-mail descadastrado */
                    esc_html__('%s não vai mais receber a IBDMAR à Proa. Se mudar de ideia, é só se inscrever de novo pelo formulário no rodapé do site.', 'ibdmar'),
                    '<strong>' . esc_html(ibdmar_newsletter_email($post)) . '</strong>'
                );
                ?>
            </p>
        <?php else : ?>
            <p>
                <?php
                printf(
                    /* translators: %s: e-mail que vai ser descadastrado */
                    esc_html__('Para %s deixar de receber a IBDMAR à Proa, a newsletter do Instituto Brasileiro de Direito do Mar, clique no botão abaixo.', 'ibdmar'),
                    '<strong>' . esc_html(ibdmar_newsletter_email($post)) . '</strong>'
                );
                ?>
            </p>
            <form method="post" action="<?php echo esc_url(ibdmar_newsletter_descadastro_url($post->ID)); ?>">
                <button type="submit" class="ibdmar-btn ibdmar-btn--primary"><?php esc_html_e('Cancelar inscrição', 'ibdmar'); ?></button>
            </form>
        <?php endif; ?>
    </section>
    <?php
    get_footer();
}

/**
 * (2026-10-29) Inscrição descadastrada não volta a 'publish' pelo wp-admin
 * (botão Publicar, Edição rápida, ações em massa): fica no status em que
 * estava (ou 'draft'). Quem cancelou só volta pedindo de novo e confirmando
 * pelo e-mail: a confirmação usa wp_publish_post(), que não passa por este
 * filtro, e antes de publicar tira a meta 'descadastro' (ver
 * ibdmar_confirmar_newsletter()). Uma inscrição que a equipe pôs em
 * rascunho à mão, sem 'descadastro', segue podendo voltar.
 *
 * (2026-10-29, revisão) Qualquer status → 'publish', e não só
 * draft → publish: a equipe podia passar o rascunho para 'pending' e depois
 * publicar. Vale enquanto houver 'descadastro' sem uma 'confirmacao' mais
 * nova que ele.
 */
add_filter('wp_insert_post_data', 'ibdmar_newsletter_bloquear_republicar', 10, 2);

function ibdmar_newsletter_bloquear_republicar($data, $postarr)
{
    if ('assinante_newsletter' !== ($data['post_type'] ?? '') || 'publish' !== ($data['post_status'] ?? '') || empty($postarr['ID'])) {
        return $data;
    }
    $post_id = (int) $postarr['ID'];
    $descadastro = get_post_meta($post_id, 'descadastro', true);
    if (!is_array($descadastro) || empty($descadastro['data_gmt'])) {
        return $data;
    }
    $confirmacao = get_post_meta($post_id, 'confirmacao', true);
    if (is_array($confirmacao) && !empty($confirmacao['data_gmt']) && $confirmacao['data_gmt'] > $descadastro['data_gmt']) {
        return $data;
    }
    $atual = get_post_status($post_id);
    $data['post_status'] = $atual && 'publish' !== $atual ? $atual : 'draft';

    return $data;
}

// (2026-10-21) Limpeza diária das inscrições que nunca foram confirmadas
// (ver o cabeçalho da seção). Evento próprio, e não o retry diário da
// tradução, porque aquele sai da agenda com IBDMAR_TRADUCAO_DESATIVADA.
add_action('init', function () {
    if (!wp_next_scheduled('ibdmar_evento_limpar_newsletter_pendente')) {
        wp_schedule_event(time(), 'daily', 'ibdmar_evento_limpar_newsletter_pendente');
    }
});

add_action('ibdmar_evento_limpar_newsletter_pendente', 'ibdmar_limpar_newsletter_pendente');

function ibdmar_limpar_newsletter_pendente()
{
    $limite = time() - IBDMAR_NEWSLETTER_LIMPEZA;

    // Pelo post_date_gmt (a primeira inscrição) só se escolhe as candidatas;
    // quem decide é a hora do último e-mail: um reenvio no 29º dia ainda tem
    // o link valendo.
    $candidatas = get_posts([
        'post_type' => 'assinante_newsletter',
        'post_status' => 'pending',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'date_query' => [['column' => 'post_date_gmt', 'before' => gmdate('Y-m-d H:i:s', $limite)]],
    ]);

    foreach ($candidatas as $post_id) {
        if ((int) get_post_meta($post_id, '_ibdmar_newsletter_token_em', true) > $limite) {
            continue;
        }
        // (2026-10-29, revisão) Só apaga de vez o que nunca foi confirmado.
        // Inscrição com confirmação, descadastro ou histórico de
        // consentimento (a equipe a pôs em 'pending' à mão, por exemplo) vai
        // para rascunho e fica: é a prova de um consentimento que existiu, ou
        // da revogação dele.
        if (get_post_meta($post_id, 'confirmacao', true) || get_post_meta($post_id, 'descadastro', true) || get_post_meta($post_id, 'historico_consentimento', true)) {
            delete_post_meta($post_id, '_ibdmar_newsletter_token');
            wp_update_post(['ID' => $post_id, 'post_status' => 'draft']);
            continue;
        }
        // De vez, sem lixeira: é dado pessoal de quem não confirmou.
        wp_delete_post($post_id, true);
    }

    // (2026-10-29, revisão) Pedido novo de um rascunho que não foi confirmado
    // (ver ibdmar_assinar_newsletter()): sai só o pedido; a inscrição fica
    // como estava.
    $com_pedido = get_posts([
        'post_type' => 'assinante_newsletter',
        'post_status' => 'draft',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'meta_key' => 'pedido_pendente',
    ]);
    foreach ($com_pedido as $post_id) {
        if ((int) get_post_meta($post_id, '_ibdmar_newsletter_token_em', true) > $limite) {
            continue;
        }
        delete_post_meta($post_id, 'pedido_pendente');
        delete_post_meta($post_id, '_ibdmar_newsletter_token');
    }
}

/**
 * (2026-11-03) Situação de uma inscrição. Saiu de dentro da coluna
 * "Confirmação" do wp-admin (logo abaixo) para a tela Newsletter do painel
 * (tema, page-admin-newsletter.php) mostrar exatamente o mesmo.
 *
 * Devolve:
 *   - 'chave': 'confirmada' (publicada, com 'confirmacao'), 'sem-registro'
 *     (publicada antes de 2026-10-21, sem 'confirmacao': recebe a
 *     newsletter como as confirmadas), 'pendente' (pediu e não confirmou
 *     ainda), 'descadastrada' (rascunho com 'descadastro') ou 'rascunho'
 *     (rascunho sem 'descadastro', feito à mão no wp-admin);
 *   - 'texto': a frase da coluna do wp-admin;
 *   - 'em': hora (timestamp) da confirmação, do descadastro ou do último
 *     link de confirmação, conforme a chave; 0 se não há;
 *   - 'pedido': rascunho que pediu de novo pelo rodapé e ainda não
 *     confirmou ('pedido_pendente', ver ibdmar_assinar_newsletter());
 *   - 'pedido_em': hora do link desse pedido novo.
 *
 * @param int $post_id Post 'assinante_newsletter'.
 * @return array
 */
function ibdmar_newsletter_situacao($post_id)
{
    $status = get_post_status($post_id);

    if ('publish' === $status) {
        $confirmacao = get_post_meta($post_id, 'confirmacao', true);
        if (is_array($confirmacao) && !empty($confirmacao['data_gmt'])) {
            $em = (int) strtotime($confirmacao['data_gmt'] . ' UTC');

            return [
                'chave' => 'confirmada',
                /* translators: %s: data e hora da confirmação */
                'texto' => sprintf(__('Confirmada em %s', 'ibdmar'), wp_date('d/m/Y H:i', $em)),
                'em' => $em,
                'pedido' => false,
                'pedido_em' => 0,
            ];
        }

        return [
            'chave' => 'sem-registro',
            'texto' => __('Sem confirmação registrada', 'ibdmar'),
            'em' => 0,
            'pedido' => false,
            'pedido_em' => 0,
        ];
    }

    // (2026-10-29) Descadastrada pelo link da newsletter (ver
    // ibdmar_newsletter_descadastrar()). Não recebe mais, e só volta a
    // receber se pedir de novo e confirmar pelo e-mail.
    $descadastro = get_post_meta($post_id, 'descadastro', true);
    $enviado_em = (int) get_post_meta($post_id, '_ibdmar_newsletter_token_em', true);
    // (2026-10-29, revisão) Rascunho com pedido novo esperando a confirmação
    // (ver ibdmar_assinar_newsletter()).
    $tem_pedido = (bool) get_post_meta($post_id, 'pedido_pendente', true);
    $pedido = $tem_pedido
        /* translators: %s: data e hora do e-mail de confirmação */
        ? ' — ' . sprintf(__('novo pedido de inscrição aguardando confirmação (link enviado em %s)', 'ibdmar'), wp_date('d/m/Y H:i', $enviado_em))
        : '';

    if ('draft' === $status) {
        if (is_array($descadastro) && !empty($descadastro['data_gmt'])) {
            $em = (int) strtotime($descadastro['data_gmt'] . ' UTC');

            return [
                'chave' => 'descadastrada',
                /* translators: %s: data e hora do descadastro */
                'texto' => sprintf(__('Descadastrado em %s', 'ibdmar'), wp_date('d/m/Y H:i', $em)) . $pedido,
                'em' => $em,
                'pedido' => $tem_pedido,
                'pedido_em' => $tem_pedido ? $enviado_em : 0,
            ];
        }

        return [
            'chave' => 'rascunho',
            'texto' => __('Rascunho (não recebe a newsletter)', 'ibdmar') . $pedido,
            'em' => 0,
            'pedido' => $tem_pedido,
            'pedido_em' => $tem_pedido ? $enviado_em : 0,
        ];
    }

    return [
        'chave' => 'pendente',
        'texto' => $enviado_em
            /* translators: %s: data e hora do último e-mail de confirmação */
            ? sprintf(__('Aguardando confirmação (link enviado em %s)', 'ibdmar'), wp_date('d/m/Y H:i', $enviado_em))
            : __('Aguardando confirmação', 'ibdmar'),
        'em' => $enviado_em,
        'pedido' => false,
        'pedido_em' => 0,
    ];
}

// (2026-10-21) Coluna "Confirmação" na lista do wp-admin: quem é inscrito de
// verdade e desde quando. Desde 2026-11-03 o item Newsletter do painel abre a
// tela própria (tema, page-admin-newsletter.php), que tem um link para esta
// lista.
add_filter('manage_assinante_newsletter_posts_columns', function ($colunas) {
    $colunas['ibdmar_confirmacao'] = __('Confirmação', 'ibdmar');

    return $colunas;
});

add_action('manage_assinante_newsletter_posts_custom_column', function ($coluna, $post_id) {
    if ('ibdmar_confirmacao' !== $coluna) {
        return;
    }

    $situacao = ibdmar_newsletter_situacao($post_id);
    echo esc_html($situacao['texto']);
}, 10, 2);

// ============================================================
// LINKS ANTIGOS DO DRUPAL (/site/...) — redirects e limpeza do conteúdo
// ============================================================

/**
 * Quando ibdmar.org passar a apontar pro WordPress, tudo o que era do Drupal
 * (https://ibdmar.org/site/...) deixa de existir: link compartilhado,
 * resultado de busca, favorito e os próprios links de dentro das notícias
 * migradas — 60 em 29 notícias, contando as traduções, medidos em 03/10: 48
 * pra PDFs em /site/sites/default/files/ e 12 pra /site/node/29 e 30.
 *
 * Duas partes, que usam o mesmo ibdmar_drupal_destino():
 *   1. ibdmar_redirecionar_links_drupal(): em 404 sob /site, redireciona pro
 *      equivalente aqui. Fora de 404 sob /site não faz nada, então não custa
 *      nada no resto do site. Já vale no homolog antes da virada
 *      (homolog.ibdmar.org/site/node/29).
 *   2. 'wp ibdmar migracao links-drupal': traz pra Mídia os arquivos do Drupal
 *      linkados no conteúdo e troca os links das notícias pelos endereços
 *      daqui, e também o texto do link quando o texto é o próprio endereço
 *      antigo. Tem que rodar ANTES da virada, enquanto o Drupal ainda serve
 *      os arquivos.
 * E, no fim da seção, 'wp ibdmar migracao importar-no <nid>': traz uma
 * notícia publicada no Drupal depois da migração (o nó 34, de 01/10), com os
 * links de dentro dela já trocados. Também antes da virada.
 *
 * O que o Drupal de produção tem (JSON:API pública e o próprio site, 03/10):
 *   - Nenhum nó tem alias de caminho: path.alias vem vazio nos 27 nós
 *     públicos, em pt-br e em /site/en. Os 104 aliases que existem não são
 *     legíveis sem login, mas são os que o Webform cria sozinho
 *     (/form/{formulário}, /form/{formulário}/confirmation...) — entram
 *     abaixo como rota. Nó só aparece como /site/node/{nid}.
 *   - Idiomas: pt-br sem prefixo e /site/en/ (es e fr dão 404). O /site/en
 *     mostrava o mesmo conteúdo com a interface em inglês; aqui ele leva pra
 *     tradução EN, quando existe.
 *   - Fora de /site: a raiz (só um meta refresh pra /site/) e
 *     /docs/estatuto.pdf, linkado da página Estatuto do Drupal.
 */

define('IBDMAR_DRUPAL_ARQUIVOS_URL', 'https://ibdmar.org/site/sites/default/files/');

/**
 * Domínio do site depois da virada. Só aparece em texto (ver
 * ibdmar_drupal_trocar_textos()); os links continuam relativos.
 */
define('IBDMAR_DOMINIO_DEFINITIVO', 'https://ibdmar.org');

/**
 * Índice do que veio do Drupal, montado com duas consultas e guardado num
 * transient só — e não um por endereço, pra robô testando /site/qualquer-coisa
 * não encher a wp_options. Os ganchos logo abaixo apagam o índice quando muda
 * alguma meta que ele usa; o prazo é só rede de segurança.
 *   'nids'     nid => post publicado com _ibdmar_drupal_nid (a migração gravou
 *              no PT e nas traduções humanas dos nós 15/16/17/19).
 *   'arquivos' caminho no Drupal (ver ibdmar_drupal_arquivo_relativo()) =>
 *              anexo, pela _ibdmar_drupal_arquivo (gravada pelo comando) ou
 *              pela _source_url que o media_sideload_image() grava — caso das
 *              imagens destacadas da migração.
 *   'nomes'    nome do arquivo => anexo, só pros 'drupal-*': as 19 imagens de
 *              dentro das notícias re-hospedadas em 02/10 (ids 393–411). A
 *              REST não mostra meta protegida, então não dá pra saber de fora
 *              se elas têm _source_url; se tiverem, já caem em 'arquivos'.
 */
function ibdmar_drupal_indice()
{
    $indice = get_transient('ibdmar_drupal_indice');
    if (is_array($indice)) {
        return $indice;
    }

    global $wpdb;
    $indice = ['nids' => [], 'arquivos' => [], 'nomes' => []];

    $posts = $wpdb->get_results(
        "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE pm.meta_key = '_ibdmar_drupal_nid' AND p.post_status = 'publish'
         ORDER BY pm.post_id ASC"
    );
    foreach ($posts as $linha) {
        $nid = (int) $linha->meta_value;
        if ($nid > 0 && !isset($indice['nids'][$nid])) {
            $indice['nids'][$nid] = (int) $linha->post_id;
        }
    }

    $anexos = $wpdb->get_results(
        "SELECT pm.post_id, pm.meta_key, pm.meta_value FROM {$wpdb->postmeta} pm
         INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
         WHERE p.post_type = 'attachment'
           AND (pm.meta_key = '_ibdmar_drupal_arquivo'
             OR (pm.meta_key = '_source_url' AND pm.meta_value LIKE '%ibdmar.org/%sites/default/files/%')
             OR (pm.meta_key = '_wp_attached_file' AND pm.meta_value LIKE '%drupal-%'))
         ORDER BY pm.post_id ASC"
    );
    $pela_source_url = [];
    foreach ($anexos as $linha) {
        $anexo_id = (int) $linha->post_id;

        if ('_wp_attached_file' === $linha->meta_key) {
            $nome = wp_basename($linha->meta_value);
            if (0 === strpos($nome, 'drupal-')) {
                $indice['nomes'] += [ibdmar_drupal_chave_nome(substr($nome, strlen('drupal-'))) => $anexo_id];
            }
        } elseif ('_ibdmar_drupal_arquivo' === $linha->meta_key) {
            $indice['arquivos'] += [$linha->meta_value => $anexo_id];
        } else {
            $caminho = ibdmar_drupal_arquivo_relativo($linha->meta_value);
            if ('' !== $caminho) {
                $pela_source_url += [$caminho => $anexo_id];
            }
        }
    }
    // A meta do comando vale mais que a _source_url.
    $indice['arquivos'] += $pela_source_url;

    set_transient('ibdmar_drupal_indice', $indice, DAY_IN_SECONDS);

    return $indice;
}

function ibdmar_drupal_limpar_indice()
{
    delete_transient('ibdmar_drupal_indice');
}

foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $gancho_meta) {
    add_action($gancho_meta, function ($meta_ids, $post_id, $meta_key) {
        if (in_array($meta_key, ['_ibdmar_drupal_nid', '_ibdmar_drupal_arquivo', '_source_url', '_wp_attached_file'], true)) {
            ibdmar_drupal_limpar_indice();
        }
    }, 10, 3);
}

// Post do Drupal publicado, despublicado ou mandado pra lixeira. Apagar de
// vez já cai no deleted_post_meta acima.
add_action('transition_post_status', function ($novo_status, $status_antigo, $post) {
    if (('publish' === $novo_status) !== ('publish' === $status_antigo) && get_post_meta($post->ID, '_ibdmar_drupal_nid', true)) {
        ibdmar_drupal_limpar_indice();
    }
}, 10, 3);

/**
 * Caminho de um arquivo do Drupal relativo a sites/default/files/, como está
 * no disco de lá: decodificado UMA vez e em Unicode NFC. É a chave que junta
 * as grafias do mesmo arquivo — com e sem encoding (o REGULAMENTO aparece
 * como "AVALIAÇÃO" nas notícias em pt e como "AVALIA%C3%87%C3%83O" nas
 * traduções), http/https, com/sem www. Uma vez só, de propósito: a Portaria
 * 04 se chama "..._TZ_%281%29_assinado.pdf" no Drupal, com o "%" no nome, e o
 * link certo pra ela é "%25281%2529". Devolve '' se não for arquivo do Drupal.
 */
function ibdmar_drupal_arquivo_relativo($url)
{
    $marcador = 'sites/default/files/';
    $pos = strpos($url, $marcador);
    if (false === $pos) {
        return '';
    }

    $caminho = preg_replace('/[?#].*$/s', '', substr($url, $pos + strlen($marcador)));
    // Derivado de imagem do Drupal (styles/{estilo}/public/...) leva ao original.
    $caminho = preg_replace('#^styles/[^/]+/public/#', '', $caminho);
    $caminho = rawurldecode($caminho);

    if (class_exists('Normalizer')) {
        $caminho = Normalizer::normalize($caminho, Normalizer::FORM_C) ?: $caminho;
    }

    return trim($caminho, '/');
}

/**
 * Chave pra comparar o nome de um arquivo do Drupal com o de um anexo
 * 'drupal-*', que foi sanitizado na re-hospedagem: "Cópia de VIII Congresso
 * -Post1 (Apresentação).jpg" virou "drupal-Copia-de-VIII-Congresso-Post1-
 * Apresentacao-.jpg". Só letras e números, sem acento, minúsculas, mais a
 * extensão.
 */
function ibdmar_drupal_chave_nome($nome)
{
    $nome = wp_basename($nome);
    $extensao = '';
    if (preg_match('/^(.+)\.([A-Za-z0-9]+)$/', $nome, $partes)) {
        $nome = $partes[1];
        $extensao = '.' . strtolower($partes[2]);
    }
    $nome = preg_replace('/-scaled$/', '', $nome);

    return strtolower(preg_replace('/[^A-Za-z0-9]+/', '', remove_accents($nome))) . $extensao;
}

/** Anexo que corresponde a um arquivo do Drupal, ou 0. */
function ibdmar_drupal_anexo($caminho)
{
    if ('' === $caminho) {
        return 0;
    }

    $indice = ibdmar_drupal_indice();
    $anexo_id = $indice['arquivos'][$caminho] ?? ($indice['nomes'][ibdmar_drupal_chave_nome($caminho)] ?? 0);

    return ($anexo_id && wp_get_attachment_url($anexo_id)) ? (int) $anexo_id : 0;
}

/** A tradução publicada do post no idioma pedido, se houver; senão, o próprio post. */
function ibdmar_drupal_post_no_idioma($post_id, $idioma)
{
    if ($idioma && function_exists('pll_get_post')) {
        $traducao = pll_get_post($post_id, $idioma);
        if ($traducao && 'publish' === get_post_status($traducao)) {
            return (int) $traducao;
        }
    }

    return (int) $post_id;
}

/**
 * Endereço de uma página do site no idioma pedido, a partir do slug da versão
 * em português — mesma ideia de ibdmar_nav_translated_url() no tema, com o
 * idioma explícito. Slug '' é a home.
 */
function ibdmar_drupal_url_pagina($slug_pt, $idioma = '', $ancora = '')
{
    if ('' === $slug_pt) {
        $url = ($idioma && function_exists('pll_home_url')) ? pll_home_url($idioma) : home_url('/');
    } else {
        $url = home_url('/' . $slug_pt . '/');
        $pagina = get_page_by_path($slug_pt);
        if ($pagina) {
            $url = get_permalink(ibdmar_drupal_post_no_idioma($pagina->ID, $idioma));
        }
    }

    return $ancora ? $url . '#' . $ancora : $url;
}

/**
 * Pra onde vai um endereço do Drupal. $caminho é o que vem depois de /site/
 * ('node/29', 'en/pagina-noticias', 'sites/default/files/...', '' pra home),
 * ainda com encoding. $idioma, se vier, ganha do prefixo /en do Drupal: o
 * comando passa o idioma do post onde o link está.
 *
 * Devolve ['url' => ..., 'definitivo' => bool], ou null pra ficar o 404 (é o
 * caso de arquivo que não está na Mídia — não adianta mandar pro Drupal, que
 * vai deixar de existir). Não definitivo é nó sem post aqui, que cai na
 * listagem de notícias: sai 302 em vez de 301, porque o navegador guarda 301
 * pra sempre e, se a notícia for importada depois, o link tem que achá-la; e
 * o comando deixa esse link como está.
 */
function ibdmar_drupal_destino($caminho, $idioma = '')
{
    $caminho = trim($caminho, '/');

    if (preg_match('#^(en|es|fr)(?:/(.*))?$#', $caminho, $m)) {
        $idioma = $idioma ?: $m[1];
        $caminho = $m[2] ?? '';
    }

    if (in_array($caminho, ['', 'node', 'index.php'], true)) {
        return ['url' => ibdmar_drupal_url_pagina('', $idioma), 'definitivo' => true];
    }

    if (preg_match('#^node/(\d+)(?:/|$)#', $caminho, $m)) {
        return ibdmar_drupal_destino_no((int) $m[1], $idioma);
    }

    if (0 === strpos($caminho, 'sites/default/files/')) {
        $anexo_id = ibdmar_drupal_anexo(ibdmar_drupal_arquivo_relativo($caminho));
        return $anexo_id ? ['url' => wp_get_attachment_url($anexo_id), 'definitivo' => true] : null;
    }

    if ('rss.xml' === $caminho) {
        return ['url' => get_post_type_archive_feed_link('noticia'), 'definitivo' => true];
    }

    // Rotas do Drupal que não são nó (menu, rodapé e telas de conta de lá),
    // pelo slug da página em pt aqui.
    $rotas = [
        '#^pagina-noticias$#' => ['noticias', ''],
        '#^taxonomy/term/\d+$#' => ['noticias', ''],
        '#^(?:contact|(?:form|webform)/contact)(?:/.*)?$#' => ['instituto', 'fale-conosco'],
        '#^(?:(?:form|webform)/associados(?:/.*)?|user/register)$#' => ['cadastro', ''],
        '#^user/password$#' => ['esqueci-senha', ''],
        '#^user(?:/.*)?$#' => ['entrar', ''],
    ];
    foreach ($rotas as $padrao => $pagina) {
        if (preg_match($padrao, $caminho)) {
            return ['url' => ibdmar_drupal_url_pagina($pagina[0], $idioma, $pagina[1]), 'definitivo' => true];
        }
    }

    return null;
}

function ibdmar_drupal_destino_no($nid, $idioma = '')
{
    $indice = ibdmar_drupal_indice();

    // O 33 é a primeira versão da notícia dos vencedores do Prêmio 2026: o 34
    // foi criado no mesmo segundo e editado minutos depois, e é o que vale.
    $nid_post = 33 === $nid ? 34 : $nid;

    if (!empty($indice['nids'][$nid_post])) {
        return ['url' => get_permalink(ibdmar_drupal_post_no_idioma($indice['nids'][$nid_post], $idioma)), 'definitivo' => true];
    }

    // Nós que não viraram post (ou cujo post saiu depois) mas têm lugar certo aqui.
    $sem_post = [
        1 => ['', ''],                   // article "Ibdmar": o nó da home do Drupal, sem corpo
        2 => ['instituto', ''],          // "Um pouco sobre o IBDMar"
        3 => ['', ''],                   // banner "Bilos" da home
        4 => ['instituto', 'diretoria'], // página Diretoria, refeita pelo tema
        6 => ['estatuto', ''],           // página Estatuto, refeita pelo tema
        7 => ['instituto', 'diretoria'], // membro da diretoria
        9 => ['instituto', ''],          // "O instituto"
        10 => ['', ''],                  // "Coluna 1"
        31 => ['', ''],                  // "X Congresso do IBDMAR"
    ];
    if (isset($sem_post[$nid])) {
        return ['url' => ibdmar_drupal_url_pagina($sem_post[$nid][0], $idioma, $sem_post[$nid][1]), 'definitivo' => true];
    }

    // Qualquer outro nó — no Drupal, quase tudo era notícia.
    return ['url' => ibdmar_drupal_url_pagina('noticias', $idioma), 'definitivo' => false];
}

// Prioridade 5: antes do redirect_canonical() (10), que num 404 tenta
// adivinhar um post pelo fim do endereço.
add_action('template_redirect', 'ibdmar_redirecionar_links_drupal', 5);

function ibdmar_redirecionar_links_drupal()
{
    if (!is_404()) {
        return;
    }

    $caminho = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);

    if ('/docs/estatuto.pdf' === $caminho) {
        $destino = ['url' => ibdmar_drupal_url_pagina('estatuto'), 'definitivo' => true];
    } elseif (preg_match('#^/site(?:/(.*))?$#', $caminho, $m)) {
        $destino = ibdmar_drupal_destino($m[1] ?? '');
    } else {
        return;
    }

    if ($destino && !empty($destino['url'])) {
        wp_safe_redirect($destino['url'], $destino['definitivo'] ? 301 : 302, 'IBDMar');
        exit;
    }
}

/**
 * Troca, num HTML, os href/src que apontam pro Drupal — absolutos
 * (http/https, com/sem www, //ibdmar.org) ou relativos (/site/...). Texto
 * fora de atributo não é tocado. $resolver recebe o valor antigo do atributo
 * e devolve o novo, ou null pra deixar como está; é chamado uma vez por
 * endereço distinto. Devolve [html, [antigo => [novo ou null, vezes]]].
 */
function ibdmar_drupal_trocar_links($html, callable $resolver)
{
    $trocas = [];
    $novo_html = preg_replace_callback(
        '~(\b(?:href|src)\s*=\s*)(["\'])\s*((?:(?:https?:)?//(?:www\.)?ibdmar\.org)?/site(?:[/?#](?:(?!\2).)*?)?)\s*\2~i',
        function ($m) use ($resolver, &$trocas) {
            $antigo = $m[3];
            if (!isset($trocas[$antigo])) {
                $trocas[$antigo] = [$resolver($antigo), 0];
            }
            $trocas[$antigo][1]++;

            return null === $trocas[$antigo][0] ? $m[0] : $m[1] . $m[2] . esc_url($trocas[$antigo][0]) . $m[2];
        },
        $html
    );

    return [null === $novo_html ? $html : $novo_html, $trocas];
}

/**
 * Troca o texto dos links cujo texto é o próprio endereço do Drupal. As
 * notícias migradas mostram o endereço como texto ("Ver o REGULAMENTO em:
 * https://ibdmar.org/site/sites/default/files/..."), e
 * ibdmar_drupal_trocar_links() só troca o href: o clique já levava pro
 * arquivo daqui, mas a tela continuava mostrando o endereço antigo (15
 * notícias em 06/10, contando as traduções).
 *
 * O texto novo é o endereço do href no domínio definitivo, então a frase em
 * volta continua fazendo sentido e o texto vale depois da virada. Só entra
 * link com href relativo, isto é, já trocado, e com texto que começa pelo
 * endereço do Drupal, com ou sem <strong>, <b>, <em>, <i> ou <span> em
 * volta. O texto pode ter espaço: a MyMemory traduziu palavras do endereço
 * em duas notícias em francês ("IX%20Congrès%20of%20IBDMAR%20- %20...").
 * Devolve [html, ["antigo\0novo" => vezes]].
 */
function ibdmar_drupal_trocar_textos($html)
{
    $trocas = [];
    $novo_html = preg_replace_callback(
        '~(<a\b[^>]*?\bhref\s*=\s*(["\'])(/(?!/)[^"\']*)\2[^>]*>)((?:\s*<(?:strong|b|em|i|span)\b[^>]*>)*)\s*((?:https?:)?//(?:www\.)?ibdmar\.org/site(?:[/?#][^<]*?)?)\s*((?:</(?:strong|b|em|i|span)>\s*)*</a>)~i',
        function ($m) use (&$trocas) {
            $novo = IBDMAR_DOMINIO_DEFINITIVO . html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');
            $chave = $m[5] . "\0" . $novo;
            $trocas[$chave] = ($trocas[$chave] ?? 0) + 1;

            return $m[1] . $m[4] . esc_html($novo) . $m[6];
        },
        $html
    );

    return [null === $novo_html ? $html : $novo_html, $trocas];
}

/**
 * Quantas vezes um endereço do Drupal aparece fora de atributo (texto que
 * ibdmar_drupal_trocar_textos() não pegou, por exemplo no meio de uma frase).
 */
function ibdmar_drupal_textos_restantes($html)
{
    return (int) preg_match_all('~(?:https?:)?//(?:www\.)?ibdmar\.org/site\b~i', wp_strip_all_tags($html));
}

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('ibdmar migracao links-drupal', 'ibdmar_cli_links_drupal');
}

/**
 * Troca os links do Drupal (ibdmar.org/site/...) no conteúdo pelos daqui.
 *
 * Traz pra Mídia os arquivos do Drupal linkados no conteúdo e troca os links
 * antigos pelos endereços do WordPress. Varre o post_content dos posts de
 * conteúdo — todos os tipos e idiomas, menos revisões, lixeira e os tipos
 * internos que guardam dado serializado no post_content (campos do ACF,
 * blocos e modelos do editor), onde trocar um href mudaria o tamanho da
 * string e corromperia o registro. Cada arquivo de /site/sites/default/files/ é baixado uma
 * vez só, ou reaproveitado se já houver anexo com essa origem, e o anexo
 * guarda a origem na meta _ibdmar_drupal_arquivo. /site/node/{nid} vira o
 * post com aquele nid, no idioma do post onde o link está. Os links novos são
 * relativos, como o resto do conteúdo. Link cujo texto é o próprio endereço
 * do Drupal ganha como texto o endereço novo no domínio definitivo (ver
 * ibdmar_drupal_trocar_textos()). Rodar de novo não duplica nada.
 *
 * Tem que rodar ANTES de ibdmar.org apontar pro WordPress: os arquivos são
 * baixados do Drupal.
 *
 * ## OPTIONS
 *
 * [--executar]
 * : Grava de verdade. Sem isso, só mostra o que faria.
 *
 * ## EXAMPLES
 *
 *     wp ibdmar migracao links-drupal
 *     wp ibdmar migracao links-drupal --executar
 */
function ibdmar_cli_links_drupal($args, $assoc_args)
{
    global $wpdb;

    $executar = !empty($assoc_args['executar']);

    WP_CLI::line($executar
        ? '== EXECUTANDO — grava no banco e na Mídia =='
        : '== SIMULAÇÃO — nada é gravado (use --executar pra valer) ==');

    // Os três, sempre: require_once não carrega duas vezes, e um plugin pode
    // ter carregado só o media.php (download_url() está no file.php).
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    // Filtro largo no SQL; quem decide o que é link do Drupal é a regex de
    // ibdmar_drupal_trocar_links(). Direto no banco pra pegar todos os
    // idiomas sem o filtro de idioma do Polylang. Ficam de fora os tipos
    // internos com dado serializado no post_content (ver docblock).
    $ids = $wpdb->get_col($wpdb->prepare(
        "SELECT ID FROM {$wpdb->posts}
         WHERE post_type NOT IN ('revision', 'attachment', 'acf-field', 'acf-field-group', 'acf-post-type', 'acf-taxonomy', 'acf-ui-options-page', 'wp_block', 'wp_template', 'wp_template_part', 'wp_global_styles', 'wp_navigation', 'customize_changeset', 'oembed_cache', 'user_request')
           AND post_status NOT IN ('trash', 'auto-draft')
           AND post_content LIKE %s
         ORDER BY ID ASC",
        '%' . $wpdb->esc_like('/site') . '%'
    ));

    $arquivos = []; // caminho no Drupal => resultado de ibdmar_drupal_trazer_arquivo()
    $motivos = [];  // link mantido => por quê
    $posts_com_link = 0;
    $posts_alterados = 0;
    $links_trocados = 0;
    $links_mantidos = 0;
    $textos_trocados = 0;
    $textos_restantes = 0;

    foreach ($ids as $post_id) {
        $post = get_post($post_id);
        $idioma = function_exists('pll_get_post_language') ? (string) pll_get_post_language($post->ID) : '';

        [$novo_conteudo, $trocas] = ibdmar_drupal_trocar_links(
            $post->post_content,
            function ($url) use ($idioma, $executar, &$arquivos, &$motivos) {
                return ibdmar_drupal_novo_link($url, $idioma, $executar, $arquivos, $motivos);
            }
        );
        [$novo_conteudo, $textos] = ibdmar_drupal_trocar_textos($novo_conteudo);
        $restantes = ibdmar_drupal_textos_restantes($novo_conteudo);

        if (!$trocas && !$textos && !$restantes) {
            continue;
        }

        $posts_com_link++;
        WP_CLI::line(sprintf("\nPost %d [%s%s] %s", $post->ID, $post->post_type, $idioma ? ', ' . $idioma : '', $post->post_title));

        foreach ($trocas as $antigo => $troca) {
            $vezes = $troca[1] > 1 ? " ({$troca[1]}x)" : '';
            if (null === $troca[0]) {
                $links_mantidos += $troca[1];
                WP_CLI::line("  = {$antigo}{$vezes}\n      fica como está: {$motivos[$antigo]}");
            } else {
                $links_trocados += $troca[1];
                WP_CLI::line("  {$antigo}{$vezes}\n      → {$troca[0]}");
            }
        }

        foreach ($textos as $chave => $vezes) {
            [$antigo, $novo] = explode("\0", $chave, 2);
            $textos_trocados += $vezes;
            WP_CLI::line(sprintf("  texto: %s%s\n      → %s", $antigo, $vezes > 1 ? " ({$vezes}x)" : '', $novo));
        }

        if ($restantes) {
            $textos_restantes += $restantes;
            WP_CLI::line("  ! {$restantes} endereço(s) do Drupal ainda no texto, fora de um link só com o endereço: ver à mão");
        }

        if ($novo_conteudo === $post->post_content) {
            continue;
        }

        // Direto no banco, e não com wp_update_post(): rodando no WP-CLI não
        // há usuário com unfiltered_html, e o kses tiraria do conteúdo o que
        // não é desta troca (iframe de vídeo, por exemplo); também não cria
        // revisão nem dispara os ganchos de publicação.
        if ($executar) {
            if (false === $wpdb->update($wpdb->posts, ['post_content' => $novo_conteudo], ['ID' => $post->ID])) {
                WP_CLI::warning("Post {$post->ID}: não gravou — {$wpdb->last_error}");
                continue;
            }
            clean_post_cache($post->ID);
        }
        $posts_alterados++;
    }

    $existentes = $baixados = $falhas = 0;
    foreach ($arquivos as $arquivo) {
        if ('existente' === $arquivo['situacao']) {
            $existentes++;
        } elseif ('falha' === $arquivo['situacao']) {
            $falhas++;
        } else {
            $baixados++;
        }
    }

    if ($executar) {
        ibdmar_drupal_limpar_indice();
    }

    WP_CLI::line("\n================ RESUMO ================");
    WP_CLI::line("Posts com link do Drupal: {$posts_com_link}");
    WP_CLI::line(($executar ? 'Posts alterados: ' : 'Posts a alterar: ') . $posts_alterados);
    WP_CLI::line(($executar ? 'Links trocados: ' : 'Links a trocar: ') . $links_trocados);
    WP_CLI::line("Links que ficam como estão: {$links_mantidos}");
    WP_CLI::line(($executar ? 'Textos de link trocados: ' : 'Textos de link a trocar: ') . $textos_trocados);
    WP_CLI::line("Endereços do Drupal que ficam no texto: {$textos_restantes}");
    WP_CLI::line(sprintf(
        'Arquivos do Drupal: %d distintos — %d já estavam na Mídia, %d %s, %d com falha',
        count($arquivos),
        $existentes,
        $baixados,
        $executar ? 'baixados agora' : 'a baixar',
        $falhas
    ));

    if ($falhas) {
        WP_CLI::warning('Algum arquivo não baixou (ver acima). O link dele ficou como estava; dá pra rodar de novo depois.');
    } else {
        WP_CLI::success($executar ? 'Pronto.' : 'Simulação concluída.');
    }
}

/**
 * O endereço novo (relativo) pra um link do Drupal achado no conteúdo, ou
 * null pra deixá-lo como está, com o motivo em $motivos. Na simulação, um
 * arquivo que ainda seria baixado aparece como "[novo anexo: nome]".
 */
function ibdmar_drupal_novo_link($url, $idioma, $executar, &$arquivos, &$motivos)
{
    $endereco = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
    $fragmento = '';
    $pos = strpos($endereco, '#');
    if (false !== $pos) {
        $fragmento = substr($endereco, $pos);
        $endereco = substr($endereco, 0, $pos);
    }
    $caminho = preg_replace('~^(?:(?:https?:)?//(?:www\.)?ibdmar\.org)?/site~i', '', $endereco);
    $caminho = preg_replace('/\?.*$/s', '', $caminho);

    $arquivo_drupal = ibdmar_drupal_arquivo_relativo($caminho);
    if ('' !== $arquivo_drupal) {
        if (!isset($arquivos[$arquivo_drupal])) {
            $arquivos[$arquivo_drupal] = ibdmar_drupal_trazer_arquivo($arquivo_drupal, $executar);
        }
        $arquivo = $arquivos[$arquivo_drupal];

        if ($arquivo['anexo_id']) {
            return wp_make_link_relative(wp_get_attachment_url($arquivo['anexo_id'])) . $fragmento;
        }
        if ('a baixar' === $arquivo['situacao']) {
            return '[novo anexo: ' . rawurldecode(wp_basename($arquivo_drupal)) . ']';
        }
        $motivos[$url] = 'não deu pra baixar ' . $arquivo['origem'] . ' — ' . $arquivo['erro'];
        return null;
    }

    $destino = ibdmar_drupal_destino($caminho, $idioma);
    if (!$destino) {
        $motivos[$url] = 'endereço do Drupal sem equivalente aqui';
        return null;
    }
    if (!$destino['definitivo']) {
        $motivos[$url] = 'o nó não tem post aqui (depois da virada, o redirect leva pra listagem de notícias)';
        return null;
    }

    $novo = wp_make_link_relative($destino['url']);

    return false === strpos($novo, '#') ? $novo . $fragmento : $novo;
}

/**
 * Garante um anexo pro arquivo do Drupal: reaproveita o que já houver (ver
 * ibdmar_drupal_indice()) ou, com --executar, baixa do Drupal e cria, fora de
 * qualquer post (o mesmo PDF é linkado de várias notícias e traduções). Grava
 * a _ibdmar_drupal_arquivo, que é por onde o redirect acha o anexo depois, e
 * a _source_url, como o próprio WordPress faz no media_sideload_image() — que
 * não serve aqui porque só aceita imagem.
 */
function ibdmar_drupal_trazer_arquivo($caminho, $executar)
{
    $origem = IBDMAR_DRUPAL_ARQUIVOS_URL . implode('/', array_map('rawurlencode', explode('/', $caminho)));

    $anexo_id = ibdmar_drupal_anexo($caminho);
    if ($anexo_id) {
        return ['anexo_id' => $anexo_id, 'situacao' => 'existente', 'origem' => $origem];
    }

    if (!$executar) {
        return ['anexo_id' => 0, 'situacao' => 'a baixar', 'origem' => $origem];
    }

    $temporario = download_url($origem, 60);
    if (is_wp_error($temporario)) {
        return ['anexo_id' => 0, 'situacao' => 'falha', 'origem' => $origem, 'erro' => $temporario->get_error_message()];
    }

    // Nome do arquivo novo decodificado mais uma vez, só aqui: o "%281%29" da
    // Portaria 04 vira "(1)" em vez de "28129".
    $anexo_id = media_handle_sideload(['name' => rawurldecode(wp_basename($caminho)), 'tmp_name' => $temporario], 0);
    if (is_wp_error($anexo_id)) {
        wp_delete_file($temporario);
        return ['anexo_id' => 0, 'situacao' => 'falha', 'origem' => $origem, 'erro' => $anexo_id->get_error_message()];
    }

    update_post_meta($anexo_id, '_ibdmar_drupal_arquivo', wp_slash($caminho));
    update_post_meta($anexo_id, '_source_url', wp_slash($origem));

    return ['anexo_id' => (int) $anexo_id, 'situacao' => 'baixado', 'origem' => $origem];
}

define('IBDMAR_DRUPAL_JSONAPI_URL', 'https://ibdmar.org/site/jsonapi/');

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('ibdmar migracao importar-no', 'ibdmar_cli_importar_no');
}

/**
 * Importa do Drupal de produção uma notícia que saiu lá depois da migração
 * de 27/09 (IDM-80) — caso do nó 34, os vencedores do Prêmio de Tese e
 * Dissertação 2026, publicado em 01/10.
 *
 * Lê o nó pela JSON:API pública e cria a notícia com as mesmas regras do
 * importador da migração (migracao-drupal/importar-para-homolog.php, fora
 * deste repo): título, corpo (body.processed), data de criação, field_chamada
 * no ACF 'resumo', body.summary no resumo do WordPress, imagem destacada,
 * idioma pt e o nid em _ibdmar_drupal_nid. Categoria e autor ficam como nas
 * notícias migradas: sem categoria (o field_regiao_do_site do Drupal dizia
 * em que bloco da home a notícia aparecia, não o assunto) e sem autor.
 *
 * Não traduz na hora: tira o gancho de publicar e marca o post com
 * _ibdmar_traducao_pendente, como o importador fazia, e o retry diário
 * traduz dentro da cota.
 *
 * Os links e imagens do Drupal de dentro do corpo (/site/sites/default/
 * files/inline-images/..., PDFs, /site/node/N) passam pelo mesmo caminho do
 * 'wp ibdmar migracao links-drupal': o arquivo vem pra Mídia e o link vira
 * relativo. A imagem destacada também vem por ibdmar_drupal_trazer_arquivo(),
 * então rodar de novo depois de uma falha reaproveita o que já baixou.
 *
 * Pula o nid que já tem post (qualquer status, menos lixeira). Recusa nó que
 * não seja 'noticias' e o 33, que é a primeira versão do 34 (ver
 * ibdmar_drupal_destino_no()), a não ser com --forcar. Depois de gravar,
 * /site/node/{nid} passa a levar pro post novo com 301.
 *
 * Tem que rodar ANTES de ibdmar.org apontar pro WordPress: lê do Drupal.
 *
 * ## OPTIONS
 *
 * <nids>
 * : Nid(s) do Drupal, separados por vírgula (ex.: 34 ou 34,35).
 *
 * [--executar]
 * : Grava de verdade. Sem isso, só mostra o que faria.
 *
 * [--forcar]
 * : Importa também o nó 33, que é a primeira versão duplicada do 34.
 *
 * ## EXAMPLES
 *
 *     wp ibdmar migracao importar-no 34
 *     wp ibdmar migracao importar-no 34 --executar
 */
function ibdmar_cli_importar_no($args, $assoc_args)
{
    $executar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'executar', false);
    $forcar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'forcar', false);

    $lista = preg_replace('/\s+/', '', (string) ($args[0] ?? ''));
    if (!preg_match('/^\d+(,\d+)*$/', $lista)) {
        WP_CLI::error('Informe o(s) nid(s) só com números separados por vírgula, ex.: 34 ou 34,35.');
    }
    $nids = array_values(array_unique(array_map('intval', explode(',', $lista))));

    WP_CLI::line($executar
        ? '== EXECUTANDO — grava no banco e na Mídia =='
        : '== SIMULAÇÃO — nada é gravado (use --executar pra valer) ==');

    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    // Sem rajada de tradução: o post entra na fila do retry diário (ver acima).
    remove_action('transition_post_status', 'ibdmar_traduzir_ao_publicar', 20);

    $arquivos = []; // caminho no Drupal => resultado de ibdmar_drupal_trazer_arquivo(), pros nós todos
    $motivos = [];
    $trazer = function ($caminho) use ($executar, &$arquivos) {
        if (!isset($arquivos[$caminho])) {
            $arquivos[$caminho] = ibdmar_drupal_trazer_arquivo($caminho, $executar);
        }
        return $arquivos[$caminho];
    };

    $criados = $simulados = $pulados = 0;
    $problemas = [];

    foreach ($nids as $nid) {
        WP_CLI::line("\nNó {$nid}");

        if (33 === $nid && !$forcar) {
            $problemas[] = "nó 33 recusado";
            WP_CLI::warning('O nó 33 é a primeira versão da notícia dos vencedores do Prêmio 2026: o 34 foi criado no mesmo segundo, editado minutos depois, e é o que vale. /site/node/33 já leva pro post do 34 (ibdmar_drupal_destino_no()). Importe o 34; pra trazer o 33 mesmo assim, use --forcar.');
            continue;
        }

        $existente = get_posts([
            'post_type' => 'any',
            'post_status' => 'any',
            'meta_key' => '_ibdmar_drupal_nid',
            'meta_value' => (string) $nid,
            'posts_per_page' => 1,
            'fields' => 'ids',
            'suppress_filters' => true,
            'lang' => '',
        ]);
        if ($existente) {
            $pulados++;
            $post_existente = get_post($existente[0]);
            WP_CLI::line(sprintf('  = já importado: post %d [%s] "%s" — pulando.', $post_existente->ID, $post_existente->post_status, ibdmar_cli_traducao_titulo($post_existente)));

            // Como o importador da migração: post que ficou sem imagem
            // destacada (download que falhou na primeira vez) ganha outra chance.
            if (!has_post_thumbnail($post_existente->ID)) {
                if (!$executar) {
                    WP_CLI::line('  ! está sem imagem destacada — com --executar, tenta trazer de novo.');
                    continue;
                }
                $no = ibdmar_drupal_buscar_noticia($nid);
                if (is_wp_error($no)) {
                    $problemas[] = "nó {$nid}: " . $no->get_error_message();
                    continue;
                }
                $imagem = $no['imagem'] ? $trazer($no['imagem']['caminho']) : null;
                if ($imagem && $imagem['anexo_id']) {
                    set_post_thumbnail($post_existente->ID, $imagem['anexo_id']);
                    WP_CLI::line("  ~ estava sem imagem destacada: anexo {$imagem['anexo_id']} colocado agora.");
                } elseif ($imagem) {
                    $problemas[] = "nó {$nid}: imagem destacada não baixou ({$imagem['erro']})";
                }
            }
            continue;
        }

        $no = ibdmar_drupal_buscar_noticia($nid);
        if (!is_wp_error($no) && '' === $no['titulo']) {
            $no = new WP_Error('ibdmar_sem_titulo', "o nó {$nid} veio sem título da JSON:API.");
        }
        if (is_wp_error($no)) {
            $problemas[] = "nó {$nid}: " . $no->get_error_message();
            WP_CLI::warning($no->get_error_message());
            continue;
        }

        $data_gmt = gmdate('Y-m-d H:i:s', $no['criado']);
        $data_local = get_date_from_gmt($data_gmt);

        // Links e imagens do Drupal dentro do corpo.
        [$corpo, $trocas] = ibdmar_drupal_trocar_links($no['corpo'], function ($url) use ($executar, &$arquivos, &$motivos) {
            return ibdmar_drupal_novo_link($url, 'pt', $executar, $arquivos, $motivos);
        });
        [$corpo, $textos] = ibdmar_drupal_trocar_textos($corpo);

        $imagem = null;
        if ($no['imagem']) {
            $imagem = $trazer($no['imagem']['caminho']);
        }

        WP_CLI::line(sprintf('  "%s"', $no['titulo']));
        WP_CLI::line(sprintf('  data: %s (horário do site; %s UTC)', $data_local, $data_gmt));
        WP_CLI::line(sprintf('  corpo: %d caracteres | resumo (ACF): %s', mb_strlen($corpo, 'UTF-8'), '' !== $no['chamada'] ? '"' . mb_strimwidth($no['chamada'], 0, 70, '…', 'UTF-8') . '"' : '-'));
        if ($imagem) {
            WP_CLI::line(sprintf(
                '  imagem destacada: %s (%s) — %s',
                $no['imagem']['nome'],
                $no['imagem']['tamanho'] ? size_format($no['imagem']['tamanho']) : '?',
                $imagem['anexo_id'] ? "anexo {$imagem['anexo_id']}" . ('existente' === $imagem['situacao'] ? ', já estava na Mídia' : ', baixado agora') : ('a baixar' === $imagem['situacao'] ? 'a baixar' : 'FALHOU: ' . $imagem['erro'])
            ));
        } else {
            WP_CLI::line('  imagem destacada: -');
        }
        foreach ($trocas as $antigo => $troca) {
            $vezes = $troca[1] > 1 ? " ({$troca[1]}x)" : '';
            WP_CLI::line(null === $troca[0]
                ? "  link no corpo: {$antigo}{$vezes}\n      fica como está: {$motivos[$antigo]}"
                : "  link no corpo: {$antigo}{$vezes}\n      → {$troca[0]}");
        }
        foreach ($textos as $chave => $vezes) {
            [$antigo, $novo] = explode("\0", $chave, 2);
            WP_CLI::line(sprintf("  texto de link: %s%s\n      → %s", $antigo, $vezes > 1 ? " ({$vezes}x)" : '', $novo));
        }

        if (!$executar) {
            $simulados++;
            continue;
        }

        // Sem o kses: rodando no WP-CLI não há usuário com unfiltered_html, e
        // ele tiraria do corpo o que o Drupal já tinha filtrado e publicado
        // (iframe de vídeo, por exemplo) — mesmo motivo do links-drupal.
        // kses_init() devolve os filtros como estavam.
        // (2026-10-21) Via ibdmar_sem_kses(), que devolve os filtros mesmo se
        // algo no meio lançar exceção; e com wp_slash(), porque
        // wp_insert_post() tira uma camada de barras do que recebe — uma "\"
        // no corpo do Drupal sumia.
        $post_id = ibdmar_sem_kses(function () use ($no, $corpo, $data_local, $data_gmt, $nid) {
            return wp_insert_post(wp_slash([
                'post_type' => 'noticia',
                'post_status' => 'publish',
                'post_title' => $no['titulo'],
                'post_content' => $corpo,
                'post_excerpt' => $no['resumo_corpo'],
                'post_date' => $data_local,
                'post_date_gmt' => $data_gmt,
                'meta_input' => [
                    '_ibdmar_drupal_nid' => (string) $nid,
                    '_ibdmar_drupal_tipo' => 'noticias',
                ],
            ]), true);
        });

        if (is_wp_error($post_id)) {
            $problemas[] = "nó {$nid}: " . $post_id->get_error_message();
            WP_CLI::warning("Nó {$nid}: não criou o post — " . $post_id->get_error_message());
            continue;
        }

        if (function_exists('pll_set_post_language')) {
            pll_set_post_language($post_id, 'pt');
        }

        if ('' !== $no['chamada']) {
            if (function_exists('update_field')) {
                update_field('resumo', $no['chamada'], $post_id);
            } else {
                update_post_meta($post_id, 'resumo', wp_slash($no['chamada']));
            }
        }

        if ($imagem && $imagem['anexo_id']) {
            set_post_thumbnail($post_id, $imagem['anexo_id']);
            if ('' !== $no['imagem']['alt'] && !get_post_meta($imagem['anexo_id'], '_wp_attachment_image_alt', true)) {
                update_post_meta($imagem['anexo_id'], '_wp_attachment_image_alt', wp_slash($no['imagem']['alt']));
            }
        } elseif ($imagem) {
            $problemas[] = "nó {$nid}: imagem destacada não baixou";
        }

        // Mesmo formato da pipeline: os idiomas que faltam.
        update_post_meta($post_id, '_ibdmar_traducao_pendente', implode(', ', IBDMAR_TRANSLATE_TARGET_LANGS));

        $criados++;
        WP_CLI::line(sprintf('  + criado: post %d — %s', $post_id, get_permalink($post_id)));
    }

    if ($executar) {
        // /site/node/{nid} (e o 33, que vai pro 34) passa a achar o post novo.
        ibdmar_drupal_limpar_indice();
    }

    WP_CLI::line("\n================ RESUMO ================");
    WP_CLI::line(($executar ? 'Criados: ' . $criados : 'A criar: ' . $simulados) . " | já importados antes: {$pulados}");
    if ($executar && $criados) {
        WP_CLI::line('Tradução: na fila do retry diário (Ferramentas → Log de Tradução IBDMar).');
    }

    if ($problemas) {
        WP_CLI::error('Problemas: ' . implode('; ', $problemas));
    }
    WP_CLI::success($executar ? 'Pronto.' : 'Simulação concluída.');
}

/**
 * Busca o nó na JSON:API pública do Drupal e devolve o que a importação usa
 * (ver ibdmar_drupal_ler_noticia()), ou WP_Error. Se não está entre as
 * notícias, procura nos outros tipos só pra dizer o que é.
 */
function ibdmar_drupal_buscar_noticia($nid)
{
    $resposta = ibdmar_drupal_jsonapi('node/noticias?filter%5Bdrupal_internal__nid%5D=' . (int) $nid . '&include=field_imagem_das_noticias');
    if (is_wp_error($resposta)) {
        return $resposta;
    }

    if (empty($resposta['data'])) {
        foreach (['page', 'article', 'banner_informativo', 'colunas', 'diretoria'] as $tipo) {
            $outro = ibdmar_drupal_jsonapi('node/' . $tipo . '?filter%5Bdrupal_internal__nid%5D=' . (int) $nid);
            if (!is_wp_error($outro) && !empty($outro['data'])) {
                return new WP_Error('ibdmar_tipo', "o nó {$nid} é do tipo '{$tipo}' no Drupal, não notícia — este comando só importa notícia.");
            }
        }
        return new WP_Error('ibdmar_nao_achado', "o nó {$nid} não aparece na JSON:API do Drupal (não existe, não está publicado ou não é notícia).");
    }

    return ibdmar_drupal_ler_noticia($resposta, $nid);
}

/** GET na JSON:API do Drupal; devolve o JSON decodificado ou WP_Error. */
function ibdmar_drupal_jsonapi($caminho)
{
    $url = IBDMAR_DRUPAL_JSONAPI_URL . $caminho;
    $resposta = wp_remote_get($url, [
        'timeout' => 30,
        'user-agent' => 'ibdmar-migration/1.0',
        'headers' => ['Accept' => 'application/vnd.api+json'],
    ]);
    if (is_wp_error($resposta)) {
        return new WP_Error('ibdmar_rede', "não deu pra ler {$url} — " . $resposta->get_error_message());
    }

    $codigo = (int) wp_remote_retrieve_response_code($resposta);
    $dados = json_decode(wp_remote_retrieve_body($resposta), true);
    if (200 !== $codigo || !is_array($dados) || !array_key_exists('data', $dados)) {
        return new WP_Error('ibdmar_jsonapi', "resposta inesperada de {$url} (HTTP {$codigo}) — o Drupal ainda está no ar em ibdmar.org/site?");
    }

    return $dados;
}

/**
 * Do JSON:API de um nó 'noticias' (com include=field_imagem_das_noticias)
 * pro que a importação usa: titulo, corpo (body.processed, ou o value),
 * resumo_corpo (body.summary), chamada (field_chamada), criado (timestamp)
 * e imagem (url, caminho em sites/default/files, nome, alt, tamanho) ou
 * null. WP_Error se o nó não for notícia.
 */
function ibdmar_drupal_ler_noticia(array $resposta, $nid)
{
    $nos = isset($resposta['data']['type']) ? [$resposta['data']] : (array) $resposta['data'];
    $no = null;
    foreach ($nos as $candidato) {
        if ((int) ($candidato['attributes']['drupal_internal__nid'] ?? 0) === (int) $nid) {
            $no = $candidato;
            break;
        }
    }
    if (!$no) {
        return new WP_Error('ibdmar_nao_achado', "a JSON:API não devolveu o nó {$nid}.");
    }
    if ('node--noticias' !== ($no['type'] ?? '')) {
        return new WP_Error('ibdmar_tipo', "o nó {$nid} é '" . ($no['type'] ?? '?') . "', não notícia — este comando só importa notícia.");
    }

    $a = $no['attributes'] ?? [];
    $corpo = (array) ($a['body'] ?? []);
    $chamada = $a['field_chamada'] ?? '';
    if (is_array($chamada)) {
        $chamada = $chamada['value'] ?? '';
    }
    $criado = strtotime((string) ($a['created'] ?? ''));

    $imagem = null;
    $relacao = $no['relationships']['field_imagem_das_noticias']['data'] ?? null;
    if (is_array($relacao) && !isset($relacao['id'])) {
        $relacao = $relacao[0] ?? null; // campo com mais de um valor: a primeira
    }
    if (!empty($relacao['id'])) {
        foreach ((array) ($resposta['included'] ?? []) as $incluido) {
            if (($incluido['id'] ?? '') !== $relacao['id'] || 'file--file' !== ($incluido['type'] ?? '')) {
                continue;
            }
            $url = (string) ($incluido['attributes']['uri']['url'] ?? '');
            if (0 === strpos($url, '/')) {
                $url = 'https://ibdmar.org' . $url; // uri.url já vem com o /site
            }
            $caminho = ibdmar_drupal_arquivo_relativo($url);
            if ('' !== $caminho) {
                $imagem = [
                    'url' => $url,
                    'caminho' => $caminho,
                    'nome' => (string) ($incluido['attributes']['filename'] ?? wp_basename($caminho)),
                    'alt' => trim((string) ($relacao['meta']['alt'] ?? '')),
                    'tamanho' => (int) ($incluido['attributes']['filesize'] ?? 0),
                ];
            }
            break;
        }
    }

    return [
        'nid' => (int) $nid,
        'titulo' => trim((string) ($a['title'] ?? '')),
        'corpo' => (string) (($corpo['processed'] ?? '') ?: ($corpo['value'] ?? '')),
        'resumo_corpo' => trim((string) ($corpo['summary'] ?? '')),
        'chamada' => trim((string) $chamada),
        'criado' => $criado ?: time(),
        'imagem' => $imagem,
    ];
}

// ============================================================
// TRADUÇÃO AUTOMÁTICA AO PUBLICAR (via MyMemory — sem chave/cartão)
// ============================================================

/**
 * Toda vez que um post de um tipo traduzível é publicado pela primeira vez
 * no idioma de origem (pt) e ainda não tem tradução linkada no Polylang pros
 * outros idiomas do site, esta rotina cria automaticamente as versões em
 * en/es/fr e já linka via Polylang — pra não depender de alguém abrir um
 * ticket "Traduz X" e rodar um script manual toda vez que conteúdo novo é
 * publicado (ver IDM-75, IDM-105, IDM-106: mesmo padrão, feito à mão).
 *
 * Cobre todo post_type que o Polylang já trata como traduzível — pergunta
 * em tempo real via pll_is_translated_post_type(), que segue a fonte única
 * já mantida pelo tema (inc/polylang-integration.php, filtro
 * pll_get_post_types). Não precisa conhecer os CPTs do tema nem duplicar
 * essa lista aqui: se amanhã alguém registrar um CPT novo e marcá-lo
 * traduzível do jeito que o projeto já faz hoje, esta pipeline passa a
 * cobri-lo sem mudança de código.
 *
 * 2026-09-13: trocado de DeepL pra MyMemory (api.mymemory.translated.net) —
 * Marcelo não quis ceder cartão de crédito, exigido pelo DeepL até no plano
 * grátis. MyMemory não exige chave nem cartão, mas troca isso por duas
 * limitações confirmadas ao vivo nesta sessão, que o código abaixo existe
 * pra contornar:
 *   1. Limite RÍGIDO de 500 caracteres por requisição (a API responde
 *      403 "QUERY LENGTH LIMIT EXCEEDED" acima disso). Ver
 *      ibdmar_dividir_texto_em_pedacos(): quebra por frase, e por palavra no
 *      raro caso de uma frase sozinha passar de 500 chars.
 *   2. Sem um "tag_handling=html" nativo como o DeepL — mandar o HTML inteiro
 *      (com os comentários de bloco do Gutenberg, tipo "<!-- wp:paragraph -->")
 *      pra API arrisca corromper esses marcadores (confirmado ao vivo: a
 *      tradução comeu um espaço do comentário de fechamento, o que quebra a
 *      regex de parse de blocos do WP core — "<!-- /wp:paragraph -->" virou
 *      "<!--/wp:paragraph -->"). Ver ibdmar_traduzir_texto(): percorre o
 *      HTML via DOMDocument e só manda nó de texto de verdade pra API — os
 *      comentários de bloco são nós de comentário (não de texto) e nunca
 *      chegam a ser tocados. Tags inline no meio de uma frase (<strong>,
 *      <a>, etc.) viram um placeholder alfanumérico (ex. "XPHXX1XX") antes
 *      de mandar a frase INTEIRA de uma vez pra tradução, em vez de traduzir
 *      cada fragmento de texto ao redor da tag isoladamente — testado ao
 *      vivo e confirmado necessário: traduzir os fragmentos separados perdia
 *      o espaço ao redor da tag e saía com qualidade ruim em pedaços curtos
 *      sem contexto de frase (ex.: "& imprensa." sozinho traduziu errado).
 *
 * Configuração (opcional, em wp-config.php — NADA disto é obrigatório pra
 * pipeline funcionar, ao contrário da versão DeepL que dependia de chave):
 *   IBDMAR_MYMEMORY_EMAIL — sobe a cota anônima de 5.000 pra 50.000
 *       caracteres/dia (parâmetro documentado da própria API — sem isso
 *       funciona igual, só com cota menor). Não precisa ir no wp-config.php:
 *       já vem definida no topo deste arquivo, seção "CONFIGURAÇÃO", com o
 *       e-mail institucional (um define() no wp-config.php tem prioridade).
 *   define('IBDMAR_TRADUCAO_DESATIVADA', true); // desliga a pipeline
 *       inteira sem precisar mexer em código.
 *   (2026-10-27) Filtro ibdmar_traducao_glossario — nomes com tradução
 *       fixa por idioma, ou que ficam como estão (ver
 *       ibdmar_traducao_glossario()).
 *
 * A tradução roda de forma assíncrona via WP-Cron, não no próprio request de
 * publicar: com o chunking de 500 chars, traduzir um post_content longo pra
 * 3 idiomas pode virar dezenas de chamadas HTTP sequenciais (bem mais lento
 * que o DeepL, que traduzia um campo inteiro numa chamada só) — rodar isso
 * de forma síncrona travaria a tela de "Publicar" no admin por muitos
 * segundos. ibdmar_traduzir_ao_publicar() só agenda o evento;
 * ibdmar_executar_traducao_agendada() é quem de fato chama a API.
 */

define('IBDMAR_TRANSLATE_SOURCE_LANG', 'pt');
define('IBDMAR_TRANSLATE_TARGET_LANGS', ['en', 'es', 'fr']);
define('IBDMAR_MYMEMORY_LIMITE_CHARS', 500);

// Tags que entram como conteúdo "inline" dentro de uma frase (viram
// placeholder pra não interromper o contexto da tradução) — qualquer outra
// tag (p, div, h1-h6, li, td, blockquote, etc.) é tratada como um container
// de bloco: a função desce recursivamente nela em vez de tentar traduzi-la
// inteira como uma frase só.
define('IBDMAR_MYMEMORY_TAGS_INLINE', ['a', 'strong', 'b', 'em', 'i', 'span', 'sup', 'sub', 'u', 'mark', 'small', 'abbr', 'code', 'br', 'q', 'cite', 'time']);

// (2026-10-21) Quantos posts o retry diário processa por rodada (em cada uma
// das duas filas, criação e atualização), e quantas rodadas seguidas um post
// pode falhar antes de sair da fila. Antes a fila inteira rodava de uma vez
// (um único cron com dezenas de posts × dezenas de chamadas HTTP, que o
// servidor corta no meio), e um post com falha permanente era tentado todo
// dia para sempre. O que passa do lote fica marcado para a rodada seguinte;
// o que passa do limite de tentativas continua marcado (aparece na Auditoria
// de Tradução) e volta para a fila com "Traduzir agora" ou com
// `wp ibdmar traducao enfileirar --executar`.
define('IBDMAR_TRADUCAO_LOTE_RETRY', 5);
define('IBDMAR_TRADUCAO_MAX_TENTATIVAS', 5);

/**
 * (2026-10-21) Roda $callback sem os filtros do kses e os devolve no fim,
 * mesmo se algo no meio lançar exceção. No WP-Cron e no WP-CLI não há
 * usuário com unfiltered_html, e o kses tiraria do texto traduzido o que o
 * original publicado tem (iframe de vídeo, por exemplo) — o conteúdo vem do
 * próprio original, que já passou pelo filtro de quem o publicou.
 * kses_init() recoloca os filtros só se o usuário atual não tiver
 * unfiltered_html, ou seja, deixa como estava.
 */
function ibdmar_sem_kses($callback)
{
    kses_remove_filters();
    try {
        return $callback();
    } finally {
        kses_init();
    }
}

/**
 * (2026-10-21) Trava por post original, para duas rodadas não traduzirem o
 * mesmo post ao mesmo tempo (o evento de publicar, o retry diário, a
 * atualização e o "Traduzir agora" podem coincidir — o WP-Cron dispara a
 * cada visita, e cada rodada leva minutos com dezenas de chamadas à API).
 * Sem ela, as duas viam "EN não existe" e criavam duas traduções em inglês.
 * A trava expira em 10 minutos sem renovação, caso a rodada que a pegou
 * tenha morrido sem soltar (timeout do PHP, por exemplo); quem a tem
 * renova a cada chamada à API (ver ibdmar_traducao_renovar_travas()).
 *
 * (2026-10-21, revisão) A trava guarda "<token>|<hora>", e só quem tem o
 * token renova ou solta: antes, uma rodada que passasse dos 10 minutos e
 * tivesse a trava tomada por outra soltava, no fim, a trava da outra. A
 * disputa é um INSERT IGNORE direto na wp_options (o option_name é chave
 * única), que o banco garante atômico — add_option() lê antes de gravar e
 * pode deixar duas rodadas passarem juntas. Lida e gravada sem o cache de
 * opções do WordPress de propósito, pelo mesmo motivo. Devolve o token, ou
 * false se outra rodada tem a trava.
 */
function ibdmar_traducao_travar($post_id)
{
    global $wpdb;

    $nome = 'ibdmar_trad_trava_' . (int) $post_id;
    $token = wp_generate_password(20, false);
    $inserir = function () use ($wpdb, $nome, $token) {
        return 1 === (int) $wpdb->query($wpdb->prepare(
            "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
            $nome,
            $token . '|' . time()
        ));
    };

    if (!$inserir()) {
        $valor = (string) $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $nome));
        $desde = (int) substr(strrchr($valor, '|') ?: '', 1);
        if ('' !== $valor && time() - $desde < 10 * MINUTE_IN_SECONDS) {
            return false;
        }

        // Trava velha: apaga só se ainda for a mesma que foi lida (outra
        // rodada pode ter tomado nesse meio tempo) e disputa de novo.
        $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s", $nome, $valor));
        if (!$inserir()) {
            return false;
        }
    }

    $GLOBALS['ibdmar_traducao_travas'][(int) $post_id] = $token;

    return $token;
}

function ibdmar_traducao_destravar($post_id, $token)
{
    global $wpdb;

    if (!$token) {
        return;
    }

    $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value LIKE %s",
        'ibdmar_trad_trava_' . (int) $post_id,
        $wpdb->esc_like($token . '|') . '%'
    ));
    unset($GLOBALS['ibdmar_traducao_travas'][(int) $post_id]);
}

/**
 * (2026-10-21, revisão) Renova as travas que esta rodada tem (só as dela,
 * pelo token), no máximo uma vez por minuto, ou sempre com $agora. Chamada
 * antes de cada pedaço mandado à MyMemory: um post longo vira dezenas de
 * chamadas, e renovar só a cada idioma deixava a trava vencer no meio.
 */
function ibdmar_traducao_renovar_travas($agora = false)
{
    global $wpdb;
    static $ultima = 0;

    if (empty($GLOBALS['ibdmar_traducao_travas']) || (!$agora && time() - $ultima < MINUTE_IN_SECONDS)) {
        return;
    }
    $ultima = time();

    foreach ($GLOBALS['ibdmar_traducao_travas'] as $post_id => $token) {
        $wpdb->query($wpdb->prepare(
            "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND option_value LIKE %s",
            $token . '|' . time(),
            'ibdmar_trad_trava_' . (int) $post_id,
            $wpdb->esc_like($token . '|') . '%'
        ));
    }
}

/**
 * (2026-10-21) Conta mais uma rodada com falha na meta $meta do post e
 * devolve true quando chegou ao limite (IBDMAR_TRADUCAO_MAX_TENTATIVAS) —
 * a partir daí o retry diário deixa o post de lado.
 */
function ibdmar_traducao_contar_tentativa($post_id, $meta)
{
    $tentativas = (int) get_post_meta($post_id, $meta, true) + 1;
    update_post_meta($post_id, $meta, $tentativas);

    return $tentativas >= IBDMAR_TRADUCAO_MAX_TENTATIVAS;
}

/**
 * Campos ACF de texto livre a traduzir, por post type — além de
 * post_title/post_content, sempre traduzidos. Fora desta lista (número,
 * data, arquivo, url, seleção, usuário, e-mail, endereço) é copiado como
 * está: não faz sentido traduzir, ou o valor já é internacional.
 * 'page' cobre os campos de página institucional e da Home mesmo pra
 * páginas que não os usam — get_fields() só devolve o que está ativo pra
 * cada post, então uma chave que não se aplica simplesmente não aparece.
 */
function ibdmar_campos_acf_traduziveis($post_type)
{
    // (2026-10-21) Entraram os campos de texto do tema
    // (inc/acf-fields.php), que até aqui eram copiados em português: o
    // conteúdo do Memorial, o parceiro, e nas páginas o "Sobre a Rede", os 4
    // passos de "Como se associar" e a introdução do Estatuto. Ficam de fora,
    // como os do plugin (autor, local, pais): nomes e endereços
    // (citacao_atribuicao, contato_endereco) e o "ano" do evento. No Memorial
    // vão os dois subtítulos: o painel passou a gravar o `subtitulo` do tema,
    // mas os memoriais antigos ainda têm o `subtitulo_memorial` do plugin.
    // Os wysiwyg passam pelo mesmo ibdmar_traduzir_texto() do post_content,
    // que traduz só o texto e mantém o HTML.
    $mapa = [
        'noticia' => ['resumo'],
        'diretoria' => ['cargo'],
        'memorial' => ['subtitulo_memorial', 'subtitulo', 'texto_homenagem', 'trajetoria_texto', 'legado_texto', 'citacao_texto'],
        'publicacao' => ['edicao_volume'],
        'membro_rede' => ['descricao'],
        'parceiro' => ['descricao'],
        'page' => [
            'quem_somos_texto', 'historia_texto', 'missao_texto', 'hero_tagline', 'hero_titulo', 'hero_desc',
            'sobre_rede_texto',
            'passo1_titulo', 'passo1_descricao', 'passo2_titulo', 'passo2_descricao',
            'passo3_titulo', 'passo3_descricao', 'passo4_titulo', 'passo4_descricao',
            'estatuto_intro_texto',
        ],
    ];

    return $mapa[$post_type] ?? [];
}

// O Polylang atribui o idioma no save_post, que roda DEPOIS deste gancho.
// Por isso um post inserido direto como 'publish' (REST, wp post create)
// ainda não tem idioma aqui e não é agendado; os formulários do painel
// inserem como rascunho, definem o idioma e só então publicam (PR #6).
add_action('transition_post_status', 'ibdmar_traduzir_ao_publicar', 20, 3);

function ibdmar_traduzir_ao_publicar($new_status, $old_status, $post)
{
    if ($new_status !== 'publish' || $old_status === 'publish') {
        return;
    }

    if (defined('IBDMAR_TRADUCAO_DESATIVADA') && IBDMAR_TRADUCAO_DESATIVADA) {
        return;
    }

    if (!function_exists('pll_is_translated_post_type') || !function_exists('pll_get_post_language')) {
        return; // Polylang não está ativo neste ambiente.
    }

    // Até 2026-10-03 esta checagem usava pll_get_post_types(), que não
    // existe na API do Polylang (é só o nome do filtro; o homolog roda a
    // 3.8.10). O function_exists() acima dava false e a função saía sem
    // agendar nada: publicar nunca disparou a tradução. O que foi traduzido
    // até aqui passou pelo retry diário (posts marcados) ou pelo "Traduzir
    // agora".
    if (!pll_is_translated_post_type($post->post_type)) {
        return;
    }

    if (pll_get_post_language($post->ID) !== IBDMAR_TRANSLATE_SOURCE_LANG) {
        return; // só traduz a partir do idioma de origem — evita reprocessar as próprias traduções geradas.
    }

    // Um minuto de folga: os formulários do painel publicam primeiro e só
    // depois gravam resumo, categoria e capa (inc/admin-noticias.php,
    // admin-podcast.php). Agendado para time(), qualquer visita nesse meio
    // tempo dispararia o WP-Cron e a tradução copiaria um original ainda sem
    // capa nem resumo.
    if (!wp_next_scheduled('ibdmar_evento_traduzir_post', [$post->ID])) {
        wp_schedule_single_event(time() + MINUTE_IN_SECONDS, 'ibdmar_evento_traduzir_post', [$post->ID]);
    }
}

add_action('ibdmar_evento_traduzir_post', 'ibdmar_executar_traducao_automatica');

/**
 * Porta de entrada dos dois caminhos automáticos (publicar e retry diário):
 * aplica as mesmas exclusões do `wp ibdmar traducao enfileirar` — conteúdo
 * de teste e telas do painel/conta — antes de chamar a API. A checagem fica
 * aqui, na hora de rodar, e não no gancho de publicar, porque o painel grava
 * parte dos dados (termos, campos) só depois de publicar.
 *
 * O "Traduzir agora" chama ibdmar_executar_traducao_agendada() direto, de
 * propósito: é uma escolha de quem clicou e vale para qualquer post.
 */
function ibdmar_executar_traducao_automatica($post_id)
{
    $post = get_post($post_id);

    if ($post && '' !== ibdmar_traducao_motivo_exclusao($post)) {
        delete_post_meta($post_id, '_ibdmar_traducao_pendente');
        return;
    }

    ibdmar_executar_traducao_agendada($post_id);
}

/**
 * Retry diário pra traduções que ficaram pendentes — hoje só acontecem de
 * novo se alguém lembrar de clicar "Traduzir agora" na mão. A causa mais
 * comum é a cota diária da MyMemory estourar (ver
 * ibdmar_mymemory_traduzir_pedaco()); nesse caso não tem nada de errado
 * com o post, só precisa esperar a cota resetar e tentar de novo — o que
 * este evento faz sozinho, sem precisar de ninguém lembrar.
 * ibdmar_executar_traducao_agendada() já refaz a checagem de elegibilidade
 * e só cria o que ainda falta (idempotente), então é seguro rodar em cima
 * de qualquer post marcado como pendente, mesmo que a causa original já
 * não exista mais.
 */
add_action('init', function () {
    // (2026-10-21) Com a pipeline desligada, o evento sai da agenda em vez
    // de continuar agendado (antes ele seguia disparando todo dia, só para
    // sair logo na primeira linha). Religando, volta a ser agendado aqui.
    if (defined('IBDMAR_TRADUCAO_DESATIVADA') && IBDMAR_TRADUCAO_DESATIVADA) {
        if (wp_next_scheduled('ibdmar_evento_retry_traducoes_pendentes')) {
            wp_clear_scheduled_hook('ibdmar_evento_retry_traducoes_pendentes');
        }
        return;
    }

    if (!wp_next_scheduled('ibdmar_evento_retry_traducoes_pendentes')) {
        wp_schedule_event(time(), 'daily', 'ibdmar_evento_retry_traducoes_pendentes');
    }
});

add_action('ibdmar_evento_retry_traducoes_pendentes', 'ibdmar_retry_traducoes_pendentes');

function ibdmar_retry_traducoes_pendentes()
{
    if (defined('IBDMAR_TRADUCAO_DESATIVADA') && IBDMAR_TRADUCAO_DESATIVADA) {
        return;
    }

    // (2026-10-21) No máximo IBDMAR_TRADUCAO_LOTE_RETRY posts por fila e por
    // rodada, e só os que ainda não esgotaram as tentativas (ver a
    // definição das constantes). O resto continua marcado para amanhã.
    $posts_pendentes = get_posts([
        'post_type' => 'any',
        'post_status' => 'publish',
        'meta_query' => ibdmar_traducao_meta_query_fila('_ibdmar_traducao_pendente', '_ibdmar_traducao_tentativas'),
        'posts_per_page' => IBDMAR_TRADUCAO_LOTE_RETRY,
        'fields' => 'ids',
    ]);

    foreach ($posts_pendentes as $post_id) {
        ibdmar_executar_traducao_automatica($post_id);
    }

    // Atualizações de tradução que pararam no meio (cota do dia, rede).
    $sincronizacoes_pendentes = get_posts([
        'post_type' => 'any',
        'post_status' => 'publish',
        'meta_query' => ibdmar_traducao_meta_query_fila('_ibdmar_sincronizacao_pendente', '_ibdmar_sincronizacao_tentativas'),
        'posts_per_page' => IBDMAR_TRADUCAO_LOTE_RETRY,
        'fields' => 'ids',
    ]);

    foreach ($sincronizacoes_pendentes as $post_id) {
        ibdmar_sincronizar_traducoes($post_id);
    }
}

/**
 * (2026-10-21) Filtro do retry diário: posts com a marca $meta_pendente e
 * menos de IBDMAR_TRADUCAO_MAX_TENTATIVAS rodadas com falha ($meta_tentativas).
 */
function ibdmar_traducao_meta_query_fila($meta_pendente, $meta_tentativas)
{
    return [
        'relation' => 'AND',
        ['key' => $meta_pendente, 'compare' => 'EXISTS'],
        [
            'relation' => 'OR',
            ['key' => $meta_tentativas, 'compare' => 'NOT EXISTS'],
            ['key' => $meta_tentativas, 'value' => IBDMAR_TRADUCAO_MAX_TENTATIVAS, 'compare' => '<', 'type' => 'NUMERIC'],
        ],
    ];
}

/**
 * Disparado pelo WP-Cron (ver comentário acima sobre por que isto é
 * assíncrono). Refaz as checagens de elegibilidade porque o estado do post
 * pode ter mudado entre o agendamento e a execução (ex.: alguém já traduziu
 * manualmente, ou mudou o idioma do post).
 */
function ibdmar_executar_traducao_agendada($post_id)
{
    $post = get_post($post_id);

    if (!$post || !function_exists('pll_get_post_language')) {
        return null;
    }

    // (2026-10-21, revisão) Fora do idioma de origem (ou sem idioma), ou de
    // um tipo que o Polylang não traduz: não há o que traduzir, e a marca
    // de pendência sai. Antes ela ficava, e com o lote de 5 do retry diário
    // esses posts ocupavam a fila para sempre sem nunca rodar.
    if (pll_get_post_language($post_id) !== IBDMAR_TRANSLATE_SOURCE_LANG || !pll_is_translated_post_type($post->post_type)) {
        delete_post_meta($post_id, '_ibdmar_traducao_pendente');
        delete_post_meta($post_id, '_ibdmar_traducao_tentativas');
        return null;
    }

    // (2026-10-21) Uma rodada por original de cada vez (ver
    // ibdmar_traducao_travar()). Quem chegou depois sai sem fazer nada: a
    // rodada em andamento já cuida da marca de pendência, e o que ela não
    // conseguir fica para o retry diário. Devolve false para o "Traduzir
    // agora" avisar quem clicou.
    // (2026-10-21, revisão) E reagenda para daqui a 10 minutos, como a
    // atualização faz: se a outra rodada for de um caminho diferente (a
    // atualização, por exemplo), ela não cria os idiomas que faltam.
    $trava = ibdmar_traducao_travar($post_id);
    if (!$trava) {
        error_log("IBDMar: tradução do post {$post_id} já em andamento em outra rodada; reagendada para daqui a 10 minutos.");
        if (!wp_next_scheduled('ibdmar_evento_traduzir_post', [$post_id])) {
            wp_schedule_single_event(time() + 10 * MINUTE_IN_SECONDS, 'ibdmar_evento_traduzir_post', [$post_id]);
        }
        return false;
    }

    try {
        $grupo = function_exists('pll_get_post_translations') ? pll_get_post_translations($post_id) : [];
        $grupo[IBDMAR_TRANSLATE_SOURCE_LANG] = $post_id;

        // (2026-10-21) Tradução que ficou pela metade numa rodada que morreu
        // (rascunho já ligado ao grupo, ainda com a marca
        // _ibdmar_traducao_em_criacao, ver ibdmar_criar_traducao_post()): sai
        // e é criada de novo. Sem isso, o idioma contaria como existente e o
        // rascunho ficaria assim para sempre.
        // (2026-10-21, revisão) Só se ninguém mexeu nele desde a criação: a
        // marca guarda o post_modified_gmt de quando nasceu, e o post tem de
        // continuar rascunho e sem _edit_last (quem edita pelo wp-admin
        // grava essa meta). Vai para a lixeira, não é apagado de vez. Se
        // alguém mexeu, a pessoa assumiu: a marca sai e o post fica.
        foreach (IBDMAR_TRANSLATE_TARGET_LANGS as $idioma_destino) {
            $existente = (int) ($grupo[$idioma_destino] ?? 0);
            if (!$existente) {
                continue;
            }

            $criado_em = get_post_meta($existente, '_ibdmar_traducao_em_criacao', true);
            if ('' !== (string) $criado_em) {
                if (
                    'draft' === get_post_status($existente)
                    && get_post_field('post_modified_gmt', $existente) === $criado_em
                    && !get_post_meta($existente, '_edit_last', true)
                ) {
                    error_log("IBDMar: tradução incompleta {$existente} ('{$idioma_destino}') do post {$post_id}, de uma rodada que não terminou, foi para a lixeira; vai ser criada de novo.");
                    wp_trash_post($existente);
                    // Na lixeira o post continua no grupo do Polylang; sai
                    // dele para o idioma voltar a contar como faltando.
                    unset($grupo[$idioma_destino]);
                    pll_save_post_translations($grupo);
                } else {
                    error_log("IBDMar: tradução incompleta {$existente} ('{$idioma_destino}') do post {$post_id} foi editada por uma pessoa; fica como está.");
                    delete_post_meta($existente, '_ibdmar_traducao_em_criacao');
                }
                continue;
            }

            // (2026-10-21, revisão) Só a tradução que nasceu rascunho porque o
            // original era rascunho (marca _ibdmar_publicar_com_original) é
            // publicada junto com ele — não uma que alguém voltou para
            // rascunho de propósito. E com a data do original agora
            // publicado: a do rascunho podia estar zerada, e o WordPress
            // usaria a data de hoje.
            if (
                'publish' === $post->post_status
                && 'draft' === get_post_status($existente)
                && get_post_meta($existente, '_ibdmar_publicar_com_original', true)
            ) {
                $publicado = ibdmar_sem_kses(function () use ($existente, $post) {
                    return wp_update_post(wp_slash([
                        'ID' => $existente,
                        'post_status' => 'publish',
                        'post_date' => $post->post_date,
                        'post_date_gmt' => $post->post_date_gmt,
                        'edit_date' => true,
                    ]), true);
                });
                if (!is_wp_error($publicado)) {
                    delete_post_meta($existente, '_ibdmar_publicar_com_original');
                }
            }
        }

        // Marca ANTES de chamar a API, com os idiomas que vão ser tentados; o
        // fim desta função atualiza ou apaga a marca. Assim, se a rodada for
        // cortada no meio (um post longo vira dezenas de chamadas), o post
        // continua na fila do retry diário. Muito provavelmente foi um corte
        // desses, somado ao código de antes do PR #22 (que apagava a marca a cada
        // idioma traduzido), que tirou da fila as notícias 293 (ES/FR) e 295 (FR)
        // em 28 e 30/09, sem registro de falha. Sem esta marca prévia, um post
        // recém-publicado (que ainda não tem marca) cairia no mesmo buraco mesmo
        // com o código atual.
        $idiomas_sem_traducao = array_filter(IBDMAR_TRANSLATE_TARGET_LANGS, function ($idioma) use ($grupo) {
            return empty($grupo[$idioma]);
        });
        if ($idiomas_sem_traducao) {
            update_post_meta($post_id, '_ibdmar_traducao_pendente', implode(', ', $idiomas_sem_traducao));
        }

        $faltando = [];

        foreach (IBDMAR_TRANSLATE_TARGET_LANGS as $idioma_destino) {
            if (!empty($grupo[$idioma_destino])) {
                continue; // já existe tradução (manual ou de uma rodada anterior) — não sobrescreve.
            }

            // (2026-10-21) O vínculo com o grupo (pll_save_post_translations)
            // é gravado lá dentro, logo depois de criar o post, e não mais
            // aqui no fim (ver ibdmar_criar_traducao_post()). A trava é
            // renovada a cada idioma (e a cada chamada à API, ver
            // ibdmar_traducao_renovar_travas()).
            ibdmar_traducao_renovar_travas(true);
            $novo_post_id = ibdmar_criar_traducao_post($post, $idioma_destino, $grupo);

            if ($novo_post_id) {
                $grupo[$idioma_destino] = $novo_post_id;
            } else {
                $faltando[] = $idioma_destino;
            }
        }

        // A marca de pendência (que o retry diário e a tela Auditoria de Tradução
        // leem) só sai quando TODOS os idiomas existem. Até 2026-09-29 ela era
        // gravada e apagada idioma a idioma, dentro de ibdmar_criar_traducao_post():
        // se o EN falhasse e o ES desse certo logo depois, o sucesso do ES apagava
        // a marca, e o EN nunca mais era tentado de novo sozinho.
        if ($faltando) {
            update_post_meta($post_id, '_ibdmar_traducao_pendente', implode(', ', $faltando));

            // (2026-10-21) Conta a rodada com falha. No limite, o retry
            // diário para de tentar (a marca continua, para a Auditoria de
            // Tradução mostrar o post) e o Log de Tradução registra.
            if (ibdmar_traducao_contar_tentativa($post_id, '_ibdmar_traducao_tentativas')) {
                error_log("IBDMar: post {$post_id} falhou em " . IBDMAR_TRADUCAO_MAX_TENTATIVAS . ' rodadas de tradução seguidas; o retry diário deixa de tentar.');
                ibdmar_registrar_log_traducao($post, implode(', ', $faltando), 'falha', sprintf(
                    __('Falhou em %d rodadas seguidas; o retry diário deixou de tentar. Use "Traduzir agora" para tentar de novo.', 'ibdmar'),
                    IBDMAR_TRADUCAO_MAX_TENTATIVAS
                ));
            }
        } else {
            delete_post_meta($post_id, '_ibdmar_traducao_pendente');
            delete_post_meta($post_id, '_ibdmar_traducao_tentativas');
        }
    } finally {
        ibdmar_traducao_destravar($post_id, $trava);
    }

    return true;
}

/**
 * (2026-10-21) Ordem nova: o post traduzido nasce como rascunho, já com
 * idioma e vínculo com o original, recebe imagem, termos e campos, e só no
 * fim é publicado (se o original estiver publicado). Até aqui ele nascia
 * publicado, sem idioma, e só era ligado ao original pelo chamador depois de
 * mais chamadas à API (termos, campos ACF): nesse intervalo, um post em
 * português (idioma padrão) com o texto em inglês ficava no ar, e se a
 * rodada morresse no meio (timeout, cota), ficava para sempre — solto, sem
 * vínculo, e a próxima rodada criava outro.
 *
 * $grupo é o grupo de traduções do original como está agora; o vínculo do
 * post novo é gravado nele aqui dentro.
 */
function ibdmar_criar_traducao_post($post_original, $idioma_destino, $grupo = [])
{
    $titulo_parcial = false;
    $conteudo_parcial = false;
    $titulo_traduzido = ibdmar_traduzir_texto($post_original->post_title, $idioma_destino, $titulo_parcial);
    $conteudo_traduzido = ibdmar_traduzir_texto($post_original->post_content, $idioma_destino, $conteudo_parcial);

    // A marca de pendência é cuidada por quem chama
    // (ibdmar_executar_traducao_agendada()), que vê todos os idiomas juntos.
    if ($titulo_traduzido === null || $conteudo_traduzido === null) {
        error_log("IBDMar: falha ao traduzir post {$post_original->ID} ({$post_original->post_type}) pra '{$idioma_destino}' — ver log da API MyMemory acima.");
        ibdmar_registrar_log_traducao($post_original, $idioma_destino, 'falha', __('Falha ao chamar a API de tradução (MyMemory) — ver detalhes no error_log do servidor.', 'ibdmar'));
        return null;
    }

    // Mesma data do original. Sem post_date, o WordPress usa a hora em que
    // a tradução rodou: em 03/10 o /en/ listava notícias de 2024 e 2025
    // vindas do Drupal como as mais recentes, porque foram as últimas a
    // passar pela fila. As que já nasceram assim são corrigidas com
    // `wp ibdmar traducao corrigir-datas` (mais abaixo).
    // (2026-10-21) Sem kses e com wp_slash(), ver ibdmar_sem_kses(): rodando
    // no WP-Cron o kses tirava da tradução o iframe de vídeo do original, e
    // wp_insert_post() tira uma camada de barras do que recebe.
    $novo_post_id = ibdmar_sem_kses(function () use ($post_original, $titulo_traduzido, $conteudo_traduzido) {
        return wp_insert_post(wp_slash([
            'post_type' => $post_original->post_type,
            'post_title' => $titulo_traduzido,
            'post_content' => $conteudo_traduzido,
            'post_status' => 'draft',
            'post_author' => $post_original->post_author,
            'post_date' => $post_original->post_date,
            'post_date_gmt' => $post_original->post_date_gmt,
            // Sai no fim desta função; se ficar, a rodada morreu no meio
            // (ver ibdmar_executar_traducao_agendada()). O valor de verdade
            // (post_modified_gmt) é gravado logo abaixo.
            'meta_input' => ['_ibdmar_traducao_em_criacao' => 1],
        ]), true);
    });

    // (2026-10-21, revisão) Hora em que o rascunho nasceu, para a limpeza de
    // rodadas mortas saber se alguém mexeu nele depois.
    if (!is_wp_error($novo_post_id)) {
        update_post_meta($novo_post_id, '_ibdmar_traducao_em_criacao', get_post_field('post_modified_gmt', $novo_post_id));
    }

    if (is_wp_error($novo_post_id)) {
        error_log("IBDMar: falha ao criar post traduzido ('{$idioma_destino}') a partir de {$post_original->ID}: " . $novo_post_id->get_error_message());
        ibdmar_registrar_log_traducao($post_original, $idioma_destino, 'falha', $novo_post_id->get_error_message());
        return null;
    }

    // Idioma ANTES de qualquer taxonomia — na ordem inversa, o Polylang
    // reverte o termo pro idioma ainda-padrão do post silenciosamente
    // (gotcha documentado e já sofrido em IDM-106).
    pll_set_post_language($novo_post_id, $idioma_destino);

    // (2026-10-21) Vínculo logo em seguida, antes de qualquer outra chamada
    // à API: se a rodada morrer daqui em diante, a próxima já encontra este
    // idioma no grupo e não cria outro.
    $grupo[IBDMAR_TRANSLATE_SOURCE_LANG] = $post_original->ID;
    $grupo[$idioma_destino] = $novo_post_id;
    pll_save_post_translations($grupo);

    $thumbnail_id = get_post_thumbnail_id($post_original->ID);
    if ($thumbnail_id) {
        set_post_thumbnail($novo_post_id, $thumbnail_id);
    }

    // Página traduzida precisa do mesmo modelo (page_template) da original —
    // sem isso renderiza com o modelo padrão em vez do certo, e as regras de
    // localização do ACF baseadas em page_template (ex. group_ibdmar_instituto)
    // não reconhecem o post novo.
    $modelo_pagina = get_post_meta($post_original->ID, '_wp_page_template', true);
    if ($modelo_pagina) {
        update_post_meta($novo_post_id, '_wp_page_template', $modelo_pagina);
    }

    // (2026-10-21) O que não deu para traduzir nesta rodada, para o log
    // registrar "parcial" em vez de "sucesso" (antes a falha era silenciosa).
    // (2026-10-27) Título e texto com algum trecho que ficou em português
    // (resposta estragada, ver ibdmar_traduzir_texto()) entram como os
    // campos ACF que falharam: a atualização os refaz no retry diário.
    $termos_falhos = [];
    $campos_falhos = array_keys(array_filter(['post_title' => $titulo_parcial, 'post_content' => $conteudo_parcial]));

    foreach (get_object_taxonomies($post_original->post_type) as $taxonomia) {
        if (!function_exists('pll_is_translated_taxonomy') || !pll_is_translated_taxonomy($taxonomia)) {
            continue;
        }

        foreach (wp_get_post_terms($post_original->ID, $taxonomia) as $termo_original) {
            $termo_id_destino = ibdmar_termo_no_idioma($termo_original, $taxonomia, $idioma_destino);
            if ($termo_id_destino) {
                wp_set_object_terms($novo_post_id, [(int) $termo_id_destino], $taxonomia, true);
            } else {
                $termos_falhos[] = $termo_original->name;
            }
        }
    }

    if (function_exists('get_fields') && function_exists('update_field')) {
        $campos_traduziveis = ibdmar_campos_acf_traduziveis($post_original->post_type);

        // Valores BRUTOS (segundo argumento false), do jeito que estão no
        // banco — é o formato que update_field() espera receber. Até
        // 2026-09-29 vinham formatados, e a cópia estragava dois tipos de
        // campo: arquivo com retorno 'url' (arquivo_pdf de Livro e de
        // Portaria) virava 0, porque o ACF não tira o ID de uma URL, e a
        // tradução ficava sem o PDF; 'oembed' (url_youtube do Vídeo) gravava o
        // HTML do player no lugar do link.
        foreach ((get_fields($post_original->ID, false) ?: []) as $nome_campo => $valor) {
            if (in_array($nome_campo, $campos_traduziveis, true) && is_string($valor) && $valor !== '') {
                $campo_parcial = false;
                $valor_traduzido = ibdmar_traduzir_texto($valor, $idioma_destino, $campo_parcial);
                if (null === $valor_traduzido || $campo_parcial) {
                    // Fica o português por enquanto (melhor que o campo
                    // vazio na página), marcado para a atualização refazer.
                    // (2026-10-27) Com tradução parcial, fica o que foi
                    // traduzido, com o trecho estragado em português.
                    $campos_falhos[] = 'acf:' . $nome_campo;
                }
                update_field($nome_campo, $valor_traduzido ?? $valor, $novo_post_id);
            } else {
                update_field($nome_campo, $valor, $novo_post_id);
            }
        }
    }

    // (2026-10-21) O laço acima copia o ID cru de um campo que aponta para
    // outro post (o documento em inglês apontava para o evento em
    // português). A cópia dos campos que não são texto troca pela tradução
    // daquele post, quando existe (ver ibdmar_copiar_campos_fixos()).
    // (2026-10-21, revisão) Antes, a referência: o que acabou de ser copiado
    // do original conta como gravado pela cópia, e a tradução passa a
    // acompanhar o original nesses campos.
    ibdmar_campos_fixos_gravar_base($novo_post_id, $post_original);
    ibdmar_copiar_campos_fixos($post_original->ID);

    update_post_meta($novo_post_id, '_ibdmar_auto_traduzido', 1);

    // Referência de cada campo, para a tradução acompanhar as mudanças do
    // original (ver ibdmar_sincronizar_traducoes()).
    // (2026-10-21) Os campos que falharam ganham referência "falhou" (ver
    // ibdmar_traducao_gravar_base()), que a atualização refaz; e o original
    // entra na fila dela (_ibdmar_sincronizacao_pendente), que o retry
    // diário roda. Antes gravava a referência do português como se fosse a
    // tradução, e o campo nunca mais era tentado.
    ibdmar_traducao_gravar_base($post_original->ID, $novo_post_id, null, $campos_falhos);
    if ($campos_falhos) {
        update_post_meta($post_original->ID, '_ibdmar_sincronizacao_pendente', 1);
    }

    // Publica só agora, com tudo no lugar, e só se o original estiver
    // publicado ("Traduzir agora" num rascunho deixa a tradução em rascunho).
    // wp_update_post() repassa o texto pelo kses de novo, daí o
    // ibdmar_sem_kses() aqui também.
    if ('publish' === $post_original->post_status) {
        $publicado = ibdmar_sem_kses(function () use ($novo_post_id, $post_original) {
            return wp_update_post(wp_slash([
                'ID' => $novo_post_id,
                'post_status' => 'publish',
                'post_date' => $post_original->post_date,
                'post_date_gmt' => $post_original->post_date_gmt,
                'edit_date' => true,
            ]), true);
        });

        if (is_wp_error($publicado)) {
            // Sem publicar, o rascunho ligado ao grupo faria a próxima rodada
            // achar que este idioma já existe. Sai inteiro, e o idioma volta
            // para a fila.
            error_log("IBDMar: falha ao publicar a tradução {$novo_post_id} ('{$idioma_destino}') de {$post_original->ID}: " . $publicado->get_error_message());
            ibdmar_registrar_log_traducao($post_original, $idioma_destino, 'falha', $publicado->get_error_message());
            wp_delete_post($novo_post_id, true);
            return null;
        }
    }

    delete_post_meta($novo_post_id, '_ibdmar_traducao_em_criacao');

    // (2026-10-21, revisão) Ficou rascunho só porque o original é rascunho:
    // marca para ser publicada quando ele for (ver
    // ibdmar_executar_traducao_agendada()).
    if ('publish' !== $post_original->post_status) {
        update_post_meta($novo_post_id, '_ibdmar_publicar_com_original', 1);
    }

    if ($termos_falhos || $campos_falhos) {
        $partes = [];
        if ($campos_falhos) {
            $partes[] = sprintf(__('campos em português até a próxima tentativa: %s', 'ibdmar'), implode(', ', array_map('ibdmar_traducao_rotulo_campo', $campos_falhos)));
        }
        if ($termos_falhos) {
            $partes[] = sprintf(__('termos não traduzidos (ficaram sem atribuir, conferir à mão): %s', 'ibdmar'), implode(', ', $termos_falhos));
        }
        error_log("IBDMar: tradução {$novo_post_id} ('{$idioma_destino}') de {$post_original->ID} criada com falhas — " . implode('; ', $partes));
        ibdmar_registrar_log_traducao($post_original, $idioma_destino, 'parcial', sprintf(__('Tradução criada, mas incompleta: %s.', 'ibdmar'), implode('; ', $partes)), $novo_post_id);
    } else {
        ibdmar_registrar_log_traducao($post_original, $idioma_destino, 'sucesso', '', $novo_post_id);
    }

    return $novo_post_id;
}

/**
 * Log das tentativas de tradução (automática ao publicar, ou manual via
 * "Traduzir agora" — as duas passam por ibdmar_criar_traducao_post() acima,
 * então uma linha de log cobre as duas). Guardado em wp_options como uma
 * lista simples (mais recente primeiro, até 200 entradas) — não precisa de
 * tabela própria pro volume de conteúdo deste site. Visível em Ferramentas →
 * Log de Tradução IBDMar.
 */
function ibdmar_registrar_log_traducao($post_original, $idioma_destino, $status, $detalhe = '', $novo_post_id = null)
{
    $log = get_option('ibdmar_log_traducao', []);

    array_unshift($log, [
        'quando' => current_time('mysql'),
        'post_id' => $post_original->ID,
        'post_type' => $post_original->post_type,
        'titulo' => $post_original->post_title,
        'idioma' => $idioma_destino,
        'status' => $status,
        'detalhe' => $detalhe,
        'novo_post_id' => $novo_post_id,
    ]);

    update_option('ibdmar_log_traducao', array_slice($log, 0, 200), false);
}

add_action('admin_menu', function () {
    add_management_page(
        __('Log de Tradução IBDMar', 'ibdmar'),
        __('Log de Tradução', 'ibdmar'),
        // (2026-10-21) 'edit_others_posts' (Editor e Administrador), a mesma
        // regra do painel; com 'edit_posts' a página abria para Colaborador e
        // Autor, com títulos e links de posts de outras pessoas.
        'edit_others_posts',
        'ibdmar-log-traducao',
        'ibdmar_renderizar_pagina_log_traducao'
    );
});

function ibdmar_renderizar_pagina_log_traducao()
{
    if (!current_user_can('edit_others_posts')) {
        wp_die(esc_html__('Sem permissão.', 'ibdmar'));
    }

    $log = get_option('ibdmar_log_traducao', []);
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Log de Tradução IBDMar', 'ibdmar'); ?></h1>
        <p>
            <?php esc_html_e('Últimas tentativas de tradução automática, mais recente primeiro — cobre o disparo ao publicar, o "Traduzir agora" manual e a atualização das traduções quando o original muda. "Desatualizada" quer dizer que o original mudou, mas a tradução tinha sido editada por uma pessoa e não foi sobrescrita: confira e ajuste à mão. "Parcial" quer dizer que a tradução foi criada, mas algum campo ficou em português (a atualização tenta de novo) ou algum termo ficou sem atribuir (conferir à mão). Guarda as últimas 200 entradas.', 'ibdmar'); ?>
        </p>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th><?php esc_html_e('Quando', 'ibdmar'); ?></th>
                    <th><?php esc_html_e('Post original', 'ibdmar'); ?></th>
                    <th><?php esc_html_e('Idioma', 'ibdmar'); ?></th>
                    <th><?php esc_html_e('Status', 'ibdmar'); ?></th>
                    <th><?php esc_html_e('Detalhe', 'ibdmar'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($log)) : ?>
                    <tr>
                        <td colspan="5"><?php esc_html_e('Nada registrado ainda.', 'ibdmar'); ?></td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($log as $entrada) : ?>
                    <tr>
                        <td><?php echo esc_html($entrada['quando']); ?></td>
                        <td>
                            <a href="<?php echo esc_url((string) get_edit_post_link($entrada['post_id'])); ?>">
                                <?php echo esc_html($entrada['titulo'] ?: __('(sem título)', 'ibdmar')); ?>
                            </a>
                            (#<?php echo (int) $entrada['post_id']; ?>, <?php echo esc_html($entrada['post_type']); ?>)
                        </td>
                        <td><?php echo esc_html(strtoupper($entrada['idioma'])); ?></td>
                        <td>
                            <?php if (in_array($entrada['status'], ['sucesso', 'atualizada', 'desatualizada', 'parcial'], true)) : ?>
                                <?php if ('sucesso' === $entrada['status']) : ?>
                                    <span style="color:#1a7f37;">✓ <?php esc_html_e('Sucesso', 'ibdmar'); ?></span>
                                <?php elseif ('atualizada' === $entrada['status']) : ?>
                                    <span style="color:#1a7f37;">↻ <?php esc_html_e('Atualizada', 'ibdmar'); ?></span>
                                <?php elseif ('parcial' === $entrada['status']) : ?>
                                    <?php // (2026-10-21) Tradução criada com campos ou termos que falharam (ver ibdmar_criar_traducao_post()). ?>
                                    <span style="color:#9a6700;">! <?php esc_html_e('Parcial', 'ibdmar'); ?></span>
                                <?php else : ?>
                                    <span style="color:#9a6700;">! <?php esc_html_e('Desatualizada', 'ibdmar'); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($entrada['novo_post_id'])) : ?>
                                    — <a href="<?php echo esc_url((string) get_edit_post_link($entrada['novo_post_id'])); ?>"><?php esc_html_e('ver tradução', 'ibdmar'); ?></a>
                                <?php endif; ?>
                            <?php else : ?>
                                <span style="color:#c00;">✗ <?php esc_html_e('Falha', 'ibdmar'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($entrada['detalhe']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Resolve o termo equivalente no idioma de destino (mesmo padrão de
 * inc/nav-fallback.php no tema, com o idioma explícito em vez do idioma
 * "atual" da requisição, que não existe rodando em background aqui). Cria e
 * linka a versão traduzida do termo se ainda não existir — mesma mecânica
 * que foi feita à mão em IDM-106 pra "Livro" → "Book"/"Libro"/"Livre".
 */
function ibdmar_termo_no_idioma($termo_original, $taxonomia, $idioma_destino)
{
    $termo_id_destino = pll_get_term($termo_original->term_id, $idioma_destino);
    if ($termo_id_destino) {
        return $termo_id_destino;
    }

    // (2026-10-27) Nome que voltou estragado e ficou em português conta como
    // falha: o termo criado aqui é reaproveitado para sempre, e um termo em
    // inglês com nome em português não seria corrigido por ninguém. Sem
    // termo, o Log de Tradução manda conferir à mão.
    $nome_parcial = false;
    $nome_traduzido = ibdmar_traduzir_texto($termo_original->name, $idioma_destino, $nome_parcial);
    if ($nome_traduzido === null || $nome_parcial) {
        return null;
    }

    // (2026-10-26) Slug próprio do idioma. Sem slug, o WordPress recusa um
    // termo com o mesmo nome de outro da taxonomia ("term_exists"), e todo
    // termo cujo nome não muda na tradução (Podcast; Institucional em
    // espanhol) falhava: os episódios traduzidos ficavam sem tipo, a página
    // Podcast de EN/ES/FR listava os episódios em português e o episódio
    // traduzido aparecia como livro. Um termo do idioma com esse slug que
    // tenha sobrado de uma rodada anterior é reaproveitado.
    $slug = sanitize_title($nome_traduzido) . '-' . $idioma_destino;
    $existente = get_term_by('slug', $slug, $taxonomia);
    if ($existente && $idioma_destino === pll_get_term_language($existente->term_id)) {
        $novo_termo_id = (int) $existente->term_id;
    } else {
        $criado = wp_insert_term($nome_traduzido, $taxonomia, ['slug' => $slug]);
        if (is_wp_error($criado)) {
            error_log("IBDMar: falha ao criar termo '{$nome_traduzido}' ({$taxonomia}/{$idioma_destino}): " . $criado->get_error_message());
            return null;
        }
        $novo_termo_id = (int) $criado['term_id'];
        pll_set_term_language($novo_termo_id, $idioma_destino);
    }

    $grupo_termo = function_exists('pll_get_term_translations') ? pll_get_term_translations($termo_original->term_id) : [];
    $grupo_termo[pll_get_term_language($termo_original->term_id)] = $termo_original->term_id;
    $grupo_termo[$idioma_destino] = $novo_termo_id;
    pll_save_term_translations($grupo_termo);

    return $novo_termo_id;
}

/**
 * Link "Traduzir agora" na listagem de cada CPT/página traduzível — cobre
 * (a) conteúdo publicado antes desta pipeline existir (ex.: as notícias do
 * Drupal na IDM-80 que forem publicadas só em PT) e (b) retry depois de uma
 * falha (ver seção "Falhas de tradução automática" na tela Auditoria de
 * Tradução). Só aparece pra quem pode editar o post e só no idioma de origem.
 * Ao contrário do fluxo de publicação, roda SÍNCRONO de propósito — é uma
 * ação manual e deliberada, faz sentido o usuário esperar o resultado.
 */
add_filter('post_row_actions', 'ibdmar_acao_traduzir_agora', 10, 2);
add_filter('page_row_actions', 'ibdmar_acao_traduzir_agora', 10, 2);

function ibdmar_acao_traduzir_agora($actions, $post)
{
    if (defined('IBDMAR_TRADUCAO_DESATIVADA') && IBDMAR_TRADUCAO_DESATIVADA) {
        return $actions;
    }

    if (!current_user_can('edit_post', $post->ID) || !function_exists('pll_get_post_language')) {
        return $actions;
    }

    if (pll_get_post_language($post->ID) !== IBDMAR_TRANSLATE_SOURCE_LANG) {
        return $actions;
    }

    $url = wp_nonce_url(
        admin_url('admin-post.php?action=ibdmar_traduzir_agora&post_id=' . $post->ID),
        'ibdmar_traduzir_agora_' . $post->ID
    );

    $actions['ibdmar_traduzir_agora'] = '<a href="' . esc_url($url) . '">' . esc_html__('Traduzir agora', 'ibdmar') . '</a>';

    return $actions;
}

add_action('admin_post_ibdmar_traduzir_agora', 'ibdmar_handle_traduzir_agora');

function ibdmar_handle_traduzir_agora()
{
    $post_id = isset($_GET['post_id']) ? (int) $_GET['post_id'] : 0;

    if (!$post_id || !current_user_can('edit_post', $post_id)) {
        wp_die(esc_html__('Ação não autorizada.', 'ibdmar'));
    }

    check_admin_referer('ibdmar_traduzir_agora_' . $post_id);

    $post = get_post($post_id);

    if (!$post || !function_exists('pll_get_post_language') || pll_get_post_language($post_id) !== IBDMAR_TRANSLATE_SOURCE_LANG) {
        wp_die(esc_html__('Este post não está no idioma de origem — nada a traduzir.', 'ibdmar'));
    }

    // (2026-10-21) Clicar é pedir de novo: zera as rodadas com falha, e o
    // post volta para a fila do retry diário se ainda faltar algo.
    delete_post_meta($post_id, '_ibdmar_traducao_tentativas');

    // Mesma rotina do disparo automático (antes era uma cópia do laço dela),
    // para a marca de pendência seguir a mesma regra nos dois caminhos.
    // (2026-10-21) false = outra rodada (cron) está traduzindo este post agora.
    if (false === ibdmar_executar_traducao_agendada($post_id)) {
        wp_die(
            esc_html__('Este post já está sendo traduzido agora (pela tradução automática). Espere alguns minutos e confira o Log de Tradução.', 'ibdmar'),
            '',
            ['back_link' => true]
        );
    }

    wp_safe_redirect(wp_get_referer() ?: admin_url('edit.php?post_type=' . $post->post_type));
    exit;
}

// ============================================================
// TRADUÇÕES ACOMPANHAM O ORIGINAL
// ============================================================

/**
 * Até 2026-10-09 a tradução automática só rodava na primeira publicação, e
 * ibdmar_executar_traducao_agendada() nunca sobrescreve uma tradução que já
 * existe. Uma notícia corrigida, ou a Política de Privacidade trocada pelo
 * texto final do jurídico, ficava com as versões em inglês, espanhol e
 * francês no texto antigo.
 *
 * Agora, quando um original em português já traduzido é salvo publicado, a
 * tradução de cada campo que mudou (título, texto e os campos ACF de
 * ibdmar_campos_acf_traduziveis()) é refeita um minuto depois, pelo WP-Cron,
 * como na tradução ao publicar. Só campo por campo, e só se ninguém editou
 * aquele campo na tradução: cada tradução guarda, por campo, o md5 do texto
 * do original de onde saiu e o md5 do que a máquina gravou (meta
 * _ibdmar_trad_base). Se o texto atual da tradução não bate com o da
 * máquina, alguém o corrigiu à mão: o campo não é sobrescrito e o Log de
 * Tradução registra "Desatualizada", uma vez por versão do original.
 *
 * Tradução sem referência (feita à mão, ou automática antes desta rotina)
 * não é tocada. As automáticas antigas ganham referência com
 * `wp ibdmar traducao registrar-base`, que deixa o título de fora de
 * propósito: título traduzido à máquina é o que mais se corrige à mão.
 *
 * Endereço (slug), data e autor não mudam. A imagem destacada e os campos que
 * não são texto (data do evento, link, PDF...) acompanham o original desde
 * 2026-10-21, na hora e sem a MyMemory (ver a seção seguinte).
 * Se a cota da MyMemory acabar no meio, o original fica marcado
 * (_ibdmar_sincronizacao_pendente) e o retry diário tenta de novo.
 */

/**
 * Campos de texto que a tradução automática traduz, com o valor gravado no
 * banco: título, texto e os campos ACF traduzíveis do tipo ('acf:<nome>').
 */
function ibdmar_traducao_campos_texto($post_id)
{
    $post = get_post($post_id);
    if (!$post) {
        return [];
    }

    $campos = [
        'post_title' => (string) $post->post_title,
        'post_content' => (string) $post->post_content,
    ];

    if (function_exists('get_field')) {
        foreach (ibdmar_campos_acf_traduziveis($post->post_type) as $nome) {
            $valor = get_field($nome, $post->ID, false);
            if (is_string($valor)) {
                $campos['acf:' . $nome] = $valor;
            }
        }
    }

    return $campos;
}

/**
 * Grava na tradução a referência dos campos indicados (todos, sem $campos),
 * lida do banco depois de gravar: o que a máquina gerou pode ter passado
 * pelos filtros do WordPress, e é o valor gravado que se compara depois.
 *
 * (2026-10-21) Os campos de $falhos (tradução falhou, ficou o português)
 * ganham 'origem' vazia, que nunca bate com o md5 do original: a
 * atualização (ibdmar_sincronizar_traducoes()) os vê como "o original
 * mudou" e, como o 'gerado' bate com o que está gravado, como não editados
 * por uma pessoa — e os traduz de novo. Sem referência nenhuma não
 * funcionaria: campo sem referência e com texto conta como editado à mão.
 */
function ibdmar_traducao_gravar_base($original_id, $traducao_id, $campos = null, $falhos = [])
{
    $originais = ibdmar_traducao_campos_texto($original_id);
    $traduzidos = ibdmar_traducao_campos_texto($traducao_id);

    $base = get_post_meta($traducao_id, '_ibdmar_trad_base', true);
    $base = is_array($base) ? $base : [];

    foreach ($originais as $campo => $valor) {
        if (null !== $campos && !in_array($campo, $campos, true)) {
            continue;
        }
        $base[$campo] = [
            'origem' => in_array($campo, $falhos, true) ? '' : md5($valor),
            'gerado' => md5($traduzidos[$campo] ?? ''),
        ];
    }

    update_post_meta($traducao_id, '_ibdmar_trad_base', $base);
}

/** Nome do campo para o Log de Tradução. */
function ibdmar_traducao_rotulo_campo($campo)
{
    if ('post_title' === $campo) {
        return __('título', 'ibdmar');
    }
    if ('post_content' === $campo) {
        return __('texto', 'ibdmar');
    }

    return substr($campo, 4);
}

// As marcas da tradução automática são de cada post. Com "Campos
// personalizados" ligado na sincronização do Polylang, ele copiaria a
// referência de uma tradução para o original e para as outras.
// (2026-10-21) Também os campos ACF traduzíveis do tipo (e a meta "_<nome>"
// que o ACF grava ao lado de cada um, com a chave do campo): cada idioma tem
// o próprio texto. Sem isso, com a sincronização ligada, a tradução de um
// campo gravada aqui em inglês era copiada pelo Polylang de volta para o
// original em português e para o espanhol e o francês.
add_filter('pll_copy_post_metas', function ($metas, $sync = false, $from = 0) {
    $fora = ['_ibdmar_trad_base', '_ibdmar_auto_traduzido', '_ibdmar_traducao_pendente', '_ibdmar_sincronizacao_pendente', '_ibdmar_traducao_tentativas', '_ibdmar_sincronizacao_tentativas', '_ibdmar_traducao_em_criacao', '_ibdmar_publicar_com_original', '_ibdmar_campos_fixos_base'];

    foreach (ibdmar_campos_acf_traduziveis(get_post_type($from)) as $nome) {
        $fora[] = $nome;
        $fora[] = '_' . $nome;
    }

    return array_values(array_diff((array) $metas, $fora));
}, 10, 3);

add_action('save_post', 'ibdmar_agendar_sincronizacao_traducoes', 99, 3);

function ibdmar_agendar_sincronizacao_traducoes($post_id, $post, $update)
{
    if (!$update || wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || 'publish' !== $post->post_status) {
        return;
    }

    if (defined('IBDMAR_TRADUCAO_DESATIVADA') && IBDMAR_TRADUCAO_DESATIVADA) {
        return;
    }

    if (!function_exists('pll_get_post_language') || !pll_is_translated_post_type($post->post_type)) {
        return;
    }

    // Só o original: as traduções gravadas por esta rotina (e as editadas à
    // mão) estão em outro idioma e param aqui.
    if (pll_get_post_language($post_id) !== IBDMAR_TRANSLATE_SOURCE_LANG || '' !== ibdmar_traducao_motivo_exclusao($post)) {
        return;
    }

    $grupo = pll_get_post_translations($post_id);
    unset($grupo[IBDMAR_TRANSLATE_SOURCE_LANG]);
    if (!$grupo) {
        return; // ainda sem tradução: quem cria é a tradução ao publicar.
    }

    // (2026-10-21) Salvar de novo é uma versão nova do original: zera as
    // rodadas com falha da atualização anterior.
    delete_post_meta($post_id, '_ibdmar_sincronizacao_tentativas');

    // Um minuto, como na tradução ao publicar: os formulários do painel
    // gravam os campos ACF depois de salvar o post.
    if (!wp_next_scheduled('ibdmar_evento_sincronizar_traducoes', [$post_id])) {
        wp_schedule_single_event(time() + MINUTE_IN_SECONDS, 'ibdmar_evento_sincronizar_traducoes', [$post_id]);
    }
}

add_action('ibdmar_evento_sincronizar_traducoes', 'ibdmar_sincronizar_traducoes');

function ibdmar_sincronizar_traducoes($post_id)
{
    $post = get_post($post_id);

    if (!$post || 'publish' !== $post->post_status || !function_exists('pll_get_post_language')) {
        return;
    }

    if (defined('IBDMAR_TRADUCAO_DESATIVADA') && IBDMAR_TRADUCAO_DESATIVADA) {
        return;
    }

    if (pll_get_post_language($post_id) !== IBDMAR_TRANSLATE_SOURCE_LANG || '' !== ibdmar_traducao_motivo_exclusao($post)) {
        delete_post_meta($post_id, '_ibdmar_sincronizacao_pendente');
        return;
    }

    // (2026-10-21) Mesma trava da criação (ver ibdmar_traducao_travar()):
    // duas atualizações juntas, ou uma junto com a criação dos idiomas que
    // faltam, gravariam por cima uma da outra. Ocupado: fica marcado e
    // tenta de novo em 10 minutos (e, se não der, no retry diário).
    $trava = ibdmar_traducao_travar($post_id);
    if (!$trava) {
        update_post_meta($post_id, '_ibdmar_sincronizacao_pendente', 1);
        if (!wp_next_scheduled('ibdmar_evento_sincronizar_traducoes', [$post_id])) {
            wp_schedule_single_event(time() + 10 * MINUTE_IN_SECONDS, 'ibdmar_evento_sincronizar_traducoes', [$post_id]);
        }
        return;
    }

    try {
        ibdmar_sincronizar_traducoes_com_trava($post);
    } finally {
        ibdmar_traducao_destravar($post_id, $trava);
    }
}

/** O trabalho de ibdmar_sincronizar_traducoes(), já com a trava do original. */
function ibdmar_sincronizar_traducoes_com_trava($post)
{
    $post_id = $post->ID;
    $grupo = pll_get_post_translations($post_id);
    $originais = ibdmar_traducao_campos_texto($post_id);
    $falhou = false;
    $incompleta = false;

    foreach (IBDMAR_TRANSLATE_TARGET_LANGS as $idioma) {
        $traducao_id = (int) ($grupo[$idioma] ?? 0);
        if (!$traducao_id) {
            continue;
        }

        $base = get_post_meta($traducao_id, '_ibdmar_trad_base', true);
        if (!is_array($base)) {
            continue; // sem referência: feita à mão ou antes desta rotina.
        }

        $atuais = ibdmar_traducao_campos_texto($traducao_id);
        $novos = [];
        $preservados = [];
        $parciais = [];

        foreach ($originais as $campo => $valor) {
            $hash_origem = md5($valor);
            $ref = $base[$campo] ?? [];
            $tem_ref = isset($ref['origem'], $ref['gerado']);

            if ($tem_ref && $ref['origem'] === $hash_origem) {
                continue; // este campo não mudou no original.
            }
            if (($ref['avisado'] ?? '') === $hash_origem) {
                continue; // já registrado como desatualizado nesta versão.
            }

            $valor_atual = $atuais[$campo] ?? '';
            $editado = $tem_ref
                ? md5($valor_atual) !== $ref['gerado']
                : '' !== trim(wp_strip_all_tags($valor_atual));

            if ($editado) {
                if (!$tem_ref && !isset($ref['avisado'])) {
                    // Campo sem referência (o título das traduções anteriores
                    // a 2026-10-09, que o registrar-base deixa de fora): não dá
                    // para saber se o original mudou desde a tradução. A versão
                    // atual vira o ponto de partida, sem aviso; a próxima
                    // mudança deste campo no original é que gera "Desatualizada".
                    // Antes, todo primeiro salvamento avisava sobre o título,
                    // mesmo sem ele ter mudado.
                    $base[$campo] = array_merge($ref, ['avisado' => $hash_origem]);
                    continue;
                }
                $preservados[] = $campo;
                $base[$campo] = array_merge($ref, ['avisado' => $hash_origem]);
                continue;
            }

            $parcial = false;
            $traduzido = '' === trim($valor) ? $valor : ibdmar_traduzir_texto($valor, $idioma, $parcial);
            if (null === $traduzido) {
                $falhou = true;
                continue;
            }
            $novos[$campo] = $traduzido;
            // (2026-10-27) Gravado com o trecho estragado em português, mas
            // com a referência de campo que falhou (ver
            // ibdmar_traducao_gravar_base()), para a próxima rodada refazer.
            if ($parcial) {
                $parciais[] = $campo;
            }
        }

        if ($novos) {
            $dados = array_intersect_key($novos, ['post_title' => 1, 'post_content' => 1]);
            if ($dados) {
                // (2026-10-21) Sem kses, como na criação (ver ibdmar_sem_kses()).
                $atualizado = ibdmar_sem_kses(function () use ($traducao_id, $dados) {
                    return wp_update_post(wp_slash(['ID' => $traducao_id] + $dados), true);
                });
                if (is_wp_error($atualizado)) {
                    $falhou = true;
                    ibdmar_registrar_log_traducao($post, $idioma, 'falha', $atualizado->get_error_message(), $traducao_id);
                    continue;
                }
            }
            foreach ($novos as $campo => $valor) {
                if (0 === strpos($campo, 'acf:') && function_exists('update_field')) {
                    update_field(substr($campo, 4), $valor, $traducao_id);
                }
            }
        }

        // Referência nova só dos campos regravados; os preservados guardam a
        // marca "avisado" junto com a referência antiga.
        update_post_meta($traducao_id, '_ibdmar_trad_base', $base);
        if ($novos) {
            ibdmar_traducao_gravar_base($post_id, $traducao_id, array_keys($novos), $parciais);
            ibdmar_registrar_log_traducao(
                $post,
                $idioma,
                'atualizada',
                sprintf(__('O original mudou: %s.', 'ibdmar'), implode(', ', array_map('ibdmar_traducao_rotulo_campo', array_keys($novos)))),
                $traducao_id
            );
        }
        if ($parciais) {
            $incompleta = true;
            ibdmar_registrar_log_traducao(
                $post,
                $idioma,
                'parcial',
                sprintf(__('Parte do texto ficou em português (%s): a tradução automática devolveu o trecho estragado. O retry diário tenta de novo.', 'ibdmar'), implode(', ', array_map('ibdmar_traducao_rotulo_campo', $parciais))),
                $traducao_id
            );
        }
        if ($preservados) {
            ibdmar_registrar_log_traducao(
                $post,
                $idioma,
                'desatualizada',
                sprintf(__('O original mudou (%s), mas a tradução tinha sido editada por uma pessoa e não foi sobrescrita.', 'ibdmar'), implode(', ', array_map('ibdmar_traducao_rotulo_campo', $preservados))),
                $traducao_id
            );
        }
    }

    // (2026-10-27) Campo gravado com trecho em português ($incompleta) fica
    // na fila e conta rodada como a falha da API: se a MyMemory devolver
    // sempre o mesmo trecho estragado, o retry desiste no limite de
    // tentativas, em vez de tentar todo dia para sempre.
    if ($falhou || $incompleta) {
        if ($falhou) {
            error_log("IBDMar: atualização das traduções do post {$post_id} incompleta; o retry diário tenta de novo.");
            ibdmar_registrar_log_traducao($post, implode(', ', IBDMAR_TRANSLATE_TARGET_LANGS), 'falha', __('Atualização da tradução incompleta (MyMemory sem resposta ou sem cota). O retry diário tenta de novo.', 'ibdmar'));
        }
        update_post_meta($post_id, '_ibdmar_sincronizacao_pendente', 1);

        // (2026-10-21) Rodadas com falha contadas como na criação: no limite,
        // o retry diário para de tentar. Salvar o original de novo zera a
        // conta (ibdmar_agendar_sincronizacao_traducoes()).
        if (ibdmar_traducao_contar_tentativa($post_id, '_ibdmar_sincronizacao_tentativas')) {
            error_log("IBDMar: atualização das traduções do post {$post_id} falhou em " . IBDMAR_TRADUCAO_MAX_TENTATIVAS . ' rodadas seguidas; o retry diário deixa de tentar.');
            ibdmar_registrar_log_traducao($post, implode(', ', IBDMAR_TRANSLATE_TARGET_LANGS), 'falha', sprintf(
                __('Atualização falhou em %d rodadas seguidas; o retry diário deixou de tentar. Salve o original de novo para tentar outra vez.', 'ibdmar'),
                IBDMAR_TRADUCAO_MAX_TENTATIVAS
            ));
        }
    } else {
        delete_post_meta($post_id, '_ibdmar_sincronizacao_pendente');
        delete_post_meta($post_id, '_ibdmar_sincronizacao_tentativas');
    }
}

/**
 * (2026-10-27) Pede que os campos $campos da tradução $traducao_id sejam
 * traduzidos de novo a partir do original em português, na próxima rodada
 * da atualização das traduções: o retry diário
 * (ibdmar_evento_retry_traducoes_pendentes, que chama
 * ibdmar_sincronizar_traducoes() para cada original marcado), ou antes, se
 * alguém salvar o original. Existe para o tema oferecer "traduzir de novo"
 * numa tradução automática que saiu errada (um nome traduzido antes do
 * glossário, uma tag <x id="1"/> que vazou da MyMemory) sem apagar a
 * tradução nem mexer nos outros campos. Não chama a MyMemory aqui.
 *
 * Usa a mesma marca de quando a tradução de um campo falha (ver
 * ibdmar_traducao_gravar_base()): referência com 'origem' vazia, que nunca
 * bate com o original, e 'gerado' igual ao que está gravado agora. A
 * atualização vê o campo como "o original mudou" e "ninguém editou" e o
 * traduz de novo, por cima do que estiver nele, inclusive de uma correção
 * feita à mão nesse campo (é o que foi pedido). O original entra na fila
 * (_ibdmar_sincronizacao_pendente) com as rodadas com falha zeradas
 * (_ibdmar_sincronizacao_tentativas), como ao salvar o original.
 *
 * Os outros campos seguem a regra de sempre da atualização: o que uma
 * pessoa editou fica. Numa tradução que nunca teve referência (feita à mão,
 * ou automática de antes de 2026-10-09), só os campos pedidos passam a ser
 * acompanhados; os outros recebem a marca "avisado" da versão atual do
 * original, a mesma que a atualização dá a um campo sem referência, e ficam
 * como estão nesta rodada, mesmo vazios.
 *
 * Com a pipeline desligada (IBDMAR_TRADUCAO_DESATIVADA) a marca fica
 * esperando; com o original em rascunho, a fila só o pega depois de
 * publicado.
 *
 * @param int      $traducao_id ID da TRADUÇÃO (post em en, es ou fr ligado
 *                              pelo Polylang a um original em português),
 *                              não do original.
 * @param string[] $campos      Nomes como a referência (_ibdmar_trad_base)
 *                              os guarda: 'post_title', 'post_content' e
 *                              'acf:<nome>' para os campos ACF de
 *                              ibdmar_campos_acf_traduziveis() ('resumo'
 *                              sozinho vale como 'acf:resumo'). Campo que a
 *                              tradução automática não traduz é ignorado,
 *                              como 'post_excerpt'.
 * @return bool true se ao menos um campo ficou marcado. false se o post não
 *              é tradução de um original em português, se o original está
 *              fora da tradução automática
 *              (ibdmar_traducao_motivo_exclusao()), se nenhum campo vale, ou
 *              se outra rodada está traduzindo esse original agora (dá para
 *              tentar de novo em alguns minutos).
 */
function ibdmar_traducao_forcar_ressincronizar($traducao_id, array $campos = ['post_title', 'post_content'])
{
    $traducao_id = (int) $traducao_id;

    if (!$traducao_id || !get_post($traducao_id) || !function_exists('pll_get_post_language') || !function_exists('pll_get_post_translations')) {
        return false;
    }

    $grupo = pll_get_post_translations($traducao_id);
    $original_id = (int) ($grupo[IBDMAR_TRANSLATE_SOURCE_LANG] ?? 0);
    $original = $original_id ? get_post($original_id) : null;
    if (
        !in_array(pll_get_post_language($traducao_id), IBDMAR_TRANSLATE_TARGET_LANGS, true)
        || !$original
        || $original_id === $traducao_id
        || '' !== ibdmar_traducao_motivo_exclusao($original)
    ) {
        return false;
    }

    $originais = ibdmar_traducao_campos_texto($original_id);
    $marcar = [];
    foreach ($campos as $campo) {
        $campo = (string) $campo;
        if (0 !== strpos($campo, 'post_') && 0 !== strpos($campo, 'acf:')) {
            $campo = 'acf:' . $campo;
        }
        if (array_key_exists($campo, $originais) && !in_array($campo, $marcar, true)) {
            $marcar[] = $campo;
        }
    }
    if (!$marcar) {
        return false;
    }

    // Mesma trava da criação e da atualização (ver ibdmar_traducao_travar()):
    // uma atualização em andamento leu a referência no começo e a grava de
    // volta no fim, por cima desta marca, e ainda tiraria o original da fila.
    $trava = ibdmar_traducao_travar($original_id);
    if (!$trava) {
        error_log("IBDMar: pedido para traduzir de novo a tradução {$traducao_id} recusado: o original {$original_id} está sendo traduzido agora em outra rodada.");
        return false;
    }

    try {
        $base = get_post_meta($traducao_id, '_ibdmar_trad_base', true);
        if (!is_array($base)) {
            $base = [];
            foreach ($originais as $campo => $valor) {
                if (!in_array($campo, $marcar, true)) {
                    $base[$campo] = ['avisado' => md5($valor)];
                }
            }
            update_post_meta($traducao_id, '_ibdmar_trad_base', $base);
        }

        ibdmar_traducao_gravar_base($original_id, $traducao_id, $marcar, $marcar);
        update_post_meta($original_id, '_ibdmar_sincronizacao_pendente', 1);
        delete_post_meta($original_id, '_ibdmar_sincronizacao_tentativas');
    } finally {
        ibdmar_traducao_destravar($original_id, $trava);
    }

    return true;
}

// ============================================================
// TRADUÇÕES — CAMPOS QUE NÃO SÃO TEXTO ACOMPANHAM O ORIGINAL
// ============================================================

/**
 * (2026-10-21) A seção acima só refaz o que é texto. Data, link de inscrição,
 * PDF, número, seleção e a imagem destacada eram copiados uma vez, quando a
 * tradução nascia (ibdmar_criar_traducao_post()), e nunca mais: o evento que
 * mudava de data em português continuava com a data velha em inglês,
 * espanhol e francês. Não depende da sincronização do próprio Polylang
 * (Idiomas → Configurações); se ela for ligada, esta cópia encontra os
 * valores já iguais e não grava nada.
 *
 * Agora, cada vez que o original em português é gravado, esses campos vão
 * para todas as traduções, na hora: é só copiar, sem a MyMemory, então vale
 * também com IBDMAR_TRADUCAO_DESATIVADA. São os campos ACF dos grupos do post
 * com tipo em IBDMAR_TRADUCAO_TIPOS_COPIADOS, fora os de
 * ibdmar_campos_acf_traduziveis(), e a imagem destacada (_thumbnail_id). Sem
 * o ACF, os campos deste arquivo (ibdmar_campos_fixos_conhecidos()).
 *
 * Dois caminhos, porque o painel não passa pelo ACF:
 *   - acf/save_post, prioridade 20 (o ACF grava os valores na 10): a tela de
 *     edição do wp-admin.
 *   - added/updated/deleted_post_meta: o painel (/administrativo/) grava os
 *     campos com update_field() e a capa com set_post_thumbnail() depois de
 *     salvar o post, e o editor de blocos grava a imagem destacada depois do
 *     save_post; nada disso dispara o acf/save_post. A meta que muda marca o
 *     post, e a cópia roda uma vez no fim do pedido (shutdown), com tudo já
 *     gravado.
 *
 * Campo que aponta para outro post (IBDMAR_TRADUCAO_TIPOS_COM_POST): na
 * tradução, aponta para a tradução daquele post no mesmo idioma, quando ela
 * existe (o documento de evento em inglês aponta para o evento em inglês);
 * senão, para o mesmo post. Arquivo e imagem vão com o mesmo ID, como na
 * criação da tradução.
 *
 * Valor igual não é regravado. Campo que o original nunca gravou (sem a
 * meta) fica como está na tradução. Gravar a tradução não dispara nada de
 * volta (ibdmar_campos_fixos_em_copia()): só o original em português é
 * copiado, e update_field() e set_post_thumbnail() não disparam o save_post
 * da atualização de texto.
 *
 * (2026-10-21, revisão) Valor escolhido para uma tradução fica. Há campos
 * que a equipe pode querer diferentes por idioma: o PDF da edição em inglês,
 * o link de inscrição do formulário em inglês, o vídeo dublado, uma capa
 * própria. Antes, salvar o original passava por cima de todos, e o original
 * sem capa tirava a capa da tradução. Agora cada tradução guarda, por campo,
 * o md5 do último valor que esta cópia gravou nela (meta
 * _ibdmar_campos_fixos_base, ver ibdmar_campos_fixos_deve_copiar()). O campo
 * só é copiado se ainda tem esse valor, ou seja, se ninguém o trocou à mão
 * depois. Sem referência para o campo, só se a tradução o tem vazio. A capa
 * segue a mesma regra, inclusive para sair. A criação da tradução
 * (ibdmar_criar_traducao_post()) grava a referência; as traduções que já
 * existiam ganham a sua com `wp ibdmar traducao registrar-base-campos`.
 */
define('IBDMAR_TRADUCAO_TIPOS_COPIADOS', [
    'date_picker', 'date_time_picker', 'time_picker', 'url', 'email', 'number', 'range',
    'select', 'radio', 'button_group', 'checkbox', 'true_false', 'file', 'image', 'link',
    'page_link', 'post_object', 'relationship', 'color_picker',
    // O link do YouTube do Vídeo (url_youtube): o ACF guarda só o endereço.
    'oembed',
]);
define('IBDMAR_TRADUCAO_TIPOS_COM_POST', ['post_object', 'relationship', 'page_link']);

/**
 * Liga/desliga (com $ligar) e informa se a cópia está gravando nas
 * traduções agora. Enquanto está, as metas que mudam não marcam nada.
 */
function ibdmar_campos_fixos_em_copia($ligar = null)
{
    static $em_copia = false;

    if (null !== $ligar) {
        $em_copia = (bool) $ligar;
    }

    return $em_copia;
}

/**
 * Campos deste arquivo que não são texto, por tipo de post: nome => tipo. Só
 * quando o ACF não está ativo para dizer quais são (com ele, valem os grupos
 * de cada post, inclusive os do tema).
 */
function ibdmar_campos_fixos_conhecidos($post_type)
{
    $mapa = [
        'noticia' => ['tempo_leitura' => 'number'],
        'diretoria' => ['link_lattes' => 'url', 'ordem' => 'number'],
        'publicacao' => ['link_externo' => 'url', 'numero_episodio' => 'number', 'link_youtube' => 'url', 'link_spotify' => 'url', 'arquivo_pdf' => 'file'],
        'video' => ['url_youtube' => 'oembed'],
        'evento' => ['data_inicio' => 'date_picker', 'data_fim' => 'date_picker', 'link_inscricao' => 'url'],
        'area_atuacao' => ['ordem' => 'number'],
        'beneficio_associado' => ['ordem' => 'number'],
        'portaria' => ['data_publicacao' => 'date_picker', 'arquivo_pdf' => 'file'],
        'membro_rede' => ['link_site' => 'url'],
    ];

    return $mapa[$post_type] ?? [];
}

/**
 * Campos do post a copiar: nome => ['key' => chave do campo ACF ('' sem o
 * ACF), 'tipo' => tipo do campo].
 */
function ibdmar_campos_fixos_do_post($post)
{
    $traduziveis = ibdmar_campos_acf_traduziveis($post->post_type);
    $campos = [];

    if (function_exists('acf_get_field_groups') && function_exists('acf_get_fields')) {
        foreach (acf_get_field_groups(['post_id' => $post->ID]) as $grupo) {
            foreach ((acf_get_fields($grupo) ?: []) as $campo) {
                if (
                    empty($campo['name'])
                    || in_array($campo['name'], $traduziveis, true)
                    || !in_array($campo['type'] ?? '', IBDMAR_TRADUCAO_TIPOS_COPIADOS, true)
                ) {
                    continue;
                }
                $campos[$campo['name']] = ['key' => (string) $campo['key'], 'tipo' => $campo['type']];
            }
        }

        return $campos;
    }

    foreach (ibdmar_campos_fixos_conhecidos($post->post_type) as $nome => $tipo) {
        if (!in_array($nome, $traduziveis, true)) {
            $campos[$nome] = ['key' => '', 'tipo' => $tipo];
        }
    }

    return $campos;
}

/**
 * ID (ou lista de IDs) de post trocado pela tradução no $idioma, quando ela
 * existe. O que não é ID (o endereço de um arquivo, no page_link) e o post
 * sem tradução, ou de um tipo que o Polylang não traduz, ficam como estão.
 */
function ibdmar_campos_fixos_post_no_idioma($valor, $idioma)
{
    if (is_array($valor)) {
        return array_map(function ($item) use ($idioma) {
            return ibdmar_campos_fixos_post_no_idioma($item, $idioma);
        }, $valor);
    }

    if (!is_numeric($valor) || !(int) $valor || !function_exists('pll_get_post')) {
        return $valor;
    }

    $traduzido = pll_get_post((int) $valor, $idioma);

    return $traduzido ? (string) $traduzido : $valor;
}

/**
 * Valor do campo no original, pronto para a tradução no $idioma. Bruto, como
 * está no banco: é o que update_field() espera (ver o comentário em
 * ibdmar_criar_traducao_post()), com os IDs de post trocados pela tradução.
 */
function ibdmar_campos_fixos_valor_para($original_id, $nome, $campo, $idioma)
{
    $valor = get_post_meta($original_id, $nome, true);

    return in_array($campo['tipo'], IBDMAR_TRADUCAO_TIPOS_COM_POST, true) ? ibdmar_campos_fixos_post_no_idioma($valor, $idioma) : $valor;
}

/**
 * (2026-10-21, revisão) md5 de um valor de campo, para a referência por
 * tradução. Normaliza antes: o banco devolve "55" e o ID trocado pela
 * tradução vem como número; sem meta, vazio e lista vazia contam como ''.
 */
function ibdmar_campos_fixos_normalizar($valor)
{
    if (is_array($valor)) {
        return $valor ? array_map('ibdmar_campos_fixos_normalizar', $valor) : '';
    }

    return null === $valor || false === $valor ? '' : (string) $valor;
}

function ibdmar_campos_fixos_hash($valor)
{
    return md5(serialize(ibdmar_campos_fixos_normalizar($valor)));
}

/**
 * (2026-10-21, revisão) A tradução ainda segue o original neste campo? Sim se
 * o valor atual é o último que a cópia gravou ($hash_base), ou, sem
 * referência para o campo, se está vazio. Não: alguém escolheu outro valor
 * para esta tradução.
 */
function ibdmar_campos_fixos_deve_copiar($hash_base, $valor_atual)
{
    if (null === $hash_base) {
        return '' === ibdmar_campos_fixos_normalizar($valor_atual);
    }

    return $hash_base === ibdmar_campos_fixos_hash($valor_atual);
}

/**
 * (2026-10-21, revisão) Grava como referência da tradução os valores que ela
 * tem agora, como se a cópia os tivesse gravado: a partir daí ela acompanha o
 * original. Usada na criação da tradução (que acabou de copiar tudo do
 * original) e pelo `wp ibdmar traducao registrar-base-campos`. Só os campos
 * ainda sem referência: a cópia já grava a de cada campo que encontra igual
 * ao original, e essa continua valendo.
 */
function ibdmar_campos_fixos_gravar_base($traducao_id, $post_original, $somente = null)
{
    $base = get_post_meta($traducao_id, '_ibdmar_campos_fixos_base', true);
    $base = is_array($base) ? $base : [];

    $nomes = ibdmar_campos_fixos_sem_base($traducao_id, $post_original);
    // (2026-10-27) Com $somente, só esses campos ganham referência (o
    // --so-iguais do registrar-base-campos: os que hoje são iguais ao
    // original). Um campo sem referência e com valor na tradução não é
    // copiado (ibdmar_campos_fixos_deve_copiar()): fica como está.
    if (is_array($somente)) {
        $nomes = array_values(array_intersect($nomes, $somente));
    }

    foreach ($nomes as $nome) {
        $base[$nome] = '_thumbnail_id' === $nome
            ? ibdmar_campos_fixos_hash(get_post_thumbnail_id($traducao_id) ?: '')
            : ibdmar_campos_fixos_hash(metadata_exists('post', $traducao_id, $nome) ? get_post_meta($traducao_id, $nome, true) : '');
    }

    update_post_meta($traducao_id, '_ibdmar_campos_fixos_base', $base);
}

/** Campos do original (e '_thumbnail_id') que ainda não têm referência na tradução. */
function ibdmar_campos_fixos_sem_base($traducao_id, $post_original)
{
    $base = get_post_meta($traducao_id, '_ibdmar_campos_fixos_base', true);
    $nomes = array_merge(array_keys(ibdmar_campos_fixos_do_post($post_original)), ['_thumbnail_id']);

    return array_values(array_diff($nomes, array_keys(is_array($base) ? $base : [])));
}

/** Copia os campos que não são texto do original em português para as traduções. */
function ibdmar_copiar_campos_fixos($post_id)
{
    if (ibdmar_campos_fixos_em_copia() || !function_exists('pll_get_post_language') || !function_exists('pll_get_post_translations')) {
        return;
    }

    $post = get_post($post_id);
    if (!$post || wp_is_post_revision($post) || wp_is_post_autosave($post) || 'auto-draft' === $post->post_status) {
        return;
    }

    // Só o original: salvar uma tradução não mexe nas outras nem no original.
    if (!pll_is_translated_post_type($post->post_type) || pll_get_post_language($post->ID) !== IBDMAR_TRANSLATE_SOURCE_LANG) {
        return;
    }

    $grupo = pll_get_post_translations($post->ID);
    unset($grupo[IBDMAR_TRANSLATE_SOURCE_LANG]);
    if (!$grupo) {
        return;
    }

    $campos = ibdmar_campos_fixos_do_post($post);
    $capa = (int) get_post_thumbnail_id($post->ID);

    ibdmar_campos_fixos_em_copia(true);
    try {
        foreach ($grupo as $idioma => $traducao_id) {
            $traducao_id = (int) $traducao_id;
            if (!$traducao_id || $traducao_id === $post->ID) {
                continue;
            }

            // (2026-10-21, revisão) Referência do que a cópia gravou nesta
            // tradução (ver o cabeçalho da seção). Valor igual ao do original
            // também vira referência: a partir daí, a tradução o acompanha.
            $base = get_post_meta($traducao_id, '_ibdmar_campos_fixos_base', true);
            $base = is_array($base) ? $base : [];
            $base_antes = $base;

            foreach ($campos as $nome => $campo) {
                if (!metadata_exists('post', $post->ID, $nome)) {
                    continue;
                }

                $valor = ibdmar_campos_fixos_valor_para($post->ID, $nome, $campo, $idioma);
                $atual =metadata_exists('post', $traducao_id, $nome) ? get_post_meta($traducao_id, $nome, true) : '';
                $hash = ibdmar_campos_fixos_hash($valor);
                if (ibdmar_campos_fixos_hash($atual) === $hash) {
                    $base[$nome] = $hash;
                    continue;
                }
                if (!ibdmar_campos_fixos_deve_copiar($base[$nome] ?? null, $atual)) {
                    continue; // valor próprio desta tradução.
                }

                $gravou = '' !== $campo['key'] && function_exists('update_field')
                    ? update_field($campo['key'], $valor, $traducao_id)
                    : update_post_meta($traducao_id, $nome, wp_slash($valor));
                if ($gravou) {
                    $base[$nome] = $hash;
                }
            }

            // A capa pela mesma regra: só sai da tradução se ela ainda tem a
            // capa que a cópia pôs lá.
            $capa_atual = (int) get_post_thumbnail_id($traducao_id);
            $hash = ibdmar_campos_fixos_hash($capa ?: '');
            if (ibdmar_campos_fixos_hash($capa_atual ?: '') === $hash) {
                $base['_thumbnail_id'] = $hash;
            } elseif (ibdmar_campos_fixos_deve_copiar($base['_thumbnail_id'] ?? null, $capa_atual ?: '')) {
                if ($capa ? set_post_thumbnail($traducao_id, $capa) : delete_post_thumbnail($traducao_id)) {
                    $base['_thumbnail_id'] = $hash;
                }
            }

            if ($base !== $base_antes) {
                update_post_meta($traducao_id, '_ibdmar_campos_fixos_base', $base);
            }
        }
    } finally {
        ibdmar_campos_fixos_em_copia(false);
    }
}

add_action('acf/save_post', function ($post_id) {
    if (!is_numeric($post_id)) {
        return; // 'options', 'user_1', 'term_5'...: não é post.
    }

    ibdmar_copiar_campos_fixos((int) $post_id);
    // As metas que o ACF acabou de gravar já foram copiadas; o que mudar
    // depois disto, no mesmo pedido, marca o post de novo.
    unset($GLOBALS['ibdmar_campos_fixos_fila'][(int) $post_id]);
}, 20);

/**
 * Marca o post cuja meta mudou, para a cópia no fim do pedido. Meta com "_"
 * na frente é do WordPress ou a referência que o ACF grava ao lado de cada
 * campo (a chave dele); a exceção é a imagem destacada.
 */
function ibdmar_campos_fixos_marcar($meta_ids, $post_id, $meta_key)
{
    if (ibdmar_campos_fixos_em_copia() || ('_thumbnail_id' !== $meta_key && 0 === strpos((string) $meta_key, '_'))) {
        return;
    }

    $GLOBALS['ibdmar_campos_fixos_fila'][(int) $post_id] = true;
}

foreach (['added_post_meta', 'updated_post_meta', 'deleted_post_meta'] as $gancho_meta) {
    add_action($gancho_meta, 'ibdmar_campos_fixos_marcar', 10, 3);
}

add_action('shutdown', function () {
    $fila = array_keys($GLOBALS['ibdmar_campos_fixos_fila'] ?? []);
    $GLOBALS['ibdmar_campos_fixos_fila'] = [];

    foreach ($fila as $post_id) {
        ibdmar_copiar_campos_fixos($post_id);
    }
});

/**
 * Comandos WP-CLI de manutenção da tradução automática, rodados à mão via
 * SSH depois do deploy:
 *
 *   wp ibdmar traducao corrigir-datas [--executar] [--incluir-humanas]
 *   wp ibdmar traducao enfileirar [--executar] [--post_type=<tipos>] [--excluir=<ids>]
 *   wp ibdmar traducao registrar-base [--executar] [--excluir=<ids>]
 *   wp ibdmar traducao registrar-base-campos [--executar] [--excluir=<ids>]
 *
 * Sem --executar os dois só mostram o que fariam. Podem rodar quantas vezes
 * for preciso: o que já está certo é pulado. Nenhum chama a API de tradução —
 * o `enfileirar` só põe na fila, e quem traduz é o retry diário.
 */
if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('ibdmar traducao corrigir-datas', 'ibdmar_cli_traducao_corrigir_datas', [
        'shortdesc' => 'Copia a data do original em português para as traduções que nasceram com a data do dia em que foram traduzidas.',
        'synopsis' => [
            [
                'type' => 'flag',
                'name' => 'executar',
                'optional' => true,
                'description' => 'Grava as datas. Sem esta flag, só mostra o que mudaria.',
            ],
            [
                'type' => 'flag',
                'name' => 'incluir-humanas',
                'optional' => true,
                'description' => 'Alinha também as traduções feitas à mão (sem a marca _ibdmar_auto_traduzido), que por padrão ficam como estão.',
            ],
        ],
    ]);

    WP_CLI::add_command('ibdmar traducao enfileirar', 'ibdmar_cli_traducao_enfileirar', [
        'shortdesc' => 'Põe na fila do retry diário os posts em português publicados antes da tradução automática que ainda não têm todos os idiomas.',
        'synopsis' => [
            [
                'type' => 'flag',
                'name' => 'executar',
                'optional' => true,
                'description' => 'Grava a marca de pendência. Sem esta flag, só mostra a lista e a estimativa de cota.',
            ],
            [
                'type' => 'assoc',
                'name' => 'post_type',
                'optional' => true,
                'description' => 'Só estes tipos, separados por vírgula (ex.: noticia,diretoria).',
            ],
            [
                'type' => 'assoc',
                'name' => 'excluir',
                'optional' => true,
                'description' => 'IDs para deixar fora da fila, separados por vírgula.',
            ],
        ],
    ]);

    WP_CLI::add_command('ibdmar traducao registrar-base', 'ibdmar_cli_traducao_registrar_base', [
        'shortdesc' => 'Dá às traduções automáticas feitas antes de 2026-10-09 a referência que as faz acompanhar as mudanças do original (texto e campos; o título fica de fora).',
        'synopsis' => [
            [
                'type' => 'flag',
                'name' => 'executar',
                'optional' => true,
                'description' => 'Grava a referência. Sem esta flag, só mostra a lista.',
            ],
            [
                'type' => 'assoc',
                'name' => 'excluir',
                'optional' => true,
                'description' => 'IDs de traduções corrigidas à mão, que devem continuar fora da atualização automática, separados por vírgula.',
            ],
        ],
    ]);

    WP_CLI::add_command('ibdmar traducao corrigir-termos', 'ibdmar_cli_traducao_corrigir_termos', [
        'shortdesc' => 'Dá às traduções já criadas os termos (tipo de publicação, categoria) que o original tem e elas não têm.',
        'synopsis' => [
            [
                'type' => 'flag',
                'name' => 'executar',
                'optional' => true,
                'description' => 'Cria o termo do idioma quando falta e o atribui. Sem esta flag, só lista o que falta.',
            ],
            [
                'type' => 'assoc',
                'name' => 'excluir',
                'optional' => true,
                'description' => 'IDs de traduções para deixar de fora, separados por vírgula.',
            ],
        ],
    ]);
    WP_CLI::add_command('ibdmar traducao registrar-base-campos', 'ibdmar_cli_traducao_registrar_base_campos', [
        'shortdesc' => 'Dá às traduções que já existiam a referência que faz a data, os links, os arquivos e a capa acompanharem o original, e já copia o que estiver diferente.',
        'synopsis' => [
            [
                'type' => 'flag',
                'name' => 'so-iguais',
                'optional' => true,
                'description' => 'Só os campos que hoje já são iguais ao original ganham referência; os diferentes ficam como estão (para rodar sem revisão).',
            ],
            [
                'type' => 'flag',
                'name' => 'executar',
                'optional' => true,
                'description' => 'Grava a referência e copia. Sem esta flag, só mostra, por tradução, os campos que mudariam.',
            ],
            [
                'type' => 'assoc',
                'name' => 'excluir',
                'optional' => true,
                'description' => 'IDs de traduções com valores escolhidos à mão (PDF, link, capa próprios), que ficam fora, separados por vírgula.',
            ],
        ],
    ]);
}

/**
 * Tipos que a pipeline traduz (mesma checagem, pll_is_translated_post_type()),
 * só os públicos, como na tela Auditoria de Tradução: fica de fora o que o
 * WordPress usa por dentro (bloco reutilizável, menu de navegação) e, por
 * garantia, CPT privado como associado ou mensagem de contato, se um dia
 * for marcado traduzível.
 */
function ibdmar_traducao_tipos_publicos()
{
    $tipos = [];

    foreach (get_post_types(['public' => true], 'names') as $tipo) {
        if ('attachment' !== $tipo && pll_is_translated_post_type($tipo)) {
            $tipos[] = $tipo;
        }
    }

    return $tipos;
}

/**
 * Por que um post em português fica FORA da tradução automática — da fila do
 * `enfileirar`, dos disparos de publicar e do retry diário (ver
 * ibdmar_executar_traducao_automatica()) e da atualização das traduções
 * (ibdmar_sincronizar_traducoes()). String vazia quando entra:
 *   - título com "[TESTE]": conteúdo de teste;
 *   - telas do painel /administrativo/ e de conta (entrar, cadastro, minha
 *     área, esqueci a senha, nova senha): são telas do sistema, o que
 *     aparece nelas vem do modelo do tema. Reconhecidas pelo modelo de
 *     página ou pela página-mãe "administrativo", não por ID.
 *
 * Até 2026-10-09 o podcast Ao Mar! também ficava de fora (IDM-114: o áudio é
 * em português, e as 33 descrições longas gastariam a cota da MyMemory por
 * dias). Em 09/10 o site passou a traduzir título e descrição dos episódios
 * e a página do podcast, para /en/, /es/ e /fr/ terem a lista; o áudio
 * continua em português. Os 33 que já existiam foram traduzidos pelo
 * "Traduzir agora"; os novos entram pela tradução ao publicar.
 */
function ibdmar_traducao_motivo_exclusao($post)
{
    if (false !== stripos($post->post_title, '[TESTE]')) {
        return 'conteúdo de teste';
    }

    if ('page' === $post->post_type) {
        // Modelo escolhido na página ou, sem ele, o page-{slug}.php que o
        // WordPress usaria pela hierarquia de templates.
        $modelo = get_page_template_slug($post) ?: 'page-' . $post->post_name . '.php';
        $modelos_de_conta = ['page-login.php', 'page-cadastro.php', 'page-minha-area.php', 'page-esqueci-senha.php', 'page-nova-senha.php'];

        if (0 === strpos($modelo, 'page-admin-') || in_array($modelo, $modelos_de_conta, true)) {
            return 'tela do sistema';
        }

        foreach (array_merge([$post->ID], get_post_ancestors($post)) as $id_pagina) {
            if ('administrativo' === get_post_field('post_name', $id_pagina)) {
                return 'tela do sistema';
            }
        }
    }

    return '';
}

/**
 * Caracteres que a MyMemory vai cobrar para traduzir o post para UM idioma:
 * título, texto e campos ACF traduzíveis, sem HTML. É uma estimativa (a
 * conta real depende de como o texto é picado), mas basta para saber
 * quantos dias de cota a fila leva.
 */
function ibdmar_traducao_estimar_caracteres($post)
{
    $textos = [$post->post_title, $post->post_content];
    foreach (ibdmar_campos_acf_traduziveis($post->post_type) as $campo) {
        $valor = get_post_meta($post->ID, $campo, true);
        if (is_string($valor)) {
            $textos[] = $valor;
        }
    }

    $total = 0;
    foreach ($textos as $texto) {
        $limpo = html_entity_decode(wp_strip_all_tags($texto), ENT_QUOTES, 'UTF-8');
        $total += mb_strlen(trim(preg_replace('/\s+/u', ' ', $limpo)), 'UTF-8');
    }

    return $total;
}

function ibdmar_cli_traducao_exigir_polylang()
{
    if (!function_exists('pll_is_translated_post_type') || !function_exists('pll_get_post_language') || !function_exists('pll_get_post_translations')) {
        WP_CLI::error('Polylang não está ativo neste site.');
    }
}

function ibdmar_cli_traducao_titulo($post)
{
    return mb_strimwidth(html_entity_decode($post->post_title, ENT_QUOTES, 'UTF-8'), 0, 60, '…', 'UTF-8');
}

/**
 * `wp ibdmar traducao corrigir-datas`: para cada tradução (en/es/fr) com
 * data diferente do original em português, copia post_date e post_date_gmt
 * do original. Por padrão só mexe nas criadas pela tradução automática
 * (_ibdmar_auto_traduzido), as que nasceram com a data errada; as feitas à
 * mão (as do Drupal, as de agosto) mantêm a data que têm, a não ser com
 * --incluir-humanas.
 *
 * Grava direto nas duas colunas, sem wp_update_post(): não dispara os
 * ganchos de salvar (nem a sincronização do Polylang entre as traduções do
 * grupo) e não muda a data de modificação.
 */
function ibdmar_cli_traducao_corrigir_datas($args, $assoc_args)
{
    global $wpdb;

    ibdmar_cli_traducao_exigir_polylang();

    $executar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'executar', false);
    $incluir_humanas = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'incluir-humanas', false);

    $tipos = ibdmar_traducao_tipos_publicos();
    if (!$tipos) {
        WP_CLI::error('Nenhum tipo de post traduzível encontrado.');
    }

    $ids = get_posts([
        'post_type' => $tipos,
        'post_status' => 'publish',
        'lang' => '', // todos os idiomas; o idioma é checado um a um abaixo.
        'posts_per_page' => -1,
        'fields' => 'ids',
        'orderby' => 'ID',
        'order' => 'ASC',
    ]);

    $alteradas = 0;
    $ja_certas = 0;
    $humanas_mantidas = [];

    foreach ($ids as $id) {
        if (!in_array(pll_get_post_language($id), IBDMAR_TRANSLATE_TARGET_LANGS, true)) {
            continue;
        }

        $id_original = (int) pll_get_post($id, IBDMAR_TRANSLATE_SOURCE_LANG);
        $original = $id_original && $id_original !== (int) $id ? get_post($id_original) : null;
        if (!$original || '0000-00-00 00:00:00' === $original->post_date_gmt) {
            continue; // tradução sem original em português ligado (ex.: a #284, só em inglês no Drupal).
        }

        $traducao = get_post($id);
        if ($traducao->post_date === $original->post_date && $traducao->post_date_gmt === $original->post_date_gmt) {
            $ja_certas++;
            continue;
        }

        if (!$incluir_humanas && !get_post_meta($id, '_ibdmar_auto_traduzido', true)) {
            $humanas_mantidas[] = '#' . $id;
            continue;
        }

        WP_CLI::log(sprintf(
            '#%d %s (%s): %s -> %s, do original #%d "%s"',
            $id,
            pll_get_post_language($id),
            $traducao->post_type,
            $traducao->post_date,
            $original->post_date,
            $original->ID,
            ibdmar_cli_traducao_titulo($original)
        ));

        if ($executar) {
            $gravou = $wpdb->update(
                $wpdb->posts,
                ['post_date' => $original->post_date, 'post_date_gmt' => $original->post_date_gmt],
                ['ID' => $id]
            );
            if (false === $gravou) {
                WP_CLI::warning("#{$id}: não gravou ({$wpdb->last_error}).");
                continue;
            }
            clean_post_cache($id);
        }

        $alteradas++;
    }

    WP_CLI::log('');
    WP_CLI::log(sprintf('%d tradução(ões) já com a data do original.', $ja_certas));
    if ($humanas_mantidas) {
        WP_CLI::log(sprintf(
            '%d tradução(ões) feita(s) à mão com data diferente, mantida(s): %s. Use --incluir-humanas para alinhar também.',
            count($humanas_mantidas),
            implode(', ', $humanas_mantidas)
        ));
    }

    if ($executar) {
        WP_CLI::success(sprintf('%d tradução(ões) com a data corrigida.', $alteradas));
    } else {
        WP_CLI::log(sprintf('SIMULAÇÃO: %d tradução(ões) teriam a data corrigida. Rode de novo com --executar para gravar.', $alteradas));
    }
}

/**
 * `wp ibdmar traducao enfileirar`: o retry diário só traduz post com a meta
 * _ibdmar_traducao_pendente, e quem grava essa meta é a própria pipeline,
 * ao traduzir. O que foi publicado antes dela (agosto até 11/09), ou com o
 * gancho de publicar quebrado (ver ibdmar_traduzir_ao_publicar()), nunca
 * recebeu a marca e nunca é traduzido. Este comando grava a marca, no mesmo
 * formato da pipeline (os idiomas que faltam, ex.: "en, es, fr"), em todo
 * post em português publicado de tipo traduzível que esteja sem algum
 * idioma, menos o que ibdmar_traducao_motivo_exclusao() deixa de fora.
 * Post que já tem a marca fica como está.
 */
function ibdmar_cli_traducao_enfileirar($args, $assoc_args)
{
    ibdmar_cli_traducao_exigir_polylang();

    $executar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'executar', false);

    $tipos = ibdmar_traducao_tipos_publicos();
    if (!empty($assoc_args['post_type'])) {
        $pedidos = array_values(array_filter(array_map('trim', explode(',', $assoc_args['post_type']))));
        $invalidos = array_diff($pedidos, $tipos);
        if ($invalidos) {
            WP_CLI::error('A tradução automática não cobre: ' . implode(', ', $invalidos) . '. Tipos válidos: ' . implode(', ', $tipos) . '.');
        }
        $tipos = $pedidos;
    }
    if (!$tipos) {
        WP_CLI::error('Nenhum tipo de post traduzível encontrado.');
    }

    $excluir = array_filter(array_map('intval', explode(',', (string) ($assoc_args['excluir'] ?? ''))));

    if (defined('IBDMAR_TRADUCAO_DESATIVADA') && IBDMAR_TRADUCAO_DESATIVADA) {
        WP_CLI::warning('IBDMAR_TRADUCAO_DESATIVADA está ligada: o retry diário não roda, e os posts marcados ficam esperando até religar.');
    }

    $ids = get_posts([
        'post_type' => $tipos,
        'post_status' => 'publish',
        'lang' => '', // todos os idiomas; o idioma é checado um a um abaixo.
        'posts_per_page' => -1,
        'fields' => 'ids',
        'orderby' => 'date',
        'order' => 'DESC', // a mesma ordem em que o retry diário percorre a fila.
    ]);

    $por_tipo = [];
    $fora = [];

    foreach ($ids as $id) {
        if (pll_get_post_language($id) !== IBDMAR_TRANSLATE_SOURCE_LANG) {
            continue;
        }

        $grupo = pll_get_post_translations($id);
        $faltando = array_values(array_filter(IBDMAR_TRANSLATE_TARGET_LANGS, function ($idioma) use ($grupo) {
            return empty($grupo[$idioma]);
        }));
        if (!$faltando) {
            continue;
        }

        $post = get_post($id);
        $motivo = in_array((int) $id, $excluir, true) ? 'pedido em --excluir' : ibdmar_traducao_motivo_exclusao($post);
        if ($motivo) {
            // Este comando não tira ninguém da fila: se já tinha a marca
            // (do import do Drupal, por exemplo), o retry vai traduzir.
            $fora[$motivo][] = '#' . $id . (metadata_exists('post', $id, '_ibdmar_traducao_pendente') ? ' (já estava na fila e continua)' : '');
            continue;
        }

        $por_tipo[$post->post_type][] = [
            'post' => $post,
            'faltando' => $faltando,
            'caracteres' => ibdmar_traducao_estimar_caracteres($post) * count($faltando),
            'na_fila' => metadata_exists('post', $id, '_ibdmar_traducao_pendente'),
        ];
    }

    $formatar = function ($numero) {
        return number_format($numero, 0, ',', '.');
    };

    $marcar = ['posts' => 0, 'caracteres' => 0];
    $na_fila = ['posts' => 0, 'caracteres' => 0];

    ksort($por_tipo);
    foreach ($por_tipo as $tipo => $itens) {
        $caracteres_tipo = array_sum(array_column($itens, 'caracteres'));
        WP_CLI::log(sprintf('== %s: %d post(s), ~%s caracteres', $tipo, count($itens), $formatar($caracteres_tipo)));

        foreach ($itens as $item) {
            $post = $item['post'];
            WP_CLI::log(sprintf(
                '  %-8s #%-5d %s  faltam %-10s ~%s car.  %s',
                $item['na_fila'] ? 'na fila' : 'marcar',
                $post->ID,
                substr($post->post_date, 0, 10),
                implode(', ', $item['faltando']),
                $formatar($item['caracteres']),
                ibdmar_cli_traducao_titulo($post)
            ));

            if ($item['na_fila']) {
                // (2026-10-21) Rodar o enfileirar de novo devolve ao retry
                // diário o que tinha esgotado as tentativas.
                if ($executar) {
                    delete_post_meta($post->ID, '_ibdmar_traducao_tentativas');
                }
                $na_fila['posts']++;
                $na_fila['caracteres'] += $item['caracteres'];
                continue;
            }

            if ($executar) {
                update_post_meta($post->ID, '_ibdmar_traducao_pendente', implode(', ', $item['faltando']));
            }
            $marcar['posts']++;
            $marcar['caracteres'] += $item['caracteres'];
        }
    }

    WP_CLI::log('');
    foreach ($fora as $motivo => $lista) {
        WP_CLI::log(sprintf('Fora da fila (%s): %d — %s', $motivo, count($lista), implode(', ', $lista)));
    }

    // Cota da MyMemory: 5.000 caracteres por dia sem e-mail, 50.000 com
    // IBDMAR_MYMEMORY_EMAIL (ver o comentário do início desta seção). É uma
    // cota só para os três idiomas juntos.
    $total = $marcar['caracteres'] + $na_fila['caracteres'];
    $com_email = defined('IBDMAR_MYMEMORY_EMAIL') && IBDMAR_MYMEMORY_EMAIL;
    WP_CLI::log(sprintf('Já na fila antes deste comando: %d post(s), ~%s caracteres.', $na_fila['posts'], $formatar($na_fila['caracteres'])));
    WP_CLI::log(sprintf(
        'Fila inteira: ~%s caracteres, cerca de %d dia(s) com a cota sem e-mail (5.000/dia) ou %d com IBDMAR_MYMEMORY_EMAIL (50.000/dia). Hoje: %s.',
        $formatar($total),
        (int) ceil($total / 5000),
        (int) ceil($total / 50000),
        $com_email ? 'com e-mail' : 'sem e-mail'
    ));

    if ($executar) {
        WP_CLI::success(sprintf('%d post(s) marcados para tradução, ~%s caracteres.', $marcar['posts'], $formatar($marcar['caracteres'])));
    } else {
        WP_CLI::log(sprintf('SIMULAÇÃO: %d post(s) seriam marcados, ~%s caracteres. Rode de novo com --executar para gravar.', $marcar['posts'], $formatar($marcar['caracteres'])));
    }
}

/**
 * `wp ibdmar traducao registrar-base`: as traduções automáticas criadas antes
 * de 2026-10-09 (meta _ibdmar_auto_traduzido, sem _ibdmar_trad_base) não
 * acompanham o original, porque não há como saber se alguém as corrigiu à
 * mão. Este comando parte do princípio de que estão em dia com o original e
 * sem correção humana: grava como referência o texto atual da tradução e o
 * do original. Por isso as corrigidas à mão vão em --excluir (ex.: as da
 * página "O instituto", retraduzidas em 08/10).
 *
 * O título fica sempre de fora: sem referência, uma mudança no título do
 * original só gera "Desatualizada" no log, sem sobrescrever o título
 * traduzido, que é o campo que mais se corrige à mão.
 *
 * Tradução que já tem referência fica como está; roda quantas vezes for
 * preciso.
 */
function ibdmar_cli_traducao_registrar_base($args, $assoc_args)
{
    ibdmar_cli_traducao_exigir_polylang();

    $executar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'executar', false);
    $excluir = array_filter(array_map('intval', explode(',', (string) ($assoc_args['excluir'] ?? ''))));

    $ids = get_posts([
        'post_type' => ibdmar_traducao_tipos_publicos(),
        'post_status' => 'publish',
        'lang' => '', // todos os idiomas; o idioma é checado um a um abaixo.
        'posts_per_page' => -1,
        'fields' => 'ids',
        'orderby' => 'ID',
        'order' => 'ASC',
        'meta_key' => '_ibdmar_auto_traduzido',
    ]);

    $contagem = ['registrar' => 0, 'ja_tinha' => 0, 'excluidas' => 0, 'sem_original' => 0];

    foreach ($ids as $id) {
        $idioma = pll_get_post_language($id);
        if (!$idioma || IBDMAR_TRANSLATE_SOURCE_LANG === $idioma) {
            continue;
        }

        $post = get_post($id);
        if (in_array((int) $id, $excluir, true)) {
            $contagem['excluidas']++;
            WP_CLI::log(sprintf('  excluída  #%-5d %s  %s', $id, $idioma, ibdmar_cli_traducao_titulo($post)));
            continue;
        }
        if (is_array(get_post_meta($id, '_ibdmar_trad_base', true))) {
            $contagem['ja_tinha']++;
            continue;
        }

        $original_id = (int) pll_get_post($id, IBDMAR_TRANSLATE_SOURCE_LANG);
        if (!$original_id) {
            $contagem['sem_original']++;
            WP_CLI::log(sprintf('  sem original em português  #%-5d %s  %s', $id, $idioma, ibdmar_cli_traducao_titulo($post)));
            continue;
        }

        $campos = array_values(array_diff(array_keys(ibdmar_traducao_campos_texto($original_id)), ['post_title']));
        WP_CLI::log(sprintf('  registrar #%-5d %s  original #%-5d %s', $id, $idioma, $original_id, ibdmar_cli_traducao_titulo($post)));
        if ($executar) {
            ibdmar_traducao_gravar_base($original_id, $id, $campos);
        }
        $contagem['registrar']++;
    }

    WP_CLI::log('');
    WP_CLI::log(sprintf('Já tinham referência: %d. Excluídas: %d. Sem original em português: %d.', $contagem['ja_tinha'], $contagem['excluidas'], $contagem['sem_original']));
    if ($executar) {
        WP_CLI::success(sprintf('%d tradução(ões) passam a acompanhar o original (texto e campos; título fora).', $contagem['registrar']));
    } else {
        WP_CLI::log(sprintf('SIMULAÇÃO: %d tradução(ões) ganhariam referência. Rode de novo com --executar para gravar.', $contagem['registrar']));
    }
}

/**
 * (2026-10-21, revisão) As traduções criadas antes da referência dos campos
 * que não são texto (ver a seção "TRADUÇÕES — CAMPOS QUE NÃO SÃO TEXTO") não
 * a têm, ou só a têm dos campos que a cópia já encontrou iguais ao original.
 * Sem ela, a cópia só preenche o que estiver vazio: a data antiga de um
 * evento continuaria antiga. Para cada tradução com campo sem referência,
 * lista os desses campos em que ela difere do original. Com --executar, grava
 * como referência o que ela tem neles e copia o original: o que difere passa
 * a ser o do original, e daí em diante ela o acompanha. A tradução com valor
 * escolhido à mão vai em --excluir e continua como está (só o que estiver
 * vazio nela é preenchido, como sem a referência).
 */
/**
 * (2026-10-26) wp ibdmar traducao corrigir-termos [--executar] [--excluir=<ids>]
 *
 * Até esta data, um termo cujo nome não muda na tradução (Podcast;
 * Institucional em espanhol) não era criado no idioma (ver
 * ibdmar_termo_no_idioma()), e a tradução ficava sem ele: os episódios do
 * podcast em EN/ES/FR sem o tipo "Podcast". Para cada tradução, compara os
 * termos das taxonomias traduzidas com os do original e atribui os que
 * faltam, criando o termo do idioma quando ele ainda não existe (o nome passa
 * pela tradução automática, como na criação). Só acrescenta: não tira termo
 * que a tradução já tenha.
 */
function ibdmar_cli_traducao_corrigir_termos($args, $assoc_args)
{
    ibdmar_cli_traducao_exigir_polylang();

    $executar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'executar', false);
    $excluir = array_filter(array_map('intval', explode(',', (string) ($assoc_args['excluir'] ?? ''))));

    $ids = get_posts([
        'post_type' => ibdmar_traducao_tipos_publicos(),
        'post_status' => ['publish', 'future', 'draft', 'pending', 'private'],
        'lang' => '',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'orderby' => 'ID',
        'order' => 'ASC',
    ]);

    WP_CLI::log($executar ? '== EXECUÇÃO — atribui os termos que faltam ==' : '== SIMULAÇÃO — nada é gravado (use --executar pra valer) ==');

    $contagem = ['traducoes' => 0, 'termos' => 0, 'criados' => 0, 'falhas' => 0];

    foreach ($ids as $id) {
        $idioma = pll_get_post_language($id);
        if (!$idioma || IBDMAR_TRANSLATE_SOURCE_LANG === $idioma || in_array((int) $id, $excluir, true)) {
            continue;
        }
        $original_id = pll_get_post($id, IBDMAR_TRANSLATE_SOURCE_LANG);
        if (!$original_id || (int) $original_id === (int) $id) {
            continue;
        }
        $post = get_post($id);

        $faltam = [];
        foreach (get_object_taxonomies($post->post_type) as $taxonomia) {
            if (!pll_is_translated_taxonomy($taxonomia)) {
                continue;
            }
            $tem = wp_get_post_terms($id, $taxonomia, ['fields' => 'ids']);
            $tem = is_wp_error($tem) ? [] : array_map('intval', $tem);
            foreach (wp_get_post_terms($original_id, $taxonomia) as $termo_original) {
                $no_idioma = (int) pll_get_term($termo_original->term_id, $idioma);
                if ($no_idioma && in_array($no_idioma, $tem, true)) {
                    continue;
                }
                $faltam[] = [$taxonomia, $termo_original, $no_idioma];
            }
        }
        if (!$faltam) {
            continue;
        }

        $contagem['traducoes']++;
        foreach ($faltam as [$taxonomia, $termo_original, $no_idioma]) {
            $contagem['termos']++;
            $acao = $no_idioma ? "termo #{$no_idioma} já existe em {$idioma}" : "termo em {$idioma} será criado";
            if ($executar) {
                $termo_id = $no_idioma ?: ibdmar_termo_no_idioma($termo_original, $taxonomia, $idioma);
                if ($termo_id) {
                    wp_set_object_terms($id, [(int) $termo_id], $taxonomia, true);
                    if (!$no_idioma) {
                        $contagem['criados']++;
                    }
                    $acao = $no_idioma ? "atribuído #{$termo_id}" : "criado e atribuído #{$termo_id}";
                } else {
                    $contagem['falhas']++;
                    $acao = 'FALHOU (ver error_log: tradução do nome ou criação do termo)';
                }
            }
            WP_CLI::log(sprintf('  #%-5d %s  %s  — falta %s "%s": %s', $id, $idioma, ibdmar_cli_traducao_titulo($post), $taxonomia, $termo_original->name, $acao));
        }
    }

    WP_CLI::log('');
    WP_CLI::log(sprintf('%d tradução(ões) com termo faltando, %d termo(s) no total.', $contagem['traducoes'], $contagem['termos']));
    if ($executar) {
        $mensagem = sprintf('%d termo(s) atribuído(s), %d termo(s) criado(s) no idioma, %d falha(s).', $contagem['termos'] - $contagem['falhas'], $contagem['criados'], $contagem['falhas']);
        $contagem['falhas'] ? WP_CLI::warning($mensagem) : WP_CLI::success($mensagem);
    } elseif ($contagem['termos']) {
        WP_CLI::log('SIMULAÇÃO: rode de novo com --executar para atribuir.');
    }
}

function ibdmar_cli_traducao_registrar_base_campos($args, $assoc_args)
{
    ibdmar_cli_traducao_exigir_polylang();

    $executar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'executar', false);
    $excluir = array_filter(array_map('intval', explode(',', (string) ($assoc_args['excluir'] ?? ''))));
    // (2026-10-27) Sem revisão humana (o pós-deploy roda sozinho): só os
    // campos que hoje já são iguais ao original passam a acompanhá-lo. Os
    // diferentes podem ser valor escolhido para o idioma (PDF da edição em
    // inglês, link próprio) e ficam como estão; saem listados como
    // "diferente:" para quem quiser conferir.
    $so_iguais = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'so-iguais', false);

    $ids = get_posts([
        'post_type' => ibdmar_traducao_tipos_publicos(),
        'post_status' => ['publish', 'future', 'draft', 'pending', 'private'],
        'lang' => '', // todos os idiomas; o idioma é checado um a um abaixo.
        'posts_per_page' => -1,
        'fields' => 'ids',
        'orderby' => 'ID',
        'order' => 'ASC',
    ]);

    $contagem = ['registrar' => 0, 'ja_tinha' => 0, 'excluidas' => 0, 'sem_original' => 0, 'diferentes' => 0];
    $originais = [];

    foreach ($ids as $id) {
        $idioma = pll_get_post_language($id);
        if (!$idioma || IBDMAR_TRANSLATE_SOURCE_LANG === $idioma) {
            continue;
        }

        $post = get_post($id);
        if (in_array((int) $id, $excluir, true)) {
            $contagem['excluidas']++;
            WP_CLI::log(sprintf('  excluída  #%-5d %s  %s', $id, $idioma, ibdmar_cli_traducao_titulo($post)));
            continue;
        }

        $original = get_post((int) pll_get_post($id, IBDMAR_TRANSLATE_SOURCE_LANG));
        if (!$original) {
            $contagem['sem_original']++;
            WP_CLI::log(sprintf('  sem original em português  #%-5d %s  %s', $id, $idioma, ibdmar_cli_traducao_titulo($post)));
            continue;
        }

        $sem_base = ibdmar_campos_fixos_sem_base($id, $original);
        if (!$sem_base) {
            $contagem['ja_tinha']++;
            continue;
        }

        $campos = ibdmar_campos_fixos_do_post($original);
        $diferentes = [];
        $nomes_diferentes = [];
        foreach ($sem_base as $nome) {
            if ('_thumbnail_id' === $nome) {
                if ((int) get_post_thumbnail_id($id) !== (int) get_post_thumbnail_id($original->ID)) {
                    $diferentes[] = 'capa';
                    $nomes_diferentes[] = $nome;
                }
                continue;
            }
            if (!metadata_exists('post', $original->ID, $nome)) {
                continue;
            }
            $atual = metadata_exists('post', $id, $nome) ? get_post_meta($id, $nome, true) : '';
            if (ibdmar_campos_fixos_hash($atual) !== ibdmar_campos_fixos_hash(ibdmar_campos_fixos_valor_para($original->ID, $nome, $campos[$nome], $idioma))) {
                $diferentes[] = $nome;
                $nomes_diferentes[] = $nome;
            }
        }
        if ($so_iguais && $diferentes) {
            $contagem['diferentes']++;
        }

        WP_CLI::log(sprintf(
            '  registrar #%-5d %s  original #%-5d %s  %s',
            $id,
            $idioma,
            $original->ID,
            ibdmar_cli_traducao_titulo($post),
            $diferentes ? ($so_iguais ? 'diferente (fica como está): ' : 'muda: ') . implode(', ', $diferentes) : 'já igual'
        ));
        if ($executar) {
            ibdmar_campos_fixos_gravar_base($id, $original, $so_iguais ? array_diff($sem_base, $nomes_diferentes) : null);
            $originais[$original->ID] = true;
        }
        $contagem['registrar']++;
    }

    foreach (array_keys($originais) as $original_id) {
        ibdmar_copiar_campos_fixos($original_id);
    }

    WP_CLI::log('');
    WP_CLI::log(sprintf('Já tinham referência: %d. Excluídas: %d. Sem original em português: %d.', $contagem['ja_tinha'], $contagem['excluidas'], $contagem['sem_original']));
    if ($so_iguais) {
        WP_CLI::log(sprintf('--so-iguais: %d tradução(ões) com campo diferente do original, mantido como está (ver "diferente" acima).', $contagem['diferentes']));
    }
    if ($executar) {
        WP_CLI::success(sprintf('%d tradução(ões) passam a acompanhar o original nos campos que não são texto e na capa.', $contagem['registrar']));
    } else {
        WP_CLI::log(sprintf('SIMULAÇÃO: %d tradução(ões) ganhariam referência. Confira o "muda:" de cada uma, ponha em --excluir as que têm valor escolhido à mão e rode de novo com --executar.', $contagem['registrar']));
    }
}

/**
 * Chama a API do MyMemory pra um único pedaço de texto — quem chama garante
 * que já está com ≤500 caracteres (ver ibdmar_dividir_texto_em_pedacos()).
 * Nunca lança exceção; retorna null em qualquer erro, quem chama decide o
 * que fazer com a falha sem derrubar a publicação do post original.
 */
function ibdmar_mymemory_traduzir_pedaco($texto, $idioma_origem, $idioma_destino)
{
    if (trim($texto) === '') {
        return $texto;
    }

    // (2026-10-21, revisão) Mantém viva a trava do post em tradução (no
    // máximo uma escrita por minuto), ver ibdmar_traducao_renovar_travas().
    ibdmar_traducao_renovar_travas();

    $params = [
        'q' => $texto,
        'langpair' => $idioma_origem . '|' . $idioma_destino,
    ];
    if (defined('IBDMAR_MYMEMORY_EMAIL') && IBDMAR_MYMEMORY_EMAIL) {
        $params['de'] = IBDMAR_MYMEMORY_EMAIL;
    }

    $resposta = wp_remote_get('https://api.mymemory.translated.net/get?' . http_build_query($params), [
        'timeout' => 20,
    ]);

    if (is_wp_error($resposta)) {
        error_log('IBDMar: erro de rede chamando MyMemory — ' . $resposta->get_error_message());
        return null;
    }

    $codigo = wp_remote_retrieve_response_code($resposta);
    $dados = json_decode(wp_remote_retrieve_body($resposta), true);

    if ($codigo !== 200 || (int) ($dados['responseStatus'] ?? 0) !== 200 || !isset($dados['responseData']['translatedText'])) {
        error_log("IBDMar: MyMemory retornou status {$codigo} — " . wp_remote_retrieve_body($resposta));
        return null;
    }

    // Cortesia entre chamadas — um post_content longo pode virar várias
    // dezenas de requisições sequenciais (ver ibdmar_dividir_texto_em_pedacos).
    usleep(150000);

    return $dados['responseData']['translatedText'];
}

/**
 * Quebra um texto em pedaços de até $limite caracteres sem cortar no meio de
 * uma palavra — prioriza cortar em fim de frase (. ! ?); se uma frase
 * sozinha passar do limite (raro, texto sem pontuação), corta por palavra.
 * Necessário porque a MyMemory recusa qualquer requisição acima de 500
 * caracteres (confirmado ao vivo: 403 QUERY LENGTH LIMIT EXCEEDED).
 */
function ibdmar_dividir_texto_em_pedacos($texto, $limite = IBDMAR_MYMEMORY_LIMITE_CHARS, &$colados = null)
{
    // (2026-10-21, revisão) $colados[$i] = true: o pedaço $i é continuação
    // da mesma palavra do pedaço anterior (corte no meio de uma palavra
    // longa) e volta a ser juntado sem espaço — ver
    // ibdmar_traduzir_texto_plano(). Sem isso, uma URL longa voltava com
    // um espaço no meio.
    $colados = [];

    $texto = trim($texto);
    if ($texto === '') {
        return [];
    }
    if (mb_strlen($texto, 'UTF-8') <= $limite) {
        return [$texto];
    }

    preg_match_all('/[^.!?]+[.!?]+(?:\s+|$)|[^.!?]+$/u', $texto, $m);
    $frases = array_map('trim', $m[0] ?: [$texto]);

    $pedacos = [];
    $atual = '';
    foreach ($frases as $frase) {
        if ($frase === '') {
            continue;
        }

        if (mb_strlen($frase, 'UTF-8') > $limite) {
            if ($atual !== '') {
                $pedacos[] = $atual;
                $atual = '';
            }
            $palavras = preg_split('/\s+/u', $frase);
            $bloco = '';
            foreach ($palavras as $palavra) {
                // (2026-10-21) "Palavra" maior que o limite sozinha (uma URL
                // longa, um texto colado sem espaços): corta no meio, a cada
                // $limite caracteres. Antes ia inteira num pedaço só, a
                // MyMemory respondia 403 (acima de 500) e o post falhava todo
                // dia, para sempre, no retry diário.
                if (mb_strlen($palavra, 'UTF-8') > $limite) {
                    if ($bloco !== '') {
                        $pedacos[] = $bloco;
                    }
                    $tamanho = mb_strlen($palavra, 'UTF-8');
                    for ($inicio = 0; $inicio + $limite < $tamanho; $inicio += $limite) {
                        if ($inicio > 0) {
                            $colados[count($pedacos)] = true;
                        }
                        $pedacos[] = mb_substr($palavra, $inicio, $limite, 'UTF-8');
                    }
                    // O resto (≤ $limite) segue juntando palavras, colado
                    // ao último pedaço da palavra.
                    $colados[count($pedacos)] = true;
                    $bloco = mb_substr($palavra, $inicio, null, 'UTF-8');
                    continue;
                }

                $tentativa = $bloco === '' ? $palavra : $bloco . ' ' . $palavra;
                if (mb_strlen($tentativa, 'UTF-8') > $limite) {
                    $pedacos[] = $bloco;
                    $bloco = $palavra;
                } else {
                    $bloco = $tentativa;
                }
            }
            if ($bloco !== '') {
                $pedacos[] = $bloco;
            }
            continue;
        }

        $tentativa = $atual === '' ? $frase : $atual . ' ' . $frase;
        if (mb_strlen($tentativa, 'UTF-8') > $limite) {
            $pedacos[] = $atual;
            $atual = $frase;
        } else {
            $atual = $tentativa;
        }
    }
    if ($atual !== '') {
        $pedacos[] = $atual;
    }

    return $pedacos;
}

/**
 * Traduz um texto puro (sem HTML) de qualquer tamanho: quebra em pedaços
 * ≤500 chars, traduz cada um e remonta com espaço. Retorna null (falha
 * total) se qualquer pedaço falhar — sem tradução parcial salva.
 */
function ibdmar_traduzir_texto_plano($texto, $idioma_destino, $idioma_origem)
{
    if ($texto === '' || $texto === null) {
        return '';
    }

    $colados = [];
    $pedacos = ibdmar_dividir_texto_em_pedacos($texto, IBDMAR_MYMEMORY_LIMITE_CHARS, $colados);
    $resultado_final = '';

    foreach ($pedacos as $i => $pedaco) {
        $resultado = ibdmar_mymemory_traduzir_pedaco($pedaco, $idioma_origem, $idioma_destino);
        if ($resultado === null) {
            return null;
        }
        // (2026-10-21, revisão) Espaço entre pedaços, menos entre as partes
        // de uma palavra cortada no meio (ver $colados).
        $resultado_final .= ($i > 0 && empty($colados[$i]) ? ' ' : '') . $resultado;
    }

    return $resultado_final;
}

/**
 * (2026-10-27) Glossário da tradução automática: nomes que a MyMemory não
 * pode traduzir do jeito dela. No site no ar saíram "Brazilian Institute of
 * Sea Law" (Instituto Brasileiro de Direito do Mar), "loi de la mer"
 * (Direito do Mar), "Tesis y Tesis" e "thèse et de thèse" (Tese e
 * Dissertação). Cada termo daqui sai do texto antes de ir para a API, no
 * lugar dele vai um marcador, como o das tags inline, e na volta entra a
 * forma do idioma (ver ibdmar_traducao_glossario_proteger() e
 * ibdmar_traduzir_trecho()).
 *
 * Formato: termo em português => ['en' => ..., 'es' => ..., 'fr' => ...],
 * ou null para o termo ficar como está no texto (sigla, nome de marca): aí
 * o marcador só impede a tradução de mexer nele. A busca não diferencia
 * maiúsculas de minúsculas, e o termo do idioma entra exatamente como
 * escrito aqui. Um idioma que falte num termo fica com a tradução
 * automática daquele termo. O termo mais longo vale primeiro: "Instituto
 * Brasileiro de Direito do Mar" não vira "Instituto Brasileiro de" + "Law
 * of the Sea". Os nomes do podcast seguem os do tema (languages/*.po,
 * "Podcast Ao Mar!").
 *
 * Duas opções no array do termo, ao lado dos idiomas:
 *   'caixa_exata' => true — só pega o termo com as maiúsculas exatamente
 *       como escritas aqui. Para nome de marca que também é expressão
 *       comum: sem isso, "Vamos ao mar!" virava "Vamos To the Sea!", e o
 *       "ufc" de uma frase qualquer virava marcador.
 *   'manter' => true — fica como está, igual ao null; é a forma de pedir
 *       'caixa_exata' para uma sigla ou marca.
 * null e o array só com idiomas continuam valendo como antes (sem
 * diferenciar maiúsculas).
 *
 * Só o texto que a pipeline traduz passa por aqui (nós de texto, alt e
 * title, ver ibdmar_processar_elemento_traduzivel()): href, src, class e
 * os comentários de bloco do Gutenberg nunca chegam a ser lidos.
 *
 * Filtro ibdmar_traducao_glossario, para acrescentar ou trocar termos sem
 * mexer aqui.
 */
function ibdmar_traducao_glossario()
{
    $glossario = [
        'Instituto Brasileiro de Direito do Mar' => [
            'en' => 'Brazilian Institute for the Law of the Sea',
            'es' => 'Instituto Brasileño de Derecho del Mar',
            'fr' => 'Institut Brésilien du Droit de la Mer',
        ],
        'Tribunal Internacional do Direito do Mar' => [
            'en' => 'International Tribunal for the Law of the Sea',
            'es' => 'Tribunal Internacional del Derecho del Mar',
            'fr' => 'Tribunal international du droit de la mer',
        ],
        'Prêmio IBDMAR de Tese e Dissertação' => [
            'en' => 'IBDMAR Thesis and Dissertation Award',
            'es' => 'Premio IBDMAR de Tesis y Disertación',
            'fr' => 'Prix IBDMAR de Thèse et de Mémoire',
        ],
        'Tese e Dissertação' => [
            'en' => 'Thesis and Dissertation',
            'es' => 'Tesis y Disertación',
            'fr' => 'Thèse et Mémoire',
        ],
        'Direito do Mar' => [
            'en' => 'Law of the Sea',
            'es' => 'Derecho del Mar',
            'fr' => 'Droit de la mer',
        ],
        'Direito Marítimo' => [
            'en' => 'Maritime Law',
            'es' => 'Derecho Marítimo',
            'fr' => 'Droit maritime',
        ],
        // Marcas e siglas: só com as maiúsculas exatas (ver 'caixa_exata').
        'Ao Mar!' => [
            'en' => 'To the Sea!',
            'es' => '¡Al Mar!',
            'fr' => 'En Mer !',
            'caixa_exata' => true,
        ],
        'IBDMar à Proa' => ['manter' => true, 'caixa_exata' => true],
        'IBDMAR à Proa' => ['manter' => true, 'caixa_exata' => true],
        'IBDMAR' => ['manter' => true, 'caixa_exata' => true],
        'IBDMar' => ['manter' => true, 'caixa_exata' => true],
        'BILOS' => ['manter' => true, 'caixa_exata' => true],
        'LACJLOS' => ['manter' => true, 'caixa_exata' => true],
        'CEDIN' => ['manter' => true, 'caixa_exata' => true],
        'Labomar' => ['manter' => true, 'caixa_exata' => true],
        'UFC' => ['manter' => true, 'caixa_exata' => true],
    ];

    return (array) apply_filters('ibdmar_traducao_glossario', $glossario);
}

/**
 * (2026-10-27) Troca cada termo do glossário que aparece em $texto por um
 * marcador XPHXX<n>XX, numerado depois dos marcadores de tag inline que o
 * texto já tem, e devolve o texto trocado. $termos sai com marcador => o
 * que volta no lugar dele: o termo do idioma, ou o trecho exatamente como
 * estava no texto, para os termos que ficam como estão ("IBDMar" continua
 * "IBDMar", "IBDMAR" continua "IBDMAR"). O mesmo formato de marcador das
 * tags, de propósito: a conferência na volta é uma só para os dois, e esse
 * formato a MyMemory já mostrou que deixa passar.
 *
 * Só pega o termo inteiro: nem pedaço de palavra ("UFC" em "UFCE"), nem
 * parte de endereço ou e-mail ("labomar.ufc.br", "contato@ibdmar.org"),
 * que a tradução já deixa como estão e ficariam picados em marcadores. O
 * espaço do termo vale qualquer espaço, inclusive o não separável (&nbsp;)
 * que o editor costuma deixar. Os termos com 'caixa_exata' só valem com as
 * maiúsculas do glossário ("Ao Mar!" sim, "ao mar!" não).
 */
function ibdmar_traducao_glossario_proteger($texto, $idioma_destino, &$termos = null)
{
    $termos = [];

    // Espaço simples, a mesma normalização do trecho encontrado, para achar
    // o termo de volta: com as maiúsculas como estão nos de 'caixa_exata',
    // em minúsculas nos outros.
    $espacos = function ($trecho) {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', (string) $trecho));
    };

    $exatos = [];
    $sem_caixa = [];
    foreach (ibdmar_traducao_glossario() as $termo => $entrada) {
        $termo = $espacos($termo);
        if ('' === $termo) {
            continue;
        }
        $opcoes = is_array($entrada) ? $entrada : [];
        if (null === $entrada || !empty($opcoes['manter'])) {
            $destino = null;
        } elseif (isset($opcoes[$idioma_destino]) && '' !== (string) $opcoes[$idioma_destino]) {
            $destino = (string) $opcoes[$idioma_destino];
        } else {
            continue; // sem o idioma: fica com a tradução automática.
        }
        if (!empty($opcoes['caixa_exata'])) {
            $exatos[$termo] = $destino;
        } else {
            $sem_caixa[mb_strtolower($termo, 'UTF-8')] = $destino;
        }
    }
    if ((!$exatos && !$sem_caixa) || '' === trim((string) $texto)) {
        return $texto;
    }

    // Uma regex só, do mais longo para o mais curto entre os dois grupos;
    // quem não diferencia maiúsculas vai dentro de (?i:...).
    $alternativas = [];
    $alternativa = function ($chave, $ignorar_caixa) use (&$alternativas) {
        $chave = (string) $chave;
        $regex = implode('[\s\x{00A0}]+', array_map(function ($palavra) {
            return preg_quote($palavra, '/');
        }, explode(' ', $chave)));
        $alternativas[] = [mb_strlen($chave, 'UTF-8'), $ignorar_caixa ? '(?i:' . $regex . ')' : $regex];
    };
    foreach (array_keys($exatos) as $chave) {
        $alternativa($chave, false);
    }
    foreach (array_keys($sem_caixa) as $chave) {
        $alternativa($chave, true);
    }
    usort($alternativas, function ($a, $b) {
        return $b[0] - $a[0];
    });
    $padrao = '/(?<![\p{L}\p{N}_@.\/-])(?:' . implode('|', array_column($alternativas, 1)) . ')(?![\p{L}\p{N}_@]|[.\/-][\p{L}\p{N}])/u';

    preg_match_all('/XPHXX(\d+)XX/', $texto, $existentes);
    $indice = $existentes[1] ? max(array_map('intval', $existentes[1])) : 0;

    $trocado = preg_replace_callback($padrao, function ($m) use (&$termos, &$indice, $exatos, $sem_caixa, $espacos) {
        $indice++;
        $marcador = 'XPHXX' . $indice . 'XX';
        $achado = $espacos($m[0]);
        // null (fica como está) e termo não achado de volta: o trecho como
        // estava no texto.
        $termos[$marcador] = array_key_exists($achado, $exatos)
            ? ($exatos[$achado] ?? $m[0])
            : ($sem_caixa[mb_strtolower($achado, 'UTF-8')] ?? $m[0]);

        return $marcador;
    }, $texto);

    if (null === $trocado) {
        $termos = [];
        return $texto;
    }

    return $trocado;
}

/**
 * (2026-10-27) Tag XLIFF da MyMemory no texto traduzido. A memória de
 * tradução dela guarda frases com as tags inline do arquivo de onde vieram
 * (<x id="1"/>, <g id="1">…</g>, <bx/>, <ex/>...) e às vezes devolve uma
 * delas no meio da tradução. No site no ar saiu "Follow <x id="1"/> on
 * social media!": a tradução entra na página como texto, e o visitante via
 * a tag escrita. Confere também a forma com entidades
 * (&lt;x id=&quot;1&quot;/&gt;).
 */
function ibdmar_traducao_tem_tag_xliff($texto)
{
    $texto = html_entity_decode((string) $texto, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return 1 === preg_match('/<\s*\/?\s*(?:x|g|bx|ex|bpt|ept|ph|it|mrk)(?:\s[^<>]*)?\/?\s*>/i', $texto);
}

/**
 * (2026-10-27) Traduz um trecho de texto plano, o que de fato vai para a
 * MyMemory: a frase de um elemento-folha (com os marcadores das tags
 * inline), um texto solto entre blocos, um alt ou um title. Aplica o
 * glossário na ida e na volta e confere a resposta antes de aceitá-la.
 *
 * Devolve a tradução, com os termos do glossário já no idioma de destino e
 * os marcadores das tags inline no lugar, para quem chama remontar o HTML;
 * null se a API falhou (como ibdmar_traduzir_texto_plano()); ou false se a
 * resposta veio estragada: marcador comido, duplicado ou separado, ou tag
 * XLIFF no texto. Com false, quem chama fica com o trecho no idioma
 * original e conta a tradução como parcial (ver ibdmar_traduzir_texto()),
 * para a atualização das traduções tentar de novo no retry diário.
 */
function ibdmar_traduzir_trecho($texto, $idioma_destino, $idioma_origem)
{
    $termos = [];
    $ida = ibdmar_traducao_glossario_proteger($texto, $idioma_destino, $termos);

    // (2026-10-21) Só marcadores, espaço e pontuação (um parágrafo que é só
    // um link ou um <strong>, já traduzidos): nada para a API traduzir, e
    // mandar arriscaria ela estragar um marcador.
    // (2026-10-27) Também símbolos ("IBDMar | BILOS"), e o trecho que é só
    // termo do glossário ("Ao Mar!") volta já com o termo do idioma, sem
    // gastar a cota.
    if (preg_match('/^(?:XPHXX\d+XX|[\s\p{P}\p{S}])*$/u', $ida)) {
        return strtr($ida, $termos);
    }

    $traduzido = ibdmar_traduzir_texto_plano($ida, $idioma_destino, $idioma_origem);
    if (null === $traduzido) {
        return null;
    }

    // (2026-10-21) Confere os marcadores na volta. Às vezes a tradução muda
    // a caixa (xphxx1xx) — isso é corrigido —, mas também pode comer,
    // duplicar ou separar um ("XPHXX 1XX"). Antes, um marcador que não
    // voltasse sumia com a tag inteira (o link, o negrito e o texto dentro);
    // um duplicado movia a tag para o lugar da última ocorrência.
    // (2026-10-27) Vale igual para os marcadores do glossário: um que sumisse
    // levaria o nome junto.
    $traduzido = preg_replace_callback('/xphxx(\d+)xx/i', function ($m) {
        return 'XPHXX' . $m[1] . 'XX';
    }, $traduzido);

    preg_match_all('/XPHXX\d+XX/', $ida, $esperados);
    preg_match_all('/XPHXX\d+XX/', $traduzido, $achados);
    $esperados = $esperados[0];
    $achados = $achados[0];
    sort($esperados);
    sort($achados);
    if ($esperados !== $achados) {
        error_log('IBDMar: a tradução estragou os marcadores (tags inline ou termos do glossário) de um trecho; o trecho fica no idioma original. Trecho: ' . mb_strimwidth($texto, 0, 200, '…', 'UTF-8'));
        return false;
    }

    // (2026-10-27) Tag XLIFF que não estava no texto mandado (ver
    // ibdmar_traducao_tem_tag_xliff()).
    if (ibdmar_traducao_tem_tag_xliff($traduzido) && !ibdmar_traducao_tem_tag_xliff($ida)) {
        error_log('IBDMar: a tradução voltou com tag XLIFF da MyMemory (' . mb_strimwidth($traduzido, 0, 200, '…', 'UTF-8') . '); o trecho fica no idioma original. Trecho: ' . mb_strimwidth($texto, 0, 200, '…', 'UTF-8'));
        return false;
    }

    return strtr($traduzido, $termos);
}

/**
 * Percorre um elemento DOM em pós-ordem, traduzindo o conteúdo textual no
 * lugar. Elementos "de bloco" (qualquer tag fora de IBDMAR_MYMEMORY_TAGS_INLINE)
 * só são atravessados — a tradução de fato acontece nos elementos-folha
 * (só texto + tags inline dentro, sem nenhum filho de bloco), traduzindo
 * tags inline primeiro (recursão) e depois a frase inteira do elemento-folha
 * de uma vez só, com um placeholder alfanumérico no lugar de cada tag
 * inline já traduzida — é isso que preserva concordância/espaçamento em vez
 * de traduzir cada fragmento de texto isoladamente (ver bloco de comentário
 * grande acima). Retorna false se qualquer chamada à API falhar.
 *
 * (2026-10-27) Todo texto passa por ibdmar_traduzir_trecho() (glossário e
 * conferência da resposta). $mantidos soma os trechos que ficaram no idioma
 * original porque a resposta veio estragada; ibdmar_traduzir_texto()
 * devolve isso para quem chama como tradução parcial.
 */
function ibdmar_processar_elemento_traduzivel(DOMElement $el, $idioma_destino, $idioma_origem, &$mantidos = null)
{
    $mantidos = (int) $mantidos;

    // Descrição de imagem (alt) e dica (title) também são texto que o
    // visitante lê ou ouve no leitor de tela. Até 2026-10-09 eram copiadas
    // como estavam: com as traduções acompanhando o original, uma notícia
    // editada em português levaria a descrição em português para as versões
    // em inglês, espanhol e francês.
    foreach (['alt', 'title'] as $atributo) {
        if ($el->hasAttribute($atributo) && '' !== trim($el->getAttribute($atributo))) {
            $traduzido_atributo = ibdmar_traduzir_trecho($el->getAttribute($atributo), $idioma_destino, $idioma_origem);
            if ($traduzido_atributo === null) {
                return false;
            }
            // (2026-10-27) Resposta estragada: fica a descrição original.
            if (false === $traduzido_atributo) {
                $mantidos++;
                continue;
            }
            $el->setAttribute($atributo, $traduzido_atributo);
        }
    }

    $tem_filho_bloco = false;
    foreach ($el->childNodes as $filho) {
        if ($filho->nodeType === XML_ELEMENT_NODE && !in_array(strtolower($filho->nodeName), IBDMAR_MYMEMORY_TAGS_INLINE, true)) {
            $tem_filho_bloco = true;
            break;
        }
    }

    if ($tem_filho_bloco) {
        foreach (iterator_to_array($el->childNodes) as $filho) {
            if ($filho->nodeType === XML_ELEMENT_NODE) {
                if (!ibdmar_processar_elemento_traduzivel($filho, $idioma_destino, $idioma_origem, $mantidos)) {
                    return false;
                }
            } elseif ($filho->nodeType === XML_TEXT_NODE && trim($filho->nodeValue) !== '') {
                // Texto solto entre irmãos de bloco (raro no HTML do Gutenberg) —
                // traduzido isolado mesmo, preservando espaço nas bordas.
                if (!preg_match('/^(\s*)(.*?)(\s*)$/us', $filho->nodeValue, $partes)) {
                    continue;
                }
                $traduzido = ibdmar_traduzir_trecho($partes[2], $idioma_destino, $idioma_origem);
                if ($traduzido === null) {
                    return false;
                }
                // (2026-10-27) Resposta estragada: fica o texto original.
                if (false === $traduzido) {
                    $mantidos++;
                    continue;
                }
                $filho->nodeValue = '';
                $filho->appendData($partes[1] . $traduzido . $partes[3]);
            }
        }
        return true;
    }

    $tag = strtolower($el->nodeName);
    if (in_array($tag, ['script', 'style', 'code', 'pre'], true)) {
        return true; // nunca traduz código.
    }

    $marcadores = [];
    $indice = 0;
    $partes_planas = [];

    foreach ($el->childNodes as $filho) {
        if ($filho->nodeType === XML_TEXT_NODE) {
            $partes_planas[] = $filho->nodeValue;
        } elseif ($filho->nodeType === XML_ELEMENT_NODE) {
            if (!ibdmar_processar_elemento_traduzivel($filho, $idioma_destino, $idioma_origem, $mantidos)) {
                return false;
            }
            $indice++;
            $token = 'XPHXX' . $indice . 'XX';
            $marcadores[$token] = $filho;
            $partes_planas[] = $token;
        }
    }

    $texto_plano = implode('', $partes_planas);
    if (trim($texto_plano) === '') {
        return true;
    }

    // (2026-10-27) O glossário, o pulo do trecho sem nada para traduzir e a
    // conferência dos marcadores na volta, que estavam aqui desde
    // 2026-10-21, ficam em ibdmar_traduzir_trecho(), que vale também para
    // alt, title e texto solto.
    $traduzido = ibdmar_traduzir_trecho($texto_plano, $idioma_destino, $idioma_origem);
    if ($traduzido === null) {
        return false;
    }

    // Resposta estragada (marcador perdido, tag XLIFF): fica o parágrafo
    // como estava — texto em português, com as tags inline já traduzidas lá
    // dentro e a marcação intacta —, o error_log registra e, desde
    // 2026-10-27, conta como trecho mantido (tradução parcial, que a
    // atualização tenta de novo).
    if (false === $traduzido) {
        $mantidos++;
        return true;
    }
    if ($traduzido === $texto_plano) {
        return true; // nada mudou (só marcadores e pontuação).
    }

    $doc = $el->ownerDocument;
    $padrao = '/(' . implode('|', array_map('preg_quote', array_keys($marcadores) ?: ['§NUNCA§'])) . ')/u';
    $segmentos = $marcadores ? preg_split($padrao, $traduzido, -1, PREG_SPLIT_DELIM_CAPTURE) : [$traduzido];

    while ($el->firstChild) {
        $el->removeChild($el->firstChild);
    }

    foreach ($segmentos as $segmento) {
        if ($segmento === '') {
            continue;
        }
        if (isset($marcadores[$segmento])) {
            $el->appendChild($marcadores[$segmento]);
        } else {
            $el->appendChild($doc->createTextNode($segmento));
        }
    }

    return true;
}

/**
 * Ponto de entrada público — traduz texto puro OU HTML (post_content,
 * campos ACF) preservando marcação com segurança: nunca toca em comentário
 * de bloco do Gutenberg (não é nó de texto), nunca quebra uma tag no meio,
 * e traduz frases inteiras (não fragmentos) mesmo com tags inline no meio.
 * Retorna null em qualquer falha de tradução — quem chama decide o que
 * fazer (ver ibdmar_criar_traducao_post()).
 *
 * (2026-10-27) $parcial sai true quando algum trecho ficou no idioma
 * original porque a resposta da MyMemory veio estragada (marcador perdido,
 * tag XLIFF, ver ibdmar_traduzir_trecho()). O texto devolvido é usável
 * (o resto está traduzido), mas quem grava deve tratar o campo como os que
 * falharam, para a atualização das traduções refazê-lo: antes esse trecho
 * ficava em português para sempre, sem marca nenhuma.
 */
function ibdmar_traduzir_texto($texto, $idioma_destino, &$parcial = null)
{
    $parcial = false;

    if ($texto === '' || $texto === null) {
        return '';
    }
    if (trim($texto) === '') {
        return $texto;
    }
    if (!in_array($idioma_destino, IBDMAR_TRANSLATE_TARGET_LANGS, true)) {
        return null;
    }

    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    // Envelope UTF-8 explícito — sem isso o DOMDocument interpreta como
    // Latin-1 e destrói todo acento. O <div> raiz só existe pra dar um nó
    // pra percorrer; é descartado na remontagem abaixo.
    $doc->loadHTML(
        '<?xml encoding="UTF-8"><div id="ibdmar-root">' . $texto . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();

    $raiz = $doc->getElementById('ibdmar-root');
    if (!$raiz) {
        return null;
    }

    $mantidos = 0;
    if (!ibdmar_processar_elemento_traduzivel($raiz, $idioma_destino, IBDMAR_TRANSLATE_SOURCE_LANG, $mantidos)) {
        return null;
    }
    $parcial = $mantidos > 0;

    $resultado = '';
    foreach ($raiz->childNodes as $filho) {
        $resultado .= $doc->saveHTML($filho);
    }

    return $resultado;
}

// ============================================================
// USUÁRIOS DE DEMONSTRAÇÃO (gravação de vídeo e homologação)
// ============================================================
//
// O PROBLEMA QUE ISSO RESOLVE
//
// Para gravar (ou conferir à mão) o site ponta a ponta é preciso entrar com
// um papel diferente em cada tela: a equipe que usa o Painel Administrativo,
// quem NÃO pode usar (pra mostrar a trava), e um associado em cada um dos 4
// estados que a Minha Área sabe mostrar (Ativa, Em análise, Pendente,
// Inativa — ver o mapeamento em wp-content/themes/ibdmar/inc/associado.php).
//
// Montar isso à mão dá uns 20 passos no wp-admin: criar 6 contas, criar 4
// posts 'associado', vincular cada um à conta certa, preencher CPF válido,
// categoria, número, datas e status de pagamento, e acertar o post_status de
// cada um. E na gravação seguinte está tudo diferente. Este comando faz o
// conjunto inteiro de uma vez, e sempre igual.
//
// COMO USAR (pela aba Actions → "Manutenção homolog", sem precisar de SSH):
//
//   usuarios-demo           → mostra o que faria, sem gravar
//   usuarios-demo           + "executar" marcado → cria/atualiza e imprime a senha
//   usuarios-demo-remover   + "executar" marcado → apaga tudo o que criou
//
// Pela linha de comando é o mesmo, via SSH no servidor:
//
//   wp ibdmar demo usuarios [--executar] [--remover] [--forcar]
//
// A SENHA é sorteada a cada execução e aparece UMA VEZ na saída do comando
// (igual pras 6 contas, pra não precisar anotar 6 senhas durante a gravação).
// O log do Actions fica visível pra quem tem acesso a este repositório, que é
// privado — mesmo assim, estas contas são de homolog e descartáveis: rodar o
// `usuarios-demo-remover` ao fim da gravação é parte do roteiro.
//
// TRAVA DE AMBIENTE: o comando só roda num site cujo endereço tenha "homolog"
// ou ".local" (--forcar passa por cima, de propósito difícil de usar sem
// querer). Criar conta de demonstração com senha conhecida no site de verdade
// seria abrir uma porta de entrada; a trava existe pra isso não acontecer por
// um comando rodado na pasta errada.

/**
 * As contas de demonstração, em ordem de uso no roteiro de gravação.
 *
 * 'associado' nulo = conta sem cadastro de associado (equipe). Preenchido =
 * cria também o post 'associado' vinculado, no estado indicado.
 *
 * As datas são relativas ao dia em que o comando roda: a gravação de hoje
 * mostra uma anuidade vencida mês passado, não uma data congelada que em seis
 * meses não diria mais nada.
 *
 * @return array<string, array<string, mixed>>
 */
function ibdmar_demo_contas()
{
    $ano = (int) wp_date('Y');

    return [
        'demo.editor' => [
            'nome' => 'Demo Editora — equipe',
            'papel' => 'editor',
            'para_que' => 'Painel Administrativo: todas as telas (é o papel mínimo que o painel aceita).',
            'associado' => null,
        ],
        'demo.colaborador' => [
            'nome' => 'Demo Colaborador — sem painel',
            'papel' => 'contributor',
            'para_que' => 'Mostrar a trava: entra no site, mas o /administrativo/ recusa (regra ibdmar_pode_usar_painel()).',
            'associado' => null,
        ],
        'demo.ativa' => [
            'nome' => 'Demo Associada Ativa',
            'papel' => 'subscriber',
            'para_que' => 'Minha Área com o selo "Ativa" (anuidade em dia).',
            'associado' => [
                'post_status' => 'publish',
                'status_pagamento' => 'adimplente',
                'categoria_associado' => 'efetivo',
                'nacionalidade' => 'brasileira',
                'numero_associado' => '90001',
                'cpf_base' => '529982247',
                'telefone' => '(31) 98888-0001',
                'associado_desde' => ($ano - 5) . '0312',
                'anuidade_validade' => ($ano + 1) . '1231',
            ],
        ],
        'demo.analise' => [
            'nome' => 'Demo Associado Em Análise',
            'papel' => 'subscriber',
            'para_que' => 'Minha Área logo depois do cadastro: selo "Em análise", sem número nem anuidade.',
            'associado' => [
                'post_status' => 'pending',
                'status_pagamento' => 'inadimplente',
                'categoria_associado' => 'efetivo',
                'nacionalidade' => 'brasileira',
                'numero_associado' => '',
                'cpf_base' => '390533447',
                'telefone' => '(31) 98888-0002',
                'associado_desde' => '',
                'anuidade_validade' => '',
            ],
        ],
        'demo.pendente' => [
            'nome' => 'Demo Associado Pendente',
            'papel' => 'subscriber',
            'para_que' => 'Minha Área com o selo "Pendente" (aprovado, anuidade vencida).',
            'associado' => [
                'post_status' => 'publish',
                'status_pagamento' => 'inadimplente',
                'categoria_associado' => 'fundador',
                'nacionalidade' => 'brasileira',
                'numero_associado' => '90003',
                'cpf_base' => '168995554',
                'telefone' => '(31) 98888-0003',
                'associado_desde' => ($ano - 3) . '0801',
                // Mês passado: o selo "Pendente" vem do status de pagamento,
                // e a anuidade vencida é o que explica o selo na tela.
                // 'first day of last month', e não '-1 month': dia 31, o PHP
                // resolveria "-1 month" para o mês corrente (31/03 → 03/03).
                'anuidade_validade' => wp_date('Ym', strtotime('first day of last month')) . '28',
            ],
        ],
        'demo.inativa' => [
            'nome' => 'Demo Associada Inativa',
            'papel' => 'subscriber',
            'para_que' => 'Minha Área com o selo "Inativa" (cadastro arquivado como rascunho).',
            'associado' => [
                'post_status' => 'draft',
                'status_pagamento' => 'inadimplente',
                'categoria_associado' => 'emerito',
                'nacionalidade' => 'brasileira',
                'numero_associado' => '90004',
                'cpf_base' => '111444777',
                'telefone' => '(31) 98888-0004',
                'associado_desde' => ($ano - 8) . '0215',
                'anuidade_validade' => ($ano - 2) . '1231',
            ],
        ],
        'demo.estrangeira' => [
            'nome' => 'Demo Associada Estrangeira',
            'papel' => 'subscriber',
            'para_que' => 'Minha Área de quem marcou nacionalidade "Outra": CPF em branco, mostrado como "—".',
            'associado' => [
                'post_status' => 'publish',
                'status_pagamento' => 'adimplente',
                'categoria_associado' => 'colaboradora',
                'nacionalidade' => 'estrangeira',
                'numero_associado' => '90005',
                'cpf_base' => '',
                'telefone' => '+351 912 000 005',
                'associado_desde' => ($ano - 1) . '0610',
                'anuidade_validade' => ($ano + 1) . '0610',
            ],
        ],
    ];
}

/**
 * Domínio dos e-mails das contas de demonstração. 'example.com' é reservado
 * pela RFC 2606 e não existe de verdade: nenhum e-mail do site (confirmação,
 * "esqueci a senha", aviso de mensagem nova) sai batendo numa caixa de
 * alguém por engano. O lado ruim é que também não dá pra gravar o fluxo de
 * e-mail com estas contas — pra isso, use um endereço seu de verdade no
 * cadastro público, que é um passo do próprio roteiro.
 */
const IBDMAR_DEMO_EMAIL_DOMINIO = 'example.com';

/**
 * Completa um CPF de 9 dígitos com os 2 dígitos verificadores, pela mesma
 * conta que ibdmar_validar_cpf() (tema, inc/auth-security.php) confere. Os
 * CPFs de demonstração nascem válidos, então a equipe consegue abrir e salvar
 * o cadastro no painel sem cair no erro de CPF — que é justamente uma das
 * telas a gravar.
 *
 * @param string $base 9 dígitos.
 * @return string 11 dígitos, ou '' se a base não servir.
 */
function ibdmar_demo_cpf($base)
{
    $cpf = preg_replace('/\D/', '', (string) $base);

    if (strlen($cpf) !== 9) {
        return '';
    }

    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $cpf[$i] * (($t + 1) - $i);
        }
        $cpf .= (((int) $soma * 10) % 11) % 10;
    }

    return $cpf;
}

/**
 * Grava um campo ACF do associado. Usa update_field() quando o ACF está
 * carregado; sem ele, grava o par que o ACF usaria (valor + a chave do campo
 * em '_nome'), pra o cadastro não nascer meio pronto se o plugin estiver
 * desativado na hora do comando.
 *
 * @param int    $post_id Post 'associado'.
 * @param string $nome    Nome do campo ACF (ex.: 'cpf').
 * @param mixed  $valor   Valor a gravar.
 */
function ibdmar_demo_gravar_campo($post_id, $nome, $valor)
{
    if (function_exists('update_field')) {
        update_field($nome, $valor, $post_id);
        return;
    }

    // As chaves ('key') do grupo 'group_associado', mais acima neste arquivo:
    // nem toda chave é 'field_associado_' + o nome do campo.
    $chaves = [
        'categoria_associado' => 'field_associado_categoria',
        'status_pagamento' => 'field_associado_status_pagamento',
        'usuario_vinculado' => 'field_associado_usuario',
        'cpf' => 'field_associado_cpf',
        'nacionalidade' => 'field_associado_nacionalidade',
        'telefone' => 'field_associado_telefone',
        'numero_associado' => 'field_associado_numero',
        'associado_desde' => 'field_associado_desde',
        'anuidade_validade' => 'field_associado_anuidade',
    ];

    update_post_meta($post_id, $nome, $valor);

    if (isset($chaves[$nome])) {
        update_post_meta($post_id, '_' . $nome, $chaves[$nome]);
    }
}

/**
 * O post 'associado' já criado para esta conta, se houver. Mesma consulta do
 * tema (ibdmar_get_associado_post()), mais 'trash' — um cadastro na lixeira
 * tem que ser reaproveitado, senão rodar o comando duas vezes deixa dois
 * cadastros para a mesma conta.
 *
 * @param int $user_id Conta WP.
 * @return WP_Post|null
 */
function ibdmar_demo_associado_do_usuario($user_id)
{
    $posts = get_posts([
        'post_type' => 'associado',
        'post_status' => ['publish', 'pending', 'draft', 'trash'],
        'posts_per_page' => 1,
        'meta_key' => 'usuario_vinculado',
        'meta_value' => $user_id,
    ]);

    return $posts ? $posts[0] : null;
}

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('ibdmar demo usuarios', 'ibdmar_cli_demo_usuarios', [
        'shortdesc' => 'Cria (ou apaga) as contas de demonstração usadas para gravar e conferir o site: equipe, conta sem painel e associado em cada estado da Minha Área.',
        'synopsis' => [
            [
                'type' => 'flag',
                'name' => 'executar',
                'optional' => true,
                'description' => 'Grava de verdade. Sem esta flag, só mostra o que faria.',
            ],
            [
                'type' => 'flag',
                'name' => 'remover',
                'optional' => true,
                'description' => 'Apaga as contas de demonstração e os cadastros de associado delas, em vez de criar.',
            ],
            [
                'type' => 'flag',
                'name' => 'forcar',
                'optional' => true,
                'description' => 'Roda fora de homolog/local. Não usar no site de verdade: cria contas com senha conhecida.',
            ],
        ],
    ]);
}

/**
 * `wp ibdmar demo usuarios` — ver o bloco de comentários no topo desta seção.
 *
 * Rodar duas vezes não duplica nada: cada conta é achada pelo login e cada
 * cadastro pela conta vinculada; o que existe é atualizado para o estado
 * esperado. Só as contas da lista de ibdmar_demo_contas() são tocadas.
 *
 * @param array $args       Não usado.
 * @param array $assoc_args --executar, --remover, --forcar.
 */
function ibdmar_cli_demo_usuarios($args, $assoc_args)
{
    $executar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'executar', false);
    $remover = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'remover', false);
    $forcar = (bool) WP_CLI\Utils\get_flag_value($assoc_args, 'forcar', false);

    $home = (string) get_option('home');
    $de_teste = (bool) preg_match('#(homolog|\.local)#i', $home);

    // A trava de ambiente vale só para CRIAR: apagar contas de demonstração é
    // o lado seguro e tem que funcionar em qualquer site, inclusive num onde
    // elas tenham sido criadas por engano.
    if (!$remover) {
        if (!$de_teste && !$forcar) {
            WP_CLI::error(sprintf(
                "Este site (%s) não parece ser o homolog nem um ambiente local, e contas de demonstração têm senha conhecida.\nSe for mesmo aqui que você quer criá-las, repita com --forcar.",
                $home
            ));
        }

        if ($forcar && !$de_teste) {
            WP_CLI::warning(sprintf('--forcar: criando contas de demonstração em %s, que não é homolog nem local.', $home));
        }
    }

    WP_CLI::line($executar
        ? sprintf('EXECUÇÃO: %s as contas de demonstração em %s.', $remover ? 'apagando' : 'criando/atualizando', $home)
        : sprintf('SIMULAÇÃO: nada será gravado. Mostrando o que o comando faria em %s (use --executar para gravar).', $home));

    if ($remover) {
        ibdmar_cli_demo_remover($executar);
        return;
    }

    ibdmar_cli_demo_criar($executar);
}

/**
 * Cria ou atualiza as contas e os cadastros de associado.
 *
 * @param bool $executar Grava de verdade.
 */
function ibdmar_cli_demo_criar($executar)
{
    // Uma senha só para todas as contas: durante a gravação são várias trocas
    // de conta, e uma senha por conta só daria chance de erro no vídeo.
    // Sorteada a cada execução. Só letras e números, de propósito: é uma
    // senha que se digita na tela durante a gravação, e símbolo trocado é
    // take perdido. 14 caracteres alfanuméricos passam de longe a regra do
    // cadastro público (8+ caracteres, com letra e número).
    $senha = $executar ? wp_generate_password(14, false) : '(a senha é sorteada na execução)';

    $criadas = 0;
    $atualizadas = 0;

    foreach (ibdmar_demo_contas() as $login => $conta) {
        $email = $login . '@' . IBDMAR_DEMO_EMAIL_DOMINIO;
        $usuario = get_user_by('login', $login);

        WP_CLI::line(sprintf("\n%s — %s", $login, $conta['nome']));
        WP_CLI::line(sprintf('  papel: %s | e-mail: %s', $conta['papel'], $email));
        WP_CLI::line('  serve para: ' . $conta['para_que']);

        if (!$executar) {
            WP_CLI::line($usuario
                ? sprintf('  = conta já existe (ID %d): senha, papel e cadastro seriam reajustados.', $usuario->ID)
                : '  + conta seria criada.');
            if ($conta['associado']) {
                $cpf = ibdmar_demo_cpf($conta['associado']['cpf_base']);
                WP_CLI::line(sprintf(
                    '  cadastro de associado: %s | pagamento: %s | CPF: %s',
                    $conta['associado']['post_status'],
                    $conta['associado']['status_pagamento'],
                    '' !== $cpf ? $cpf : '(em branco — nacionalidade "Outra")'
                ));
            }
            continue;
        }

        if ($usuario) {
            $user_id = $usuario->ID;
            $atualizado = wp_update_user([
                'ID' => $user_id,
                'user_email' => $email,
                'display_name' => $conta['nome'],
                'first_name' => $conta['nome'],
                'role' => $conta['papel'],
            ]);

            // Acontece de verdade quando o e-mail já está em outra conta: sem
            // conferir, o comando seguiria adiante dizendo que deu certo e a
            // conta ficaria com o papel antigo.
            if (is_wp_error($atualizado)) {
                WP_CLI::warning(sprintf('  ! não atualizou a conta %d: %s', $user_id, $atualizado->get_error_message()));
                continue;
            }

            wp_set_password($senha, $user_id);
            WP_CLI::line(sprintf('  = conta %d atualizada (papel e senha).', $user_id));
            $atualizadas++;
        } else {
            $user_id = wp_insert_user([
                'user_login' => $login,
                'user_pass' => $senha,
                'user_email' => $email,
                'display_name' => $conta['nome'],
                'first_name' => $conta['nome'],
                'role' => $conta['papel'],
            ]);

            if (is_wp_error($user_id)) {
                WP_CLI::warning(sprintf('  ! não criou a conta: %s', $user_id->get_error_message()));
                continue;
            }

            WP_CLI::line(sprintf('  + conta %d criada.', $user_id));
            $criadas++;
        }

        // Marca o e-mail como confirmado: a conta não nasceu pelo cadastro
        // público, e sem isto o login é barrado esperando um clique num
        // e-mail que nunca vai chegar (example.com não existe) — ver seção 4
        // de wp-content/themes/ibdmar/inc/auth-security.php.
        update_user_meta($user_id, 'ibdmar_email_verificado', 1);
        delete_user_meta($user_id, 'ibdmar_email_token');
        // Marca nossa, para o --remover saber o que pode apagar sem susto.
        update_user_meta($user_id, 'ibdmar_conta_demo', 1);

        if (!$conta['associado']) {
            continue;
        }

        ibdmar_cli_demo_gravar_associado($user_id, $conta);
    }

    WP_CLI::line('');

    if (!$executar) {
        WP_CLI::success('Simulação concluída. Nada foi gravado.');
        return;
    }

    WP_CLI::line('================ SENHA ================');
    WP_CLI::line(sprintf('Senha das %d contas: %s', count(ibdmar_demo_contas()), $senha));
    WP_CLI::line('Aparece só aqui. Rodar o comando de novo sorteia outra.');
    WP_CLI::line('Entrar em: ' . home_url('/entrar/') . ' (associados) e ' . home_url('/administrativo/') . ' (equipe)');
    WP_CLI::line('======================================');
    WP_CLI::success(sprintf('Pronto: %d conta(s) criada(s), %d atualizada(s).', $criadas, $atualizadas));
    WP_CLI::line('Ao fim da gravação, apague tudo com: wp ibdmar demo usuarios --remover --executar');
}

/**
 * Cria ou acerta o post 'associado' de uma conta de demonstração.
 *
 * @param int   $user_id Conta WP já criada.
 * @param array $conta   Entrada de ibdmar_demo_contas().
 */
function ibdmar_cli_demo_gravar_associado($user_id, $conta)
{
    $dados = $conta['associado'];
    $existente = ibdmar_demo_associado_do_usuario($user_id);

    $post = [
        'post_type' => 'associado',
        'post_title' => $conta['nome'],
        'post_status' => $dados['post_status'],
    ];

    if ($existente) {
        $post['ID'] = $existente->ID;
        $post_id = wp_update_post($post, true);
    } else {
        $post_id = wp_insert_post($post, true);
    }

    if (is_wp_error($post_id)) {
        WP_CLI::warning(sprintf('  ! não gravou o cadastro de associado: %s', $post_id->get_error_message()));
        return;
    }

    $cpf = ibdmar_demo_cpf($dados['cpf_base']);

    ibdmar_demo_gravar_campo($post_id, 'usuario_vinculado', $user_id);
    ibdmar_demo_gravar_campo($post_id, 'cpf', $cpf);
    ibdmar_demo_gravar_campo($post_id, 'nacionalidade', $dados['nacionalidade']);
    ibdmar_demo_gravar_campo($post_id, 'telefone', $dados['telefone']);
    ibdmar_demo_gravar_campo($post_id, 'categoria_associado', $dados['categoria_associado']);
    ibdmar_demo_gravar_campo($post_id, 'status_pagamento', $dados['status_pagamento']);
    ibdmar_demo_gravar_campo($post_id, 'numero_associado', $dados['numero_associado']);
    ibdmar_demo_gravar_campo($post_id, 'associado_desde', $dados['associado_desde']);
    ibdmar_demo_gravar_campo($post_id, 'anuidade_validade', $dados['anuidade_validade']);
    update_post_meta($post_id, 'ibdmar_cadastro_demo', 1);

    WP_CLI::line(sprintf(
        '  %s cadastro de associado %d: %s, pagamento %s%s',
        $existente ? '=' : '+',
        $post_id,
        $dados['post_status'],
        $dados['status_pagamento'],
        '' !== $cpf ? ', CPF ' . $cpf : ', sem CPF'
    ));
}

/**
 * Apaga as contas de demonstração e os cadastros de associado delas.
 *
 * Só apaga conta que esteja na lista de ibdmar_demo_contas() E tenha a marca
 * 'ibdmar_conta_demo' — duas condições, pra uma conta de verdade que por
 * acaso se chame "demo.algo" nunca ser apagada por este comando. Os posts
 * vão para a lixeira, não para o nada, e o conteúdo que a conta tiver
 * publicado é transferido para quem rodou o comando (sem isso o WordPress
 * apagaria junto as notícias gravadas durante a gravação).
 *
 * @param bool $executar Apaga de verdade.
 */
function ibdmar_cli_demo_remover($executar)
{
    require_once ABSPATH . 'wp-admin/includes/user.php';

    // Quem herda o conteúdo que a conta de demonstração tiver publicado. No
    // WP-CLI não há usuário logado (get_current_user_id() devolve 0, e 0
    // passado ao wp_delete_user() deixaria os posts com autor inexistente),
    // então o herdeiro é o primeiro Administrador do site.
    $herdeiro = get_current_user_id();

    if (!$herdeiro) {
        $admins = get_users([
            'role' => 'administrator',
            'number' => 1,
            'orderby' => 'ID',
            'order' => 'ASC',
            'fields' => 'ID',
        ]);
        $herdeiro = $admins ? (int) $admins[0] : null;
    }

    if (null === $herdeiro) {
        WP_CLI::warning('Não achei um Administrador para herdar o conteúdo: o que estas contas tiverem publicado será apagado junto com elas.');
    }

    $apagadas = 0;

    foreach (array_keys(ibdmar_demo_contas()) as $login) {
        $usuario = get_user_by('login', $login);

        if (!$usuario) {
            WP_CLI::line(sprintf('%s — não existe, nada a fazer.', $login));
            continue;
        }

        if (!get_user_meta($usuario->ID, 'ibdmar_conta_demo', true)) {
            WP_CLI::warning(sprintf(
                '%s (ID %d) existe mas não tem a marca de conta de demonstração — deixando como está, por segurança. Confira à mão em Usuários.',
                $login,
                $usuario->ID
            ));
            continue;
        }

        $associado = ibdmar_demo_associado_do_usuario($usuario->ID);

        if (!$executar) {
            WP_CLI::line(sprintf(
                '%s — conta %d seria apagada%s.',
                $login,
                $usuario->ID,
                $associado ? sprintf(' e o cadastro de associado %d iria para a lixeira', $associado->ID) : ''
            ));
            continue;
        }

        if ($associado && 'trash' !== $associado->post_status) {
            wp_trash_post($associado->ID);
            WP_CLI::line(sprintf('  cadastro de associado %d → lixeira.', $associado->ID));
        }

        if (wp_delete_user($usuario->ID, $herdeiro)) {
            WP_CLI::line(sprintf('%s — conta %d apagada.', $login, $usuario->ID));
            $apagadas++;
        } else {
            WP_CLI::warning(sprintf('%s — não deu pra apagar a conta %d.', $login, $usuario->ID));
        }
    }

    WP_CLI::line('');

    if (!$executar) {
        WP_CLI::success('Simulação concluída. Nada foi apagado.');
        return;
    }

    WP_CLI::success(sprintf('Pronto: %d conta(s) apagada(s). Os cadastros de associado ficaram na lixeira (Associados → Lixeira) e podem ser apagados de vez por lá.', $apagadas));
}
