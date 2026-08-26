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

Só o tema, em `wp-content/themes/ibdmar/`. O WordPress em si, plugins de
terceiros e o mu-plugin `ibdmar-cpts.php` (que define os CPTs e os grupos de
campos ACF — Notícias, Eventos, Publicações/Podcast, Associados, Rede, Diretoria,
Conselho Fiscal, Portarias, Comunicados, etc.) **não fazem parte deste repo**:
esse mu-plugin é mantido por fora, e qualquer alteração de schema precisa ser
colada manualmente no arquivo real (não pode ser editado diretamente por
automação neste projeto).

## Ambientes

| Ambiente | URL | Como funciona |
|---|---|---|
| Desenvolvimento | `ibdmar-local.local` | Local (by Flywheel), cópia do tema em `Local Sites/ibdmar-local/app/public/wp-content/themes/ibdmar` — **não é a mesma pasta** deste repo, precisa sincronizar manualmente após cada edição |
| Produção (homolog) | `homolog.ibdmar.org` | Hostinger, hospedagem compartilhada — sem SSH/git, deploy é manual via zip + Extract no Gerenciador de Arquivos do hPanel |

Design de referência: Figma (arquivo `IBDMAR`, chave `sI2XI9rIPZIHU8XyJrcQRg`).

## Painel administrativo

O tema inclui um painel próprio em `/administrativo/` (fora do `wp-admin`
padrão), com uma tela dedicada por CPT: Notícias, Publicações/Podcast, Eventos
(com galeria, documentos e colaborações), Rede, Associados, Mensagens de
Contato, Dashboard, e uma tela única, orientada por configuração
(`inc/admin-institucional.php`), para os 8 CPTs institucionais simples
(Diretoria, Conselho Fiscal, Apoios Permanentes, Memorial, Área de Atuação,
Benefício Associado, Portaria, Comunicado) — evitando duplicar 8 conjuntos de
arquivos quase idênticos.

Cada tela segue o mesmo padrão: template de listagem + template de formulário
+ handler via `admin_post_*` (com nonce), usando `get_header('blank')` /
`get_footer('blank')` como shell e `template-parts/admin/sidebar.php` como
navegação. O roteamento exige uma Página real do WordPress apontando para o
template — o template sozinho não cria a URL.

ACF usado é o plano gratuito (sem repeater fields); listas repetíveis (fotos
de galeria, documentos, colaborações) são resolvidas com CPTs companheiros ou
anexos nativos do WordPress (`post_parent`), não com repeaters.

## Deploy para produção (Hostinger)

Sem SSH/git no servidor. O processo é:

1. Gerar um zip só com os arquivos alterados do tema (sem entradas de diretório).
2. Enviar pelo Gerenciador de Arquivos do hPanel (`srv1198-files.hstgr.io`).
3. Selecionar o zip → **Extrair** (não confundir com "Compactar") → preencher
   "Choose folder name" com `.` (extrai no lugar / mescla com a pasta `ibdmar/`
   existente) → marcar "Overwrite existing files" → Extrair.
4. Conferir pela listagem de arquivos (datas/tamanhos), nunca confiar só na UI.

Páginas novas do WordPress (quando um novo template de admin precisa de rota)
podem ser criadas em lote via REST API (`wp/v2/pages`) usando o nonce
disponível em qualquer tela `wp-admin/post-new.php`, mais rápido que criar uma
por uma pela UI.

## Pendências conhecidas

O mu-plugin de produção (`wp-content/mu-plugins/ibdmar-cpts.php` no Hostinger)
ainda não tem 2 extensões de schema que o tema já espera:

- **Publicação/Podcast**: campos `arquivo_pdf`, `link_youtube`, `numero_episodio`.
- **Associado**: campos `cpf`, `telefone`, `numero_associado`, `associado_desde`,
  `anuidade_validade`, `comprovante`.

Sem esses campos, as telas correspondentes funcionam normalmente mas exibem
esses valores em branco — nada quebra, só falta a extensão de schema no
mu-plugin (aplicação manual, feita pelo responsável pelo arquivo).
