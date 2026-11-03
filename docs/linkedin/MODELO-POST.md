# Como gerar uma publicação do LinkedIn sobre este projeto

Esta pasta existe para resolver um problema chato: toda vez que você quer
mostrar o projeto, começa a escrever da estaca zero, tenta lembrar os
números de cabeça e acaba num texto genérico ("estou muito feliz em
compartilhar..."). Aqui o processo tem três passos fixos.

```
1. bash docs/linkedin/gerar-dados.sh     → números reais, do dia
2. preenche o modelo deste arquivo        → texto
3. escolhe as imagens (seção "Imagens")   → publicação
```

O rascunho mais recente, já preenchido, está em `rascunho.md`.

Se preferir delegar a execução inteira (texto, carrossel em PDF e textos
alternativos), `BRIEFING-COWORK.md` é esse mesmo conteúdo reescrito como
briefing autossuficiente para entregar ao Cowork: anexe o arquivo e peça
para executar. Rode `gerar-dados.sh` antes e atualize a tabela de números
do briefing, que está datada.

---

## Passo 1 — Os números

```bash
bash docs/linkedin/gerar-dados.sh
```

O script lê o próprio repositório (git, contagem de linhas, CPTs
registrados, tokens de CSS) e imprime um bloco com commits, pull requests,
linhas de código, Custom Post Types, tokens de design e imagens.

**Por que isso importa:** número verificável é a diferença entre "fiz um
site institucional" e "12 Custom Post Types, 45 templates, deploy
automático a cada merge". O segundo é checável — e é por isso que convence.
Rode o script no dia da publicação; se você escrever "39 PRs" hoje e
publicar em dezembro, o texto estará desatualizado e você não vai lembrar.

---

## Passo 2 — O texto

### A estrutura de 5 blocos

O LinkedIn corta o texto depois de **mais ou menos 3 linhas** e põe um
"...ver mais". Quem não clicar lê só isso. Então a ordem não é a ordem de
uma redação escolar (introdução → desenvolvimento → conclusão): o que mais
interessa vem primeiro.

| Bloco | Tamanho | O que entra |
|---|---|---|
| **1. Gancho** | 1–2 linhas | O problema concreto, antes do projeto. Nunca comece por "estou feliz em compartilhar". |
| **2. Contexto** | 2–3 linhas | O que é a instituição, para quem é o site, qual era o estado anterior. |
| **3. Decisões técnicas** | 3 itens | Para cada uma: a restrição → a escolha → o porquê. É o bloco que um dev ou recrutador realmente lê. |
| **4. Números** | 4–6 linhas | A saída do passo 1, enxugada. |
| **5. Fecho** | 2–3 linhas | O que você aprendeu + uma pergunta ou convite. |

Depois: **3 a 5 hashtags**, no fim, em linha própria.

### O modelo para preencher

```
[GANCHO — o problema, não você]
Um instituto de pesquisa com 20 anos de produção acadêmica tinha um site
que ninguém da equipe conseguia atualizar sem chamar um programador.

[CONTEXTO]
O <instituição, uma linha do que ela faz>. O site anterior era
<estado anterior>. Reconstruí <o que>, do <ponto de partida> ao
<ponto de chegada>.

[DECISÃO TÉCNICA 1 — formato: restrição → escolha → porquê]
<A restrição real que você enfrentou>. Em vez de <o caminho óbvio>,
<o que você fez> — porque <o ganho concreto>.

[DECISÃO TÉCNICA 2]
...

[DECISÃO TÉCNICA 3]
...

[NÚMEROS — do gerar-dados.sh]
• <métrica> • <métrica> • <métrica>

[FECHO]
O que mais me ensinou foi <aprendizado específico, não "aprendi muito">.
<Pergunta aberta ou convite para ver o projeto>.

#Hashtag #Hashtag #Hashtag
```

### Regras que mudam o resultado

1. **Restrição → escolha → porquê.** "Usei Custom Post Types" não diz nada.
   "O ACF gratuito não tem repeater fields, então listas repetíveis (galeria
   de fotos, documentos de um evento) viraram CPTs companheiros ligados por
   `post_parent`" mostra que você decidiu, não só executou.
2. **Uma frase, uma ideia.** Parágrafos de uma ou duas linhas, com linha em
   branco entre eles. Bloco denso no LinkedIn não é lido.
3. **Nada de hype.** "Revolucionário", "game changer", "incrível jornada"
   derrubam a credibilidade justamente de quem tem coisa concreta a mostrar.
