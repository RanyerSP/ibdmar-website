---
name: fe-assets
description: Confere os assets do front-end IBDMar — CSS e JS enfileirados em inc/enqueue.php, versões de cache, as três variantes de cada foto de hero, peso das imagens, fontes, @import e recursos externos. Use ao criar arquivo CSS ou JS novo no tema, ao trocar foto de hero ou qualquer imagem em assets/images/, ao mexer em enqueue.php, e quando o pedido falar em desempenho, carregamento, cache, imagem pesada, WebP ou fonte. Só front-end.
---

# fe-assets — CSS, JS, imagens e fontes do IBDMar

Esta skill persegue uma classe de erro específica: **o arquivo está certo e
simplesmente não chega ao navegador** — ou chega pesando o que não devia.

No IBDMar isso é fácil de acontecer porque `ibdmar_enqueue_assets()`
(`inc/enqueue.php`) liga cada CSS a uma **condição de template**. Criar
`assets/css/congressos.css` e esquecer a condição deixa o arquivo pronto,
versionado, publicado no servidor — e aplicado a nenhuma página. A tela fica
sem estilo e parece erro de CSS.

## 1. Rode o script

```bash
php .claude/skills/fe-assets/verificar-assets.php --diff
```

`--ajuda` lista as 9 conferências; `--json` para encadear.

**Baseline conhecido** (tema inteiro, 2026-11-05): 0 erros e 1 aviso —
`subpage-hero-eventos.jpg` sem o `.webp` de mesmo recorte. Essa é uma **exceção
documentada**, não um pendente: o WebP dessa foto ficou maior que o JPEG e por
isso não foi gerado. O comentário de `ibdmar_hero_bg_style()` em
`inc/enqueue.php` registra isso. Não tente "corrigir".

## 2. Os achados

### `[ERRO] asset que ninguém carrega`

O nome do arquivo não aparece em `inc/enqueue.php`. Duas saídas:

- **O arquivo é novo e deveria carregar** → acrescente em
  `ibdmar_enqueue_assets()`, dentro da condição de template das telas que
  precisam dele. O arquivo tem um exemplo por tipo de página; copie o mais
  parecido.
- **O arquivo não é mais usado** → apague. O deploy sincroniza o tema com
  `rsync --delete`, então ele está sendo publicado no servidor sem função.

Ao acrescentar, lembre de duas coisas que a estrutura do arquivo exige:

1. **A ordem importa.** O laço do fim encadeia as dependências (cada handle
   depende do anterior), e é isso que garante que `tokens.css` chegue antes de
   quem usa os tokens. Entre na ordem certa do `$css_files`, não no fim por
   comodidade.
2. **Um CSS pode servir mais de uma tela.** `home.css` também define o card de
   notícia e o card de vídeo, reaproveitados pela listagem de Notícias, pelas
   "relacionadas" do artigo e pela tela de Vídeos — por isso ele carrega em
   mais lugares do que o nome sugere. Antes de criar um CSS novo, veja se o
   componente não cabe num que já existe.

### `[ERRO] enfileiramento de arquivo inexistente`

O inverso: `enqueue.php` aponta para um caminho que não existe. 404 no
navegador, página sem estilo. E tem um efeito colateral que confunde:
`ibdmar_asset_version()` usa `filemtime()`, que falha, e a versão cai no
`'0.1.0'` fixo — o navegador passa a guardar aquele 404 em cache.

### `[ERRO] @import dentro de CSS`

`@import` só é descoberto depois que o navegador baixou e leu o arquivo que o
contém: os downloads acontecem em série e a renderização espera os dois. O
caminho do tema é `wp_enqueue_style()` com dependência em cadeia, que baixa em
paralelo e mantém a ordem de aplicação.

### `[aviso] hero sem as três versões`

Toda foto de hero precisa de três arquivos ao lado do original, em **qualidade
88**:

| Arquivo | Para quê | Economia medida |
|---|---|---|
| `<nome>.webp` | mesmo recorte, WebP | Home 2,4 MB → 1,5 MB |
| `<nome>-desktop.webp` | 1920px de largura | Home 1,5 MB → 381 KB |
| `<nome>-mobile.webp` | recorte de celular | Home 2,4 MB → ~190 KB |

Faltando uma, nada quebra — `ibdmar_hero_bg_style()` cai no arquivo maior — só
que a economia se perde, e ela é a diferença entre uma Home de 2,4 MB e uma de
190 KB no celular.

