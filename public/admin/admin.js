/* ============================================================
   PAINEL ADMINISTRATIVO IBDMar — lógica de demonstração

   IMPORTANTE: este arquivo SIMULA o comportamento de um painel
   real, sem banco de dados. Cada ponto onde o back-end entraria
   está marcado com um comentário "// BACK-END:".

   A peça central é o objeto FORM_SCHEMAS abaixo: ele descreve,
   para cada tabela do banco, quais campos o formulário precisa.
   É essa lista que você traduz em colunas de tabela no MySQL.
   ============================================================ */

/* ------------------------------------------------------------
   DEFINIÇÃO DOS FORMULÁRIOS
   Cada entrada vira uma TABELA no banco. Cada campo vira uma COLUNA.
   - name  -> nome da coluna no banco (chega assim no back-end)
   - label -> texto que o usuário lê
   - type  -> tipo de campo (define também o tipo da coluna)
   - req   -> obrigatório? (NOT NULL no banco)
   ------------------------------------------------------------ */
const FORM_SCHEMAS = {
    noticias: {
        titulo: 'Notícia',
        campos: [
            {name:'titulo',     label:'Título',     type:'text',     req:true},
            {name:'subtitulo',  label:'Subtítulo',  type:'text',     req:false},
            {name:'categoria',  label:'Categoria',  type:'select',   req:true,
                opcoes:['Radar Acadêmico','Panorama Internacional','Panorama Nacional','Institucional','Ao Mar!','Oceano de Oportunidades']},
            {name:'conteudo',   label:'Texto completo', type:'textarea', req:true},
            {name:'imagem',     label:'Imagem de capa', type:'file',  req:false,
                hint:'JPG ou PNG. O banco guarda o caminho do arquivo, não a imagem.'},
            {name:'data',       label:'Data de publicação', type:'date', req:true},
            {name:'status',     label:'Status',     type:'select',   req:true,
                opcoes:['Publicado','Rascunho']},
        ]
    },
    membros: {
        titulo: 'Membro da Diretoria',
        campos: [
            {name:'nome',  label:'Nome completo', type:'text', req:true},
            {name:'cargo', label:'Cargo',         type:'select', req:true,
                opcoes:['Presidência','Vice-Presidência','Secretaria Geral','Tesouraria','Conselho']},
            {name:'foto',  label:'Foto',          type:'file', req:false},
            {name:'ordem', label:'Ordem de exibição', type:'number', req:true,
                hint:'Define a posição do membro na página (1 aparece primeiro).'},
        ]
    },
    episodios: {
        titulo: 'Episódio do Podcast',
        campos: [
            {name:'titulo',       label:'Título do episódio', type:'text', req:true},
            {name:'descricao',    label:'Descrição',          type:'textarea', req:true},
            {name:'convidados',   label:'Convidados',         type:'text', req:false},
            {name:'link_spotify', label:'Link do Spotify',    type:'url', req:false,
                hint:'Cole o link completo do episódio na plataforma.'},
            {name:'data',         label:'Data',               type:'date', req:true},
        ]
    },
    eventos: {
        titulo: 'Evento',
        campos: [
            {name:'nome',     label:'Nome do evento', type:'text', req:true},
            {name:'ano',      label:'Ano',            type:'number', req:true},
            {name:'local',    label:'Local',          type:'text', req:true},
            {name:'data',     label:'Data',           type:'date', req:false},
            {name:'galeria',  label:'Galeria de fotos', type:'file', req:false,
                hint:'Você pode selecionar várias imagens.'},
            {name:'link',     label:'Link externo / anais', type:'url', req:false},
        ]
    },
    parceiros: {
        titulo: 'Parceiro',
        campos: [
            {name:'nome', label:'Nome',  type:'text', req:true},
            {name:'logo', label:'Logotipo', type:'file', req:false},
            {name:'link', label:'Site institucional', type:'url', req:false},
            {name:'tipo', label:'Tipo',  type:'select', req:true,
                opcoes:['Apoio Permanente','Colaboração Institucional']},
        ]
    },
    associados: {
        titulo: 'Associado',
        campos: [
            {name:'nome',     label:'Nome completo', type:'text', req:true},
            {name:'email',    label:'E-mail',        type:'email', req:true},
            {name:'cpf',      label:'CPF',           type:'text', req:true},
            {name:'status',   label:'Status da associação', type:'select', req:true,
                opcoes:['Ativa','Em análise','Pendente de pagamento','Inativa']},
            {name:'validade', label:'Validade',      type:'month', req:false,
                hint:'Mês/ano até quando a associação é válida.'},
        ]
    },
};

