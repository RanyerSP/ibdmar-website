# shellcheck shell=bash
#
# Roda NO SERVIDOR, mandado pelo workflow "Manutenção homolog"
# (.github/workflows/manutencao-homolog.yml) via `ssh ... bash -s`. Não é
# copiado pro servidor nem rodado de outro jeito.
#
# O workflow põe antes deste arquivo uma linha `export` com as entradas já
# validadas: COMANDO, EXECUTAR (true|false), EXCLUIR e NID (só dígitos e
# vírgulas, ou vazios). Elas são conferidas de novo aqui.
#
# A mesma conta SSH hospeda a produção (ibdmar.org, Drupal). Por isso todo
# `wp` daqui roda com --path apontando pra uma pasta que passou pela trava:
# é um WordPress e o siteurl e o home dele são https://homolog.ibdmar.org
# (ou http://). Se nenhuma pasta passa, para sem rodar nada.

set -euo pipefail

HOST_HOMOLOG='homolog.ibdmar.org'

# Saída limpa no log: sem paginador no `wp help` e sem o aviso de versão nova.
export PAGER=cat WP_CLI_DISABLE_AUTO_CHECK_UPDATE=1

falhar() {
    echo "ERRO: $*" >&2
    exit 1
}

secao() {
    printf '\n===== %s =====\n' "$*"
}

# Comando de diagnóstico que pode falhar sem derrubar o resto.
tentar() {
    "$@" || echo "  (este passo falhou, código $?)"
}

validar_entradas() {
    case "${COMANDO:-}" in
        diagnostico | pos-deploy | newsletter-fila | traducao-corrigir-datas | traducao-enfileirar | migracao-links-drupal | migracao-importar-no | traducao-rodar-fila | config-fuso-sao-paulo | traducao-registrar-base | traducao-registrar-base-campos | traducao-corrigir-termos | videos-importar-miniaturas | privado-mover-pdfs-livros | privado-mover-comprovantes | usuarios-demo | usuarios-demo-remover) ;;
        *) falhar "comando inválido: '${COMANDO:-}'" ;;
    esac
    case "${EXECUTAR:-}" in
        true | false) ;;
        *) falhar "EXECUTAR tem que ser true ou false" ;;
    esac
    local lista='^([0-9]+(,[0-9]+)*)?$'
    [[ "${EXCLUIR:-}" =~ $lista ]] || falhar "excluir inválido"
    [[ "${NID:-}" =~ $lista ]] || falhar "nid inválido"
    if [ "$COMANDO" = migracao-importar-no ] && [ -z "$NID" ]; then
        falhar "migracao-importar-no precisa do nid"
    fi
}

achar_wp_cli() {
    if command -v wp >/dev/null 2>&1; then
        WP_BIN=(wp)
    elif [ -x "$HOME/bin/wp" ]; then
        WP_BIN=("$HOME/bin/wp")
    elif [ -f "$HOME/wp-cli.phar" ]; then
        WP_BIN=(php "$HOME/wp-cli.phar")
    else
        falhar "WP-CLI não encontrado (procurei 'wp' no PATH, ~/bin/wp e ~/wp-cli.phar). PATH=$PATH"
    fi
}

# Pastas candidatas: a padrão da Hostinger e as que o ~/deploy-homolog.sh
# usa como destino do rsync (a parte antes de /wp-content/), tirando o clone
# do repo, que é a origem.
candidatas() {
    echo "$HOME/domains/$HOST_HOMOLOG/public_html"
    # Onde o homolog está de fato (diagnóstico de 04/10): subpasta do
    # public_html da conta, ao lado da produção.
    echo "$HOME/public_html/homolog"
    if [ -r "$HOME/deploy-homolog.sh" ]; then
        grep -oE "[^[:space:]\"'=]+/wp-content/(mu-plugins|themes)" "$HOME/deploy-homolog.sh" 2>/dev/null \
            | grep -v 'repo-ibdmar-website' \
            | sed -e 's#/wp-content/.*$##' -e "s#^~#$HOME#" -e "s#^\\\$HOME#$HOME#" -e "s#^\\\${HOME}#$HOME#" \
            | sort -u || true
    fi
}

url_do_homolog() {
    local url="${1%/}"
    [ "$url" = "https://$HOST_HOMOLOG" ] || [ "$url" = "http://$HOST_HOMOLOG" ]
}

# Trava no homolog. A leitura do siteurl/home roda sem plugins nem tema: na
# hora de testar uma pasta, não se executa código de site que talvez não
# seja o homolog.
opcao_url() {
    # Só a linha com cara de URL: um aviso do PHP na saída não entra na comparação.
    "${WP_BIN[@]}" option get "$1" --path="$2" --skip-plugins --skip-themes 2>>"$ERROS_WP" </dev/null \
        | grep -oE '^https?://[^[:space:]]+' | tail -n 1 || true
}