As fotos chegam ao hero por dois caminhos: direto
(`ibdmar_hero_bg_style( 'hero-home.jpg' )`, em `hero-home.php`) e por parâmetro
(`'image' => 'subpage-hero-rede.jpg'`, passado ao template-part
`subpage-hero`, cujo padrão é `subpage-hero.jpg`).

**Duas armadilhas ao trocar a foto do hero da Home:**

1. Há um `<link rel="preload">` por variante em `ibdmar_preload_hero_home()`,
   no mesmo `inc/enqueue.php`, com a **media query duplicada** do
   `home.css`. Mudar o breakpoint num lugar e não no outro faz o navegador
   baixar a variante errada — ou duas. O comentário lá avisa; o script não
   pega isso.
2. O nome do arquivo (`'hero-home.jpg'`) aparece em dois lugares:
   `hero-home.php` e `ibdmar_preload_hero_home()`.

### `[aviso] imagem pesada`

Acima de ~500 KB a imagem domina o tempo até a primeira tela no celular.

Fotos de hero **com o conjunto completo** de variantes não entram neste aviso:
o original pesado é de propósito, é a versão de tela larga e retina, e quem não
tem essa tela recebe outra. O que entra é imagem sem rede de proteção — logo,
capa, ilustração solta.

Ordem do que resolve mais: gerar WebP → gerar a `-desktop` de 1920px → gerar a
`-mobile` → só então mexer na qualidade.

### `[aviso] <img> sem width/height`

Sem as medidas o navegador não reserva espaço: o texto é desenhado, a imagem
chega e empurra tudo para baixo. Quem está lendo perde a linha; quem ia clicar
num botão clica no que pulou para o lugar dele.

Os dois atributos podem ser as **medidas reais do arquivo** mesmo que o CSS
mostre outro tamanho — o navegador usa a proporção entre eles.
`ibdmar_moldura()` e `wp_get_attachment_image()` já cuidam disso; `<img>`
escrito à mão não. O script confere só tela pública: a pré-visualização de
upload do painel mostra arquivo de medidas desconhecidas.

### `[aviso] enfileiramento sem versão de cache`

Sem `ibdmar_asset_version( $caminho )`, você publica a correção e continua
vendo o arquivo antigo — e quem visita também, por horas, sem nenhuma forma de
saber disso. Com ela, a URL muda sozinha a cada edição.

### `[aviso] recurso externo no CSS`

O tema hospeda as próprias fontes em `assets/fonts/` por dois motivos:
desempenho (uma conexão a menos antes do primeiro texto) e **LGPD** — pedir um
arquivo a um terceiro entrega o IP de quem visita, sem consentimento. É a mesma
razão pela qual o mapa do rodapé e o script da Hostinger Reach só carregam
depois do aceite de cookies (`inc/enqueue.php`, `assets/js/cookie-consent.js`,
`assets/js/mapa.js`). Terceiro novo segue esse caminho, não um `url()` direto.

## 3. O que o script não vê — confira você

- **CSS carregado onde não precisa.** O script vê se o arquivo carrega em
  algum lugar, não se carrega **só** onde deveria. CSS de uma tela que entra
  em todas é peso em todas.
- **Regra morta dentro de um CSS vivo.** Classe que nenhum template mais usa.
  Para checar uma suspeita: `grep -rn "ibdmar-nome-da-classe" wp-content/themes/ibdmar`.
- **Se a foto nova faz sentido no recorte.** O hero corta a imagem de formas
  diferentes em celular e desktop. Rosto ou texto importante perto da borda
  desaparece em uma das pontas.
- **`GUIA-IMAGENS.md` e o manual.** A tabela de tamanhos **não se escreve à
  mão**: `php docs/manual/gerar-tabela-imagens.php` a gera a partir das
  declarações dos campos de upload do painel, e o job `lint` recusa o pull
  request se os documentos ficaram atrás. Campo de imagem novo no painel →
  rode o gerador. Ele para com erro, em vez de gerar tabela errada, quando o
  campo novo não foi nomeado ou quando a frase do campo não bate com o
  `min_w`/`min_h` declarado.

## 4. Como responder ao Ranyer

Ele é iniciante e pediu para aprender junto. Então:

- diga o efeito na tela, não o nome do problema: "esse CSS não está sendo
  aplicado em nenhuma página" explica melhor que "asset não enfileirado";
- em peso de imagem, dê o número: "2,3 MB na primeira tela do celular";
- apagar arquivo e trocar foto são decisões dele. Liste o que achou e espere.
