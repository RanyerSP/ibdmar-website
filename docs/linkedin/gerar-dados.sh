#!/usr/bin/env bash
#
# Coleta os números reais do projeto para usar numa publicação no LinkedIn.
#
# Por que um script e não escrever os números na mão: número escrito na mão
# envelhece. Daqui a dois meses "39 pull requests" estará errado e você não
# vai lembrar de conferir. Rodando o script, os números saem do próprio
# repositório no dia em que você for publicar.
#
# Como usar:
#   bash docs/linkedin/gerar-dados.sh
#
# A saída é um bloco de texto para colar junto do modelo em MODELO-POST.md.

set -eu

# Vai para a raiz do repositório, não importa de onde o script foi chamado.
cd "$(git rev-parse --show-toplevel)"

TEMA="wp-content/themes/ibdmar"
MUPLUGIN="wp-content/mu-plugins/ibdmar-cpts.php"

# --- Histórico de trabalho -------------------------------------------------
commits=$(git rev-list --count HEAD)
prs=$(git log --oneline --merges | wc -l | tr -d ' ')
# Primeiro commit que tocou o tema WordPress. O repo tem história anterior,
# de uma tentativa em Node.js que foi descartada (ver README), por isso o
# recorte é por pasta e não pelo primeiro commit do repo.
inicio=$(git log --reverse --format=%ad --date=format:'%m/%Y' -- "$TEMA" | sed -n 1p)
fim=$(git log -1 --format=%ad --date=format:'%m/%Y')

# --- Tamanho do código -----------------------------------------------------
# wc -l soma as linhas; sed -n '$p' pega só a última linha (o "total") e
# awk devolve o primeiro campo dela, que é o número.
php_loc=$(find "$TEMA" "$MUPLUGIN" -name '*.php' | xargs wc -l | sed -n '$p' | awk '{print $1}')
front_loc=$(find "$TEMA" \( -name '*.css' -o -name '*.js' \) | xargs wc -l | sed -n '$p' | awk '{print $1}')
templates=$(find "$TEMA" -maxdepth 1 -name '*.php' | wc -l | tr -d ' ')
modulos=$(find "$TEMA/inc" -name '*.php' | wc -l | tr -d ' ')

# --- Conteúdo modelado ----------------------------------------------------
cpts=$(grep -c 'register_post_type' "$MUPLUGIN" || true)
taxonomias=$(grep -c 'register_taxonomy' "$MUPLUGIN" || true)
# paste -s junta as linhas numa só; o sed depois separa com ", " (o -d do
# paste aceita um delimitador de um caractere, não a dupla vírgula+espaço).
nomes_cpts=$(grep -oP "register_post_type\(\s*'\K[a-z_-]+" "$MUPLUGIN" | sort -u | paste -sd ',' | sed 's/,/, /g')

# --- Design system --------------------------------------------------------
# Cada linha no formato "--nome: valor;" em tokens.css é um token de design
# trazido do Figma.
tokens=$(grep -cP '^\s*--[a-z0-9-]+:' "$TEMA/assets/css/tokens.css" || true)
webp=$(find "$TEMA/assets/images" -name '*.webp' | wc -l | tr -d ' ')

# --- Saída ----------------------------------------------------------------
cat <<TXT

NÚMEROS DO PROJETO — gerados em $(date +%d/%m/%Y)

Trabalho
  Período do tema WordPress ....... $inicio a $fim
  Commits ......................... $commits
  Pull requests mesclados ......... $prs

Código
  PHP (tema + mu-plugin) .......... $php_loc linhas
  CSS + JavaScript ................ $front_loc linhas
  Templates na raiz do tema ....... $templates
  Módulos em inc/ ................. $modulos

Modelagem de conteúdo
  Custom Post Types ............... $cpts
  Taxonomias ...................... $taxonomias
  CPTs: $nomes_cpts

Design e assets
  Tokens de design (do Figma) ..... $tokens
  Imagens em WebP ................. $webp

TXT
