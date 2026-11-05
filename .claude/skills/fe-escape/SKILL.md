---
name: fe-escape
description: Confere os escapes de saída nos templates do tema IBDMar — esc_html, esc_attr, esc_url, esc_textarea, wp_kses_post — e a sanitização de dados de $_GET/$_POST. Use ao imprimir qualquer valor num template .php (campo ACF, título, URL, dado de formulário, resultado de busca), ao montar link, atributo ou formulário, e quando o pedido falar em escape, XSS, sanitização ou segurança de saída. Só front-end.
---

# fe-escape — escapar a saída nos templates do IBDMar

A regra do WordPress é: **não confie no que entrou, escape onde sai**, e
escolha a função de escape pelo **lugar** onde o valor vai cair. Todo valor que
um template imprime passou por um banco de dados, e pode ter sido digitado por
alguém de fora: campo de busca, formulário de contato, cadastro de associado,
nome que a equipe digitou com um apóstrofo sem perceber.

Isso não é só segurança. É também layout: um nome como `O'Brien` escapado como
HTML dentro de um atributo fecha o atributo antes da hora, e o resto do texto
vira atributo HTML — a página se desmonta.

## 1. Rode o script

```bash
php .claude/skills/fe-escape/verificar-escape.php --diff
```

`--ajuda` lista as 6 conferências; `--json` para encadear.

**Baseline conhecido** (tema inteiro, 2026-11-05): 0 erros e 2 avisos — os dois
em `inc/nav-fallback.php`, onde um bloco de atributos montado pelo próprio
código (`$link_atts`, `$child_atts`) entra numa concatenação já escapada no
resto.

O script entende a estrutura da expressão, não só "tem `esc_` na linha". Então
ele **não** acusa:

- `echo $ativo ? ' is-active' : '';` — a condição não vai para a tela, só os
  ramos, e os dois são literais;
- `echo (int) $largura;` — só pode sair número;
- `nl2br( esc_html( $texto ) )` e `sprintf( esc_html( $molde ), count( $x ) )` —
  funções transparentes, avaliadas pelos argumentos;
- `if ( 'salvo' === $_GET['ibdmar_status'] )` — comparar com literal não precisa
  de sanitização, é o padrão de todo o painel.

E respeita `phpcs:ignore …EscapeOutput…`, que é como o projeto marca exceção
consciente.

## 2. A tabela que resolve 95% dos casos

Escolha pelo **lugar**, não pelo tipo do dado:

| Onde o valor cai | Função | Exemplo no tema |
|---|---|---|
| Corpo do texto | `esc_html()` / `esc_html_e()` | `esc_html( get_the_title( $post ) )` |
| Valor de atributo | `esc_attr()` / `esc_attr_e()` | `aria-label="<?php esc_attr_e( 'Ler notícia completa', 'ibdmar' ); ?>"` |
| `href`, `src`, `action` | `esc_url()` | `href="<?php echo esc_url( get_permalink( $p ) ); ?>"` |
| Dentro de `<textarea>` | `esc_textarea()` | — |
| Dentro de `<script>` | `esc_js()` — ou, melhor, `wp_localize_script()` | `inc/enqueue.php` |
| HTML rico que precisa sobreviver | `wp_kses_post()` | conteúdo com formatação |
| Número | `absint()` / `(int)` | `(int) $ibdmar_pendentes` |

`the_content()`, `the_title()`, `get_the_date()` e companhia já imprimem
filtrados — não envolva em `esc_html()`, isso quebra a formatação do conteúdo.

### Por que `esc_attr` não serve para URL

`esc_attr()` cuida das aspas. Só isso. Então ele deixa passar inteiro um
`javascript:alert(1)`, e o navegador executa aquilo no clique. `esc_url()`
verifica o protocolo contra uma lista permitida e devolve vazio no que não
está nela. Em `href`, `src` e `action`, sempre `esc_url()`.

