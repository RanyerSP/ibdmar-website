# Guia de imagens do site IBDMar

Que tamanho de imagem mandar em cada lugar do painel `/administrativo/`, e
por quê.

> Este guia **descreve** o que o tema já faz. Os números saem direto do
> código — cada campo do painel declara a própria proporção e o tamanho
> ideal (`template-parts/admin/campo-midia.php`, e os `'preview' => …` em
> `inc/admin-institucional.php`). Se um valor mudar lá, mude aqui junto.

---

## Tabela rápida

<!-- TABELA-IMAGENS:INICIO — gerada por docs/manual/gerar-tabela-imagens.php; não editar à mão -->
| Onde a imagem aparece | Proporção | **Mande assim** |
|---|---|---|
| **Notícia — capa** | 4:5 (retrato) | **1080 × 1350 px** |
| **Livro — capa** | 2:3 (retrato) | **1000 × 1500 px** |
| **Podcast — capa do episódio** | 1:1 (quadrado) | **1000 × 1000 px** |
| **Congresso — capa** | 3:2 (paisagem) | **1200 × 800 px** |
| **Congresso — foto da galeria** | 3:2 (paisagem) | **1200 × 800 px** |
| **Congresso — logo de parceiro** | livre | **PNG transparente, altura ≥ 180 px** |
| **Rede — avatar** | 1:1 (quadrado) | **400 × 400 px** |
| **Diretoria — foto** | 3:2 (paisagem) | **1200 × 800 px** |
| **Conselho Fiscal — foto** | 3:2 (paisagem) | **1200 × 800 px** |
| **Apoio Permanente — logo** | livre | **PNG transparente, altura ≥ 140 px** |
| **Memorial — retrato** | 1:1 (quadrado) | **800 × 800 px** |
<!-- TABELA-IMAGENS:FIM -->

> As três colunas acima saem do código: cada campo de upload do painel declara
> a proporção que espera e o tamanho ideal, e o gerador lê essas declarações.
> Mudou um campo? Rode `php docs/manual/gerar-tabela-imagens.php` e os dois
> documentos (este e o manual da equipe) ficam certos de uma vez. O job `lint`
> do deploy recusa um pull request em que eles tenham ficado para trás.

As duas notas abaixo são escritas à mão, porque não saem de um campo do painel:

- **Miniatura de vídeo** — 16:9, 1280 × 720 px. Não está na tabela porque
  ninguém envia: ela vem do YouTube junto com o vídeo
  (`inc/youtube.php`, e o comando `videos-importar-miniaturas` para trazer as
  antigas).
- **Caixa no site** — o tamanho que a imagem ocupa na tela, que o guia citava
  numa quarta coluna. Saiu da tabela por não ser confiável: `min_w`/`min_h` é
  o dobro da caixa na maioria dos campos, mas é a caixa em tamanho real no
  avatar da Rede e nas duas logos, então não há uma conta que valha para
  todos. Os valores, conferidos à mão em 2026-10-31: notícia 360 × 450,
  livro 335 × 447, podcast 336 × 336, congresso 260 × 173, galeria
  266 × 177, logo de parceiro altura 90, diretoria e conselho 342 × 228,
  apoio permanente altura 70, rede 96 × 96, memorial 200 × 200.

Peso do arquivo: **até 500 KB é ótimo, até 2 MB passa, acima de 2 MB o
celular sofre.** O painel avisa em tela quando o arquivo passa disso.

Formato: **JPG** para foto (pessoa, evento, capa de livro) e **PNG** para
logo ou qualquer arte que precise de fundo transparente.

---

## Os três números que importam

Toda imagem tem três coisas, e elas são independentes:

**1. Proporção** — o formato da imagem, a relação entre largura e altura.
"4:5" quer dizer 4 de largura para cada 5 de altura: um retrato em pé, o
formato de post do Instagram. "3:2" é uma paisagem deitada, o formato que
sai da câmera. "1:1" é quadrado.

