# Skills de front-end do IBDMar

Seis assistentes especializados no front-end deste tema, cada um com uma
função, para rodar quando você precisar. Eles moram em `.claude/skills/` e são
versionados junto com o código: quem clona o repositório recebe os seis.

Este documento é para **você** ler. O que cada skill ensina ao Claude está no
`SKILL.md` dentro da pasta dela.

---

## O que é uma skill, afinal

Uma skill é um conjunto de instruções que o Claude carrega **só quando o
assunto aparece**. Pense num manual de procedimento que fica na estante: ele
não ocupa a mesa toda o tempo, e quando o assunto surge, está ali, completo.

Duas formas de acionar:

| Como | Quando usar |
|---|---|
| Você digita `/fe-tokens` | Quando quer aquela conferência agora, explicitamente |
| O Claude reconhece sozinho | Pelo campo `description` da skill. "Criei um card novo" aciona `fe-componente`; "confere a acessibilidade" aciona `fe-acessibilidade` |

A segunda forma é a mais útil no dia a dia, e é por isso que a `description` de
cada skill lista as palavras e situações que a disparam.

### Skill, agente e comando — a diferença

Você falou em "agentes", e vale separar os três, porque a escolha muda o
resultado:

- **Skill** (o que foi feito aqui): instruções que entram na conversa atual. O
  Claude continua sabendo tudo o que vocês já conversaram, e você vê cada passo
  acontecer. É o certo para conferência e para escrever código junto.
- **Subagente**: uma tarefa despachada para um Claude separado, que começa do
  zero, trabalha sozinho e devolve um resumo no fim. Bom para varredura grande
  e paralela; ruim para front-end, porque ele não viu o que vocês combinaram e
  você não acompanha as decisões.
- **Comando** (`/algo` simples): um atalho para um texto fixo. Não carrega
  conhecimento do projeto.

Para o que você pediu — evitar erro e inconsistência no front-end, aprendendo
junto — **skill é a forma certa**. Você vê o raciocínio, pode interromper e
corrigir o rumo.

---

## As seis skills

| Skill | Função | O erro que ela evita |
|---|---|---|
| `/fe-tokens` | Cor, fonte, espaçamento e breakpoint | Valor escrito direto em vez do token do Figma — e `var()` apontando para token que não existe, que vira zero em silêncio |
| `/fe-acessibilidade` | WCAG AA | Imagem sem `alt`, link que o leitor de tela anuncia como "link" e nada mais, foco invisível, contraste reprovado |
| `/fe-traducao` | Os quatro idiomas | Texto que sai em português nas versões EN/ES/FR, sem nenhum erro aparecer |
| `/fe-escape` | Escapes de saída | `esc_html` onde devia ser `esc_attr`, `$_GET` sem sanitizar, saída sem escape |
| `/fe-assets` | CSS, JS, imagens, fontes | CSS criado e nunca carregado; hero sem as três versões de imagem |
| `/fe-componente` | **Escrever** componente novo | Todos os anteriores, antes de acontecer |
| `/fe-revisao` | Roda as cinco de uma vez | A revisão antes do merge |

Cinco conferem o que já existe. `fe-componente` é a única que serve para
escrever — ela traz um card modelo completo e comentado em
`.claude/skills/fe-componente/referencia/`.

Todas tratam **só do front-end**: templates, CSS, JS e imagens do tema. Nada de
banco, servidor, deploy ou WP-CLI.

---

## Como usar no dia a dia

### A revisão antes de abrir um pull request

```bash
bash .claude/skills/fe-revisao/revisar.sh
```

Esse é o comando que vale decorar. Ele busca a `main` do servidor, confere **só
o que você mudou**, roda as cinco conferências e o mesmo `php -l` que o CI roda,
e imprime um resumo no fim.

Por padrão ele compara com `origin/main`. Para varrer o tema inteiro:

```bash
bash .claude/skills/fe-revisao/revisar.sh --tudo
```

### Uma conferência só

```bash
php .claude/skills/fe-tokens/verificar-tokens.php --diff
```

Cada script aceita três opções:

- `--diff` — só o que mudou em relação à `main` (o modo do dia a dia);
- `--ajuda` — explica o que aquele script confere, em português;
- `--json` — a saída em JSON, para encadear com outra ferramenta.

Sem `--diff`, confere o tema inteiro.

### Conversando

Você não precisa rodar nada à mão. Basta dizer o que quer:

> "Criei uma seção nova de Publicações. Confere o front-end."

> "Monta um card de Evento parecido com o de Notícia."

> "O espaçamento desse bloco está estranho, dá uma olhada."

O Claude carrega a skill certa pela descrição.

---

## Uma coisa importante: erro e aviso

Os scripts separam os achados em dois níveis, e eles pedem reações diferentes.

**`[ERRO]`** quebra uma regra do projeto e tem correção conhecida. Costuma ser
algo que o navegador **não** reclama — e esse é justamente o motivo de existir
um script. Exemplo real, que o `fe-tokens` achou no primeiro dia:

