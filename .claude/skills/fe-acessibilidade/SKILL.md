---
name: fe-acessibilidade
description: Confere acessibilidade (WCAG AA) nos templates e no CSS do tema IBDMar — alt de imagem, nome acessível de link e botão, rótulo de campo, hierarquia de títulos, anel de foco, navegação por teclado, contraste. Use ao criar ou alterar qualquer template .php ou CSS do tema, ao montar formulário, card, menu, modal ou tabela, e quando o pedido falar em acessibilidade, leitor de tela, teclado, contraste, foco, alt, aria ou WCAG. Só front-end.
---

# fe-acessibilidade — acessibilidade do front-end IBDMar

O IBDMar é um instituto de pesquisa: o público inclui gente com baixa visão,
gente que navega só por teclado e gente usando leitor de tela. O projeto já
pagou essa conta uma vez — em 2026-09-28 dois tokens de cor foram escurecidos
porque 31 lugares do site estavam abaixo de 4,5:1, e a crítica de design daquela
rodada achou grupo de rádio sem anel de foco e alvos de toque de 15px de altura.

Esta skill tem duas partes: o script, que faz a parte mecânica, e a sua leitura,
que é onde está o que o script não alcança.

## 1. Rode o script

```bash
php .claude/skills/fe-acessibilidade/verificar-a11y.php --diff
```

`--diff` confere só o que mudou em relação a `origin/main` (incluindo o não
commitado). Sem `--diff` ele varre os 108 arquivos do tema. `--ajuda` lista as
10 conferências; `--json` para encadear.

**Baseline conhecido** (tema inteiro, 2026-11-05): 0 erros e 10 avisos, todos
do mesmo tipo — campo de busca e `<select>` de filtro nas listagens do painel
(`page-admin-*.php`) que só têm `placeholder`. Num `--diff`, portanto, qualquer
achado é do seu trabalho.

## 2. Os achados e o que fazer com eles

### Os `[ERRO]` — corrija antes de seguir

| Achado | Por que é erro |
|---|---|
| `<img>` sem `alt` | O leitor de tela lê a URL do arquivo em voz alta. Imagem que informa: `alt` descreve a informação. Decorativa: `alt=""` — vazio, mas **presente**. |
| link/botão sem nome acessível | Anuncia "link" e mais nada. O tema tem três soluções prontas, abaixo. |
| `aria-hidden="true"` em elemento focável | Esconde do leitor de tela mas **não** tira do Tab: a pessoa para num elemento sem nome. Precisa de `tabindex="-1"` junto. |
| `tabindex` positivo | Joga o elemento à frente de toda a página, header incluído. Só 0 ou -1. |
| `outline: none` sem substituto | Quem navega por teclado perde o cursor de vista. O anel padrão está em `base.css`. |

**Os três jeitos de dar nome a um link ou botão**, na ordem de preferência, com
o exemplo que já existe no tema:

1. **Texto visível** — o melhor, serve para todo mundo.
2. **`aria-label`** quando só cabe o ícone. É o que
   `.ibdmar-card-noticia__arrow` faz:
   `aria-label="<?php esc_attr_e( 'Ler notícia completa', 'ibdmar' ); ?>"`.
   Sempre dentro de `esc_attr_e()`/`esc_attr__()` — `aria-label` também é
   texto de interface e precisa de tradução.
3. **`<span class="screen-reader-text">`** quando o texto precisa existir na
   árvore mas não na tela. A classe está em `base.css`.

E o quarto caso, que **não** é dar nome: se o elemento só repete um link que
já está ao lado, tire-o da árvore com `aria-hidden="true" tabindex="-1"`. É o
que `card-noticia.php` faz com o link da imagem, que repete o link do título.
Dois links para o mesmo lugar fazem o leitor de tela anunciar tudo duas vezes.

### Os `[aviso]` — julgue

**`campo sem rótulo`** — `placeholder` não é rótulo: ele desaparece quando a
pessoa começa a digitar, e quem usa leitor de tela em alguns navegadores nunca
o ouve. Para um campo de busca com lupa, a correção é um `<label
class="screen-reader-text">` ou `aria-label`. O script não enxerga dois casos
legítimos e os ignora: `<label>` envolvendo o campo, e `id` montado em PHP
(aí o `for` também é dinâmico) — nesses, confira à mão.

**`mais de um <h1>` / `salto de nível de título`** — quem usa leitor de tela
navega pela lista de títulos; nível faltando parece seção faltando. O ponto
central: **o tamanho na tela vem da classe, não do nível.** `card-noticia.php`
resolve isso com o parâmetro `heading_level` — a listagem de Notícias passa 2
porque lá o card vem logo depois do `<h1>` do hero, e o visual não muda porque
a fonte vem de `.ibdmar-card-noticia__title`. Copie esse padrão em componente
novo. O script já ignora h1 em ramos diferentes de um `if/else` de template
(caso do `index.php`); em `template-parts/`, o nível de cima pode estar no
arquivo que inclui o pedaço — confira antes de mexer.