/* ============================================================
   DADOS DE DEMONSTRAÇÃO  (preenchem as tabelas sem back-end)
   ------------------------------------------------------------
   A FORMA de cada objeto abaixo é EXATAMENTE a que o back-end
   deverá devolver em GET /api/<entidade> — ou seja, é o desenho
   das colunas de cada tabela no MySQL. Quando o servidor entrar
   no ar e responder, o painel passa a exibir os dados REAIS sem
   precisar mudar uma linha da tela (ver carregarTabela abaixo).

   Para ligar o banco no futuro: implemente as rotas listadas em
   js/api.js. Estes registros de exemplo então deixam de ser usados.
   ============================================================ */
const DADOS_DEMO = {
    noticias: [
        {id:1, titulo:'Prêmio IBDMAR de Tese e Dissertação 2026',          categoria:'Institucional',           data:'2026-05-20', status:'Publicado'},
        {id:2, titulo:'O futuro do Tratado BBNJ na América Latina',         categoria:'Panorama Internacional',  data:'2026-05-18', status:'Publicado'},
        {id:3, titulo:'Grupo de Pesquisa em Direito do Mar CEDIN/IBDMAR',   categoria:'Radar Acadêmico',         data:'2026-05-15', status:'Rascunho'},
        {id:4, titulo:'Senado retoma debate sobre a plataforma continental',categoria:'Panorama Nacional',       data:'2026-05-12', status:'Publicado'},
    ],
    membros: [
        {id:1, nome:'Prof. Dr. Wagner Menezes',             cargo:'Presidência',      ordem:1},
        {id:2, nome:'Prof.ª Dr.ª Carina Costa de Oliveira', cargo:'Vice-Presidência', ordem:2},
        {id:3, nome:'Prof. Dr. Alexandre Pereira da Silva', cargo:'Secretaria Geral', ordem:3},
    ],
    episodios: [
        {id:1, numero:23, titulo:'Soberania marítima e a Amazônia Azul', data:'2026-05-06'},
        {id:2, numero:22, titulo:'BBNJ: o que muda para o Brasil',       data:'2026-04-22'},
    ],
    eventos: [
        {id:1, nome:'IX Congresso IBDMar',   ano:2025, local:'Fortaleza, CE'},
        {id:2, nome:'VIII Congresso IBDMar', ano:2024, local:'Belo Horizonte, MG'},
    ],
    parceiros: [
        {id:1, nome:'IbraChina', tipo:'Apoio Permanente'},
        {id:2, nome:'CEDIN',     tipo:'Colaboração Institucional'},
    ],
    associados: [
        {id:1, nome:'Maria Santos', email:'maria@email.com', status:'Ativa',                 validade:'2026-12'},
        {id:2, nome:'João Pereira', email:'joao@email.com',  status:'Pendente de pagamento', validade:null},
        {id:3, nome:'Ana Lima',     email:'ana@email.com',   status:'Em análise',            validade:null},
    ],
    inscritos: [
        {id:1, email:'contato@exemplo.com',  data:'2026-06-10'},
        {id:2, email:'pesquisa@exemplo.com', data:'2026-06-08'},
    ],
    mensagens: [
        {id:1, nome:'Ana Lima',     assunto:'Associação', data:'2026-06-19', lida:false},
        {id:2, nome:'Carlos Souza', assunto:'Parcerias',  data:'2026-06-17', lida:true},
    ],
};

/* ------------------------------------------------------------
   Utilitários de formatação/segurança
   ------------------------------------------------------------ */
