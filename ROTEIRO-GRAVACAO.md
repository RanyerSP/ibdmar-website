# Roteiro de gravação — site IBDMar | BILOS (homolog)

Guia para gravar, em vídeo, **todas as funcionalidades** do site. Cobre o que
mostrar, em que ordem, com qual conta e o que dizer em cada tela.

Ambiente: **https://homolog.ibdmar.org** (nunca o `ibdmar.org`, que ainda é o
site antigo em Drupal).

São 11 blocos. Dá para gravar um vídeo por bloco (recomendado — é mais fácil
regravar um pedaço) ou tudo seguido, usando os blocos como capítulos.

---

## Parte 1 — Antes de gravar

### 1.1 Criar as contas de demonstração

As contas não existem ainda: são criadas por um comando, de uma vez. Não
precisa de senha de servidor nem de linha de comando.

1. Abrir https://github.com/RanyerSP/ibdmar-website/actions
2. Na coluna da esquerda, clicar em **Manutenção homolog**
3. Botão **Run workflow** (à direita)
4. Em "O que rodar", escolher **`usuarios-demo`**
5. **Primeiro sem marcar "Gravar de verdade"** — é a simulação: ela lista o
   que seria criado, sem mexer em nada. Confira a lista.
6. Rodar de novo, agora **com "Gravar de verdade" marcado**.
7. Abrir a execução e ler o resumo (ou o log do passo "Rodar no servidor"). No
   fim aparece um bloco assim:

   ```
   ================ SENHA ================
   Senha das 7 contas: Ab3xK9mQ7pLz2R
   ```

   **Anote essa senha.** Ela é sorteada a cada execução e é a mesma para todas
   as contas — é o que você vai digitar em todos os logins do vídeo.

> Se rodar o comando outra vez, a senha muda. Rode uma vez só, no dia da
> gravação.

### 1.2 As contas

Login em https://homolog.ibdmar.org/entrar/ (associados) e em
https://homolog.ibdmar.org/administrativo/ (equipe). A senha é a mesma para
todas.

| Login | Papel | Serve para mostrar |
|---|---|---|
| `demo.editor` | Editor | O Painel Administrativo inteiro |
| `demo.colaborador` | Colaborador | Que o painel **recusa** quem não é equipe |
| `demo.ativa` | Associado | Minha Área com selo **Ativa** |
| `demo.analise` | Associado | Minha Área com selo **Em análise** |
| `demo.pendente` | Associado | Minha Área com selo **Pendente** |
| `demo.inativa` | Associado | Minha Área com selo **Inativa** |
| `demo.estrangeira` | Associado | Associada sem CPF (nacionalidade "Outra") |

Além dessas, use **sua conta de Administrador** para o bloco 10 (wp-admin).

Os e-mails das contas são `demo.algo@example.com` — um domínio que não existe
de propósito, para nenhum e-mail do site cair na caixa de alguém por engano.
Em troca, **o fluxo de e-mail não funciona com elas**: para gravar a
confirmação de cadastro e o "Esqueci a senha" (bloco 5), use um **e-mail seu
de verdade**.

### 1.3 Preparar o navegador

- **Janela em 1920×1080**, zoom em 100% (`Ctrl+0`). Se a letra ficar pequena
  no vídeo, use 110% e mantenha o mesmo zoom em todas as gravações.
- Esconder a barra de favoritos (`Ctrl+Shift+B`) e abas pessoais.
- **Uma janela anônima limpa** para o bloco 1: o banner de cookies só aparece
  para quem nunca o aceitou, e é a primeira coisa a mostrar.
- Deixe aberto, numa aba separada, um PDF e 3 ou 4 fotos pequenas — você vai
  precisar deles nos blocos 7 a 9 (envios de arquivo).

### 1.4 Dois limites do site que podem atrapalhar a gravação

Ambos são proteções reais, não defeitos — mas é bom saber antes:

- **Login:** 5 tentativas erradas na mesma conta bloqueiam ela por 15 minutos
  (e 20 erros do mesmo computador bloqueiam todos os logins por 15 minutos).
  Se for gravar "senha errada", grave **por último** no bloco 11, e use uma
  conta que você não vá mais precisar.
- **Fale Conosco:** 5 mensagens por hora, por computador. Dá para gravar o
  envio umas poucas vezes, não dez.

---

## Parte 2 — O roteiro

Legenda: **[mostrar]** = o que aparece na tela · **[dizer]** = a narração ·
**[por quê]** = o motivo técnico, se você quiser explicar.

---

