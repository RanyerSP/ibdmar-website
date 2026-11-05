#!/usr/bin/env bash
#
# Roda as cinco conferências de front-end do IBDMar de uma vez.
#
# Uso:
#   bash .claude/skills/fe-revisao/revisar.sh            # só o que mudou vs origin/main
#   bash .claude/skills/fe-revisao/revisar.sh --tudo     # o tema inteiro
#   bash .claude/skills/fe-revisao/revisar.sh --diff=HEAD~3
#
# Código de saída: 0 se nenhum verificador achou ERRO, 1 se algum achou.
# Aviso não derruba o resultado — aviso pede julgamento, não correção
# automática.

set -uo pipefail

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
cd "$RAIZ" || exit 2

# Por padrão confere só o que mudou: o relatório fala do trabalho em curso, e
# não do histórico do tema (que tem achados conhecidos e documentados).
ARG="--diff"
for a in "$@"; do
	case "$a" in
		--tudo) ARG="" ;;
		--diff|--diff=*) ARG="$a" ;;
		*) echo "Opção desconhecida: $a" >&2; exit 2 ;;
	esac
done

declare -a NOMES=(
	"fe-tokens         tokens de design no CSS"
	"fe-acessibilidade acessibilidade (WCAG AA)"
	"fe-traducao       quatro idiomas (PT/EN/ES/FR)"
	"fe-escape         escapes de saída"
	"fe-assets         CSS, JS, imagens e fontes"
)
declare -a SCRIPTS=(
	".claude/skills/fe-tokens/verificar-tokens.php"
	".claude/skills/fe-acessibilidade/verificar-a11y.php"
	".claude/skills/fe-traducao/verificar-traducao.php"
	".claude/skills/fe-escape/verificar-escape.php"
	".claude/skills/fe-assets/verificar-assets.php"
)

# Atualiza a referência antes de comparar.
#
# Isto não é zelo: com o origin/main local atrasado, "o que mudou" passa a
# incluir tudo que a main andou desde a última busca, e o relatório fala de
# 65 arquivos que não são seus — ou seja, vira inútil justamente no modo que
# é o padrão. Falha de rede não interrompe nada: segue com o que há local.
if [ -n "$ARG" ] && [ "$ARG" = "--diff" ]; then
	if ! git fetch --quiet origin main 2>/dev/null; then
		echo "Aviso: não foi possível buscar a main do servidor."
		echo "A comparação usa o origin/main que está local, que pode estar atrasado."
		echo ""
	fi
fi

echo "═══════════════════════════════════════════════════════════"
echo " Revisão de front-end — IBDMar"
if [ -z "$ARG" ]; then
	echo " Alcance: tema inteiro"
else
	echo " Alcance: ${ARG#--diff}" | sed 's/Alcance: $/Alcance: mudanças vs origin\/main/;s/Alcance: =/Alcance: mudanças vs /'
fi
echo "═══════════════════════════════════════════════════════════"

com_erro=0
resumo=""

for i in "${!SCRIPTS[@]}"; do
	nome="${NOMES[$i]}"
	script="${SCRIPTS[$i]}"

	saida="$(php "$script" ${ARG:+$ARG} 2>&1)"
	status=$?

	linha_achados="$(grep -m1 '^Achados:' <<<"$saida" || true)"
	if [ -z "$linha_achados" ]; then
		linha_achados="nenhum achado"
	fi

	if [ "$status" -ne 0 ]; then
		com_erro=1
		marca="✗"
	else
		marca="·"
	fi

	resumo+="  ${marca} ${nome%% *} — ${linha_achados}"$'\n'

	# O relatório completo só sai de quem achou algo: um verificador limpo não
	# precisa de dez linhas para dizer que está limpo.
	if ! grep -q 'Nenhum achado' <<<"$saida"; then
		echo ""
		echo "───────────────────────────────────────────────────────────"
		echo " ${nome}"
		echo "───────────────────────────────────────────────────────────"
		sed '/^$/d' <<<"$saida"
	fi
done

echo ""
echo "═══════════════════════════════════════════════════════════"
echo " Resumo"
echo "═══════════════════════════════════════════════════════════"
printf '%s' "$resumo"

# A sintaxe é o que derruba o site inteiro, e é a única coisa que o CI também
# confere — vale rodar aqui, antes de abrir o pull request.
echo ""
echo "── Sintaxe PHP (o mesmo php -l do job lint)"
erros_sintaxe="$(find wp-content -name '*.php' -print0 2>/dev/null \
	| xargs -0 -n1 -P4 php -l 2>&1 \
	| grep -v '^No syntax errors detected' || true)"

if [ -n "$erros_sintaxe" ]; then
	echo "$erros_sintaxe"
	echo ""
	echo "  ERRO DE SINTAXE: isto derruba o site inteiro (tela branca) e o job"
	echo "  lint recusa o pull request. Corrija antes de qualquer outra coisa."
	com_erro=1
else
	echo "  ok — nenhum erro de sintaxe"
fi

echo ""
if [ "$com_erro" -eq 0 ]; then
	echo "Nenhum ERRO. Os avisos, se houver, pedem julgamento — leia acima."
	exit 0
fi

echo "Há ERRO(s) acima. Lembre: mesclar na main publica em homolog direto,"
echo "sem nenhum passo manual no meio."
exit 1