A proporção é o número **mais importante** da tabela, porque é o único que
o site não consegue consertar. Se a caixa é 4:5 e você manda uma foto 3:2,
uma das duas coisas tem que acontecer: ou o site corta as laterais, ou
mostra a imagem inteira menor com faixa sobrando. Este tema escolheu a
segunda (ver "Fora do padrão" abaixo) — nada é cortado, mas sobra espaço
vazio, e o card fica menos bonito que os vizinhos.

**2. Resolução** — quantos pixels a imagem tem de verdade, ex.: 1080 × 1350.
É o que define se a imagem fica **nítida ou borrada**. Pixel a mais do que
o necessário não melhora nada, só pesa.

**3. Peso** — quantos KB ou MB o arquivo ocupa. É o que define se a página
**carrega rápido ou devagar**, principalmente no celular com internet ruim.

Resolução e peso andam juntos, mas não são a mesma coisa: dá para ter uma
imagem de 1080 × 1350 com 200 KB ou com 4 MB, dependendo da compressão.

---

## Por que o dobro da caixa e não o tamanho exato

Repare na tabela: o card de notícia mede **360 × 450** no site, mas o guia
pede **1080 × 1350** — três vezes mais.

Isso é por causa da diferença entre *pixel de CSS* e *pixel de tela*.

Quando o CSS diz "esta caixa tem 360 px de largura", isso é uma medida de
**tamanho aparente**, não de pixels físicos. Um iPhone moderno pinta cada
um desses 360 "pixels de CSS" usando 3 pixels físicos de largura — é o que
faz a tela parecer nítida, sem os degraus que se via nos monitores antigos.
Um notebook comum usa 2. Um monitor de escritório mais velho usa 1.

Ou seja: **a mesma caixa de 360 px precisa de uma imagem de 360, 720 ou
1080 px reais, dependendo de quem está olhando.**

O site já lida com isso sozinho. O WordPress gera vários tamanhos de cada
imagem enviada, e o tema entrega para cada visitante o tamanho certo para
a tela dele (é o que fazem os atributos `srcset` e `sizes` que você vê em
`inc/moldura.php`). Quem está no celular não baixa a versão gigante.

Mas o site só consegue **reduzir** — nunca aumentar. Se você mandar uma
imagem de 400 px de largura, não existe versão de 1080 para gerar: quem
tem tela boa vai ver a imagem esticada e borrada, e não tem conserto do
lado do código. Por isso o guia pede o tamanho maior: ele é o **teto**, o
arquivo-fonte de onde todos os outros saem.

E por isso também **não adianta mandar maior ainda**. Uma capa de notícia
de 4000 px não fica mais nítida que uma de 1080 — ninguém tem tela que
mostre aquilo naquele espaço. Só engorda o site e a biblioteca de mídia.

---

## O que acontece quando a imagem foge do padrão

Nada quebra. Desde setembro de 2026 as imagens aparecem sempre **inteiras**
(`inc/moldura.php`): a caixa tem a proporção da tabela, a imagem é
encaixada dentro dela sem corte, e a sobra fica com a cor clara da própria
caixa.

Na prática:

- **Proporção certa** → a imagem preenche a caixa toda. É o ideal.
- **Proporção parecida** (ex.: quadrada num espaço 4:5) → aparece inteira
  com uma faixa clara fina em cima e embaixo. Aceitável.
- **Proporção muito diferente** (ex.: uma panorâmica num espaço 4:5) →
  aparece inteira, mas pequena, com muito espaço vazio em volta. Funciona,
  mas fica feio ao lado dos outros cards.
- **Resolução baixa demais** → o site mostra a imagem **menor que a caixa**,
  centralizada, em vez de esticar e borrar. Preferimos pequena e nítida a
  grande e borrada.

Duas exceções, de propósito:

- **Avatares em círculo** (Rede, Memorial) cortam mesmo — um círculo corta
  os cantos de qualquer retângulo. Por isso o pedido é sempre quadrado,
  **com o rosto centralizado**.