**`texto de link vago`** — "Leia mais" repetido dez vezes numa lista de links
fora de contexto não diz nada.

**`<table> sem <th>`** — use `<th scope="col">`. Tabela que só posiciona coisas
na tela leva `role="presentation"` (o script já aceita isso) ou, melhor, vira
CSS grid. Em HTML de e-mail, tabela de layout com `role="presentation"` é a
prática correta — `inc/newsletter-envio.php` faz assim.

**`animação sem prefers-reduced-motion`** — movimento provoca náusea e
enxaqueca em parte das pessoas, e o sistema operacional delas já avisa isso.
`home.css` e `header.css` têm o bloco; copie de lá. Transição de cor ou
opacidade não precisa; movimento, escala e rotação precisam.

## 3. O que o script não vê — confira você

### Contraste (é o histórico de problema deste projeto)

O script não calcula contraste porque não sabe que cor está atrás do seu
elemento. Você sabe. Para texto novo, calcule a razão e exija:

- **4,5:1** para texto normal;
- **3:1** para texto de 24px+, ou negrito de 18,66px+;
- **3:1** para borda de campo, ícone que carrega informação e anel de foco.

Os fundos claros do site são `#ffffff`, `#f4f7f9` (`--color-background-subtle`)
e `#f5f1ea` (`--color-surface-secondary`) — **teste no mais escuro dos três**,
que é onde passa raspando. Os comentários de `tokens.css` mostram as contas já
feitas e servem de modelo; `--color-text-tertiary` é o token que vive no limite
(4,90:1 no branco, 4,55:1 no `#f4f7f9`), então qualquer fundo novo atrás dele
precisa de conta nova.

Atenção a um detalhe que passa fácil: `tokens.css` **diverge do Figma de
propósito** em `--color-text-tertiary` e `--color-feedback-warning`. O Figma
ainda traz os valores antigos, reprovados. Valor vindo do Figma não é
automaticamente aprovado — confira antes de usar.

### Alvo de toque

Qualquer coisa clicável precisa de **44×44px** de área, ou 24×24 com
espaçamento folgado em volta. A crítica de 2026-09-28 achou "Editar" (34×15) e
"Excluir" (39×15) a 16px de distância um do outro nas listagens do painel —
no celular, uma pessoa com a mão trêmula aperta "Excluir" querendo "Editar".
Padding conta como área; `font-size` não.

### Teclado, de verdade

Percorra mentalmente o Tab na sua tela nova e responda:

- Dá para chegar em tudo que é interativo, **e sair**? Menu e modal que
  prendem o foco são o erro mais comum.
- O foco aparece com clareza em cada parada, inclusive sobre fundo escuro? O
  `--color-interactive-focus` (`#3d8a8a`) precisa de 3:1 com o fundo onde você
  o pôs; sobre o azul escuro do rodapé isso muda.
- A ordem do Tab segue a ordem visual? Quando não segue, a causa é `order` do
  flex/grid ou `position`, não `tabindex` — a correção é a ordem no HTML.
- `Esc` fecha o que abriu? `nav.js` cuida do menu; componente novo cuida do seu.

### Leitor de tela

- Ícone é sempre `aria-hidden="true"`. `ibdmar_icon()` já faz isso para você.
- Mensagem que aparece sem recarregar a página (erro de validação, "Enviando…")
  precisa de `role="status"` ou `role="alert"`, senão passa em silêncio.
- `role` e `aria-*` são último recurso. `<button>` de verdade já é botão;
  `<div role="button">` obriga você a reimplementar Enter, Espaço e foco à mão.

### Quatro idiomas

O site é PT/EN/ES/FR (Polylang). Todo texto que você escreve para leitor de
tela — `aria-label`, `screen-reader-text`, `alt` fixo — é texto de interface e
precisa de `__()` com o domínio `ibdmar`. Ver a skill `fe-traducao`.

## 4. Como responder ao Ranyer

Ele é iniciante e pediu para aprender junto. Então, para cada achado:

- diga **quem** é prejudicado e **como** — "quem navega por teclado não vê onde
  está", não "falha WCAG 2.4.7";
- mostre o padrão que já existe no tema para aquele caso, com o arquivo;
- separe o que você corrigiu do que depende de decisão dele (mudar cor, tamanho
  de alvo ou estrutura de título em tela que já está no ar é decisão dele);
- se não houver achado, uma linha basta.