### Por que `esc_html` não serve para atributo

As duas escapam conjuntos diferentes de caracteres. Em francês — e o site tem
francês — `l'océan` aparece em texto traduzido. Dentro de
`title="<?php _e( ... ) ?>"` sem `esc_attr`, aquele apóstrofo fecha o atributo.

## 3. Sanitizar na entrada **e** escapar na saída

São duas coisas, nos dois lugares, não uma ou outra:

```php
// ENTRADA — conforme o tipo esperado
$busca  = isset( $_GET['busca'] ) ? sanitize_text_field( wp_unslash( $_GET['busca'] ) ) : '';
$pagina = isset( $_GET['pagina'] ) ? absint( $_GET['pagina'] ) : 1;

// SAÍDA — conforme o lugar
echo esc_html( $busca );
echo '<input value="' . esc_attr( $busca ) . '">';
```

Qual sanitizador: `absint()` para id e número de página, `sanitize_text_field()`
para busca e texto curto, `sanitize_email()` para e-mail, `sanitize_key()` para
chave de filtro, `sanitize_textarea_field()` para texto longo.

E não esqueça o resto: formulário que **muda** algo precisa de nonce
(`wp_nonce_field()` / `wp_verify_nonce()`) e de checagem de permissão. No
painel, a permissão é sempre `ibdmar_pode_usar_painel()`
(`inc/auth-security.php`) — nunca `current_user_can( 'edit_posts' )` direto, que
foi justamente o furo corrigido em 2026-09-29, quando o painel estava aberto
para Colaborador e Autor.

## 4. Quando a exceção é legítima

Função que devolve HTML pronto de propósito precisa ser echoada sem escape, e
aí a marcação documenta isso:

```php
echo ibdmar_moldura( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    get_post_thumbnail_id( $post ),
    array( 'ratio' => '4/5' )
);
```

Os dois helpers assim no tema são `ibdmar_moldura()` (`inc/moldura.php`) e
`ibdmar_icon()` (`inc/icons.php`) — os dois escapam por dentro. O script já os
conhece.

**O `phpcs:ignore` é uma afirmação, não um jeito de calar o relatório.** Antes
de escrever um, confirme que a função realmente escapa por dentro, e escreva o
motivo depois do `--`. Um `phpcs:ignore` sem motivo é pior que o achado: ele
some do relatório e ninguém revisa de novo.

## 5. O que o script não vê — confira você

- **Escape duplo.** `esc_html( esc_html( $x ) )` transforma `&` em `&amp;amp;`
  e aparece literalmente na tela. Também acontece ao envolver
  `get_the_title()` (que já filtra) em mais um escape.
- **O escape certo para o lugar errado.** `esc_attr( $url )` passa pelo script
  se não estiver num atributo de URL conhecido, e continua errado.
- **JSON-LD e `<script>` inline.** `header.php` imprime schema.org com
  `wp_json_encode()`, que é o caminho certo. Montar JSON com concatenação de
  strings não é.
- **Upload de arquivo.** Tipo e tamanho, não só o nome. A crítica de
  2026-09-28 achou 8 handlers engolindo o `WP_Error` de
  `media_handle_upload()` e redirecionando como sucesso — esse é assunto de
  servidor e decisão do Ranyer, não de template.

## 6. Como responder ao Ranyer

Ele é iniciante e pediu para aprender junto. Então:

- explique pelo **lugar**: "isso cai dentro de um atributo, então é `esc_attr`",
  não "falta escapar";
- quando o achado é um risco de verdade, diga o que aconteceria em uma frase
  concreta ("um link com `javascript:` executaria no clique") — sem dramatizar
  e sem minimizar;
- quando é só estrutura (a variável concatenada do `nav-fallback.php`), diga
  que é seguro e proponha o `phpcs:ignore` com motivo, para não voltar toda
  rodada;
- se não houver achado, uma linha basta.