### Bloco 1 — Primeiro acesso e a home (≈6 min) · sem login

| # | Passo |
|---|---|
| 1 | **[mostrar]** Abrir `https://homolog.ibdmar.org/` em janela anônima. **[dizer]** "Esta é a home do novo site." |
| 2 | **[mostrar]** O **banner de cookies** no rodapé da tela. Ler os links (Política de Privacidade / Termos de Uso) e clicar em aceitar. **[dizer]** "O site pede o consentimento antes de guardar qualquer cookie que não seja essencial." |
| 3 | **[mostrar]** A faixa de cima: nome do Instituto, **seletor de idioma** (PT/EN/ES/FR) e o botão de área do associado. |
| 4 | **[mostrar]** Passar o mouse pelo **menu principal** abrindo cada submenu: Instituto, Notícias (8 categorias), Publicações, Eventos, Associados. **[dizer]** "Todo o menu é editável." |
| 5 | **[mostrar]** Rolar a home devagar: **hero**, **últimas notícias**, **Podcast Ao Mar!**, **vídeos do canal**. |
| 6 | **[mostrar]** O **rodapé**: o formulário da **IBDMAR à Proa**, a newsletter (nome, e-mail, aceite da Política), endereço com link do Google Maps, redes sociais, links legais e **Preferências de cookies (LGPD)**. |
| 7 | **[mostrar]** Assinar a newsletter **com um e-mail seu de verdade** e mostrar o aviso na tela. Abrir a caixa de entrada, clicar no link do e-mail e, na página que abre, clicar em **Confirmar inscrição**. **[dizer]** "A inscrição só vale depois de confirmada no e-mail, e ainda com um clique no botão — o link sozinho não inscreve ninguém. Assim ninguém inscreve o endereço de outra pessoa." (A lista fica no painel; bloco 10.) |
| 8 | **[mostrar]** Apertar `F12` → ícone de celular (ou simplesmente estreitar a janela) e rolar a home. **[dizer]** "O site inteiro foi feito para o celular também." Mostrar o menu sanduíche abrindo. |
| 9 | **[mostrar]** **Navegar só pelo teclado.** Clicar na barra de endereço e apertar `Tab` várias vezes: a **moldura de foco** aparece em cada link e botão. Ao chegar num item do menu com submenu, ele **abre sozinho**; `Shift+Tab` a partir do item seguinte **entra no submenu pelo último link**. **[dizer]** "Quem não usa mouse — por deficiência motora ou por preferência — navega o site inteiro pelo teclado." **[por quê]** O submenu abre pelo foco só quando o foco veio do teclado: no mouse, abrir ao passar por cima seria irritante. |

---

### Bloco 2 — Instituto e documentos oficiais (≈5 min) · sem login

| # | Passo |
|---|---|
| 1 | **[mostrar]** Menu **Instituto → Quem Somos**. Rolar pelas seções: Quem Somos, História e Missão, Áreas de Atuação. |
| 2 | **[mostrar]** Seção **Diretoria e Membros**: os cartões com foto, cargo e link do Lattes. Depois **Conselho Fiscal** e **Apoios Permanentes**. **[dizer]** "Cada pessoa aqui é um cadastro que a equipe edita no painel." |
| 3 | **[mostrar]** Seção **Fale Conosco**: o **mapa** com o endereço e o cartão de contato. |
| 4 | **[mostrar]** Preencher o formulário do Fale Conosco (nome, e-mail, assunto, mensagem) e enviar. Mostrar a mensagem de "enviada". **[dizer]** "Essa mensagem chega por e-mail para o Instituto e também fica guardada no painel, com aviso de 'não respondida'." (Bloco 9.) |
| 5 | **[mostrar]** Menu **Instituto → Parceiros**. |
| 6 | **[mostrar]** Menu **Instituto → Estatuto, Portarias e Comunicados**: o Estatuto com botão **Baixar PDF** e o visualizador embutido; abaixo, a lista única de **Portarias e Comunicados** ordenada por data. Abrir um PDF. |
| 7 | **[mostrar]** Menu **Instituto → Marotta Rangel Memorial** e depois **Fábio Hazin Memorial**. |

---

### Bloco 3 — Conteúdo: notícias, publicações, podcast, eventos, rede (≈7 min) · sem login

