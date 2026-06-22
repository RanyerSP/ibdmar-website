<div align="center">

# 🌊 IBDMar | BILOS — Site Institucional

**Instituto Brasileiro de Direito do Mar**

Site institucional multilíngue e painel administrativo, com conteúdo **dinâmico**
gerenciado por banco de dados e servido por um back-end **Node.js**, hospedado
na **Hostinger**.

![Status](https://img.shields.io/badge/status-em%20desenvolvimento-yellow)
![Frontend](https://img.shields.io/badge/frontend-HTML%20%7C%20CSS%20%7C%20JS-blue)
![Backend](https://img.shields.io/badge/backend-Node.js%20%2B%20Express-green)
![Banco](https://img.shields.io/badge/banco-MySQL-orange)
![Hospedagem](https://img.shields.io/badge/hospedagem-Hostinger-673AB7)
![Licença](https://img.shields.io/badge/licença-MIT-lightgrey)

</div>

---

## 📖 Sobre o projeto

Reformulação do site institucional do **IBDMar | BILOS**, associação técnico-científica
fundada em 2015, dedicada à pesquisa, formação e diálogo sobre o Direito do Mar.

O projeto substitui o antigo site em Drupal por uma solução moderna, de fácil manutenção,
com **área administrativa** que permite à equipe de comunicação gerenciar o conteúdo sem
conhecimento técnico.

Todo o conteúdo do site (notícias, eventos, podcast e demais seções) é **dinâmico**:
fica armazenado em um banco de dados **MySQL** e é entregue ao navegador por uma API
**Node.js**. Sempre que a equipe edita algo no painel administrativo, a alteração passa
a aparecer no site automaticamente — **sem mexer em código**.

> ⚠️ **Estado atual:** o frontend ainda exibe dados de exemplo em **modo demonstração**,
> apenas para visualizar o layout. Esse conteúdo fixo será substituído pelos dados reais
> vindos do banco assim que o back-end estiver conectado.

### Principais características

- 🌐 **Multilíngue** — Português, Inglês, Espanhol e Francês
- 📱 **Responsivo** — adapta-se a celulares, tablets e desktops
- ♿ **Acessível** — navegação por teclado, foco visível, suporte a leitores de tela
- 🔍 **Otimizado para SEO** — meta tags e Open Graph
- 🗂 **Painel administrativo** — CRUD completo para notícias, eventos, podcast e mais
- 🔄 **Conteúdo dinâmico** — o site lê os dados diretamente do banco de dados
- ☁️ **Hospedado na Hostinger** — back-end Node.js e banco MySQL no mesmo provedor

---

## 🏗 Como o site funciona (arquitetura)

O conteúdo não fica "chumbado" nos arquivos: ele percorre o seguinte caminho a cada acesso.

```
┌───────────────┐      pede dados      ┌──────────────────┐     consulta     ┌─────────────┐
│   Navegador   │ ───────────────────▶ │   API Node.js    │ ───────────────▶ │   MySQL     │
│  (frontend)   │ ◀─────────────────── │  (Express)       │ ◀─────────────── │  (banco)    │
└───────────────┘    devolve em JSON   └──────────────────┘   devolve linhas └─────────────┘
        ▲                                        ▲
        │                                        │ grava alterações
        │              ┌──────────────────────────┘
        │              │
┌───────────────┐      │
│ Painel Admin  │ ─────┘
│ (equipe edita)│
└───────────────┘
```

1. O **navegador** carrega a página e pede os dados à API (ex.: as notícias).
2. A **API Node.js** consulta o **MySQL** e devolve o conteúdo em formato JSON.
3. O frontend monta a página com esses dados — por isso ele é **dinâmico**.
4. Quando a equipe usa o **painel administrativo**, a alteração é gravada no banco
   e passa a aparecer no site na próxima vez que a página é carregada.

---

## 🗂 Estrutura do projeto

```
ibdmar-website/
├── public/                  # Frontend (servido ao navegador)
│   ├── index.html           # Site institucional
│   ├── css/
│   │   └── style.css        # Estilos do site
│   ├── js/
│   │   ├── script.js        # Interações (menu, idiomas, navegação)
│   │   ├── api.js           # Comunicação com a API Node.js
│   │   └── data.js          # Busca e renderização dos dados do banco
│   └── admin/               # Painel administrativo
│       ├── index.html
│       ├── admin.css
│       └── admin.js
├── server/                  # Back-end Node.js
│   ├── index.js             # Inicialização do servidor Express
│   ├── routes/              # Rotas da API (notícias, eventos, etc.)
│   ├── controllers/         # Lógica de cada recurso
│   ├── db/                  # Conexão e consultas ao MySQL
│   └── .env                 # Credenciais do banco (NÃO versionar)
├── docs/
│   └── arquitetura.md       # Como o frontend e o back-end se conectam
├── .gitignore
├── LICENSE
├── CONTRIBUTING.md
├── package.json
└── README.md
```

---

## 🧰 Tecnologias

**Frontend:** HTML5, CSS3, JavaScript (vanilla)
**Back-end:** Node.js + Express
**Banco de dados:** MySQL
**Hospedagem:** Hostinger (aplicação Node.js + banco MySQL)

---

## ☁️ Hospedagem na Hostinger

O projeto é hospedado **exclusivamente na Hostinger**, que abriga tanto a aplicação
Node.js quanto o banco de dados MySQL.

### 1. Banco de dados (MySQL)

1. No **hPanel**, acesse **Bancos de Dados → MySQL**.
2. Crie um banco e um usuário, anotando **nome do banco, usuário e senha**.
3. Importe a estrutura inicial das tabelas pelo **phpMyAdmin**.

### 2. Back-end (Node.js)

1. No **hPanel**, acesse o painel de **aplicações Node.js**.
2. Aponte a aplicação para a pasta `server/` e defina o arquivo de entrada (`index.js`).
3. Configure as variáveis de ambiente (arquivo `.env`) com as credenciais do MySQL:
   ```env
   DB_HOST=localhost
   DB_USER=seu_usuario
   DB_PASSWORD=sua_senha
   DB_NAME=seu_banco
   PORT=3000
   ```
4. Instale as dependências e inicie a aplicação pelo próprio painel:
   ```bash
   npm install
   npm start
   ```

### 3. Frontend

1. Envie o conteúdo da pasta `public/` para o diretório `public_html/`
   (Gerenciador de Arquivos ou **FTP**).
2. Confirme que o `api.js` aponta para o endereço da sua API na Hostinger.

> 💡 **Dica:** suba apenas o que está *dentro* de `public/` para `public_html/`,
> para que o `index.html` fique na raiz do domínio.

---

## 🛣 Roadmap

- [x] Site institucional multilíngue (PT/EN/ES/FR)
- [x] Painel administrativo (CRUD)
- [x] Camada de API no frontend
- [x] Modo demonstração com dados de exemplo
- [ ] Back-end Node.js + Express
- [ ] Banco de dados MySQL na Hostinger
- [ ] Substituir os dados de exemplo pelo conteúdo real do banco
- [ ] Upload de imagens e PDFs
- [ ] Autenticação real no painel
- [ ] Deploy em produção na Hostinger

---

## 📄 Licença

Distribuído sob a licença MIT. Veja [`LICENSE`](LICENSE) para mais informações.

---

## 👤 Autor

**Ranyer** — desenvolvimento
**Marcelo Pena Guerra** — desenvolvimento

Projeto desenvolvido para o Instituto Brasileiro de Direito do Mar (IBDMar | BILOS).
