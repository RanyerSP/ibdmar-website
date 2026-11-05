---
name: fe-revisao
description: Revisão completa do front-end IBDMar antes de abrir ou mesclar um pull request — roda de uma vez as cinco conferências (tokens, acessibilidade, tradução, escapes, assets) mais o php -l do CI, e organiza o resultado. Use quando o pedido for revisar, conferir, auditar ou validar o front-end, antes de abrir PR, antes de mesclar na main, ou depois de terminar uma mudança no tema. Só front-end.
---

# fe-revisao — a conferência antes do merge

**Mesclar um pull request na `main` publica em homolog.** Não há mais nenhum
passo manual entre mesclar e o site mudar: o workflow `deploy-homolog.yml` roda
a cada push na `main`, faz o deploy por SSH e depois as migrações de
pós-deploy. O checkpoint manual deixou de existir em 2026-09-01.

A única checagem automática é o job `lint`: `php -l` em todo arquivo PHP, mais
a conferência da tabela de imagens. Isso pega erro de **sintaxe** — que
derrubaria o site inteiro — e nada mais. Não pega layout quebrado, contraste
reprovado, texto que só sai em português, CSS que não carrega ou escape
faltando.

Esta skill é a camada que falta entre "escrevi" e "mesclei".

## 1. Rode

```bash
bash .claude/skills/fe-revisao/revisar.sh
```

Isso busca a `main` do servidor, confere **só o que mudou** em relação a ela
(incluindo o que ainda não foi commitado), roda as cinco conferências e o
`php -l` do CI, e imprime o relatório completo de quem achou algo mais um
resumo no fim.

```bash
bash .claude/skills/fe-revisao/revisar.sh --tudo          # o tema inteiro
bash .claude/skills/fe-revisao/revisar.sh --diff=HEAD~3   # outra base
```

Sai com 1 se alguma conferência achou **ERRO**, 0 se só achou aviso.

O script busca a `main` sozinho antes de comparar, e isso não é zelo: com o
`origin/main` local atrasado, "o que mudou" passa a incluir tudo que a `main`
andou desde a última busca — o relatório fala de dezenas de arquivos que não
são seus e vira inútil exatamente no modo que é o padrão.

## 2. Leia o resultado em três camadas

### Camada 1 — sintaxe

Erro de `php -l` é a única coisa que derruba o **site inteiro** (tela branca) e
a única que o CI recusa. Corrija antes de olhar qualquer outra coisa.

Uma armadilha que o `php -l` pega e ninguém espera: **`?>` dentro de um
comentário de uma linha (`//`) encerra o bloco PHP**. O comentário parece
inofensivo e o arquivo quebra do ponto em diante. Em comentário que precise
citar o fecha-PHP, use `/* */`.

### Camada 2 — os `[ERRO]` das cinco conferências

Cada um tem correção conhecida, descrita na mensagem do próprio achado e, com
mais contexto, no SKILL.md da skill correspondente:

| Conferência | O que o ERRO dela significa |
|---|---|
| `fe-tokens` | `var()` apontando para token inexistente — a declaração é descartada em silêncio |
| `fe-acessibilidade` | imagem sem `alt`, link sem nome, `aria-hidden` em elemento focável, `tabindex` positivo, foco apagado |
| `fe-traducao` | domínio de texto errado, ou texto não literal dentro de `__()` |
| `fe-escape` | saída sem escape, dado de `$_GET` sem sanitização |
| `fe-assets` | CSS/JS que ninguém carrega, enqueue apontando para arquivo inexistente, `@import` |

### Camada 3 — os `[aviso]`

Pedem julgamento, não correção automática. A pergunta é sempre a mesma: **o
achado é do seu trabalho ou é histórico do tema?** Em `--diff`, é quase sempre
seu. Numa varredura `--tudo`, compare com o baseline:

| Conferência | Baseline no tema inteiro (2026-11-05) |
|---|---|
| `fe-tokens` | 2 erros (`--sp-12`, ver abaixo) e ~46 avisos |
| `fe-acessibilidade` | 0 erros, 10 avisos — campos de busca/filtro do painel só com `placeholder` |
| `fe-traducao` | 0 erros, 10 avisos — 3 textos públicos fora dos `.po`, 7 `%s` sem `translators` |
| `fe-escape` | 0 erros, 2 avisos — atributos montados em `inc/nav-fallback.php` |
| `fe-assets` | 0 erros, 1 aviso — `subpage-hero-eventos.jpg` sem `.webp`, exceção documentada |

Aviso com motivo documentado **não é pendência**. O `.webp` daquele hero não
existe porque ficou maior que o JPEG, e o comentário de
`ibdmar_hero_bg_style()` registra isso.

## 3. Os dois erros do baseline

A varredura `--tudo` acha `var(--sp-12)` em dois lugares, e `--sp-12` não
existe em `tokens.css`:

- `assets/css/administrativo.css:685` — `padding-left: var(--sp-12);` **sem
  valor de reserva: esse padding está zero hoje**, na tela do painel;
- `assets/css/home.css:327` — `padding: var(--sp-12, 12px);` funciona, por
  causa do `12px` de reserva, mas está fora da escala.

A crítica de design de 2026-09-28 achou 4 declarações assim e corrigiu duas.
Estas duas sobraram. **Não corrija de passagem**: trocar por `--sp-8` ou
`--sp-16` muda o espaçamento visível, e criar `--sp-12` mexe no Design System
(a escala [IDM-15] do Figma é 4/8/16/24/32/48). É decisão do Ranyer.

## 4. O que nenhum script vê

Diga explicitamente o que ficou fora, em vez de deixar implícito que está tudo
conferido:

- **Como a tela ficou.** Layout, alinhamento, sobreposição, texto estourando a
  caixa. Nenhum script olha pixel.
- **Contraste real** da sua cor sobre o seu fundo. Veja a seção de contraste do
  SKILL.md de `fe-acessibilidade` — os três fundos claros do site e o token
  que vive no limite.
- **Celular.** 360px de largura, polegar, uma mão.
- **Teclado.** Tab do começo ao fim: chega em tudo, sai de tudo, `Esc` fecha.
- **Os quatro idiomas na tela.** Texto em francês cresce 20–30% sobre o
  português e estoura botão de largura fixa.
- **Comportamento com dado real.** Título de 200 caracteres, capa quadrada
  onde se esperava 4:5, lista vazia, associado sem foto.
- **Página do WordPress para template novo.** Um template sozinho não cria a
  URL — ver `fe-componente`, seção 6.
- **Conteúdo traduzido** (Polylang) é trabalho de quem publica, não seu.

E o lembrete que fecha tudo: **testar no Local antes do merge é a principal
barreira de qualidade do projeto.** Os scripts não substituem isso; eles tiram
do caminho a classe de erro que dá para pegar lendo o código, para a atenção
no Local sobrar para o que só o navegador mostra.

## 5. Como responder ao Ranyer

Ele é iniciante e pediu para aprender junto. Então organize a resposta assim,
nesta ordem:

1. **O que eu corrigi** — uma linha por item, com o motivo em linguagem de
   tela ("o padding estava zero porque o token não existe").
2. **O que depende de você decidir** — espaçamento, cor, texto em português,
   apagar arquivo, mudar estrutura de tela que já está no ar.
3. **O que eu não consigo verificar daqui** — a lista da seção 4, só os itens
   que se aplicam à mudança.

Não repita a mensagem inteira do script: ela é escrita para ser lida por quem
vai corrigir, e você já leu. Traduza para o que importa nesta mudança.

E não transforme avisos de histórico em tarefa dele. Se o `--tudo` mostrou 46
avisos de tokens que já estavam lá, diga em uma linha que são anteriores à
mudança e siga.