travar_no_homolog() {
    local pasta siteurl home
    WP_PATH=''
    ERROS_WP=$(mktemp)
    # Lista num arquivo temporário, não em "< <(...)": a hospedagem não tem
    # /dev/fd, e a substituição de processo falha ("/dev/fd/62: No such file
    # or directory", primeiro run de 04/10).
    local lista_pastas
    lista_pastas=$(mktemp)
    candidatas | awk '!visto[$0]++' >"$lista_pastas"
    while IFS= read -r pasta; do
        [ -n "$pasta" ] || continue
        if [ ! -f "$pasta/wp-includes/version.php" ]; then
            echo "  $pasta: não é uma instalação do WordPress (sem wp-includes/version.php)."
            continue
        fi
        : >"$ERROS_WP"
        siteurl=$(opcao_url siteurl "$pasta")
        home=$(opcao_url home "$pasta")
        if url_do_homolog "$siteurl" && url_do_homolog "$home"; then
            WP_PATH="$pasta"
            WP_URL="${home%/}"
            rm -f "$ERROS_WP" "$lista_pastas"
            return 0
        fi
        echo "  $pasta: WordPress de siteurl='$siteurl' home='$home' — não é o homolog, ignorada."
        if [ -s "$ERROS_WP" ]; then
            echo "    erro do wp:"
            head -n 20 "$ERROS_WP" | sed 's/^/      /'
        fi
    done <"$lista_pastas"
    rm -f "$ERROS_WP" "$lista_pastas"

    echo
    echo "Pastas public_html desta conta (pra achar a do homolog):"
    ls -d "$HOME"/domains/*/public_html 2>/dev/null || echo "  (nenhuma em ~/domains/*/public_html)"
    echo "WordPress achados até 2 níveis abaixo (subdomínio dentro de outra pasta):"
    ls -d "$HOME"/domains/*/public_html/*/wp-includes/version.php "$HOME"/public_html/*/wp-includes/version.php 2>/dev/null | sed 's#/wp-includes/version.php##' || echo "  (nenhum)"
    if [ -r "$HOME/deploy-homolog.sh" ]; then
        echo "Linhas de rsync do ~/deploy-homolog.sh:"
        grep -n 'rsync' "$HOME/deploy-homolog.sh" | grep -viE 'key|token|senha|password|secret|ghp_|github_pat_|://[^/@ ]+@' || echo "  (nenhuma)"
    fi
    falhar "não achei o WordPress do homolog (siteurl e home = https://$HOST_HOMOLOG). Nada foi executado."
}

# Todo wp daqui pra frente: --path travado no homolog e stdin fechado (o
# stdin desta sessão é o próprio script; um comando que lesse dele comeria
# o resto).
wpc() {
    "${WP_BIN[@]}" --path="$WP_PATH" --url="$WP_URL" "$@" </dev/null
}

# Mesma consulta do retry diário (ibdmar_retry_traducoes_pendentes()), pra
# listar exatamente o que ele vai percorrer, com os idiomas que faltam.
# shellcheck disable=SC2016 # é código PHP, os $ são do PHP
PHP_FILA='
$ids = get_posts(array("post_type" => "any", "post_status" => "publish", "meta_key" => "_ibdmar_traducao_pendente", "posts_per_page" => -1, "fields" => "ids"));
$por_tipo = array();
foreach ($ids as $id) {
    $tipo = get_post_type($id);
    $por_tipo[$tipo] = ($por_tipo[$tipo] ?? 0) + 1;
    if (getenv("IBDMAR_SO_CONTAGEM")) {
        continue;
    }
    printf("  #%-6d %-12s %-3s faltam %-10s %s\n", $id, $tipo, function_exists("pll_get_post_language") ? (string) pll_get_post_language($id) : "-", get_post_meta($id, "_ibdmar_traducao_pendente", true), mb_strimwidth(html_entity_decode(get_the_title($id), ENT_QUOTES, "UTF-8"), 0, 70, "…", "UTF-8"));
}
ksort($por_tipo);
$partes = array();
foreach ($por_tipo as $tipo => $n) {
    $partes[] = "$tipo: $n";
}
printf("Na fila (publicados com _ibdmar_traducao_pendente): %d%s\n", count($ids), $partes ? " — " . implode(", ", $partes) : "");
'

diagnostico() {
    secao "Site"
    echo "Pasta do WordPress: $WP_PATH"
    tentar wpc option get siteurl
    tentar wpc option get home
    tentar wpc core version --extra

    secao "WP-CLI"
    tentar "${WP_BIN[@]}" --info </dev/null

    secao "Plugins"
    tentar wpc plugin list --fields=name,status,version

    secao "Fuso, indexação"
    printf 'timezone_string: '
    tentar wpc option get timezone_string
    printf 'gmt_offset: '
    tentar wpc option get gmt_offset
    printf 'blog_public (0 = pede pra não indexar): '
    tentar wpc option get blog_public

    secao "Cron do IBDMar"
    wpc cron event list --fields=hook,next_run_gmt,next_run_relative,recurrence 2>&1 | grep -iE 'hook|ibdmar' || echo "  (nenhum evento ibdmar agendado)"

    secao "Comandos wp ibdmar"
    tentar wpc help ibdmar

    # shellcheck disable=SC2088 # é só o título
    secao "~/deploy-homolog.sh (linha com key/token/senha ocultada)"
    if [ -r "$HOME/deploy-homolog.sh" ]; then
        # Também esconde credencial embutida em URL (https://usuario:token@...)
        # e tokens do GitHub soltos na linha. Desde 2026-10-21 só aparecem
        # as linhas de comandos conhecidos (git, rsync, cd, set, echo,
        # comentário e controle do shell): uma senha num nome que a lista
        # acima não pega (PASS=, PWD=, mysql -p...) não vai mais pro log.
        awk '{ l = tolower($0); if (l ~ /key|token|senha|password|passwd|secret/ || $0 ~ /:\/\/[^\/@ ]+@/ || $0 ~ /ghp_|github_pat_|gho_/) print "# [linha " NR " ocultada]"; else if ($0 ~ /^[[:space:]]*(#|$|(git|rsync|cd|set|echo|exit|if|then|else|elif|fi|for|do|done)([[:space:]]|$))/) print; else print "# [linha " NR " omitida]" }' "$HOME/deploy-homolog.sh"
    else
        echo "  (não existe ou não dá pra ler)"
    fi

    secao "Fila de tradução"
    IBDMAR_SO_CONTAGEM=1 tentar wpc eval "$PHP_FILA"
}

rodar_fila() {
    secao "Fila de tradução antes"
    wpc eval "$PHP_FILA"
    if [ "$EXECUTAR" != true ]; then
        echo
        echo "SIMULAÇÃO: nada foi traduzido. Com 'executar' marcado, roda agora o retry diário (wp cron event run ibdmar_evento_retry_traducoes_pendentes), que chama a MyMemory e gasta a cota do dia."
        return 0
    fi
    secao "Rodando o retry diário agora"
    wpc cron event run ibdmar_evento_retry_traducoes_pendentes
    secao "Fila de tradução depois"
    IBDMAR_SO_CONTAGEM=1 wpc eval "$PHP_FILA"
    echo "Detalhe por idioma: Ferramentas → Log de Tradução IBDMar."
}

# Fuso do site. Em 06/10 o homolog estava em UTC (timezone_string vazio,
# gmt_offset 0), e toda hora gravada ou mostrada pelo WordPress saía 3 horas
# à frente da de Brasília. Com a cidade escolhida, como em Configurações →
# Geral, o WordPress calcula o gmt_offset sozinho.
FUSO_SITE='America/Sao_Paulo'

config_fuso() {
    secao "Fuso antes"
    printf 'timezone_string: '
    tentar wpc option get timezone_string
    printf 'gmt_offset: '
    tentar wpc option get gmt_offset
    if [ "$EXECUTAR" != true ]; then
        echo
        echo "SIMULAÇÃO: nada foi gravado. Com 'executar' marcado, grava timezone_string = $FUSO_SITE."
        return 0
    fi
    secao "Gravando o fuso"
    wpc option update timezone_string "$FUSO_SITE"
    secao "Fuso depois"
    printf 'timezone_string: '
    wpc option get timezone_string
    printf 'gmt_offset calculado pelo WordPress: '
    wpc eval 'echo get_option("gmt_offset"), PHP_EOL;'
    printf 'hora do site agora: '
    wpc eval 'echo wp_date("d/m/Y H:i T"), PHP_EOL;'
}

conferir_redirects() {
    command -v curl >/dev/null 2>&1 || return 0
    local nid nids
    IFS=, read -r -a nids <<<"$NID"
    secao "Redirect dos endereços antigos"
    for nid in "${nids[@]}"; do
        printf '/site/node/%s → ' "$nid"
        curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' --max-time 20 "$WP_URL/site/node/$nid" </dev/null || echo "(não respondeu)"
    done
}

principal() {
    validar_entradas

    local modo='SIMULAÇÃO'
    if [ "$EXECUTAR" = true ]; then
        modo='EXECUÇÃO'
    fi
    echo "Comando: $COMANDO | modo: $modo | excluir: ${EXCLUIR:--} | nid: ${NID:--}"
    echo "Servidor: $(hostname 2>/dev/null || echo '?') | usuário: $(id -un 2>/dev/null || echo '?') | $(date '+%Y-%m-%d %H:%M:%S %Z')"

    achar_wp_cli
    travar_no_homolog
    echo "WordPress do homolog: $WP_PATH ($WP_URL)"

    local args=()
    case "$COMANDO" in
        diagnostico)
            diagnostico
            return 0
            ;;
        traducao-rodar-fila)
            rodar_fila
            return 0
            ;;
        config-fuso-sao-paulo)
            config_fuso
            return 0
            ;;
        # Envio da newsletter aos inscritos (2026-10-29, tema:
        # inc/newsletter-envio.php). Simulação: só o estado de cada envio.
        # Com "executar": manda agora os lotes pendentes, no mesmo ritmo do
        # WP-Cron, para quando ele está lento (o site sem visitas não roda o
        # agendador).
        newsletter-fila)
            secao "wp ibdmar newsletter status"
            wpc ibdmar newsletter status
            if [ "$EXECUTAR" = true ]; then
                secao "wp ibdmar newsletter processar"
                wpc ibdmar newsletter processar
            fi
            return 0
            ;;
        traducao-corrigir-datas)
            args=(ibdmar traducao corrigir-datas)
            ;;
        traducao-enfileirar)
            args=(ibdmar traducao enfileirar)
            if [ -n "$EXCLUIR" ]; then
                args+=("--excluir=$EXCLUIR")
            fi
            ;;
        traducao-registrar-base)
            args=(ibdmar traducao registrar-base)
            if [ -n "$EXCLUIR" ]; then
                args+=("--excluir=$EXCLUIR")
            fi
            ;;
        # Base dos campos fixos (datas, links, arquivos, capa) das traduções
        # de antes de 2026-10-21: sem ela, elas não acompanham mais o
        # original nesses campos (ver mu-plugin).
        traducao-registrar-base-campos)
            args=(ibdmar traducao registrar-base-campos)
            if [ -n "$EXCLUIR" ]; then
                args+=("--excluir=$EXCLUIR")
            fi
            ;;
        # Migrações de uma vez só do tema (2026-10-27, inc/pos-deploy.php).
        # O deploy roda isto sozinho depois de publicar; aqui serve para
        # rodar de novo à mão.
        pos-deploy)
            args=(ibdmar pos-deploy)
            ;;
        # Traduções que ficaram sem o termo do original (o Podcast de
        # EN/ES/FR) ganham o termo do idioma (2026-10-26, mu-plugin).
        traducao-corrigir-termos)
            args=(ibdmar traducao corrigir-termos)
            if [ -n "$EXCLUIR" ]; then
                args+=("--excluir=$EXCLUIR")
            fi
            ;;
        # Vídeos já cadastrados ganham a cópia local da miniatura do YouTube
        # (2026-10-26, tema: inc/youtube.php).
        videos-importar-miniaturas)
            args=(ibdmar videos importar-miniaturas)
            ;;
        migracao-links-drupal)
            args=(ibdmar migracao links-drupal)
            ;;
        migracao-importar-no)
            args=(ibdmar migracao importar-no "$NID")
            ;;
        # Arquivos que ainda estão no caminho público de uploads vão para
        # uploads/ibdmar-privado/ (2026-10-21). Os dois comandos são do tema
        # (inc/comprovante.php), não do mu-plugin: o wp daqui carrega o tema.
        privado-mover-pdfs-livros)
            args=(ibdmar privado mover-pdfs-livros)
            ;;
        privado-mover-comprovantes)
            args=(ibdmar privado mover-comprovantes-antigos)
            ;;
        # Contas de demonstração do homolog (equipe, conta sem painel e
        # associado em cada estado da Minha Área). Com 'executar' marcado, a
        # senha sorteada sai na saída abaixo — ver o cabeçalho do workflow.
        usuarios-demo)
            args=(ibdmar demo usuarios)
            ;;
        usuarios-demo-remover)
            args=(ibdmar demo usuarios --remover)
            ;;
    esac
    if [ "$EXECUTAR" = true ]; then
        args+=(--executar)
    fi

    secao "wp ${args[*]}"
    wpc "${args[@]}"

    if [ "$COMANDO" = migracao-importar-no ] && [ "$EXECUTAR" = true ]; then
        conferir_redirects
    fi
}

# A chamada fica no fim: quando ela começa, o bash já leu todas as funções.
# Com </dev/null, nada do que roda enxerga o stdin, que é este script.
principal </dev/null
exit 0
