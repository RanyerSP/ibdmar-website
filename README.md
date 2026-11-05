# IBDMar | BILOS — Tema WordPress

Tema WordPress do site institucional do **Instituto Brasileiro de Direito do
Mar (IBDMar | BILOS)**, construído a partir do design no Figma. Este repositório
substitui a tentativa anterior (frontend estático + backend Node.js/Express/MySQL,
que nunca saiu do modo demonstração) por um tema WordPress real, consumindo
Custom Post Types (CPTs) via ACF.

> O histórico anterior deste repositório (site em Node.js/Express/MySQL, nunca
> colocado em produção) continua disponível nos commits anteriores a este README,
> só não reflete mais o estado atual do projeto.

## O que este repositório contém

O tema, em `wp-content/themes/ibdmar/`, e o mu-plugin `ibdmar-cpts.php`, em
`wp-content/mu-plugins/` (define os CPTs e os grupos de campos ACF —
Notícias, Eventos, Publicações/Podcast, Associados, Rede, Diretoria, Conselho
Fiscal, Portarias, Comunicados, etc.) — versionado a partir de 2026-08-31
(commit `743c4b9`, PR #2). Antes disso ele só existia direto no servidor, sem
histórico; qualquer edição de schema feita fora do repo (direto no arquivo do
Hostinger) diverge silenciosamente da versão versionada, então **sempre
editar aqui e aplicar via deploy** (ver seção "Deploy para produção" abaixo),
não direto no servidor.

O WordPress em si e plugins de terceiros continuam fora do repo.

## Ambientes

| Ambiente | URL | Como funciona |
|---|---|---|
| Desenvolvimento | `ibdmar-local.local` | Local (by Flywheel), cópia do tema em `Local Sites/ibdmar-local/app/public/wp-content/themes/ibdmar` — **não é a mesma pasta** deste repo, precisa sincronizar manualmente após cada edição |
| Produção (homolog) | `homolog.ibdmar.org` | Hostinger, hospedagem compartilhada — SSH habilitado (porta 65002), deploy via `~/deploy-homolog.sh` no servidor (`git pull` + rsync pro tema e mu-plugin); ver seção "Deploy para produção" |

Design de referência: Figma (arquivo `IBDMAR`, chave `sI2XI9rIPZIHU8XyJrcQRg`).

## Painel administrativo

O tema inclui um painel próprio em `/administrativo/` (fora do `wp-admin`
padrão), com uma tela dedicada por CPT: Notícias, Publicações/Podcast, Eventos
(com galeria, documentos e colaborações), Rede, Associados, Mensagens de
Contato, Newsletter (só consulta, ver abaixo), Dashboard, e uma tela única,
orientada por configuração
(`inc/admin-institucional.php`), para os 8 CPTs institucionais simples
(Diretoria, Conselho Fiscal, Apoios Permanentes, Memorial, Área de Atuação,
Benefício Associado, Portaria, Comunicado) — evitando duplicar 8 conjuntos de
arquivos quase idênticos.

Acesso: só Editor e Administrador (capacidade `edit_others_posts`). A regra
fica numa função só, `ibdmar_pode_usar_painel()` em
`inc/auth-security.php`, que todas as telas e handlers do painel chamam. Até
2026-09-29 bastava `edit_posts`, o que abria o painel também para Colaborador
e Autor.

O `wp-admin` nativo segue outra regra, `ibdmar_usa_wp_admin()` (mesmo
arquivo): Colaborador para cima (`edit_posts`). Associado (Assinante) que abre
o `wp-admin` vai para a Minha Área, não vê a barra do WordPress no topo do
site, não cria senha de aplicativo e não vê a lista de usuários da API. Para
trocar a senha, sai da conta e usa "Esqueci a senha"; para trocar o e-mail,
fala com o IBDMar.

Cada tela segue o mesmo padrão: template de listagem + template de formulário
+ handler via `admin_post_*` (com nonce), usando `get_header('blank')` /
`get_footer('blank')` como shell e `template-parts/admin/sidebar.php` como
navegação. O roteamento exige uma Página real do WordPress apontando para o
template — o template sozinho não cria a URL. As telas antigas tiveram a
página criada à mão no wp-admin; a da Newsletter é criada pela migração
`painel-newsletter` do pós-deploy (`inc/pos-deploy.php`). Mídia, Usuários e
Configurações continuam abrindo o `wp-admin`.

### Listas: uma linha por publicação, não uma por idioma

No Polylang cada idioma é um post separado, e as listas do painel pedem todos
os idiomas de propósito (`'lang' => ''`), para a equipe ver o que existe em
cada um. Até 2026-11-01 isso fazia a mesma notícia aparecer quatro vezes
seguidas, com o título já traduzido e sem nada dizendo que as quatro linhas
eram a mesma publicação.

Desde então (`inc/admin-traducoes.php`) cada linha é um **grupo de tradução**:
a versão em português representa a publicação e a coluna **Traduções** traz um
selo por idioma — o que existe vira link direto para o formulário daquela
versão, o que falta fica apagado. Vale em Notícias, Publicações, Podcast,
Eventos, Rede Internacional e Institucional.

- O seletor na barra de filtros troca a visão: **Uma linha por publicação**
  (padrão), **Só o que falta traduzir** ou **Só em \<idioma\>** (volta a uma
  linha por post, como era).
- **Traduzir agora** (a mesma ação do wp-admin) passou a aparecer em todas as
  listas, só na versão em português e só enquanto faltar algum idioma.
- **Excluir** move a publicação e as traduções dela para a lixeira, e o aviso
  de confirmação diz quantas vão junto. Antes levava só o post daquela linha —
  com uma linha por idioma dava para apagar as quatro à mão; com uma linha por
  publicação, as traduções ficariam publicadas e sem nenhuma linha no painel
  para encontrá-las. É lixeira: dá para recuperar versão por versão no
  wp-admin.
- Institucional ganhou o `'lang' => ''` junto: antes a tela mostrava só os
  registros em português, e as traduções não tinham como ser abertas dali.
- Sem o Polylang ativo nada disso aparece e as listas ficam como eram.

ACF usado é o plano gratuito (sem repeater fields); listas repetíveis (fotos
de galeria, documentos, colaborações) são resolvidas com CPTs companheiros ou
anexos nativos do WordPress (`post_parent`), não com repeaters.

## Newsletter: envio de notícia aos inscritos

**Tela Newsletter do painel** (`/administrativo/newsletter/`, desde
2026-11-03, `page-admin-newsletter.php`): só consulta. Mostra os números da
lista (confirmados por idioma, aguardando confirmação, descadastrados, última
newsletter), as inscrições com nome, e-mail, idioma e situação (busca por
nome ou e-mail e filtro por situação) e cada envio de notícia (início, quem
enviou, situação, enviados, falhas e pulados; "Enviar de novo" aparece como
outro envio da mesma notícia). A situação é a mesma da coluna "Confirmação"
do wp-admin (`ibdmar_newsletter_situacao()`, no mu-plugin). Corrigir ou apagar
uma inscrição continua sendo no `wp-admin`, pelo link no fim da tela; a
inscrição, a confirmação e o descadastro são da própria pessoa.

Desde 2026-10-29, a tela de uma notícia **publicada** no painel
(`/administrativo/noticias/formulario/?post_id=...`, em qualquer idioma) tem
a caixa "Newsletter": quantos inscritos confirmados recebem (e em que
idioma), se esta notícia já foi enviada e quando saiu a última newsletter.
Código em `inc/newsletter-envio.php` (tema) e, no mu-plugin, a seção
"ASSINATURA DE NEWSLETTER" (inscrição, confirmação e descadastro).

- **Enviar teste para mim**: manda o e-mail, no idioma escolhido, só para
  quem está logado, com "[TESTE]" no assunto.
- **Enviar aos inscritos**: tira uma fotografia da lista de confirmados
  (status `publish` do CPT `assinante_newsletter`) e põe todos numa fila,
  gravada na notícia original em português (meta `_ibdmar_newsletter_envio`).
  Cada inscrito recebe a versão no idioma em que se inscreveu, se a tradução
  existe e está publicada; senão, a portuguesa. Quem se descadastra depois da
  fotografia é pulado. Pede confirmação, e avisa se já saiu outra newsletter
  no mesmo dia. Uma notícia sai uma vez só: depois, o botão fica desativado
  e há só o link pequeno **Enviar de novo** (todos recebem outra vez; é para
  erro grave, e fica registrado no `error_log`). Notícia com senha não sai
  (o resumo iria aberto no e-mail); tradução com senha: vai a portuguesa.
- **Tentar de novo as N falhas** (link, depois de concluído): põe de volta na
  fila só quem teve o e-mail recusado. Quem estava no meio de um envio
  interrompido (processo morto) não volta, porque pode ter recebido.
- **Continuar envio**: se a notícia saiu do ar (ou ganhou senha) no meio do
  envio, ele para; com ela de volta, o botão retoma a fila de onde parou.
- **Lotes**: `IBDMAR_NEWSLETTER_LOTE` e-mails (padrão 20) a cada
  `IBDMAR_NEWSLETTER_INTERVALO` segundos (padrão 60), pelo WP-Cron. O
  primeiro lote sai na hora. Falha de envio conta como falha e não é
  repetida sozinha; três falhas seguidas adiam o lote seguinte por
  `IBDMAR_NEWSLETTER_PAUSA` (padrão 15 min), em qualquer caso (WP-Cron ou
  WP-CLI). Uma trava por notícia impede que dois processos (WP-Cron, WP-CLI,
  o próprio botão) mandem o mesmo lote; se o processo morrer no meio de um
  lote, um evento "vigia" retoma a fila quando a trava vence (~16 min).
- **Limite da Hostinger**: todo e-mail do site sai da mesma caixa
  (`contato@ibdmar.org`, ver "E-MAIL" no mu-plugin), e a caixa tem limite de
  mensagens. A central de ajuda da Hostinger fala, hoje, em 1.000 mensagens
  por dia por caixa no plano Business Starter e 3.000 no Premium, contadas em
  janela móvel de 24 h (caixa de teste: 100/dia) — confira o plano no hPanel.
  A newsletter divide esse limite com as confirmações de cadastro e de
  inscrição e a troca de senha: com uma lista grande, envie quando houver
  folga. Para mudar o ritmo, defina as constantes no `wp-config.php` do
  servidor (ex.: `define('IBDMAR_NEWSLETTER_LOTE', 10);`).
- **WP-CLI**, pelo SSH, para quando o WP-Cron demora (ele só roda quando
  alguém abre uma página do site que passa pelo PHP, e abrir a tela da
  notícia no painel também serve, a não ser que `DISABLE_WP_CRON` esteja
  ligado no `wp-config.php`):
  - `wp ibdmar newsletter status [--noticia=<id>]`: inscritos por idioma,
    última newsletter e o estado de cada envio (com `--noticia`, as
    inscrições que falharam e os envios anteriores).
  - `wp ibdmar newsletter processar [--noticia=<id>] [--sem-intervalo] [--lotes=<n>]`:
    manda agora os lotes pendentes, no mesmo ritmo do WP-Cron (espera o
    intervalo entre lotes); `--sem-intervalo` não espera o intervalo, mas
    respeita a pausa depois de falhas seguidas (o comando avisa e para).
  - `wp ibdmar newsletter reenviar-falhas --noticia=<id>`: o mesmo que o
    link "Tentar de novo as N falhas" (fica no `error_log`).
- **Descadastro (LGPD)**: cada e-mail tem o link "Cancelar inscrição" e os
  cabeçalhos `List-Unsubscribe` / `List-Unsubscribe-Post` (o "cancelar
  inscrição" que Gmail, Yahoo e Apple mostram ao lado do remetente). Abrir o
  link só mostra a página com o botão; o botão (ou o clique no provedor)
  descadastra o endereço (todas as inscrições com aquele e-mail, sem
  diferença de maiúsculas). A inscrição vira rascunho com a data e o IP do
  pedido, aparece como "Descadastrado em …" na lista do wp-admin e não volta
  a receber (o wp-admin não deixa publicá-la à mão). Se a pessoa se inscrever
  de novo pelo rodapé, o pedido fica à parte até ela confirmar pelo e-mail:
  um pedido sem confirmação não mexe no registro (qualquer um digita um
  e-mail no rodapé). Na confirmação, o registro anterior (nome, idioma,
  consentimento, confirmação, descadastro) vai para o histórico, que sai na
  exportação de dados. A limpeza diária nunca apaga uma inscrição que já foi
  confirmada.
## Manual da equipe

`docs/manual/manual-painel.html` é o manual de uso do painel, escrito para quem
publica no IBDMar (Editor e Administrador): a sequência de cliques de cada
tarefa do dia a dia, a tabela de tamanhos de imagem, como funcionam os quatro
idiomas, e o que fazer quando algo dá errado. É uma página só, sem dependência
externa além das fontes do Google — abre direto no navegador.

O arquivo é a fonte: editar ele e publicar de novo atualiza a versão que a
equipe acessa, no mesmo endereço.

`docs/manual/roteiro-videos-equipe.md` é o roteiro da série de vídeos que
acompanha o manual: 11 vídeos curtos, um por tarefa (publicar notícia, enviar
a newsletter, montar congresso, aprovar associado…), com o passo a passo, o
que dizer e o erro que a pessoa provavelmente vai cometer em cada um. Não
confundir com o `ROTEIRO-GRAVACAO.md`, na raiz, que é a demonstração do site
inteiro para quem contratou.

`docs/manual/conteudo-de-teste.md` traz o texto de cada cadastro usado nesses
vídeos, pronto para colar. Os assuntos são reais e públicos, mas nada é
atribuído ao IBDMar e todo nome de pessoa começa com "Demo", como as contas de
demonstração — conteúdo que parecesse publicação real do Instituto poderia ser
levado a sério por quem topasse com ele no homolog. Traz também o checklist de
limpeza do que a gravação cria.

A tabela de tamanhos de imagem, nele e no `GUIA-IMAGENS.md`, **não se escreve
à mão**: `docs/manual/gerar-tabela-imagens.php` a monta a partir das
declarações dos campos de upload do painel (as chamadas de
`template-parts/admin/campo-midia` nos `page-admin-*.php` e os `'preview'` de
`inc/admin-institucional.php`). Rodar `php docs/manual/gerar-tabela-imagens.php`
atualiza os dois documentos de uma vez; o passo "Conferir a tabela de imagens"
do job `lint` recusa um pull request em que eles tenham ficado para trás.

O gerador para com erro, em vez de produzir uma tabela errada, quando um campo
de imagem novo não foi nomeado na tabela, quando a frase do campo não diz a
proporção e o tamanho ideal, ou quando esses dois não batem entre si nem com o
`min_w`/`min_h` declarado.

## Skills de front-end (`.claude/skills/`)

Seis skills especializadas no front-end do tema, versionadas no repositório —
quem clona recebe as seis. Cinco conferem o que já existe e uma ajuda a
escrever:

| Skill | Função |
|---|---|
| `fe-tokens` | cor, tipografia, espaçamento e breakpoint conforme `assets/css/tokens.css` — inclui `var()` apontando para token inexistente, que o navegador descarta em silêncio |
| `fe-acessibilidade` | WCAG AA: `alt`, nome acessível de link e botão, rótulo de campo, hierarquia de título, anel de foco |
| `fe-traducao` | domínio `ibdmar`, texto escrito direto no template, `msgid` ausente nos `.po`, comentário `translators` |
| `fe-escape` | `esc_html`/`esc_attr`/`esc_url` conforme o lugar de saída, e sanitização de `$_GET`/`$_POST` |
| `fe-assets` | CSS/JS enfileirado em `inc/enqueue.php`, versão de cache, as três variantes de cada foto de hero, peso de imagem |
| `fe-componente` | escrever componente, seção ou template novo no padrão do tema (traz um card modelo comentado em `referencia/`) |

`fe-revisao` roda as cinco conferências de uma vez, mais o mesmo `php -l` do
job `lint`:

```
bash .claude/skills/fe-revisao/revisar.sh          # só o que mudou vs origin/main
bash .claude/skills/fe-revisao/revisar.sh --tudo   # o tema inteiro
```

Cada verificador também roda sozinho
(`php .claude/skills/fe-tokens/verificar-tokens.php --diff`), aceita `--diff`,
`--ajuda` e `--json`, e **não altera nada**: só lê e imprime. Saem com código 1
quando há `[ERRO]`, então dá para chamá-los no job `lint` se um dia a
conferência tiver de recusar pull request.

Elas entram **antes** do teste no Local, não no lugar dele: tiram do caminho o
erro que dá para pegar lendo o código, para a atenção no Local sobrar para o
que só o navegador mostra. O teste no Local antes do merge continua sendo a
principal barreira de qualidade do projeto (ver "Deploy para produção").

`bash .claude/testes/autoteste.sh` confere os próprios verificadores: copia
dois arquivos com falhas conhecidas para o tema, confere que cada um achou o
que devia e apaga os arquivos no fim. Um verificador que para de funcionar não
grita — passa a dizer "nenhum achado".

O tema de hoje tem 2 erros conhecidos (`var(--sp-12)` em `administrativo.css` e
`home.css`, resto da correção de 2026-09-28) e ~69 avisos, anotados como
baseline em cada `SKILL.md`. Documentação para quem usa:
`docs/skills-front-end.md`.

## Contas de demonstração (gravação e conferência à mão)

`ROTEIRO-GRAVACAO.md` é o roteiro para gravar o site funcionalidade por
funcionalidade: o que mostrar, em que ordem e com qual conta.

As contas que ele usa (equipe, uma conta sem acesso ao painel, e um associado
em cada um dos 4 estados da Minha Área) não ficam no site: são criadas sob
demanda em Actions → **Manutenção homolog** → comando `usuarios-demo`, que
imprime a senha sorteada na saída, e apagadas depois com
`usuarios-demo-remover`. O comando em si é `wp ibdmar demo usuarios`, na
seção "USUÁRIOS DE DEMONSTRAÇÃO" do mu-plugin, e se recusa a rodar fora do
homolog ou de um ambiente local.

## Deploy para produção (Hostinger)

Desde 2026-09-01, deploy via SSH + git (antes era zip + Extract manual pelo
Gerenciador de Arquivos do hPanel — evitar voltar a esse fluxo, o script
abaixo substitui os 2 passos manuais que ele exigia).

```
ssh -i ~/.ssh/id_ed25519_ibdmar_hostinger -p 65002 u779460663@185.245.180.192 "bash ~/deploy-homolog.sh"
```

O script (`~/deploy-homolog.sh`, no servidor) faz `git pull origin main` num
clone do repo em `~/repo-ibdmar-website` (fora do `public_html`, não fica
exposto na web) e depois `rsync` pro tema e o mu-plugin:

- `wp-content/themes/ibdmar/` → sincroniza com `--delete` (arquivo removido
  no Git também some do servidor).
- `wp-content/mu-plugins/ibdmar-cpts.php` → só esse arquivo, sem `--delete`
  (a pasta tem `hostinger-auto-updates.php`, que não é nosso e não deve ser
  tocado).

Acesso SSH: hPanel → site → Avançado → Acesso SSH (usuário `u779460663`,
nível conta — vale para todos os sites do plano). Cada pessoa usa a própria
chave SSH (gerada localmente, só a **pública** vai cadastrada em hPanel →
Acesso SSH → Chaves SSH — a privada nunca sai da máquina de quem a gerou).
O acesso do servidor ao GitHub é via uma Deploy Key **somente leitura**
cadastrada no repo (`Settings → Deploy keys`), compartilhada entre quem tiver
acesso SSH à conta — não precisa de uma por pessoa.

Desde o PR #4 esse comando **também roda sozinho**: o workflow
`.github/workflows/deploy-homolog.yml` executa o mesmo `~/deploy-homolog.sh` a
cada push na `main`, e sob demanda pelo "Run workflow" na aba Actions. O
comando manual acima continua válido para rodar o deploy fora de um push.

Isso mudou o ponto de checagem, e vale ter claro: **não há mais nenhum passo
manual entre mesclar e publicar em homolog — mesclar um PR na `main`
publica.** Testar no Local deixou de ser "antes de rodar o deploy" e passou a
ser antes do merge. É a principal barreira de qualidade do projeto.

A única checagem automática é o job `lint` do mesmo workflow: roda `php -l`
em todo arquivo PHP, em cada pull request pra `main` e antes de cada deploy,
e o deploy só começa se ele passar. Pega erro de sintaxe (que derrubaria o
site inteiro), não erro de lógica — não substitui o teste no Local.

Desde 2026-10-21 o deploy só publica o commit que o lint conferiu: se a
`main` andou enquanto o run esperava na fila, ele para e o run do commit mais
novo publica. O deploy manual ("Run workflow") só vale a partir da `main`.

### Pós-deploy: migrações de uma vez só

Desde 2026-10-27, logo depois de publicar, o deploy roda no servidor
`wp ibdmar pos-deploy --executar` (tema, `inc/pos-deploy.php`). São
migrações de dados que precisam rodar uma única vez depois de uma mudança de
código (ex.: dar termos às traduções antigas, levar arquivos para a pasta
privada). Cada uma fica registrada na opção `ibdmar_pos_deploy_feitas` e não
roda de novo; a que falhar não é registrada e é tentada no próximo deploy.
Para ver o que está pendente, rode `wp ibdmar pos-deploy` (simulação). Uma
migração nova entra na lista em `inc/pos-deploy.php` e roda sozinha no
próximo deploy.

### Manutenção homolog (Actions → Manutenção homolog → Run workflow)

Roda no servidor, pelo mesmo SSH do deploy, os comandos WP-CLI de manutenção
(`wp ibdmar ...`), sempre em simulação a não ser com "executar" marcado. O
script (`.github/scripts/manutencao-homolog.sh`) só roda no WordPress cujo
siteurl e home são `https://homolog.ibdmar.org`. Comandos: `diagnostico`
(só lê), `pos-deploy`, os de tradução (`traducao-*`), os de migração do
Drupal (`migracao-*`), `videos-importar-miniaturas`,
`privado-mover-pdfs-livros`, `privado-mover-comprovantes` e
`config-fuso-sao-paulo`. Ao terminar, se o servidor não está no topo da
`main` (um deploy que a fila do GitHub cancelou), o workflow dispara o
deploy de novo.

Páginas novas do WordPress (quando um novo template de admin precisa de rota)
podem ser criadas em lote via REST API (`wp/v2/pages`) usando o nonce
disponível em qualquer tela `wp-admin/post-new.php`, mais rápido que criar uma
por uma pela UI.

### Pendente depois do deploy: criar a Página "Vídeos"

O template `page-videos.php` (tela pública com os vídeos do canal no YouTube,
2026-11-01) chegou junto com este deploy, mas **um template sozinho não cria a
URL** — ele precisa de uma Página real do WordPress apontando para ele. Em
`wp-admin` → Páginas → Adicionar: título "Vídeos", slug `videos`, Atributos da
página → Modelo: "Publicações — Vídeos", publicar. Depois, o "+" do Polylang
cria as versões EN/ES/FR (as cadeias de texto da tela já estão traduzidas em
`languages/`).

Enquanto essa Página não existir, nada quebra, só não aparece:

- o item "Vídeos" não entra no submenu de Publicações (`inc/nav-fallback.php`
  confere a Página antes de montar o item);
- a página individual e o arquivo do CPT `video` continuam indo para o
  carrossel de Vídeos da Home (`/#videos`), como antes — ver
  `ibdmar_videos_url()` em `inc/post-types.php`.

## Divulgação do projeto

`docs/linkedin/` tem o material para mostrar o projeto publicamente:
`gerar-dados.sh` imprime os números reais do repositório (commits, PRs,
CPTs, linhas, tokens) no dia em que você rodar, `MODELO-POST.md` traz a
estrutura de texto e o roteiro de carrossel, `rascunho.md` o rascunho
mais recente já preenchido, e `BRIEFING-COWORK.md` um briefing
autossuficiente para delegar a execução ao Cowork. Rode o script antes de publicar — os números
do rascunho envelhecem a cada merge.
