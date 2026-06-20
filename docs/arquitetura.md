# IBDMar — Arquitetura Frontend + Back-end Node.js

Este documento explica como os arquivos se conectam e o que falta
construir no back-end. Leia antes de mexer no código.

## Mapa dos arquivos

```
ibdmar-website/
└── public/
    ├── index.html          ← O site público (estrutura)
    ├── css/
    │   └── style.css       ← Visual do site
    ├── js/
    │   ├── script.js       ← Interações do site (menu, idiomas, navegação)
    │   ├── api.js          ← ★ Camada de comunicação com o back-end
    │   └── data.js         ← ★ Busca dados da API e preenche o site
    └── admin/
        ├── index.html      ← Painel administrativo (CRUD)
        ├── admin.css       ← Visual do painel
        └── admin.js        ← Lógica do painel (usa js/api.js)
```

Os arquivos marcados com ★ são os novos, criados para a integração
com banco de dados.

## Como os dados fluem (o conceito central)

```
[ Banco MySQL ]  ←→  [ Back-end Node ]  ←→  [ js/api.js ]  ←→  [ js/data.js ]  →  [ Tela ]
   (Hostinger)         (você vai criar)      (já pronto)            (já pronto)          (HTML)
```

1. O navegador abre o site com contêineres **vazios** (só esqueletos).
2. `js/data.js` chama uma função de `js/api.js`, por exemplo
   `API.noticias.listar()`.
3. Essa função faz um `fetch()` para o back-end Node, ex: `GET /api/noticias`.
4. O Node executa `SELECT * FROM noticias` no MySQL e devolve **JSON**.
5. `js/data.js` transforma esse JSON em cards HTML e insere na página.

> Enquanto o back-end Node **não existe**, o site funciona em "modo
> demonstração": exibe dados de exemplo (`DADOS_EXEMPLO` em
> `js/data.js`) e mostra um aviso no rodapé. Assim você vê o
> layout funcionando antes mesmo do servidor existir.

## O que JÁ está pronto (frontend)

- **`js/api.js`** — todas as chamadas ao servidor, organizadas por
  entidade (`API.noticias`, `API.eventos`, etc.) e por operação CRUD
  (`listar`, `criar`, `atualizar`, `excluir`).
- **`js/data.js`** — renderização das notícias na home e na página
  de notícias, com filtro por categoria, esqueletos de carregamento,
  estado vazio e fallback de demonstração.
- **Painel admin** — formulários, tabelas e ações já apontando para a API.

## O que FALTA construir (back-end Node) — seu próximo passo

O back-end precisa responder às rotas que `js/api.js` chama.
A lista completa de rotas esperadas está em `js/api.js`. As principais:

| Método | Rota                      | O que faz no banco                         |
|--------|---------------------------|--------------------------------------------|
| GET    | `/api/noticias`           | `SELECT * FROM noticias ORDER BY data DESC`|
| GET    | `/api/noticias/:id`       | `SELECT * FROM noticias WHERE id = ?`      |
| POST   | `/api/noticias`           | `INSERT INTO noticias (...)`               |
| PUT    | `/api/noticias/:id`       | `UPDATE noticias SET ... WHERE id = ?`     |
| DELETE | `/api/noticias/:id`       | `DELETE FROM noticias WHERE id = ?`        |
| POST   | `/api/newsletter`         | `INSERT INTO inscritos (email)`            |
| POST   | `/api/mensagens`          | `INSERT INTO mensagens (...)`              |
| POST   | `/api/auth/login`         | verifica usuário e cria sessão             |

O mesmo padrão (GET/POST/PUT/DELETE) se repete para `membros`,
`episodios`, `eventos`, `parceiros` e `associados`.

## Formato dos dados (referência para montar as tabelas)

Cada notícia que o back-end devolve deve ter esta forma:

```json
{
  "id": 42,
  "titulo": "ITLOS julga caso histórico...",
  "subtitulo": "Parecer consultivo redefine...",
  "categoria": "Panorama Internacional",
  "imagem": "/uploads/noticia42.jpg",
  "data": "2026-05-20"
}
```

> Repare: `imagem` é o **caminho** do arquivo, não o arquivo em si.
> A imagem fica numa pasta do servidor; o banco guarda só o texto do caminho.

A definição completa dos campos de cada entidade está no objeto
`FORM_SCHEMAS`, em `admin/admin.js`. Esse objeto é o desenho
direto das suas tabelas no banco.

## Configuração importante

No topo de `js/api.js` existe a constante `API_BASE`:

```javascript
const API_BASE = '/api';
```

- **Desenvolvimento** (seu PC): provavelmente `http://localhost:3000/api`
- **Produção** (Hostinger): o domínio onde o Node estiver rodando

## Hospedagem na Hostinger — atenção

Node.js **não roda** no plano de hospedagem compartilhada comum (esse
só suporta PHP). Para Node você precisa de:

- um plano **VPS** da Hostinger, **ou**
- um serviço dedicado a Node (Railway, Render, Fly.io — têm planos grátis)

O banco MySQL pode continuar na Hostinger normalmente; o Node se
conecta a ele remotamente.

## Próximos passos sugeridos

1. Instalar o Node.js no seu computador.
2. Criar o projeto Node mínimo com Express (o "esqueleto").
3. Desenhar e criar as tabelas no banco (a partir de `FORM_SCHEMAS`).
4. Implementar as rotas, uma entidade por vez (sugestão: começar por notícias).
5. Trocar `API_BASE` e testar o site consumindo dados reais.