| # | Passo |
|---|---|
| 1 | **[mostrar]** `/noticias/` — a listagem com os cartões. |
| 2 | **[mostrar]** Filtrar por categoria pelo submenu: **Radar Acadêmico**, depois **Panorama Internacional**. **[dizer]** "São 8 editorias; o endereço filtrado pode ser compartilhado." |
| 3 | **[mostrar]** Abrir uma notícia: título, data, imagem, texto, e a volta para a listagem. |
| 4 | **[mostrar]** Abrir o menu **Publicações**: ele vem em dois grupos — **Para ler** (Livros, Revista LACJLOS) e **Para ver e ouvir** (Podcast Ao Mar!, Vídeos). **[dizer]** "A Revista é marcada como site externo, para ninguém clicar sem querer." |
| 5 | **[mostrar]** **Publicações → Livros** (`/livros/`): a estante, com capa e link de cada obra. Abrir uma. |
| 6 | **[mostrar]** **Publicações → Podcast Ao Mar!** (`/podcast/`): os episódios, cada um com os botões **Spotify** e **YouTube**. Clicar no do Spotify e deixar abrir. **[por quê]** O site não toca o episódio: quem toca é o Spotify, e os botões levam direto para lá. |
| 7 | **[mostrar]** **Publicações → Vídeos** (`/videos/`): o acervo do canal no YouTube, com as miniaturas. Clicar num vídeo e deixar abrir no YouTube. **[por quê]** As miniaturas são cópias guardadas no próprio site — nenhuma imagem vem de um servidor do Google antes do aceite de cookies. |
| 8 | **[mostrar]** **Publicações → Revista LACJLOS**. **[dizer]** "Esse é um link externo, para o periódico." |
| 9 | **[mostrar]** Menu **Eventos → Congressos**: a lista de congressos. |
| 10 | **[mostrar]** Abrir um congresso: a faixa com **quando** e **onde** (e o botão de inscrição, se houver), o **texto do evento**, a **galeria de fotos** (clicar numa foto), os **documentos do evento** (abrir um) e as **Colaborações Temporárias**. |
| 11 | **[mostrar]** Abrir `/rede/` direto no endereço. **[dizer]** "A Rede Internacional: as instituições parceiras de fora. A página está pronta; o link no menu entra quando o Instituto decidir publicá-la." |

---

### Bloco 4 — Quatro idiomas e tradução automática (≈4 min) · sem login

| # | Passo |
|---|---|
| 1 | **[mostrar]** Na home, clicar em **EN** no seletor de idioma. Mostrar o menu, os botões e o rodapé em inglês. |
| 2 | **[mostrar]** Abrir uma notícia em inglês. **[dizer]** "O texto foi traduzido automaticamente quando a notícia foi publicada em português." |
| 3 | **[mostrar]** Trocar para **ES** e para **FR**, nas mesmas telas. |
| 4 | **[mostrar]** Voltar para **PT**. **[dizer]** "Quem edita escreve só em português: o site traduz sozinho para os outros três idiomas, e refaz a tradução quando o original muda." **[por quê]** As traduções ficam ligadas ao original; se o texto em português é editado, a tradução é refeita. |
| 5 | **[mostrar]** (Opcional, se quiser mostrar o controle) Com sua conta de Administrador: **wp-admin → Ferramentas → Auditoria de Tradução**, que lista o que ainda falta traduzir, e **Ferramentas → Log de Tradução IBDMar**. |

---

### Bloco 5 — Virar associado: cadastro, confirmação e senha (≈7 min)

Este bloco usa **um e-mail seu de verdade** (as contas `demo.` não recebem
e-mail). Deixe a caixa de entrada aberta em outra aba.

> **O cadastro não pede senha.** Desde 21/10 a conta nasce com uma senha
> aleatória que ninguém conhece, e a pessoa cria a dela ao abrir o link do
> e-mail. Antes, quem cadastrasse o e-mail de outra pessoa escolhia a senha e
> entrava na conta dela. Vale explicar isso no vídeo: é a parte menos óbvia e
> a mais importante do fluxo.