- **Capa de livro** é cortada pela parte de cima: você manda o formato real
  do livro (2:3) e o card mostra os dois terços de baixo dela em 3:4. É
  onde fica o título, na maioria das capas.

Quando você escolhe o arquivo no painel, a pré-visualização mostra
**exatamente** o que vai aparecer no site, com as mesmas classes de CSS —
e o painel escreve em português o que está errado ("a imagem tem 400 × 400
e o site precisa de pelo menos 720 × 900 — vai sair borrada"). Confie nesse
aviso mais do que nesta tabela: ele lê o arquivo de verdade.

---

## Como reduzir uma imagem antes de enviar

Se a foto veio da câmera ou do celular, ela provavelmente tem 4000 px de
largura e 6 MB. Reduza antes.

- **Sem instalar nada:** [squoosh.app](https://squoosh.app) (do Google) —
  abre no navegador, você arrasta a imagem, ajusta a largura no painel
  "Resize", escolhe qualidade ~80 e baixa. Mostra o peso antes e depois.
- **No celular:** qualquer app de galeria tem "redimensionar" ou
  "compartilhar em tamanho menor".
- **No Canva** (onde a equipe já faz as artes): exporte em JPG com a
  qualidade padrão, no tamanho da tabela.

Regra prática: chegue perto do número da tabela e do peso abaixo de 500 KB.
Não precisa ser exato — 1000 × 1250 em vez de 1080 × 1350 está ótimo.

---

## Imagens do tema (não vêm pelo painel)

Estas ficam em `wp-content/themes/ibdmar/assets/images/` e só mudam por
deploy, não pelo painel. Registradas aqui para quem for trocá-las.

| Arquivo | Onde | Tamanho |
|---|---|---|
| `logo-ibdmar.png` + `.webp` | logo do cabeçalho | PNG 2623 × 458 (fonte) / WebP 1719 × 300 (usado) |
| `og-default.jpg` | prévia ao colar o link no WhatsApp/LinkedIn | 1200 × 630 px |
| `favicon-*.png` | ícone da aba do navegador | 16, 32, 48, 512 px |

### Fotos de hero: quatro arquivos por foto

A faixa de foto no topo de cada página é a maior imagem do site, e ela
ocupa a largura inteira da tela — então o tamanho certo dela depende de
quem está olhando. Cada foto de hero existe em quatro versões, e o
navegador escolhe uma:

| Arquivo | Quem recebe | Home | Páginas internas |
|---|---|---|---|
| `<nome>-mobile.webp` | telas abaixo de 768 px | 1200 × 600 px | 1087 × 453 px |
| `<nome>-desktop.webp` | até 1920 px comum ou 960 px retina | 1920 × 440 px | 1920 × 290 px |
| `<nome>.webp` | monitor grande ou notebook retina | 3840 × 880 px | 3000 × 453 px |
| `<nome>.jpg` | navegador sem suporte a WebP | 3840 × 880 px | 3000 × 453 px |

A conta é simples: a foto precisa ter *(largura da janela × densidade da
tela)* pixels de verdade. Um notebook comum de 1920 px precisa de 1920. Um
MacBook de 1440 px, que pinta cada ponto com 2 pixels físicos, precisa de
2880 — por isso ele cai no arquivo grande.

**Ao trocar uma foto de hero, gere as quatro versões.** O `.jpg` é o
original; os três `.webp` saem dele em qualidade 88. O PHP detecta sozinho
quais existem: faltando alguma, o navegador usa a maior disponível — o site
continua certo, só mais pesado. Ver `ibdmar_hero_bg_style()` em
`wp-content/themes/ibdmar/inc/enqueue.php`, e a media query em `home.css` /
`subpage.css`, que é onde a escolha acontece.

Uma exceção registrada: `subpage-hero-eventos` não tem o `.webp` grande
porque, nesse caso específico, o WebP saiu **maior** que o JPEG. Vale sempre
comparar antes de comitar.