// Escapa texto antes de injetar no HTML (proteção básica contra XSS).
function esc(t){
    if(t == null) return '';
    return String(t)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
// "2026-05-20" -> "20/05/2026"
function dataBR(iso){
    if(!iso) return '—';
    const d = new Date(iso);
    if(isNaN(d)) return esc(iso);
    return d.toLocaleDateString('pt-BR', {timeZone:'UTC'});
}
// "2026-12" -> "12/2026"
function mesAno(iso){
    if(!iso) return '—';
    const m = String(iso).match(/^(\d{4})-(\d{2})/);
    return m ? `${m[2]}/${m[1]}` : esc(iso);
}
// Traduz o texto do status para a classe de cor do CSS (.status.published/pending/draft)
function classeStatus(status){
    if(['Publicado','Ativa'].includes(status)) return 'published';
    if(['Em análise','Pendente de pagamento'].includes(status)) return 'pending';
    return 'draft';
}
// Célula de ações padrão (editar + excluir)
function acoesEditExcluir(entidade){
    return `<td class="actions">
                <button class="btn-icon" onclick="openForm('${entidade}', this)" title="Editar">✎</button>
                <button class="btn-icon danger" onclick="confirmDelete(this)" title="Excluir">🗑</button>
            </td>`;
}

/* ------------------------------------------------------------
   RENDERIZADORES — um registro do banco -> uma linha <tr>
   Atributos usados pela tela:
   - data-id     -> id no banco (editar/excluir)
   - data-busca  -> texto concatenado para a busca (já minúsculo)
   - data-filtro -> valor lido pelo seletor de filtro do painel
   ------------------------------------------------------------ */
// Monta o texto de busca de uma linha (campos relevantes, em minúsculas).
function buscaAttr(...partes){
    return esc(partes.filter(p => p != null && p !== '').join(' ').toLowerCase());
}

const RENDERIZADORES = {
    noticias: n => `
        <tr data-id="${esc(n.id)}" data-busca="${buscaAttr(n.titulo, n.categoria, n.status)}" data-filtro="${esc(n.categoria)}">
            <td>${esc(n.titulo)}</td>
            <td><span class="tag">${esc(n.categoria)}</span></td>
            <td>${dataBR(n.data)}</td>
            <td><span class="status ${classeStatus(n.status)}">${esc(n.status)}</span></td>
            ${acoesEditExcluir('noticias')}
        </tr>`,
    membros: m => `
        <tr data-id="${esc(m.id)}" data-busca="${buscaAttr(m.nome, m.cargo)}" data-filtro="${esc(m.cargo)}">
            <td>${esc(m.nome)}</td>
            <td>${esc(m.cargo)}</td>
            <td>${esc(m.ordem)}</td>
            ${acoesEditExcluir('membros')}
        </tr>`,
    episodios: ep => `
        <tr data-id="${esc(ep.id)}" data-busca="${buscaAttr('ep', ep.numero, ep.titulo)}">
            <td>${ep.numero != null ? 'Ep. ' + esc(ep.numero) : '—'}</td>
            <td>${esc(ep.titulo)}</td>
            <td>${dataBR(ep.data)}</td>
            ${acoesEditExcluir('episodios')}
        </tr>`,
    eventos: ev => `
        <tr data-id="${esc(ev.id)}" data-busca="${buscaAttr(ev.nome, ev.local, ev.ano)}" data-filtro="${esc(ev.ano)}">
            <td>${esc(ev.nome)}</td>
            <td>${esc(ev.ano)}</td>
            <td>${esc(ev.local)}</td>
            ${acoesEditExcluir('eventos')}
        </tr>`,
    parceiros: p => `
        <tr data-id="${esc(p.id)}" data-busca="${buscaAttr(p.nome, p.tipo)}" data-filtro="${esc(p.tipo)}">
            <td>${esc(p.nome)}</td>
            <td><span class="tag">${esc(p.tipo)}</span></td>
            ${acoesEditExcluir('parceiros')}
        </tr>`,
    associados: a => `
        <tr data-id="${esc(a.id)}" data-busca="${buscaAttr(a.nome, a.email, a.status)}" data-filtro="${esc(a.status)}">
            <td>${esc(a.nome)}</td>
            <td>${esc(a.email)}</td>
            <td><span class="status ${classeStatus(a.status)}">${esc(a.status)}</span></td>
            <td>${mesAno(a.validade)}</td>
            ${acoesEditExcluir('associados')}
        </tr>`,
    inscritos: i => `
        <tr data-id="${esc(i.id)}" data-busca="${buscaAttr(i.email)}">
            <td>${esc(i.email)}</td>
            <td>${dataBR(i.data)}</td>
            <td class="actions">
                <button class="btn-icon danger" onclick="confirmDelete(this)" title="Excluir">🗑</button>
            </td>
        </tr>`,
    mensagens: msg => `
        <tr data-id="${esc(msg.id)}" data-busca="${buscaAttr(msg.nome, msg.assunto)}" data-filtro="${esc(msg.assunto)}"${msg.lida ? '' : ' class="unread"'}>
            <td>${esc(msg.nome)}</td>
            <td>${esc(msg.assunto)}</td>
            <td>${dataBR(msg.data)}</td>
            <td class="actions">
                <button class="btn-icon" onclick="alert('No back-end: abre a mensagem completa.')" title="Ver">👁</button>
                <button class="btn-icon danger" onclick="confirmDelete(this)" title="Excluir">🗑</button>
            </td>
        </tr>`,
};

/* ------------------------------------------------------------
   Quais painéis carregar e qual entidade da API cada um usa.
   (o painel "inscritos" lê de API.newsletter — daí o mapeamento)
   ------------------------------------------------------------ */
const PAINEIS = [
    {entidade:'noticias',   apiKey:'noticias'},
    {entidade:'membros',    apiKey:'membros'},
    {entidade:'episodios',  apiKey:'episodios'},
    {entidade:'eventos',    apiKey:'eventos'},
    {entidade:'parceiros',  apiKey:'parceiros'},
    {entidade:'associados', apiKey:'associados'},
    {entidade:'inscritos',  apiKey:'newsletter'},
    {entidade:'mensagens',  apiKey:'mensagens'},
];

/* ============================================================
   CARREGAR uma tabela: tenta a API; sem back-end, usa o demo.
   ============================================================ */
async function carregarTabela(entidade, apiKey){
    const tbody  = document.querySelector(`#panel-${entidade} tbody`);
    const render = RENDERIZADORES[entidade];
    if(!tbody || !render) return;

    const colspan = tbody.closest('table')?.tHead?.rows[0]?.cells.length || 5;
    tbody.innerHTML = `<tr><td colspan="${colspan}" class="table-msg">Carregando…</td></tr>`;

    let lista;
    try{
        // BACK-END: GET /api/<entidade> -> SELECT * FROM <tabela>
        lista = await API[apiKey].listar();
    }catch(erro){
        // Sem back-end conectado: exibe os dados de exemplo.
        lista = DADOS_DEMO[entidade] || [];
        marcarModoDemo();
    }

    montarToolbar(entidade, lista);
    tbody.innerHTML = (lista && lista.length)
        ? lista.map(render).join('')
        : `<tr><td colspan="${colspan}" class="table-msg">Nenhum registro.</td></tr>`;
}

function carregarTodosPaineis(){
    PAINEIS.forEach(p => carregarTabela(p.entidade, p.apiKey));
}

/* Aviso único de que os dados exibidos são de demonstração. */
let modoDemoMarcado = false;
function marcarModoDemo(){
    if(modoDemoMarcado) return;
    modoDemoMarcado = true;
    const banner = document.createElement('div');
    banner.className = 'demo-banner';
    banner.textContent = '⚙ Modo demonstração — dados de exemplo. Conecte o back-end Node/MySQL para gerenciar registros reais.';
    document.body.appendChild(banner);
}

/* ============================================================
   LOGIN / LOGOUT
   ============================================================ */
async function fakeLogin(e){
    e.preventDefault();
    const form = e.target;
    const email = form.email.value;
    const senha = form.senha.value;

    try{
        // BACK-END: POST /api/auth/login verifica no banco e cria sessão.
        await API.auth.login(email, senha);
        entrarNoPainel();
    }catch(erro){
        // Sem back-end ainda: entra mesmo assim (modo demonstração).
        entrarNoPainel();
    }
}

function entrarNoPainel(){
    document.getElementById('login-screen').hidden = true;
    document.getElementById('admin-app').hidden = false;
    // Preenche todas as tabelas (API real quando houver back-end; senão, demo).
    carregarTodosPaineis();
}

async function fakeLogout(){
    try{ await API.auth.logout(); }catch(e){ /* modo demo */ }
    document.getElementById('admin-app').hidden = true;
    document.getElementById('login-screen').hidden = false;
}

/* ============================================================
   NAVEGAÇÃO ENTRE PAINÉIS
   ============================================================ */
function showPanel(name){
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
    document.getElementById('panel-' + name).classList.add('active');
    document.querySelectorAll('.sidebar-nav a').forEach(a => a.classList.remove('active'));
    document.querySelector(`.sidebar-nav a[data-panel="${name}"]`).classList.add('active');
}

/* ============================================================
   ABRIR FORMULÁRIO (Create OU Update)
   - Sem 2º argumento  -> criar novo (formulário vazio)
   - Com a linha (row)  -> editar (formulário preenchido)
   ============================================================ */
function openForm(tipo, botao){
    const schema = FORM_SCHEMAS[tipo];
    if(!schema) return;

    const editando = !!botao;
    document.getElementById('modal-title').textContent =
        (editando ? 'Editar ' : 'Novo(a) ') + schema.titulo;

    // Monta os campos do formulário a partir do schema
    const container = document.getElementById('form-fields');
    container.innerHTML = schema.campos.map(c => construirCampo(c)).join('');

    // BACK-END (modo edição): o servidor já teria preenchido cada
    // campo com SELECT * FROM tabela WHERE id = ?. Aqui, como demo,
    // apenas mostramos o formulário. Guardamos o tipo e o id para o "salvar".
    const form = document.getElementById('entity-form');
    form.dataset.tipo = tipo;
    if(editando){
        const linha = botao.closest('tr');
        form.dataset.editId = linha?.dataset.id || '';
    }else{
        delete form.dataset.editId;
    }

    document.getElementById('modal').hidden = false;
}

/* Gera o HTML de um campo conforme seu tipo */
function construirCampo(c){
    const req = c.req ? '<span class="req">*</span>' : '';
    const obrig = c.req ? 'required' : '';
    const hint = c.hint ? `<p class="hint">${c.hint}</p>` : '';
    let input;

    switch(c.type){
        case 'textarea':
            input = `<textarea name="${c.name}" ${obrig}></textarea>`;
            break;
        case 'select':
            const ops = c.opcoes.map(o => `<option>${o}</option>`).join('');
            input = `<select name="${c.name}" ${obrig}>${ops}</select>`;
            break;
        case 'file':
            input = `<label class="file-drop">📎 Clique para enviar um arquivo
                     <input type="file" name="${c.name}" hidden></label>`;
            break;
        default: // text, email, url, date, number, month
            input = `<input type="${c.type}" name="${c.name}" ${obrig}>`;
    }

    return `<div class="field">
                <label>${c.label}${req}</label>
                ${input}
                ${hint}
            </div>`;
}

function closeForm(){
    document.getElementById('modal').hidden = true;
    document.getElementById('entity-form').reset();
}

/* ============================================================
   SALVAR (Create / Update)
   ============================================================ */
async function fakeSave(e){
    e.preventDefault();
    const form = e.target;
    const tipo = form.dataset.tipo;        // ex: "noticias"
    const id   = form.dataset.editId || null;

    // Coleta todos os campos do formulário num objeto.
    // FormData lê automaticamente cada input pelo atributo "name".
    const fd = new FormData(form);
    const dados = Object.fromEntries(fd.entries());

    try{
        if(id){
            // BACK-END: PUT /api/<tipo>/<id>  ->  UPDATE no banco
            await API[tipo].atualizar(id, dados);
        }else{
            // BACK-END: POST /api/<tipo>      ->  INSERT no banco
            await API[tipo].criar(dados);
        }
        showToast('Registro salvo com sucesso.', 'success');
    }catch(erro){
        // Modo demo: sem back-end, apenas confirma visualmente.
        showToast('Salvo (modo demonstração).', 'success');
    }
    closeForm();
}

/* ============================================================
   EXCLUIR (Delete)
   ============================================================ */
async function confirmDelete(botao){
    if(!confirm('Tem certeza que deseja excluir este registro? Esta ação não pode ser desfeita.')) return;

    const linha = botao.closest('tr');
    const id    = linha.dataset.id;
    // Descobre o tipo pelo painel onde a linha está (ex: "panel-noticias")
    const tipo  = linha.closest('.panel')?.id.replace('panel-','');

    try{
        // BACK-END: DELETE /api/<tipo>/<id>  ->  DELETE FROM tabela WHERE id = ?
        if(id && tipo && API[tipo]) await API[tipo].excluir(id);
    }catch(erro){
        /* modo demo: remove só da tela */
    }

    linha.style.transition = 'opacity .25s';
    linha.style.opacity = '0';
    setTimeout(() => linha.remove(), 250);
    showToast('Registro excluído.', 'danger');
}

/* ============================================================
   BUSCA E FILTRO — cada painel ganha uma barra (busca + seletor)

   No back-end, "busca" viraria WHERE coluna LIKE '%termo%' e o
   seletor viraria WHERE <campo> = ?. Aqui, sem servidor, filtramos
   as linhas já carregadas (data-busca / data-filtro de cada <tr>).
   ============================================================ */
// Valores distintos de um campo na lista (para montar o seletor dinâmico).
function distintos(lista, campo){
    return [...new Set((lista || []).map(x => x[campo]).filter(v => v != null && v !== ''))]
        .sort((a, b) => String(a).localeCompare(String(b), 'pt-BR', {numeric:true}));
}

// Descreve o seletor de filtro de cada painel: {campo, rotulo, opcoes}.
// As opções vêm do FORM_SCHEMAS (mesma fonte dos formulários) quando o
// campo é um "select"; senão, são deduzidas dos próprios dados.
function filtroDe(entidade, lista){
    const doSchema = (ent, campo, rotulo) => {
        const c = FORM_SCHEMAS[ent]?.campos.find(x => x.name === campo);
        return (c && c.opcoes) ? {campo, rotulo, opcoes:c.opcoes} : null;
    };
    switch(entidade){
        case 'noticias':   return doSchema('noticias',  'categoria', 'Todas as categorias');
        case 'membros':    return doSchema('membros',   'cargo',     'Todos os cargos');
        case 'parceiros':  return doSchema('parceiros', 'tipo',      'Todos os tipos');
        case 'associados': return doSchema('associados','status',    'Todos os status');
        case 'eventos':    return {campo:'ano',     rotulo:'Todos os anos',     opcoes:distintos(lista, 'ano')};
        case 'mensagens':  return {campo:'assunto', rotulo:'Todos os assuntos', opcoes:distintos(lista, 'assunto')};
        default:           return null; // episódios e inscritos: apenas busca
    }
}

// Cria/atualiza a barra de busca+filtro de um painel.
function montarToolbar(entidade, lista){
    const panel = document.getElementById(`panel-${entidade}`);
    if(!panel) return;
    let cont = panel.querySelector('.toolbar');
    if(!cont){
        cont = document.createElement('div');
        cont.className = 'toolbar';
        panel.insertBefore(cont, panel.querySelector('table'));
    }
    const cfg = filtroDe(entidade, lista);
    let html = `<input type="search" class="search" placeholder="Buscar…" aria-label="Buscar" oninput="aplicarFiltro('${entidade}')">`;
    if(cfg && cfg.opcoes.length){
        const ops = cfg.opcoes.map(o => `<option value="${esc(o)}">${esc(o)}</option>`).join('');
        html += `<select class="filter" aria-label="${esc(cfg.rotulo)}" onchange="aplicarFiltro('${entidade}')">`
              + `<option value="">${esc(cfg.rotulo)}</option>${ops}</select>`;
    }
    cont.innerHTML = html;
}

// Aplica busca + filtro às linhas já renderizadas do painel.
function aplicarFiltro(entidade){
    const panel = document.getElementById(`panel-${entidade}`);
    if(!panel) return;
    const termo  = (panel.querySelector('.search')?.value || '').trim().toLowerCase();
    const filtro = panel.querySelector('.filter')?.value || '';
    panel.querySelectorAll('tbody tr').forEach(tr => {
        if(!tr.hasAttribute('data-busca')) return; // ignora linhas de "carregando/vazio"
        const busca = tr.getAttribute('data-busca') || '';
        const fval  = tr.getAttribute('data-filtro') || '';
        const ok = (!termo || busca.includes(termo)) && (!filtro || fval === filtro);
        tr.style.display = ok ? '' : 'none';
    });
}

/* ============================================================
   TOAST (mensagem de feedback)
   ============================================================ */
let toastTimer;
function showToast(msg, tipo){
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast show ' + (tipo || '');
    t.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { t.className = 'toast'; }, 2600);
}

/* Fechar modal com Escape */
document.addEventListener('keydown', e => {
    if(e.key === 'Escape' && !document.getElementById('modal').hidden) closeForm();
});
