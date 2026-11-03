# Briefing para o Cowork — publicação no LinkedIn do projeto IBDMar

> **Como usar:** abra o Cowork, anexe este arquivo e escreva apenas
> "execute o briefing deste arquivo". Tudo que o Cowork precisa saber está
> aqui dentro — ele não terá acesso ao repositório do projeto.

---

## Sua tarefa

Produzir uma publicação de LinkedIn que demonstre um projeto de
desenvolvimento web, mais o material visual que acompanha. Quem publica é
o desenvolvedor que construiu o projeto: ele escreve em primeira pessoa, é
iniciante em programação e este é o primeiro projeto que levou de ponta a
ponta — do design ao servidor.

### Entregáveis

1. **O texto da publicação**, em português do Brasil, entre 1.200 e 1.800
   caracteres. Uma versão final, não três alternativas.
2. **Um carrossel em PDF**, 1080 × 1080 px por página, 6 a 8 páginas,
   usando a identidade visual descrita na seção "Identidade visual".
3. **O texto alternativo de cada página do carrossel**, numerado, em lista
   separada e pronto para colar no campo de acessibilidade do LinkedIn.
4. **Um comentário para fixar** no próprio post, de 2 a 4 linhas, com um
   detalhe técnico que não caiba no texto principal.
5. **De 3 a 5 hashtags**, em linha própria no fim do texto.

Entregue tudo em um só arquivo de texto, mais o PDF do carrossel.

---

## O projeto

**O que é:** o site institucional do Instituto Brasileiro de Direito do Mar
(IBDMar | BILOS), uma instituição acadêmica brasileira de direito do mar.
Um tema WordPress construído do zero a partir de um design no Figma.

**O estado anterior:** o instituto tinha um site que a própria equipe não
conseguia atualizar sem chamar um programador. Houve antes uma tentativa de
reconstrução em Node.js/Express/MySQL que nunca saiu do modo demonstração e
foi descartada.

**O período:** setembro e outubro de 2026, cerca de seis semanas.

### As decisões técnicas, em ordem de força

Escolha **três** para o texto principal. Mais que isso dilui. Cada uma
deve aparecer no formato **restrição → escolha → porquê** — é esse formato
que mostra que o desenvolvedor decidiu, e não apenas executou.

1. **Painel próprio fora do `wp-admin`.** Em vez de entregar o painel
   padrão do WordPress e esperar que a equipe se adaptasse, foi construído
   um painel em `/administrativo/`, com uma tela por tipo de conteúdo,
   desenhado para quem não é técnico.

2. **Oito tipos de conteúdo, uma tela.** Diretoria, Conselho Fiscal, Apoios
   Permanentes, Memorial, Área de Atuação, Benefício do Associado, Portarias
   e Comunicados são estruturalmente quase idênticos. Em vez de duplicar
   oito conjuntos de arquivos quase iguais, uma única tela orientada por
   configuração atende todos os oito.

3. **A restrição do ACF virou arquitetura.** O plugin ACF, no plano
   gratuito, não tem *repeater fields* — e um evento precisa de galeria de
   fotos, documentos anexos e logos de parceiros. A solução foi usar Custom
   Post Types companheiros e anexos nativos do WordPress ligados por
   `post_parent`. Não depende de licença e usa o que o WordPress já oferece.

4. **Deploy contínuo em hospedagem compartilhada.** Antes: compactar em zip
   e extrair à mão pelo painel da Hostinger. Agora: um merge na branch
   `main` dispara GitHub Actions, que conecta por SSH e roda `git pull` +
   `rsync`. O deploy só começa se o lint de sintaxe passar em todos os
   arquivos PHP.

5. **Figma como fonte da verdade.** Os 61 tokens de cor e tipografia foram
   extraídos do arquivo do Figma por amostragem de pixel, não escolhidos
   "no olho", e vivem num arquivo CSS só deles.

6. **Quatro idiomas, com auditoria.** O site é publicado em português,
   inglês, espanhol e francês. O plugin de tradução não traduz nada
   sozinho — cada idioma é um conteúdo separado, ligado à mão. Então o tema
   ganhou uma tela que lista exatamente qual conteúdo ainda não tem versão
   traduzida.

7. **LGPD que responde certo.** As ferramentas de privacidade do WordPress
   só exportam o que o tema e os plugins *contam* a elas. Sem os ganchos
   registrados no tema, um pedido de dados pelo Art. 18 da LGPD responderia
   "é só o seu e-mail", quando havia CPF, telefone, mensagens do Fale
   Conosco, inscrição de newsletter e registro de consentimento guardados.
   Uma ferramenta que responde errado é pior que não ter ferramenta.

8. **Varredura de segurança e o que ela achou.** A enumeração de usuários do
   WordPress expunha o login de quem administra o site — nas contas criadas
   por e-mail, a página de autor é o próprio e-mail, e o login do site
   aceita e-mail. Também estavam abertos o XML-RPC e o editor de arquivos do
   painel, e faltavam cabeçalhos HTTP de segurança. Tudo fechado por
   configuração, sem alterar uma linha do visual.