| # | Passo |
|---|---|
| 1 | **[mostrar]** Menu **Associados → Benefícios e Associação** (`/associados/`): o que o associado ganha e o botão de cadastro. |
| 2 | **[mostrar]** `/cadastro/`: o formulário. Preencher nome, seu e-mail de verdade, telefone. **[dizer]** "Repare que não há campo de senha — já volto nisso." |
| 3 | **[mostrar]** A pergunta de **nacionalidade**. Marcar **Brasileira** → o campo de CPF aparece e fica obrigatório. Marcar **Outra** → o campo **some**. Voltar para Brasileira. **[dizer]** "O CPF é obrigatório só para brasileiros." |
| 4 | **[mostrar]** **O campo de CPF só aceita número, e se formata sozinho.** Digitar `52998224725` devagar: os pontos e o traço aparecem conforme se digita, virando `529.982.247-25`. Tentar digitar letras: não entram. Tentar o 12º dígito: não entra. Colar um CPF já com pontuação: fica igual. **[dizer]** "Não dá para errar o formato: o campo aceita só número e põe a pontuação no lugar certo." |
| 5 | **[mostrar]** O mesmo no **telefone**: digitar `31992131762` e ver virar `(31) 99213-1762`. **[dizer]** "E para quem é de fora do Brasil, começar com `+` mantém o número internacional como está." |
| 6 | **[mostrar]** Apagar um dígito (ficar com 10) e tentar enviar: o navegador cobra na hora, embaixo do campo. Depois digitar 11 números **inválidos** (ex.: `12345678901`) e enviar: aí o **servidor** recusa. **[dizer]** "O formato o navegador cobra; se os dígitos verificadores não fecham, quem recusa é o servidor. É de propósito que sejam duas camadas: a do navegador dá para desligar, a do servidor não." |
| 7 | **[mostrar]** Tentar enviar **sem marcar o aceite** da Política e dos Termos: o navegador barra. **[dizer]** "E o aceite fica registrado, com a versão do texto que a pessoa aceitou — é o que a LGPD exige." |
| 8 | **[mostrar]** Agora preencher tudo certo e criar a conta. A tela avisa que um link vai chegar por e-mail. |
| 9 | **[mostrar]** A caixa de entrada: o e-mail **"Confirme seu e-mail — IBDMAR"**. Clicar no link. Ele abre a tela **"Criar sua senha"**, com o aviso verde "E-mail confirmado!". |
| 10 | **[mostrar]** **O campo de senha cobra a regra.** Digitar `123` → o campo recusa (mínimo de 8). Digitar `12345678` (só números) → recusa. Digitar `abcdefgh` (só letras) → recusa. Digitar `senha123` → aceita. **[dizer]** "Mínimo de 8 caracteres, com pelo menos uma letra e um número — e a regra está escrita embaixo do campo, antes de a pessoa errar." |
| 11 | **[mostrar]** Digitar uma confirmação **diferente**: o aviso "As senhas não coincidem" aparece na hora, sem recarregar a página. Corrigir e clicar em **Criar senha**. |
| 12 | **[mostrar]** Entrar com a conta nova. Vai cair na **Minha Área**, com o selo **Em análise**. **[dizer]** "Ninguém é aprovado automaticamente: fica em análise até a equipe conferir." |
| 13 | **[mostrar]** Sair. Em `/entrar/`, clicar em **Esqueci minha senha**, pedir com o mesmo e-mail, abrir o e-mail que chega e definir outra senha. **[dizer]** "A troca acontece com a cara do site, não na tela padrão do WordPress — e a mesma tela de antes, agora dizendo 'Definir nova senha'." |
| 14 | **[mostrar]** Entrar de novo com a senha nova, e apontar a caixa **"Lembrar de mim"** (desmarcada por padrão). **[por quê]** Trocar a senha derruba todas as sessões abertas da conta — inclusive um "Lembrar de mim" de 14 dias em outro computador. |

### Bloco 6 — Minha Área: os 4 estados e os direitos de LGPD (≈6 min)

Aqui as contas `demo.` fazem o trabalho. Entre e saia em
`https://homolog.ibdmar.org/entrar/`.

| # | Passo |
|---|---|
| 1 | **[mostrar]** Entrar com **`demo.ativa`**. A Minha Área: nome, **"Associado desde"** e número, **"Anuidade válida até"**, selo verde **Ativa**, e a grade com E-mail, CPF, Telefone e Categoria. |
| 2 | **[mostrar]** Sair, entrar com **`demo.pendente`** → selo **Pendente** e a anuidade vencida no mês passado. |
| 3 | **[mostrar]** Sair, entrar com **`demo.analise`** → selo **Em análise**, sem número e sem anuidade (é como fica logo depois do cadastro). |
| 4 | **[mostrar]** Sair, entrar com **`demo.inativa`** → selo **Inativa**. |
| 5 | **[mostrar]** Sair, entrar com **`demo.estrangeira`** → CPF aparece como **"—"**, e a categoria é **Colaboradora**. |
| 6 | **[mostrar]** Voltar para **`demo.ativa`** e descer até **"Meus dados e privacidade"**. |
| 7 | **[mostrar]** Corrigir o **telefone** e salvar: a mensagem de confirmação e o número novo na grade acima. **[dizer]** "Nome, CPF e e-mail não se mudam aqui de propósito: identificam a pessoa perante o Instituto." |
| 8 | **[mostrar]** Clicar em **Baixar meus dados** e abrir o arquivo baixado. **[dizer]** "Tudo o que o site guarda sobre ela: cadastro, CPF, telefone, mensagens do Fale Conosco, newsletter e o registro de consentimento. É o Art. 18 da LGPD." |
| 9 | **[mostrar]** Clicar em **Solicitar exclusão dos meus dados** e confirmar. **[dizer]** "O pedido vai para a equipe, que apaga pelas ferramentas do WordPress — não é um botão que apaga tudo na hora sem rastro." |
| 10 | **[mostrar]** **Sair da conta**. |

