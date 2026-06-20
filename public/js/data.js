/* ============================================================
   ibdmar-data.js  —  PREENCHE O SITE COM DADOS DO BANCO

   Fluxo completo:
   1. A página carrega com contêineres VAZIOS (só esqueletos).
   2. Este arquivo chama a API (window.API, definida em ibdmar-api.js).
   3. A API conversa com o back-end Node, que lê o banco MySQL.
   4. Os dados voltam como JSON e nós montamos os cards aqui.

   Conceito-chave: "renderização" = transformar um dado (objeto)
   em HTML. A função renderCardNoticia() faz exatamente isso.
   ============================================================ */

/* ------------------------------------------------------------
   Utilitário: escapar texto antes de inserir no HTML.
   Por que isso importa? Se um título tiver "<" ou ">", poderia
   quebrar a página ou abrir brecha de segurança (XSS). Sempre
   trate texto vindo do banco como "não confiável".
   ------------------------------------------------------------ */
function esc(texto){
    if(texto == null) return '';
    return String(texto)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

/* ------------------------------------------------------------
   Formatar data (o banco devolve "2026-05-20", queremos "20 mai 2026")
   ------------------------------------------------------------ */
function formatarData(iso){
    if(!iso) return '';
    const meses = ['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
    const d = new Date(iso);
    if(isNaN(d)) return esc(iso); // se vier num formato inesperado, mostra como está
    return `${d.getDate()} ${meses[d.getMonth()]} ${d.getFullYear()}`;
}

/* ============================================================
   RENDERIZAÇÃO: um objeto "noticia" -> um card HTML

   O objeto vindo do banco tem esta forma (definida pelo back-end):
   {
     id: 42,
     titulo: "ITLOS julga caso...",
     subtitulo: "Parecer redefine...",
     categoria: "Panorama Internacional",
     imagem: "/uploads/noticia42.jpg",   // caminho, não o arquivo
     data: "2026-05-20"
   }
   ============================================================ */
function renderCardNoticia(n, destaque){
    // Se houver imagem do banco, usamos; senão, um placeholder com a sigla.
    const imagemHTML = n.imagem
        ? `<img src="${esc(n.imagem)}" alt="${esc(n.titulo)}" loading="lazy">`
        : `<div class="news-img-placeholder">${esc((n.categoria||'•').substring(0,4).toUpperCase())}</div>`;

    // No card de destaque mostramos o resumo; nos demais, só o título.
    const resumoHTML = destaque && n.subtitulo
        ? `<p>${esc(n.subtitulo)}</p>` : '';

    return `
        <a class="news-card ${destaque ? 'feature' : ''}" data-id="${n.id}" onclick="abrirNoticia(${n.id})">
            <div class="news-card-img-wrap">
                <span class="news-tag">${esc(n.categoria)}</span>
                ${imagemHTML}
            </div>
            <div class="news-card-body">
                <div class="news-meta">${formatarData(n.data)}</div>
                <h3>${esc(n.titulo)}</h3>
                ${resumoHTML}
            </div>
        </a>`;
}

/* Card no formato da PÁGINA de notícias (layout horizontal, com resumo) */
function renderCardNoticiaLista(n){
    const imagemHTML = n.imagem
        ? `<img src="${esc(n.imagem)}" alt="${esc(n.titulo)}" loading="lazy">`
        : `<div class="news-img-placeholder">${esc((n.categoria||'•').substring(0,4).toUpperCase())}</div>`;

    return `
        <a class="news-list-card" data-id="${n.id}" onclick="abrirNoticia(${n.id})">
            <div class="news-list-img">
                <span class="news-tag">${esc(n.categoria)}</span>
                ${imagemHTML}
            </div>
            <div class="news-list-body">
                <div class="news-meta">
                    <span class="news-cat">${esc(n.categoria)}</span>
                    <span>· ${formatarData(n.data)}</span>
                </div>
                <h3>${esc(n.titulo)}</h3>
                ${n.subtitulo ? `<p>${esc(n.subtitulo)}</p>` : ''}
                <span class="read-more">Ler matéria →</span>
            </div>
        </a>`;
}

/* ============================================================
   CARREGAR notícias na HOME
   ============================================================ */
async function carregarNoticiasHome(){
    const grid = document.getElementById('home-news-grid');
    if(!grid) return;

    try{
        // Chama a API. Enquanto o back-end não existe, isto vai falhar
        // e cair no catch -> mostramos dados de exemplo (ver fallback).
        const noticias = await API.noticias.listar();

        if(!noticias || noticias.length === 0){
            grid.innerHTML = '<p class="empty-state">Nenhuma notícia publicada ainda.</p>';
            return;
        }

        // O primeiro card é destaque; os demais, normais.
        grid.innerHTML = noticias.slice(0, 6).map((n, i) =>
            renderCardNoticia(n, i === 0)
        ).join('');

    }catch(erro){
        // FALLBACK didático: sem back-end, mostramos exemplos para você
        // ver o layout funcionando. Quando o Node estiver no ar, esta
        // parte nunca roda.
        grid.innerHTML = DADOS_EXEMPLO.noticias.slice(0,6)
            .map((n,i) => renderCardNoticia(n, i===0)).join('');
        mostrarAvisoModoDemo(grid);
    }
}

/* ============================================================
   CARREGAR a PÁGINA de notícias (com filtro por categoria)
   ============================================================ */
let categoriaAtual = '';

async function carregarPaginaNoticias(categoria = ''){
    const grid = document.getElementById('noticias-list-grid');
    if(!grid) return;
    categoriaAtual = categoria;
    grid.innerHTML = '<div class="news-skeleton"></div><div class="news-skeleton"></div><div class="news-skeleton"></div>';

    try{
        const noticias = await API.noticias.listar(categoria);
        if(!noticias || noticias.length === 0){
            grid.innerHTML = '<p class="empty-state">Nenhuma notícia nesta categoria.</p>';
            return;
        }
        grid.innerHTML = noticias.map(renderCardNoticiaLista).join('');
    }catch(erro){
        // Fallback: filtra os exemplos localmente
        let lista = DADOS_EXEMPLO.noticias;
        if(categoria) lista = lista.filter(n => n.categoria === categoria);
        grid.innerHTML = lista.length
            ? lista.map(renderCardNoticiaLista).join('')
            : '<p class="empty-state">Nenhuma notícia nesta categoria.</p>';
        mostrarAvisoModoDemo(grid);
    }
}

/* Conectar os botões de filtro da página de notícias */
function ativarFiltrosNoticias(){
    document.querySelectorAll('#page-noticias .filter-tab').forEach(btn => {
        btn.addEventListener('click', function(){
            document.querySelectorAll('#page-noticias .filter-tab')
                .forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            // "Todas" tem texto que começa com T; tratamos como sem filtro
            const cat = this.textContent.trim();
            carregarPaginaNoticias(cat.startsWith('Todas') ? '' : cat);
        });
    });
}

/* ============================================================
   ABRIR uma notícia individual (clique no card)
   No futuro, isto abriria a página completa da matéria.
   ============================================================ */
function abrirNoticia(id){
    // BACK-END: buscaria a notícia completa em GET /api/noticias/:id
    // e exibiria numa página dedicada. Por ora, apenas registramos.
    console.log('Abrir notícia id =', id);
}

/* ============================================================
   NEWSLETTER — enviar inscrição para o banco
   ============================================================ */
async function inscreverNewsletter(form){
    const email = form.querySelector('input[type="email"]').value;
    if(!email) return;
    try{
        await API.newsletter.inscrever(email);
        alert('Inscrição realizada! Obrigado.');
        form.reset();
    }catch(erro){
        alert('Não foi possível concluir agora. Tente mais tarde.');
    }
}

/* ============================================================
   CONTATO — enviar mensagem para o banco
   ============================================================ */
async function enviarContato(form){
    const dados = {
        nome:     form.querySelector('[name="nome"]')?.value,
        email:    form.querySelector('[name="email"]')?.value,
        assunto:  form.querySelector('[name="assunto"]')?.value,
        mensagem: form.querySelector('[name="mensagem"]')?.value,
    };
    try{
        await API.mensagens.enviar(dados);
        alert('Mensagem enviada! Retornaremos em breve.');
        form.reset();
    }catch(erro){
        alert('Não foi possível enviar agora. Tente mais tarde.');
    }
}

/* ============================================================
   AVISO DE MODO DEMONSTRAÇÃO
   Aparece só enquanto não há back-end. Some quando a API responder.
   ============================================================ */
let avisoMostrado = false;
function mostrarAvisoModoDemo(){
    if(avisoMostrado) return;
    avisoMostrado = true;
    const aviso = document.createElement('div');
    aviso.className = 'demo-banner';
    aviso.innerHTML = '⚙ Modo demonstração — exibindo dados de exemplo. Conecte o back-end Node para carregar o banco real.';
    document.body.appendChild(aviso);
}

/* ============================================================
   DADOS DE EXEMPLO (fallback didático)
   Esta é a "cara" dos dados que o back-end vai devolver.
   Use como referência ao montar as tabelas e as rotas do Node.
   ============================================================ */
const DADOS_EXEMPLO = {
    noticias: [
        {id:1, titulo:'ITLOS julga caso histórico sobre obrigações climáticas dos Estados costeiros',
         subtitulo:'Parecer consultivo redefine responsabilidades estatais frente à acidificação dos oceanos.',
         categoria:'Panorama Internacional', imagem:null, data:'2026-05-23'},
        {id:2, titulo:'Tratado BBNJ avança em ratificações na América Latina',
         subtitulo:null, categoria:'Radar Acadêmico', imagem:null, data:'2026-05-20'},
        {id:3, titulo:'Novo episódio: Amazônia Azul e segurança marítima',
         subtitulo:null, categoria:'Ao Mar!', imagem:null, data:'2026-05-18'},
        {id:4, titulo:'IBDMar abre inscrições para o XV Encontro Anual',
         subtitulo:null, categoria:'Institucional', imagem:null, data:'2026-05-15'},
        {id:5, titulo:'Senado retoma debate sobre plataforma continental brasileira',
         subtitulo:null, categoria:'Panorama Nacional', imagem:null, data:'2026-05-12'},
        {id:6, titulo:'Editais abertos: bolsas em Direito do Mar 2026/2',
         subtitulo:null, categoria:'Oceano de Oportunidades', imagem:null, data:'2026-05-10'},
        {id:7, titulo:'O que a COP30 significou para os oceanos?',
         subtitulo:'Coluna analisa avanços e impasses do tema oceânico na conferência climática em Belém.',
         categoria:'E o Mar com isso?', imagem:null, data:'2026-05-08'},
    ]
};

/* ============================================================
   INICIALIZAÇÃO
   Roda quando a página termina de carregar.
   ============================================================ */
document.addEventListener('DOMContentLoaded', function(){
    carregarNoticiasHome();
    carregarPaginaNoticias();
    ativarFiltrosNoticias();
});
