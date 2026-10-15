# Rascunho — publicação no LinkedIn (15/10/2026)

Gerado com os números de `gerar-dados.sh` nesta data. Três versões: escolha
uma, não publique as três. Onde há `<...>`, preencha antes de postar.

> **Antes de publicar, confira o link.** O endereço `homolog.ibdmar.org` é
> ambiente de homologação. Se o site ainda não está no domínio público,
> aponte para o repositório no GitHub ou tire o link e deixe o convite
> ("posso mostrar em uma call"). Divulgar um link de homolog como se fosse
> produção é o tipo de detalhe que alguém nota.

---

## Versão 1 — Completa (recomendada)

~2.150 caracteres — dentro do limite de 3.000 do LinkedIn, mas acima da
faixa de 1.200–1.800 que o `MODELO-POST.md` recomenda. É a que mostra
decisão técnica de verdade. Se quiser encurtar, corte a decisão 3 (deploy)
ou o parágrafo da LGPD e guarde o que sobrou para um segundo post.

```
Um instituto de pesquisa com produção acadêmica de anos tinha um site que
ninguém da equipe conseguia atualizar sem chamar um programador.

Passei as últimas seis semanas reconstruindo o site do Instituto Brasileiro
de Direito do Mar (IBDMar | BILOS): um tema WordPress feito do zero a
partir do design no Figma, substituindo uma tentativa anterior em
Node.js/Express que nunca saiu do modo demonstração.

Três decisões que mudaram o projeto:

1. Painel próprio, fora do wp-admin. Em vez de entregar o admin padrão do
WordPress e esperar que a equipe se adaptasse, construí um painel em
/administrativo/ com uma tela por tipo de conteúdo. Oito dos tipos
institucionais (Diretoria, Conselho Fiscal, Memorial, Portarias...) são
quase idênticos, então viraram uma única tela orientada por configuração —
em vez de oito conjuntos de arquivos repetidos para manter.

2. A restrição virou arquitetura. O ACF gratuito não tem repeater fields, e
eventos precisam de galeria de fotos, documentos e logos de parceiros.
Resolvi com CPTs companheiros e anexos nativos ligados por post_parent.
Funciona, não depende de licença, e usa o que o WordPress já oferece.

3. Deploy contínuo em hospedagem compartilhada. Antes: zip e extração
manual pelo painel da Hostinger. Agora: merge na main dispara GitHub
Actions → SSH → git pull + rsync. O deploy só começa se o lint de sintaxe
passar em todo arquivo PHP.

Os números: 143 commits, 39 pull requests, 12 Custom Post Types, 45
templates, 61 tokens de design extraídos do Figma, 4 idiomas (PT, EN, ES,
FR) com uma tela de auditoria que lista o que ainda falta traduzir.

O que mais me ensinou não foi o WordPress — foi descobrir que as
ferramentas de privacidade do WordPress só exportam o que o tema conta a
elas. Sem os ganchos que registrei, um pedido de dados pela LGPD
responderia "é só o seu e-mail", quando havia CPF, telefone, mensagens e
registro de consentimento guardados. Uma ferramenta que responde errado é
pior que não ter ferramenta.

Quem já trabalhou com WordPress para instituição: vocês entregam o
wp-admin ou constroem um painel próprio?

#WordPress #PHP #DesenvolvimentoWeb #LGPD #Figma
```

---

## Versão 2 — Curta

~940 caracteres. Boa se você quer publicar hoje e sem imagem.

```
Reconstruí o site de um instituto de pesquisa que a própria equipe não
conseguia atualizar sem chamar um programador.

Tema WordPress feito do zero a partir do Figma, para o Instituto Brasileiro
de Direito do Mar (IBDMar | BILOS). Seis semanas, 143 commits, 39 pull
requests.

O que mais importou:

→ Painel próprio em /administrativo/, fora do wp-admin, pensado para quem
não é técnico. Oito tipos de conteúdo quase idênticos atendidos por uma
única tela orientada por configuração.

→ 12 Custom Post Types e 61 tokens de design tirados direto do Figma — cor
e tipografia por amostragem, não "no olho".

→ Merge na main publica: GitHub Actions → SSH → rsync, com lint de sintaxe
bloqueando o deploy se algum PHP estiver quebrado.

→ 4 idiomas (PT, EN, ES, FR), com uma tela que audita o que ainda falta
traduzir.

Primeiro projeto que levei de ponta a ponta: Figma, código, servidor,
deploy e LGPD.

#WordPress #PHP #DesenvolvimentoWeb
```

---

## Versão 3 — Roteiro de carrossel (PDF, 1080 × 1080)

Texto de acompanhamento (vai no corpo do post):

```
Seis semanas reconstruindo o site do Instituto Brasileiro de Direito do Mar
(IBDMar | BILOS): do Figma ao deploy automático.

Montei um carrossel com as decisões técnicas — a que mais me surpreendeu
está no slide 5.

#WordPress #PHP #DesenvolvimentoWeb #Figma
```

Slides:

| # | Título | Conteúdo | Imagem |
|---|---|---|---|
| 1 | IBDMar \| BILOS | "Tema WordPress do zero, do Figma ao deploy automático" | Home em desktop |
| 2 | O problema | Site que a equipe não conseguia atualizar + tentativa anterior em Node.js que nunca entrou no ar | Print do site antigo |
| 3 | Figma como fonte da verdade | 61 tokens de cor e tipografia extraídos por amostragem de pixel | Figma ao lado do `tokens.css` |
| 4 | Painel para humanos | Uma tela por tipo de conteúdo, fora do wp-admin | Tela de Notícias do `/administrativo/` |
| 5 | Oito tipos, uma tela | Diretoria, Conselho, Memorial, Portarias... orientados por configuração | Trecho de `inc/admin-institucional.php` |
| 6 | Sem repeater fields | Galeria e documentos via CPTs companheiros + `post_parent` | Diagrama simples pai → filhos |
| 7 | Merge publica | GitHub Actions → SSH → rsync, com lint travando o deploy | Print do workflow verde |
| 8 | Números | 143 commits · 39 PRs · 12 CPTs · 45 templates · 4 idiomas | Fundo na cor da marca (#10283d) |

---

## Comentário para fixar (opcional)

Publicar como primeiro comentário no próprio post:

```
Detalhe técnico para quem quiser ir mais fundo: a varredura de segurança no
ambiente de homologação achou que a enumeração de usuários do WordPress
expunha o login de quem administra o site — nas contas criadas por e-mail,
a página de autor é o próprio e-mail, e o login aceita e-mail. Fechado por
configuração, via ganchos, sem mudar uma linha do visual.
```
