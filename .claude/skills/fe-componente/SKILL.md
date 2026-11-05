---
name: fe-componente
description: Cria ou altera componente, seção ou template de página do front-end IBDMar seguindo as convenções do tema — BEM com prefixo ibdmar-, tokens de design, ibdmar_moldura para imagem, escapes, textos traduzíveis, acessibilidade e registro em inc/enqueue.php. Use quando o pedido for criar card, seção, listagem, bloco, componente, página ou tela nova no tema, ou reformular uma existente. Só front-end.
---

# fe-componente — montar componente no padrão do IBDMar

Esta skill é para **escrever** front-end no tema, não para conferir o que já
está escrito. As outras cinco `fe-*` conferem; esta evita o erro antes.

O tema tem padrões firmes, documentados no próprio código. Seguir o padrão não
é formalidade: cada um deles existe porque o contrário já deu problema aqui.
Esta skill te dá os padrões e dois arquivos de referência prontos.

## 1. Antes de criar, procure

**O componente provavelmente já existe.** `home.css` define o card de notícia
e o card de vídeo, reusados em cinco telas. `subpage-hero.php` serve toda
página de listagem e a galeria de Evento. `inc/admin-institucional.php` cobre
oito CPTs com uma tela só, de propósito, para não duplicar oito conjuntos de
arquivos quase idênticos.

```bash
ls wp-content/themes/ibdmar/template-parts/components wp-content/themes/ibdmar/template-parts/sections
grep -rn "ibdmar-card" wp-content/themes/ibdmar/assets/css | head -20
```

Reusar com um parâmetro novo quase sempre vence criar um componente parecido.

## 2. Leia os dois modelos

```
.claude/skills/fe-componente/referencia/componente-modelo.php
.claude/skills/fe-componente/referencia/componente-modelo.css
```

Eles são um card completo e comentado, com cada exigência do projeto marcada
com ⬛ e explicada. Copie, renomeie e troque o conteúdo. Apague os comentários
⬛; **mantenha** os comentários que explicam decisão — documentar o porquê no
próprio arquivo é a convenção mais forte deste tema, e é o que faz `tokens.css`
e `moldura.php` serem legíveis um ano depois.

## 3. As dez regras, em ordem de frequência de erro

1. **`if ( ! defined( 'ABSPATH' ) ) { exit; }`** no topo de todo `.php`.
2. **Prefixo `ibdmar_` nas variáveis.** Um template-part roda no mesmo escopo
   de quem o incluiu: um `$post` ou `$i` sem prefixo sobrescreve a variável de
   quem chamou. O bug só aparece quando o componente é reusado numa segunda
   tela — o tipo mais difícil de achar, porque o arquivo funciona sozinho.
3. **Saída cedo** se o dado não vier (`if ( ! $x instanceof WP_Post ) return;`).
   Componente não derruba a página.
4. **BEM com prefixo `ibdmar-`**: `.ibdmar-bloco__elemento`,
   `.ibdmar-bloco--variacao`, e `.is-active` para estado.
5. **Toda cor, fonte e espaçamento por token.** Nunca hex, nunca `font-size`
   solto, nunca px fora da escala 4/8/16/24/32/48. `var(--sp-12)` **não
   existe** e vira zero em silêncio.
6. **Imagem sempre por `ibdmar_moldura()`.** Nunca `<img>` à mão. Ela resolve
   proporção, `srcset`, `sizes`, `width`/`height` e imagem fora do padrão de
   uma vez — e a pré-visualização do painel usa as mesmas classes, então a
   equipe vê ao escolher o arquivo exatamente o que o site vai mostrar.
7. **Escape pelo lugar**: `esc_html()` no corpo, `esc_attr()` em atributo,
   `esc_url()` em `href`/`src`.
8. **Todo texto em `__()` com domínio `'ibdmar'`** — `aria-label`,
   `placeholder` e `alt` fixo incluídos — e o par `msgid`/`msgstr` nos três
   `.po`, mais o `.mo` gerado.
9. **Nível de título por parâmetro**, não fixo. O tamanho vem da classe.
10. **Alvo clicável de 44×44px** e anel de foco preservado.

## 4. Onde o arquivo vai