4. **Assuma o que não ficou pronto.** "A única checagem automática é
   `php -l`; testes de lógica ainda são manuais" soma, não subtrai — mostra
   que você sabe onde estão os limites do que construiu.
5. **O link.** Ponha o link do site ou do repositório no texto ou no
   primeiro comentário, mas escolha um e seja direto; não espalhe três
   links pelo post.
6. **Entre 1.200 e 1.800 caracteres** costuma ser o ponto bom: cabe
   decisão técnica de verdade sem virar artigo. O limite do LinkedIn é
   3.000.

### O que este projeto tem de mais forte para contar

Use no máximo três por publicação — mais que isso dilui. Se quiser mostrar
tudo, faça uma série (uma decisão por post).

- **Figma como fonte da verdade.** Os tokens de cor e tipografia foram
  extraídos do arquivo do Figma por amostragem de pixel, não "no olho", e
  vivem num `tokens.css` só deles.
- **Painel próprio fora do `wp-admin`.** Uma tela por tipo de conteúdo, em
  `/administrativo/`, feita para quem não é técnico — em vez de entregar o
  admin padrão do WordPress e esperar que a equipe se adapte.
- **Uma tela para oito tipos de conteúdo.** Diretoria, Conselho Fiscal,
  Memorial, Portarias e mais quatro são quase idênticos. Em vez de duplicar
  oito conjuntos de arquivos, uma tela orientada por configuração
  (`inc/admin-institucional.php`) atende todos.
- **Restrição do ACF gratuito.** Sem repeater fields, listas repetíveis
  foram resolvidas com CPTs companheiros e anexos nativos (`post_parent`).
- **Quatro idiomas, com auditoria.** Polylang não traduz nada sozinho, então
  o tema ganhou uma tela que lista exatamente qual conteúdo ainda não tem
  versão em inglês, espanhol e francês.
- **LGPD de verdade.** O WordPress só exporta o que tema e plugins
  *contam* a ele: sem os ganchos registrados em `inc/privacidade.php`, um
  pedido do Art. 18 responderia "é só o e-mail" — pior que não ter a
  ferramenta.
- **Varredura de segurança e o que ela achou.** Enumeração de usuários
  expondo o login de quem administra, XML-RPC ligado, cabeçalhos HTTP
  ausentes, editor de arquivos do painel aberto. Tudo fechado por
  configuração, sem mudar uma linha do visual.
- **Deploy contínuo em hospedagem compartilhada.** Merge na `main` dispara
  GitHub Actions → SSH → `git pull` + `rsync`. Antes era zip e extração
  manual pelo painel da Hostinger.

---

## Passo 3 — Imagens

Texto puro funciona, mas imagem ajuda muito num post de projeto. Em ordem
de esforço:

**a) Uma imagem (o mais rápido).** Print da home em desktop, na proporção
1200 × 627 px. Evite print com a barra do navegador e com aba de
"localhost" aparecendo.

**b) Carrossel (o que rende mais).** O LinkedIn aceita **PDF** como
documento e transforma em carrossel, uma página por slide. Formato
quadrado, 1080 × 1080 px, 5 a 8 slides:

```
1. Capa: nome do projeto + uma linha do que é
2. Antes → depois (print do site antigo e do novo)
3. Figma ao lado do resultado em código
4. O painel /administrativo/ (a tela de Notícias é a mais clara)
5. Uma decisão técnica, com o trecho de código
6. O pipeline de deploy (merge → Actions → servidor)
7. Números
8. Fecho + link
```

**c) Vídeo curto.** 20–40 segundos navegando o site no celular. Dá o
trabalho de gravar e editar, mas mostra responsividade sem você precisar
afirmar que é responsivo.

**Em qualquer caso:** escreva o **texto alternativo** de cada imagem. O
LinkedIn tem o campo; quem usa leitor de tela depende dele — e num projeto
em que você cuidou de acessibilidade, deixar em branco é incoerente.

---

## Checklist antes de publicar

- [ ] Rodei `gerar-dados.sh` hoje e os números do texto batem com a saída
- [ ] As três primeiras linhas se sustentam sozinhas, sem o "ver mais"
- [ ] Toda decisão técnica tem o **porquê**, não só o **o quê**
- [ ] Zero "estou feliz em compartilhar", zero "revolucionário"
- [ ] Um link, e ele funciona
- [ ] Texto alternativo em todas as imagens
- [ ] Nada confidencial no print: IP de servidor, usuário de SSH, caminho
      de chave, e-mail de equipe, nome de arquivo de backup
- [ ] Li em voz alta uma vez (pega frase torta melhor que qualquer revisão
      silenciosa)