### Os números (apurados em 15/10/2026)

Use-os como estão. Não arredonde para cima, não invente número que não
esteja nesta lista, e não some métricas para criar uma nova.

| Métrica | Valor |
|---|---|
| Período do tema WordPress | 09/2026 a 10/2026 |
| Commits | 143 |
| Pull requests mesclados | 39 |
| PHP (tema + plugin) | 17.496 linhas |
| CSS + JavaScript | 6.849 linhas |
| Templates na raiz do tema | 45 |
| Módulos de código em `inc/` | 29 |
| Custom Post Types | 12 |
| Taxonomias | 3 |
| Tokens de design vindos do Figma | 61 |
| Idiomas publicados | 4 (PT, EN, ES, FR) |
| Imagens servidas em WebP | 24 |

---

## Identidade visual (para o carrossel)

Cores, direto dos tokens do projeto:

| Uso | Cor |
|---|---|
| Azul-marinho da marca (fundo principal) | `#10283d` |
| Verde-petróleo secundário | `#145e6e` |
| Turquesa de destaque | `#3ab2b2` |
| Areia (fundo claro alternativo) | `#f5f1ea` |
| Texto sobre fundo claro | `#2b2f37` |
| Texto sobre fundo escuro | `#ffffff` |

Tipografia: **Montserrat** nos títulos e **Open Sans** no corpo. Se alguma
não estiver disponível, use uma sem serifa geométrica para título e uma
humanista para corpo — nunca duas fontes decorativas.

O assunto é direito do mar: o repertório visual é sóbrio e institucional.
Nada de ícone de foguete, de emoji de fogo, de gradiente neon.

**Você não tem as capturas de tela do site.** Monte o carrossel com as
cores, a tipografia e os textos, deixando um espaço claramente marcado onde
entra cada imagem, e devolva ao final uma lista do que precisa ser
fotografado (por exemplo: "página 4 — print da tela de Notícias do painel
`/administrativo/`"). Não gere imagem fictícia de interface, e não invente
como o site se parece.

---

## Regras de escrita

1. **As três primeiras linhas carregam o post.** O LinkedIn corta o texto e
   põe um "...ver mais"; quem não clicar lê só isso. Comece pelo problema
   concreto, nunca pelo autor.
2. **Uma ideia por parágrafo**, com linha em branco entre eles. Parágrafos
   de uma ou duas linhas.
3. **Toda decisão técnica traz o porquê.** "Usei Custom Post Types" não diz
   nada. "O ACF gratuito não tem repeater fields, então a galeria de um
   evento virou CPT companheiro ligado por `post_parent`" mostra uma
   decisão.
4. **Assuma o que não ficou pronto.** A única checagem automática do projeto
   é o lint de sintaxe do PHP; teste de lógica ainda é manual. Dizer isso
   soma credibilidade, não subtrai.
5. **Fecho com pergunta ou convite**, uma linha, que faça sentido para outros
   desenvolvedores — não "e você, o que acha?" genérico.

## O que não fazer

- **Nada de hype.** "Revolucionário", "game changer", "incrível jornada",
  "estou muito feliz em compartilhar" derrubam a credibilidade justamente de
  quem tem coisa concreta a mostrar.
- **Nada de emoji no corpo do texto.** No máximo uma seta (`→`) ou um
  marcador (`•`) para separar itens de lista.
- **Nada de número que não esteja na tabela acima.**
- **Nada de afirmação sobre o comportamento do algoritmo do LinkedIn**, nem
  no texto nem como justificativa de escolha.
- **Nada de linguagem de vaga.** Não é candidatura: é demonstração de
  trabalho.

## Cuidados obrigatórios

1. **O link.** O ambiente onde o site roda hoje é de *homologação*, não é o
   endereço público definitivo. **Não inclua nenhuma URL no texto.** Deixe
   no lugar um marcador `<LINK — confirmar com o autor>` e, na entrega,
   avise que o endereço precisa ser confirmado antes de publicar. Divulgar
   um ambiente de homologação como se fosse o site público é o tipo de
   detalhe que alguém nota.
2. **Nada de infraestrutura exposta.** Não mencione nem escreva em imagem:
   IP de servidor, nome de usuário de SSH, porta de SSH, caminho de chave
   privada, nome de arquivo de backup ou e-mail de pessoa da equipe. Pode
   citar "Hostinger", "GitHub Actions", "SSH" e "rsync" como tecnologias.
3. **Nome da instituição.** Escreva sempre "Instituto Brasileiro de Direito
   do Mar (IBDMar | BILOS)" na primeira menção, e "IBDMar" depois.
4. **Não atribua à instituição** opinião, meta ou declaração que não esteja
   neste briefing. O post é sobre o trabalho técnico, não sobre o instituto.

---

## Como entregar

Ao final, antes dos entregáveis, escreva em três linhas: qual das decisões
técnicas você escolheu para o texto principal, e por que essas três. Se
alguma informação deste briefing não bastou para decidir algo, diga qual —
não preencha a lacuna com suposição.