---

### Bloco 7 — Painel Administrativo: visão geral e Notícias (≈10 min) · `demo.editor`

| # | Passo |
|---|---|
| 1 | **[mostrar]** Abrir `https://homolog.ibdmar.org/administrativo/noticias/` **sem estar logado**: o site manda para o login do painel. Entrar com **`demo.editor`** e mostrar que ele volta **para a tela de Notícias**, não para o início. **[dizer]** "O painel guarda onde você queria ir." |
| 2 | **[mostrar]** O **Dashboard**: os números e o aviso de **mensagens sem resposta** (a que você mandou no bloco 2 está aí). Clicar no aviso. |
| 3 | **[mostrar]** O **menu lateral** inteiro, item por item: Dashboard, Notícias, Publicações, Podcast, Eventos, Associados, Rede Internacional, Institucional, Mensagens de Contato, Newsletter, Mídia, Usuários, Configurações, Sair. **[dizer]** "Um painel próprio, em português, só com o que o Instituto usa — não a tela padrão do WordPress." **[por quê]** O **Sair** devolve para a página inicial do site, não para a tela de login do painel. |
| 4 | **[mostrar]** Estreitar a janela: o menu **recolhe** e mostra o nome da seção atual. **[dizer]** "O painel funciona no celular." Voltar ao tamanho normal. |
| 5 | **[mostrar]** **Notícias**: a listagem, com **busca** por título, **filtro por categoria** e as colunas Status, **Traduções** e Data. **[dizer]** "Cada linha é uma notícia, não um idioma — os selos ao lado mostram em quais dos quatro ela já está, e clicar num selo abre aquela versão." |
| 5b | **[mostrar]** O seletor de idioma da barra: trocar para **Só o que falta traduzir**, depois **Só em inglês**, e voltar para **Uma linha por publicação**. **[por quê]** Cada idioma é um conteúdo separado por dentro; a listagem junta tudo numa linha só para não repetir a mesma notícia quatro vezes. |
| 6 | **[mostrar]** **Nova notícia**: preencher título, resumo, escolher a **categoria**, enviar a **imagem destacada** e escrever o texto. **Salvar como rascunho**. |
| 7 | **[mostrar]** Reabrir, mudar algo e **publicar**. Abrir a notícia no site, em outra aba. **[dizer]** "Publicou, está no ar — e a tradução para inglês, espanhol e francês entra na fila automaticamente." |
| 8 | **[mostrar]** Na listagem, a coluna **Traduções** da notícia nova: só o selo **PT** aceso. Clicar em **Traduzir agora** e mostrar os outros três acendendo. Clicar no selo **EN** para abrir a tradução — e mostrar o aviso, na coluna da direita do formulário, de que aquela versão não é o original. **[dizer]** "Dá para esperar a fila automática ou pedir a tradução na hora. E a tradução se abre por aqui, mas quem se edita é sempre o português." |
| 9 | **[mostrar]** Abrir a notícia no site em **EN** pelo seletor de idioma. |
| 10 | **[mostrar]** **O rascunho que não se perde.** Abrir **+ Nova Notícia**, escrever bastante coisa e, **sem salvar**, clicar em "← Voltar". O navegador avisa. Confirmar a saída, e abrir **+ Nova Notícia** de novo: aparece uma faixa oferecendo **restaurar** o que foi digitado. Restaurar. **[dizer]** "Nada do que foi digitado se perde — nem se a pessoa sair sem salvar, nem se a sessão expirar." **[por quê]** O rascunho fica no navegador de quem digitou, não no servidor: assim o texto nunca sai da máquina dela. |
| 11 | **[mostrar]** Voltar ao painel e, na linha da notícia de teste, clicar em **Excluir**: o pedido de confirmação diz que as traduções vão junto, e tudo vai para a lixeira. **[dizer]** "Excluir move para a lixeira — nada é perdido por um clique errado — e leva as quatro versões, para nenhuma ficar no ar sozinha." |

