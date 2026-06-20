<div align="center">

# 🌊 IBDMar | BILOS — Site Institucional

**Instituto Brasileiro de Direito do Mar**

Site institucional multilíngue e painel administrativo para gestão de conteúdo,
preparados para integração com banco de dados via back-end Node.js.

![Status](https://img.shields.io/badge/status-em%20desenvolvimento-yellow)
![Frontend](https://img.shields.io/badge/frontend-HTML%20%7C%20CSS%20%7C%20JS-blue)
![Backend](https://img.shields.io/badge/backend-Node.js%20(planejado)-green)
![Licença](https://img.shields.io/badge/licença-MIT-lightgrey)

</div>

---

## 📖 Sobre o projeto

Reformulação do site institucional do **IBDMar | BILOS**, associação técnico-científica
fundada em 2015, dedicada à pesquisa, formação e diálogo sobre o Direito do Mar.

O projeto substitui o antigo site em Drupal por uma solução moderna, de fácil manutenção,
com **área administrativa** que permite à equipe de comunicação gerenciar o conteúdo sem
conhecimento técnico.

### Principais características

- 🌐 **Multilíngue** — Português, Inglês, Espanhol e Francês
- 📱 **Responsivo** — adapta-se a celulares, tablets e desktops
- ♿ **Acessível** — navegação por teclado, foco visível, suporte a leitores de tela
- 🔍 **Otimizado para SEO** — meta tags e Open Graph
- 🗂 **Painel administrativo** — CRUD completo para notícias, eventos, podcast e mais
- 🔌 **Pronto para banco de dados** — camada de API isolada para integração com Node.js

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
│   │   ├── api.js           # Camada de comunicação com o back-end
│   │   └── data.js          # Busca e renderização de dados
│   └── admin/               # Painel administrativo
│       ├── index.html
│       ├── admin.css
│       └── admin.js
├── docs/                    # Documentação técnica
│   └── arquitetura.md       # Como o frontend e o back-end se conectam
├── .gitignore
├── LICENSE
├── CONTRIBUTING.md
├── package.json
└── README.md
```

---

## 🚀 Como executar (frontend)

O frontend é estático e funciona sem instalação. Para visualizar localmente:

**Opção 1 — abrir direto no navegador**
```bash
# Basta abrir o arquivo
public/index.html
```

**Opção 2 — servidor local (recomendado)**

Um servidor local evita problemas com caminhos e simula melhor o ambiente real.
Se você tiver o Node.js instalado:

```bash
npx serve public
```

Ou com Python (já vem instalado em muitos sistemas):

```bash
cd public
python -m http.server 8000
# Acesse http://localhost:8000
```

> 💡 Sem back-end conectado, o site roda em **modo demonstração**, exibindo dados
> de exemplo. Veja [`docs/arquitetura.md`](docs/arquitetura.md) para entender o fluxo.

---

## 🛣 Roadmap

- [x] Site institucional multilíngue (PT/EN/ES/FR)
- [x] Painel administrativo (CRUD)
- [x] Camada de API no frontend
- [x] Modo demonstração com dados de exemplo
- [ ] Back-end Node.js + Express
- [ ] Banco de dados MySQL (Hostinger)
- [ ] Upload de imagens e PDFs
- [ ] Autenticação real no painel
- [ ] Deploy em produção

---

## 🧰 Tecnologias

**Atual (frontend):** HTML5, CSS3, JavaScript (vanilla)
**Planejado (back-end):** Node.js, Express, MySQL

---

## 📄 Licença

Distribuído sob a licença MIT. Veja [`LICENSE`](LICENSE) para mais informações.

---

## 👤 Autor

**Ranyer** — desenvolvimento
**Marcelo Pena Guerra** - desenvolvimento

Projeto desenvolvido para o Instituto Brasileiro de Direito do Mar (IBDMar | BILOS).
