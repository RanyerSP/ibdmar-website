#!/usr/bin/env bash
#
# Autoteste dos verificadores de front-end das skills (.claude/skills/fe-*).
#
# Para que serve: um verificador que para de funcionar não grita — ele
# simplesmente passa a dizer "nenhum achado", e isso parece uma boa notícia.
# Este script copia dois arquivos com falhas conhecidas para dentro do tema,
# roda os quatro verificadores e confere que cada um achou o que devia achar.
# Depois apaga os arquivos copiados.
#
# Uso:  bash .claude/testes/autoteste.sh
#
# Sai com 0 se todos os verificadores reagiram como esperado, 1 se algum
# deixou passar uma falha que o arquivo de teste tem de propósito.

set -uo pipefail

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
TEMA="$RAIZ/wp-content/themes/ibdmar"
FIXTURES="$RAIZ/.claude/testes/fixtures"

ALVO_PHP="$TEMA/zz-autoteste-fe.php"
ALVO_CSS="$TEMA/assets/css/zz-autoteste-fe.css"

# Apaga os arquivos de teste aconteça o que acontecer — inclusive se o script
# for interrompido no meio. Sem isso, um arquivo de teste poderia ficar no
# tema e ir para o deploy.
limpar() {
	rm -f "$ALVO_PHP" "$ALVO_CSS"
}
trap limpar EXIT INT TERM

if [ ! -d "$TEMA" ]; then
	echo "Pasta do tema não encontrada: $TEMA" >&2
	exit 2
fi

cp "$FIXTURES/template-com-falhas.php.txt" "$ALVO_PHP"
cp "$FIXTURES/estilo-com-falhas.css.txt" "$ALVO_CSS"

falhas=0

# Confere que a saída de um verificador contém uma regra esperada.
#
# $1 nome da skill   $2 caminho do script   $3..  regras que devem aparecer
conferir() {
	local nome="$1"
	local script="$2"
	shift 2

	local saida
	saida="$(php "$RAIZ/$script" 2>&1)"

	echo ""
	echo "── $nome"

	local regra
	for regra in "$@"; do
		if grep -qF "$regra" <<<"$saida"; then
			echo "   ok      $regra"
		else
			echo "   FALHOU  $regra  (o verificador não achou esta falha)"
			falhas=$((falhas + 1))
		fi
	done
}

echo "Autoteste dos verificadores de front-end"
echo "========================================"
echo "Arquivos de teste copiados para o tema; serão apagados no fim."

conferir "fe-tokens" ".claude/skills/fe-tokens/verificar-tokens.php" \
	"var() sem definição" \
	"cor em hex fora de tokens.css" \
	"espaçamento fora da escala" \
	"breakpoint fora dos oficiais" \
	"tipografia fora da escala"

conferir "fe-acessibilidade" ".claude/skills/fe-acessibilidade/verificar-a11y.php" \
	"<img> sem alt" \
	"link/botão sem nome acessível" \
	"aria-hidden em elemento focável" \
	"salto de nível de título" \
	"outline removido" \
	"campo sem rótulo"

conferir "fe-traducao" ".claude/skills/fe-traducao/verificar-traducao.php" \
	"domínio de texto errado ou ausente" \
	"texto direto no HTML do template" \
	"texto sem tradução nos .po"

conferir "fe-escape" ".claude/skills/fe-escape/verificar-escape.php" \
	"saída sem escape" \
	"dado de entrada sem sanitização" \
	"href/src sem esc_url" \
	"texto traduzido cru em atributo"

echo ""
echo "────────────────────────────────────────"
if [ "$falhas" -eq 0 ]; then
	echo "Tudo certo: os quatro verificadores acharam todas as falhas plantadas."
	exit 0
fi

echo "$falhas conferência(s) falharam."
echo "Isso significa que um verificador deixou de pegar algo que pegava antes —"
echo "não que o tema tem um problema novo."
exit 1