---

### Bloco 8 — Painel: Publicações, Podcast e Eventos (≈8 min) · `demo.editor`

| # | Passo |
|---|---|
| 1 | **[mostrar]** **Publicações**: a listagem. Criar um livro — título, autor, **capa**, descrição, tipo e link — e salvar. Abrir `/livros/` no site e mostrar a capa nova. Depois excluir. |
| 2 | **[mostrar]** **Podcast Ao Mar!**: criar um episódio com **link do Spotify** e capa, salvar, e mostrar em `/podcast/`. Depois excluir. |
| 3 | **[mostrar]** **Eventos**: a listagem. Criar um congresso: título, data, local, descrição e imagem. Salvar. |
| 4 | **[mostrar]** Reabrir o congresso e, dentro dele, as três listas: **Galeria** (enviar 3 fotos), **Documentos** (enviar um PDF) e **Colaborações** (adicionar um parceiro com logo). **[dizer]** "São três listas que crescem sozinhas, dentro do próprio evento." |
| 5 | **[mostrar]** Abrir o congresso no site: a faixa com **quando** e **onde**, o **texto do evento**, e abaixo a galeria, os documentos e as colaborações. |
| 6 | **[mostrar]** Voltar ao painel e excluir o congresso de teste. |

---

### Bloco 9 — Painel: Associados, Rede, Institucional e Mensagens (≈8 min) · `demo.editor`

| # | Passo |
|---|---|
| 1 | **[mostrar]** **Associados**: a listagem com nome, categoria, situação. As contas `demo.` estão todas aí. |
| 2 | **[mostrar]** Abrir **`Demo Associado Em Análise`**: preencher **categoria**, **número do associado**, **"associado desde"** e **"anuidade válida até"**, mudar o status de pagamento para **Adimplente** e **aprovar** (publicar). **[dizer]** "É isso que a equipe faz quando alguém se cadastra." |
| 3 | **[mostrar]** Enviar um PDF no campo **Comprovante** e salvar. |
| 4 | **[mostrar]** Digitar um **CPF inválido** e salvar: o painel recusa. Corrigir. |
| 5 | **[mostrar]** Em outra aba (ou janela anônima), entrar com **`demo.analise`**: a Minha Área agora mostra **Ativa**, com o número e a anuidade, e o botão **Baixar comprovante**. Clicar e baixar. **[dizer]** "Fecha o ciclo: o que a equipe preencheu aparece para o associado." |
| 6 | **[mostrar]** **Rede Internacional**: criar uma instituição (nome, país, logo, link), salvar, mostrar em `/rede/`, excluir. |
| 7 | **[mostrar]** **Institucional**: o seletor com os **9 cadastros** — Diretoria, Conselho Fiscal, Apoios Permanentes, Memoriais, Áreas de Atuação, Benefícios de Associado, Portarias, Comunicados, Parceiros. **[dizer]** "Nove tipos de conteúdo numa tela só, porque todos têm a mesma cara: uma lista e um formulário." |
| 8 | **[mostrar]** Em **Diretoria**: adicionar uma pessoa (nome, cargo, foto, Lattes), salvar, mostrar em `/instituto/#diretoria`, excluir. |
| 9 | **[mostrar]** Em **Portarias**: adicionar uma portaria com número, data e **PDF assinado**, salvar, mostrar em `/estatuto/`, excluir. |
| 10 | **[mostrar]** **Mensagens de Contato**: a lista, com as não respondidas marcadas. Abrir a sua do bloco 2: nome, e-mail, assunto, texto, data. Marcar como respondida. **[dizer]** "O aviso no Dashboard existe para nenhuma mensagem ficar esquecida." |

---

### Bloco 10 — wp-admin: o que fica fora do painel (≈5 min) · **sua conta de Administrador**

Saia da conta `demo.editor` antes.

| # | Passo |
|---|---|
| 1 | **[mostrar]** No menu lateral do painel, **Newsletter** → abre o wp-admin com a lista de assinantes. A sua assinatura do bloco 1 está lá. |
| 2 | **[mostrar]** **Mídia**: a biblioteca com tudo o que foi enviado. |
| 3 | **[mostrar]** **Usuários**: a lista e os papéis (Administrador, Editor, Colaborador, Assinante). **[dizer]** "Associado é 'Assinante': a conta mais limitada do WordPress." |
| 4 | **[mostrar]** **Configurações → Geral**: título do site, idioma, fuso horário (São Paulo). |
| 5 | **[mostrar]** **Ferramentas → Privacidade**: **Exportar dados pessoais** e **Apagar dados pessoais**. Rodar uma exportação por e-mail. **[dizer]** "É por aqui que a equipe atende o pedido de exclusão que o associado mandou no bloco 6." |
| 6 | **[mostrar]** **Ferramentas → Auditoria de Tradução** e **Log de Tradução IBDMar**. |
| 7 | **[mostrar]** **Aparência → Editor de arquivos**: não existe. **[dizer]** "Desligado de propósito: ninguém edita o código do site pelo navegador." |