| O que é | Onde fica |
|---|---|
| Peça reusável (card, badge, item de lista) | `template-parts/components/<nome>.php` |
| Faixa de uma página (hero, seção da Home) | `template-parts/sections/<nome>.php` |
| Peça só do painel | `template-parts/admin/<nome>.php` |
| Tela inteira do site | `page-<nome>.php` na raiz do tema |
| Tela de um registro | `single-<cpt>.php` |

Chame com `get_template_part()` passando os dados por `$args`:

```php
get_template_part(
    'template-parts/components/card-noticia',
    null,
    array( 'post' => $ibdmar_post, 'heading_level' => 2 )
);
```

## 5. O CSS: onde pôr, e por quê isso importa

**Primeiro procure um CSS de página que já carregue nas telas onde o
componente aparece** (ver `inc/enqueue.php`) e escreva lá. Só crie arquivo novo
se o componente pertence a uma tela nova.

Criando arquivo novo, **registre em `inc/enqueue.php` na mesma hora**, dentro
da condição de template certa. Sem isso o arquivo fica pronto, versionado,
publicado no servidor — e aplicado a página nenhuma. A tela aparece sem estilo
e parece erro de CSS. Duas coisas que a estrutura do arquivo exige:

- **A ordem importa.** O laço do fim encadeia as dependências (cada handle
  depende do anterior), e é isso que garante `tokens.css` antes de quem usa os
  tokens. Entre na posição certa do `$css_files`, não no fim.
- **Versão de cache sempre**: `ibdmar_asset_version( $caminho )`. Sem ela você
  publica a correção e continua vendo o arquivo antigo — e quem visita também.

O `sizes` que você passa ao `ibdmar_moldura()` no PHP tem de bater com a
largura real que o CSS dá à imagem. A área útil do conteúdo é **1440px**
(`--container-max-width` é 1488 = 1440 + 2×24 de folga), então 3 colunas com
`gap: var(--sp-24)` dão ≈464px cada.

## 6. Tela nova precisa de uma Página do WordPress

**Um template sozinho não cria a URL.** `page-videos.php` chegou pronto em
2026-11-01 e a tela não existia: faltava a Página do WordPress apontando para
o template (wp-admin → Páginas → Adicionar → Atributos da página → Modelo).
Depois disso, o "+" do Polylang cria as versões EN/ES/FR.

Ao entregar um template de tela nova, **diga isso ao Ranyer** — é um passo
manual que ninguém adivinha, e o sintoma é "nada acontece", não um erro.
Páginas em lote podem ser criadas via REST API (`wp/v2/pages`).

## 7. Depois de escrever, confira

```bash
php .claude/skills/fe-tokens/verificar-tokens.php --diff
php .claude/skills/fe-acessibilidade/verificar-a11y.php --diff
php .claude/skills/fe-traducao/verificar-traducao.php --diff
php .claude/skills/fe-escape/verificar-escape.php --diff
php .claude/skills/fe-assets/verificar-assets.php --diff
```

Ou, de uma vez, a skill `fe-revisao`.

E rode o lint que o CI roda, que é o que impede a tela branca:

```bash
find wp-content -name '*.php' -print0 | xargs -0 -n1 -P4 php -l | grep -v '^No syntax errors detected'
```

## 8. O ponto mais importante deste projeto

**Mesclar um pull request na `main` publica em homolog.** Não há mais nenhum
passo manual entre mesclar e o site mudar: o workflow `deploy-homolog.yml`
roda a cada push na `main`. A única checagem automática é `php -l` mais a
conferência da tabela de imagens — pega erro de sintaxe, não erro de lógica
nem de layout.

Então: testar no Local **antes do merge** é a principal barreira de qualidade
do projeto. Ao entregar, deixe claro o que você conseguiu verificar (os
scripts rodam aqui) e o que só o navegador mostra (layout, contraste real,
comportamento em celular).

## 9. Como responder ao Ranyer

Ele é iniciante e pediu para aprender junto. Então, ao entregar:

- diga em uma linha **por que** cada padrão está ali, quando ele aparecer no
  código novo — e não repita o que já foi explicado antes na conversa;
- liste o que **ele** precisa fazer que você não pode: criar a Página do
  WordPress, revisar texto em português, rodar no Local, decidir cor ou
  espaçamento;
- se você reusou um componente em vez de criar outro, diga isso. É a decisão
  mais valiosa e a menos visível no diff.
