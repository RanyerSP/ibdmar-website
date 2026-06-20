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
   BUSCA E FILTRO (no banco, viraria WHERE ... LIKE / WHERE categoria = ?)
   ============================================================ */
function filterTable(input, tableId){
    const termo = input.value.toLowerCase();
    document.querySelectorAll(`#${tableId} tbody tr`).forEach(tr => {
        const texto = tr.cells[0].textContent.toLowerCase();
        tr.style.display = texto.includes(termo) ? '' : 'none';
    });
}
function filterCategoria(select, tableId){
    const cat = select.value;
    document.querySelectorAll(`#${tableId} tbody tr`).forEach(tr => {
        tr.style.display = (!cat || tr.dataset.categoria === cat) ? '' : 'none';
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