---

### Bloco 11 — Segurança e permissões (≈8 min)

O bloco mais importante para quem contratou o site, e o último de propósito:
alguns passos deixam contas bloqueadas por 15 minutos.

| # | Passo |
|---|---|
| 1 | **[mostrar]** Entrar com **`demo.colaborador`** e abrir `/administrativo/painel/`: o painel **recusa** e devolve para o login. **[dizer]** "Só Editor e Administrador usam o painel. Antes bastava poder escrever, e com isso um colaborador via CPF e telefone de associados." |
| 2 | **[mostrar]** Entrar com **`demo.ativa`** e abrir `/wp-admin/`: o associado é mandado para a **Minha Área**. Mostrar também que **não há a barra preta do WordPress** no topo do site. **[dizer]** "O associado nunca entra na administração." |
| 3 | **[mostrar]** Em janela anônima, abrir `https://homolog.ibdmar.org/wp-json/wp/v2/users`: não lista ninguém. **[dizer]** "Antes essa lista entregava o login de quem administra o site." |
| 4 | **[mostrar]** Abrir `https://homolog.ibdmar.org/?author=1`: não leva a uma página de autor. |
| 5 | **[mostrar]** **O comprovante protegido.** Logado como `demo.analise`, clicar em **Baixar comprovante** e copiar o endereço do link (`/?ibdmar_comprovante=...`). Abrir esse endereço **em janela anônima**: é recusado. **[dizer]** "O arquivo fica numa pasta fechada e só o dono dele, ou a equipe, consegue baixar. É um documento financeiro com nome e valor de uma pessoa." |
| 6 | **[mostrar]** Em `/livros/`, abrir um livro e reparar que o link do PDF não é o endereço do arquivo, e sim um download que passa pelo site. **[dizer]** "Os PDFs dos livros saíram do caminho público de uploads pelo mesmo motivo do comprovante: endereço de upload é fácil de adivinhar." |
| 7 | **[mostrar]** Abrir `https://homolog.ibdmar.org/wp-sitemap.xml`: a Minha Área, o painel e as telas de senha **não** estão lá. **[dizer]** "Páginas privadas ficam fora do Google." |
| 8 | **[mostrar]** Abrir um endereço que não existe, tipo `https://homolog.ibdmar.org/pagina-que-nao-existe/`: a **página 404 do site**, com a cara do site e caminhos de volta — não a tela branca padrão do WordPress. |
| 9 | **[mostrar]** **Por último.** Em `/entrar/`, errar a senha de `demo.inativa` **5 vezes**: na quinta, o site bloqueia a conta por 15 minutos. **[dizer]** "É o que impede alguém de ficar testando senhas até acertar." |

---

## Parte 3 — Depois de gravar

### 3.1 Apagar as contas de demonstração

Importante: elas têm senha conhecida e a senha ficou escrita no log do GitHub.

1. Actions → **Manutenção homolog** → **Run workflow**
2. Comando **`usuarios-demo-remover`**, **com "Gravar de verdade" marcado**
3. O log confirma quantas contas foram apagadas. Os cadastros de associado vão
   para a lixeira (wp-admin → Associados → Lixeira), caso você queira conferir
   algo antes de apagar de vez.

### 3.2 Limpar o que a gravação criou

- Notícia, livro, episódio, congresso, portaria e membro de teste: já excluídos
  nos próprios blocos. Confira a **Lixeira** de cada seção.
- Mensagens do Fale Conosco e assinaturas de newsletter de teste: apagar em
  Mensagens de Contato e em Newsletter.
- A conta criada no bloco 5 com seu e-mail de verdade: apagar em
  wp-admin → Usuários.

### 3.3 Checklist — tudo foi gravado?

