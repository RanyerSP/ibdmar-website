---
name: fe-traducao
description: Confere a internacionalização do front-end IBDMar (PT/EN/ES/FR) — domínio de texto 'ibdmar', textos escritos direto no template, strings sem tradução nos arquivos languages/*.po, comentários translators. Use ao escrever ou alterar qualquer texto de interface em template .php do tema (botão, rótulo, aviso, aria-label, placeholder), ao criar tela nova, e quando o pedido falar em tradução, idioma, i18n, Polylang, inglês, espanhol ou francês. Só front-end.
---

# fe-traducao — os quatro idiomas do IBDMar

O site tem quatro idiomas, e eles vêm de **dois mecanismos diferentes** que é
fácil confundir:

| O que | Quem traduz | O que acontece se faltar |
|---|---|---|
| **Conteúdo** (notícia, evento, publicação) | Polylang — cada idioma é um post separado, ligado à mão pela equipe | A página não existe naquele idioma. Há tela própria para isso: Ferramentas → Auditoria de Tradução, e a coluna "Traduções" nas listas do painel. |
| **Interface** (botão, rótulo, aviso, `aria-label`) | As chamadas `__()` do tema + `languages/*.po` e `.mo` | **Nada acontece, e é esse o problema**: o texto sai em português nas quatro versões, sem erro, sem aviso, sem log. |

Esta skill cuida da **segunda linha** — o que é código. A primeira é trabalho
de quem publica, não seu.

## 1. Rode o script

```bash
php .claude/skills/fe-traducao/verificar-traducao.php --diff
```

`--ajuda` lista as 5 conferências; `--json` para encadear.

**Baseline conhecido** (tema inteiro, 2026-11-05): 0 erros e 10 avisos — 3
textos públicos fora dos `.po` (`inc/auth-security.php`,
`inc/newsletter-envio.php`, `inc/privacidade.php`) e 7 frases com `%s` sem
comentário `translators`.

O script separa **tela pública** de **tela da equipe** e só exige tradução da
primeira. Isso é decisão do projeto, não descuido: o painel administrativo,
os rótulos do ACF e os rótulos de CPT do wp-admin são em português porque a
equipe do IBDMar trabalha em português. São ~858 textos; sem essa separação o
relatório seria inútil. Ele reconhece dois casos:

- pelo arquivo (`page-admin-*`, `inc/admin-*`, `template-parts/admin/`,
  `acf-fields.php`, `post-types.php`, `translation-audit.php`,
  `pos-deploy.php`);
- pelo handle, dentro de arquivo público: as frases de
  `wp_localize_script( 'ibdmar-admin-…' )` em `inc/enqueue.php` são do painel,
  mesmo estando num arquivo do site.

As chamadas `__()` ficam lá do mesmo jeito, nas duas. Custa nada e deixa a
porta aberta se um dia o painel for traduzido.

## 2. Os achados

### `[ERRO] domínio de texto errado ou ausente`

O domínio `'ibdmar'` é o que liga a chamada aos arquivos `languages/`. Sem
ele, o WordPress procura no domínio dele mesmo, não acha, e devolve o
português. Último argumento, sempre:

```php
esc_html_e( 'Ver todos os eventos', 'ibdmar' );
```

Exceção já aceita no projeto: `inc/comprovante.php` reusa de propósito o texto
`'Invalid post ID.'` do próprio WordPress, **sem** domínio, para herdar a
tradução do core em todas as línguas de graça. Está marcado com
`phpcs:ignore WordPress.WP.I18n.MissingArgDomain` e um comentário explicando.
O script respeita `phpcs:ignore` — se você precisar da mesma exceção, marque
do mesmo jeito, com o motivo depois do `--`.

### `[ERRO] texto não literal dentro da tradução`

O extrator de textos lê o **código**, não o que ele produz rodando. Então:

```php
// ERRADO — nunca vira msgid, nunca é traduzido
__( 'Enviado para ' . $total . ' inscritos', 'ibdmar' )

// CERTO — a frase inteira é literal, o número entra no marcador
sprintf(
    /* translators: %s: número de inscritos. */
    __( 'Enviado para %s inscritos', 'ibdmar' ),
    number_format_i18n( $total )
)
```

### `[aviso] texto sem tradução nos .po`

A chamada está certa, o `msgid` não existe em `en_US`/`es_ES`/`fr_FR`. Para
resolver:

1. acrescente o par `msgid`/`msgstr` nos três `.po`;
2. **gere o `.mo`** — o WordPress lê o `.mo`, não o `.po`. Editar só o `.po`
   não muda nada no site, e é o erro mais comum aqui;
3. confira no site, trocando o idioma.

Se o texto **mudou** em vez de ser novo, o `msgid` antigo deixou de casar e
virou tradução órfã: troque o `msgid` existente nos três arquivos, não crie um
quarto. Mudar uma letra, um acento ou a pontuação já descasa — `msgid` é
comparação exata.

### `[aviso] texto direto no HTML do template`

Texto solto entre tags, fora de qualquer `__()`. Envolva em `esc_html_e()` —
ou `esc_attr_e()` se for valor de atributo.

Não traduza marca, sigla nem nome próprio: o lockup "IBDMAR | BILOS" e o "à
Proa" do rodapé saem iguais nos quatro idiomas, de propósito. O script já
ignora essa lista (IBDMAR, BILOS, Proa, LGPD, YouTube, Spotify, CPF, PDF…);
se aparecer um nome novo que não deve ser traduzido, vale um comentário no
código dizendo isso.

### `[aviso] marcador sem comentário translators`

Quem traduz vê a frase sozinha, num editor de `.po`, sem o código em volta.
`"Enviado para %s"` — %s é o quê? Nome, número, data?

```php
/* translators: %s: número de minutos. */
'minutos' => __( 'há %s minutos', 'ibdmar' ),
```

Com **dois ou mais** marcadores, numere: `%1$s`, `%2$s`. Em francês e
espanhol a ordem das palavras muda, e sem a numeração quem traduz não tem como
inverter. `inc/enqueue.php` tem exemplos dos dois casos.

## 3. O que o script não vê — confira você

- **Qualidade da tradução.** Ele confere que o `msgid` existe, não que a
  tradução está boa. Vocabulário jurídico-marítimo ("Direito do Mar" é *Law of
  the Sea*, não *Sea Law") é assunto do Instituto — não invente, pergunte.
- **O texto caber no espaço.** Alemão e francês crescem 20–30% sobre o
  português. Botão com largura fixa quebra. Teste a tela no idioma mais longo
  e deixe o layout crescer.
- **`esc_html` vs `esc_attr`.** São funções diferentes para lugares
  diferentes: `esc_attr_e()` dentro de atributo (`aria-label`, `title`,
  `placeholder`, `alt`), `esc_html_e()` no corpo. O escape errado não aparece
  no relatório deste script — ver `fe-escape`.
- **Data, hora e número.** `get_the_date()` já respeita o idioma;
  `date('d/m/Y')` escrito à mão não. Para número, `number_format_i18n()`.
- **`lang` no HTML.** Trecho num idioma diferente do resto da página precisa
  de `lang="en"` no elemento, senão o leitor de tela lê inglês com fonemas
  portugueses. `inc/newsletter-envio.php` faz isso nas versões do e-mail.
- **Pluralização.** "1 evento" / "2 eventos" pede `_n()`, não `if`. Línguas
  diferentes têm número de formas plurais diferente, e o `.po` já declara
  `nplurals` para cada uma.

## 4. Como responder ao Ranyer

Ele é iniciante e pediu para aprender junto. Então:

- deixe claro **qual dos dois mecanismos** está em jogo — a confusão entre
  "conteúdo pelo Polylang" e "interface pelo `.po`" é a mais fácil de fazer
  aqui;
- lembre do `.mo` sempre que mexer em `.po`. Editar só o `.po` não muda o
  site, e isso parece um bug do nada;
- texto novo para o público é decisão dele também: ele pode preferir revisar a
  redação em português antes de pedir as traduções.