```css
padding-left: var(--sp-12);   /* --sp-12 não existe em tokens.css */
```

O navegador não dá erro, não acende nada no DevTools: ele **descarta a
declaração inteira**. Aquele `padding-left` está zero hoje, no painel, e
ninguém sabe por quê.

**`[aviso]`** merece uma olhada sua, mas pode ter motivo. Nem todo aviso é
pendência: `subpage-hero-eventos.jpg` não tem `.webp` porque o WebP ficou maior
que o JPEG, e isso está documentado no código.

Por isso o `revisar.sh` sai com erro só quando há `[ERRO]`.

### O baseline

O tema de hoje (2026-11-05) tem **2 erros e ~69 avisos** na varredura completa.
Isso está anotado em cada `SKILL.md`, para o Claude não confundir histórico com
o seu trabalho. Os 2 erros são os dois `--sp-12` — e não foram corrigidos de
propósito: trocar por `--sp-8` ou `--sp-16` muda o espaçamento na tela, e criar
`--sp-12` mexe na escala do Design System. **É decisão sua.**

---

## Os scripts estão certos? Dá para verificar

```bash
bash .claude/testes/autoteste.sh
```

Um verificador que para de funcionar não grita: ele passa a dizer "nenhum
achado", e isso parece boa notícia. Esse script copia dois arquivos com falhas
conhecidas para dentro do tema, roda os quatro verificadores, confere que cada
um achou o que devia, e apaga os arquivos no fim — inclusive se for
interrompido no meio.

Rode depois de mexer em algum verificador, ou quando desconfiar que um deles
ficou quieto demais.

---

## Como isso se encaixa no fluxo do projeto

```
escrever  →  revisar.sh  →  testar no Local  →  PR  →  lint (CI)  →  merge  →  PUBLICA
                                                                              em homolog
```

Duas coisas para ter claras:

1. **Mesclar na `main` publica.** Não há mais passo manual entre mesclar e o
   site mudar (desde 2026-09-01, workflow `deploy-homolog.yml`).
2. **O CI só confere sintaxe.** O job `lint` roda `php -l` e a conferência da
   tabela de imagens. Ele pega o erro que derrubaria o site inteiro; não pega
   layout, contraste, tradução faltando nem CSS que não carrega.

As skills entram no primeiro quadro, antes do Local — tiram do caminho a classe
de erro que dá para pegar lendo o código, para a sua atenção no Local sobrar
para o que só o navegador mostra: como ficou na tela, no celular, nos quatro
idiomas.

**Elas não substituem o teste no Local.** Essa continua sendo a principal
barreira de qualidade do projeto.

---

## O que nenhum script vê

Vale ter isso à mão, porque é o que sobra para você:

- como a tela ficou — layout, alinhamento, texto estourando a caixa;
- o contraste da sua cor sobre o seu fundo (o script confere se você usou o
  token, não se o token passa naquele fundo);
- o site no celular, a 360px de largura;
- a navegação por teclado, do primeiro Tab ao último;
- o texto nos quatro idiomas na tela — francês cresce 20–30% e estoura botão de
  largura fixa;
- o comportamento com dado real: título de 200 caracteres, capa quadrada onde
  se esperava 4:5, lista vazia;
- a **Página do WordPress** que todo template de tela nova precisa — um
  template sozinho não cria a URL (foi o que aconteceu com `page-videos.php`).

---

## Se quiser mudar ou acrescentar

Cada skill é uma pasta com um `SKILL.md` e, quando faz sentido, um script:

```
.claude/
├── lib/fe-comum.php              # funções que os cinco verificadores usam
├── testes/
│   ├── autoteste.sh
│   └── fixtures/                 # os dois arquivos com falhas plantadas
└── skills/
    ├── fe-tokens/
    │   ├── SKILL.md              # o que o Claude lê
    │   └── verificar-tokens.php  # a parte mecânica
    ├── fe-acessibilidade/
    ├── fe-traducao/
    ├── fe-escape/
    ├── fe-assets/
    ├── fe-componente/
    │   ├── SKILL.md
    │   └── referencia/           # card modelo, PHP e CSS comentados
    └── fe-revisao/
        ├── SKILL.md
        └── revisar.sh
```

O `SKILL.md` começa com um bloco de configuração entre `---`:

```yaml
---
name: fe-tokens
description: Confere se o CSS do tema IBDMar respeita os tokens... Use ao...
---
```

O `name` é o que você digita depois da barra. A `description` é o que faz o
Claude acionar a skill sozinho — por isso ela lista situações e palavras, não
só o assunto. Mudar a descrição muda **quando** a skill aparece; mudar o corpo
muda **o que** ela faz.

Os verificadores nunca alteram arquivo nenhum: só leem e imprimem. Se um dia
você quiser que o CI rode alguma conferência e recuse o pull request, dá para
chamar o script no job `lint` do `deploy-homolog.yml` — eles já devolvem código
de saída 1 quando há erro, que é o que o GitHub Actions espera.