- [ ] Banner de cookies, home, celular, navegação por teclado
- [ ] Newsletter: assinatura + confirmação no e-mail + botão
- [ ] Instituto, diretoria, mapa, Fale Conosco, parceiros, estatuto, memoriais
- [ ] Notícias (listagem, 2 filtros, notícia aberta)
- [ ] Livros, podcast, LACJLOS
- [ ] Congressos: lista, evento aberto, galeria, documentos, colaborações
- [ ] Rede Internacional
- [ ] Os 4 idiomas
- [ ] Cadastro: nacionalidade, CPF só com número, CPF inválido, aceite
- [ ] Confirmação por e-mail e criação da primeira senha (regra cobrada no campo)
- [ ] Esqueci a senha, ponta a ponta
- [ ] Minha Área nos 4 estados + sem CPF
- [ ] LGPD: corrigir telefone, baixar meus dados, pedir exclusão
- [ ] Painel: login com destino guardado, dashboard, menu, celular
- [ ] Painel: criar/editar/publicar/traduzir agora/excluir notícia
- [ ] Painel: rascunho local restaurado depois de sair sem salvar
- [ ] Painel: publicação, podcast, evento (galeria, documentos, colaborações)
- [ ] Painel: aprovar associado, comprovante, CPF recusado, ciclo fechando na Minha Área
- [ ] Painel: rede, institucional (diretoria e portaria), mensagens
- [ ] wp-admin: newsletter, mídia, usuários, configurações, privacidade, auditoria
- [ ] Segurança: colaborador barrado, associado fora do wp-admin, API de usuários, comprovante protegido, PDF de livro protegido, sitemap, 404, limite de tentativas

---

## Anexo — endereços usados

| Tela | Endereço |
|---|---|
| Home | `/` |
| Instituto | `/instituto/` (âncoras `#quem-somos`, `#historia-missao`, `#diretoria`, `#conselho-fiscal`, `#fale-conosco`) |
| Parceiros | `/parceiros/` |
| Estatuto, Portarias e Comunicados | `/estatuto/` |
| Memoriais | `/memorial/marotta-rangel-memorial/` · `/memorial/fabio-hazin-memorial/` |
| Política de Privacidade · Termos de Uso | `/politica-de-privacidade/` · `/termos-de-uso/` |
| Notícias | `/noticias/` |
| Livros | `/livros/` |
| Podcast | `/podcast/` |
| Congressos | pelo menu **Eventos → Congressos** |
| Rede Internacional | `/rede/` |
| Associados (benefícios) | `/associados/` |
| Cadastro | `/cadastro/` |
| Login do associado | `/entrar/` |
| Esqueci a senha | `/esqueci-senha/` (link "Esqueci minha senha" em `/entrar/`) |
| Criar/trocar senha | `/nova-senha/` (só pelo link que chega por e-mail) |
| Minha Área | `/minha-area/` |
| Login do painel | `/administrativo/` |
| Dashboard do painel | `/administrativo/painel/` |
| Seções do painel | `/administrativo/noticias/` · `/publicacoes/` · `/podcast/` · `/eventos/` · `/associados/` · `/rede/` · `/institucional/` · `/mensagens/` |
| wp-admin | `/wp-admin/` |

---

## Anexo — como as contas de demonstração funcionam

Para quem for manter isso depois.

O comando é `wp ibdmar demo usuarios`, definido em
`wp-content/mu-plugins/ibdmar-cpts.php` (seção "USUÁRIOS DE DEMONSTRAÇÃO"). O
que ele faz:

1. **Confere o ambiente.** Só roda se o endereço do site tiver `homolog` ou
   `.local`. Contas com senha conhecida no site de verdade seriam uma porta de
   entrada.
2. **Cria uma conta WP por entrada da lista** `ibdmar_demo_contas()`, com o
   papel indicado, e marca o e-mail como já confirmado — senão o login ficaria
   esperando o clique num e-mail que nunca chega (o domínio `example.com` não
   existe).
3. **Cria o cadastro de associado** (`associado`) vinculado à conta, com CPF
   válido de verdade (os dígitos verificadores são calculados, não inventados),
   categoria, número, datas e status de pagamento — a combinação de
   `post_status` + status de pagamento é o que decide o selo na Minha Área.
4. **Sorteia uma senha** de 14 letras e números, igual para todas as contas, e
   a imprime uma vez.

Rodar duas vezes não duplica nada: cada conta é achada pelo login e cada
cadastro pela conta vinculada. O `--remover` só apaga conta que esteja na
lista **e** tenha a marca `ibdmar_conta_demo`, para nunca apagar uma conta de
verdade por acidente; e o conteúdo publicado pela conta é transferido, não
apagado junto.

Para mudar as contas (outro papel, outro estado, uma conta a mais), é só
editar `ibdmar_demo_contas()` — é uma lista, e o resto do comando se ajusta.
