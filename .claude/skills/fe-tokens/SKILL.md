---
name: fe-tokens
description: Confere se o CSS do tema IBDMar respeita os tokens de design (cores, tipografia, espaçamento, breakpoints de tokens.css). Use ao criar ou alterar qualquer arquivo em wp-content/themes/ibdmar/assets/css/, ao receber um valor novo do Figma, quando algo parecer desalinhado ou com a cor errada, ou quando o pedido falar em padronizar/revisar cores, fontes, espaçamentos, responsividade ou consistência visual. Só front-end.
---

# fe-tokens — tokens de design do IBDMar

O site é construído sobre `assets/css/tokens.css`, amostrado pixel a pixel do
Figma (arquivo `IBDMAR`, `sI2XI9rIPZIHU8XyJrcQRg`). Esse arquivo é a fonte da
verdade da aparência: cor, tipografia, espaçamento, breakpoints e largura de
conteúdo. Quando uma regra escreve o valor direto em vez de usar o token, o
site passa a ter dois donos da mesma decisão — e o que corrige um não corrige o
outro.

Esta skill tem duas partes: um script que faz a parte mecânica e a sua leitura,
que é onde está o julgamento.

## 1. Rode o script

```bash
php .claude/skills/fe-tokens/verificar-tokens.php --diff
```

`--diff` confere só o que mudou em relação a `origin/main` (incluindo o que
ainda não foi commitado) — é o modo certo em 9 de 10 casos, porque o relatório
fala do trabalho em curso. Sem `--diff` ele confere os 18 CSS do tema, útil
para um mutirão de padronização. `--ajuda` lista o que ele confere; `--json`
serve para encadear com outra ferramenta.

**Baseline conhecido** (tema inteiro, 2026-11-05): 2 erros e ~46 avisos. Ou
seja: num `--diff`, qualquer achado é provavelmente seu. Numa varredura
completa, compare com esse número antes de concluir que você piorou algo.

## 2. Leia os achados

O script separa por severidade porque elas pedem reações diferentes.

### `[ERRO] var() sem definição` — corrija sempre

É o único achado que o navegador esconde por completo. `padding-left:
var(--sp-12)` com `--sp-12` inexistente não dá erro no console, não acende nada
no DevTools: o navegador **descarta a declaração** e o padding fica zero. Um
espaçamento somem e ninguém sabe por quê.

Já aconteceu neste projeto: a crítica de design de 2026-09-28 achou 4
declarações com `--sp-12` caindo para zero. Duas ainda estão lá
(`administrativo.css` e `home.css`) — a de `home.css` escapa porque tem
`var(--sp-12, 12px)`, com valor de reserva.

Ao corrigir, **não invente o token**: use o da escala mais próximo
(`--sp-8` ou `--sp-16`) e diga ao Ranyer que isso muda o espaçamento na tela,
porque hoje ele está zero. Criar `--sp-12` em `tokens.css` é mexer no Design
System e sai da escala [IDM-15] do Figma — só com a decisão dele.

### `[aviso] cor em hex fora de tokens.css` — quase sempre corrija

A paleta tem histórico de correções: `--color-text-tertiary` e
`--color-feedback-warning` foram escurecidos por contraste (WCAG AA), e todo
lugar que usava o token foi corrigido de uma vez. Um hex solto não participa
disso.

Três respostas válidas, nesta ordem:
1. O token existe com esse valor → use o token.
2. A cor é próxima de um token → use o token, confirme com o Ranyer que a
   diferença não importa.
3. A cor realmente não tem equivalente → crie uma variável local no `:root`
   do próprio arquivo e **comente por quê**, como `administrativo.css` faz:
   `--ibdmar-admin-alert-bg: #faebc7;` com a nota "sem token global
   equivalente". Os casos já aceitos assim são `--ibdmar-footer-divider`,
   `--ibdmar-podcast-bg` e o do alerta.

### `[aviso] espaçamento fora da escala` — julgue

A escala é 4/8/16/24/32/48. O script já ignora até 3px (ajuste óptico) e os
valores de reserva dentro de `var()`. O que sobra costuma ser valor herdado de
medição do Figma (`14px`, `18px`, `20px`). Em código novo, use o token; em
código que já estava lá, não saia trocando — mudar espaçamento mexe no layout
e isso é decisão do Ranyer, não arrumação de passagem.

### `[aviso] breakpoint fora dos oficiais` — julgue

Oficiais: 768px (tablet) e 1280px (desktop); nos `max-width`, 767 e 1279.
Fora deles, já existem no tema e são legítimos:

| Valor | Onde | Por quê |
|---|---|---|
| 960px, 1920px | `home.css`, `subpage.css`, `inc/enqueue.php` | escolha de resolução da foto do hero, não layout |
| 1023px, 600px, 480px | painel, tabelas | ajustes locais anteriores aos breakpoints oficiais |

Um valor **novo** fora da lista quase sempre é descuido: a tela passa a mudar
de layout num ponto em que nada mais no site muda. Se o breakpoint do hero
mudar, `inc/enqueue.php` tem a mesma media query duplicada no
`ibdmar_preload_hero_home()` — os dois precisam andar juntos, e o comentário lá
avisa isso.

### `[aviso] tipografia fora da escala` — julgue

`font: var(--text-h3)` traz família, peso, tamanho e entrelinha de uma vez, e
já encolhe no celular pela media query do fim de `tokens.css`. Um `font-size:
14px` solto não encolhe. Se você precisa de um tamanho que não existe na
escala, o assunto é Design System — fale com o Ranyer em vez de resolver no
arquivo da página.

`font-weight` fica fora do relatório de propósito: mudar o peso de um trecho é
uso normal de CSS.

## 3. O que o script não vê, e você precisa ver

- **Contraste real.** Ele confere se você usou o token, não se o token passa no
  fundo onde você o pôs. Para texto novo sobre fundo novo, calcule a razão de
  contraste e exija 4,5:1 (texto normal) ou 3:1 (texto de 24px+ ou negrito de
  18,66px+). Os comentários de `tokens.css` mostram as contas já feitas.
- **O token certo para o papel.** `--color-text-secondary` em vez de
  `--color-text-tertiary` passa no script e erra a hierarquia visual.
- **Largura do conteúdo.** `--container-max-width` é 1488px (1440 úteis +
  2×24px de folga), não `--bp-desktop`. Já houve esse erro: o site ficava mais
  estreito que o Figma em telas largas. Layout novo usa `.ibdmar-container`.
- **O nome da classe.** O tema usa BEM com prefixo `ibdmar-`:
  `.ibdmar-card-noticia__title`, `.ibdmar-card-noticia--destaque`. Classe sem
  prefixo colide com plugin e com o CSS do WordPress.

## 4. Como responder ao Ranyer

Ele é iniciante e pediu para aprender junto. Então:

- Diga **o que** achou, **onde** e **por que importa na tela** — "o padding
  está zero porque esse token não existe", não "violação de token".
- Separe o que você corrigiu do que depende da decisão dele. Mudança de
  espaçamento, cor ou breakpoint em código que já funcionava é decisão dele.
- Se não houver achado, diga isso em uma linha e siga. Não encha o relatório.
