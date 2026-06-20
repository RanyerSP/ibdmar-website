/* ============================================================
   ibdmar-api.js  —  CAMADA DE COMUNICAÇÃO COM O BACK-END

   Este arquivo é a ÚNICA porta de entrada para o servidor Node.
   Em vez de espalhar "fetch()" por todo o código, concentramos
   aqui. Vantagem: se a URL do servidor mudar, você altera em UM
   lugar só.

   Conceito: o back-end Node (Express) vai responder em endereços
   como /api/noticias, /api/eventos, etc. — devolvendo JSON.
   Estas funções fazem o pedido e entregam os dados prontos.
   ============================================================ */

// Endereço base do back-end.
// Em desenvolvimento (seu PC) costuma ser http://localhost:3000
// Em produção (Hostinger VPS) seria algo como https://api.ibdmar.org.br
// Deixe '/api' se o Node servir o site e a API no mesmo domínio.
const API_BASE = '/api';

/* ------------------------------------------------------------
   Função genérica de requisição.
   Todas as outras funções abaixo se apoiam nesta.
   - caminho: ex. '/noticias'
   - opcoes:  método, corpo, etc. (igual ao fetch nativo)
   ------------------------------------------------------------ */
async function apiRequest(caminho, opcoes = {}){
    try{
        const resposta = await fetch(API_BASE + caminho, {
            headers: { 'Content-Type': 'application/json' },
            ...opcoes
        });

        // Se o servidor respondeu com erro (404, 500...), avisamos.
        if(!resposta.ok){
            throw new Error(`Erro ${resposta.status}: ${resposta.statusText}`);
        }

        // 204 = "sucesso, sem conteúdo" (típico de DELETE)
        if(resposta.status === 204) return null;

        return await resposta.json();
    }catch(erro){
        console.error('Falha na comunicação com o servidor:', erro);
        throw erro; // repassa para quem chamou tratar (ex: mostrar aviso)
    }
}

/* ============================================================
   FUNÇÕES DE LEITURA (READ) — usadas pelo SITE público
   Cada uma corresponde a um SELECT no banco, feito pelo Node.
   ============================================================ */

const API = {

    // GET /api/noticias  ->  SELECT * FROM noticias ORDER BY data DESC
    noticias: {
        listar:   (categoria) => apiRequest('/noticias' + (categoria ? `?categoria=${encodeURIComponent(categoria)}` : '')),
        obter:    (id)        => apiRequest(`/noticias/${id}`),
        criar:    (dados)     => apiRequest('/noticias',      { method:'POST',   body: JSON.stringify(dados) }),
        atualizar:(id, dados) => apiRequest(`/noticias/${id}`,{ method:'PUT',    body: JSON.stringify(dados) }),
        excluir:  (id)        => apiRequest(`/noticias/${id}`,{ method:'DELETE' }),
    },

    // Diretoria
    membros: {
        listar:   ()          => apiRequest('/membros'),
        criar:    (dados)     => apiRequest('/membros',       { method:'POST',   body: JSON.stringify(dados) }),
        atualizar:(id, dados) => apiRequest(`/membros/${id}`, { method:'PUT',    body: JSON.stringify(dados) }),
        excluir:  (id)        => apiRequest(`/membros/${id}`, { method:'DELETE' }),
    },

    // Podcast
    episodios: {
        listar:   ()          => apiRequest('/episodios'),
        criar:    (dados)     => apiRequest('/episodios',       { method:'POST',   body: JSON.stringify(dados) }),
        atualizar:(id, dados) => apiRequest(`/episodios/${id}`, { method:'PUT',    body: JSON.stringify(dados) }),
        excluir:  (id)        => apiRequest(`/episodios/${id}`, { method:'DELETE' }),
    },

    // Eventos
    eventos: {
        listar:   ()          => apiRequest('/eventos'),
        criar:    (dados)     => apiRequest('/eventos',       { method:'POST',   body: JSON.stringify(dados) }),
        atualizar:(id, dados) => apiRequest(`/eventos/${id}`, { method:'PUT',    body: JSON.stringify(dados) }),
        excluir:  (id)        => apiRequest(`/eventos/${id}`, { method:'DELETE' }),
    },

    // Parceiros
    parceiros: {
        listar:   ()          => apiRequest('/parceiros'),
        criar:    (dados)     => apiRequest('/parceiros',       { method:'POST',   body: JSON.stringify(dados) }),
        atualizar:(id, dados) => apiRequest(`/parceiros/${id}`, { method:'PUT',    body: JSON.stringify(dados) }),
        excluir:  (id)        => apiRequest(`/parceiros/${id}`, { method:'DELETE' }),
    },

    // Associados
    associados: {
        listar:        ()          => apiRequest('/associados'),
        criar:         (dados)     => apiRequest('/associados',       { method:'POST',   body: JSON.stringify(dados) }),
        atualizar:     (id, dados) => apiRequest(`/associados/${id}`, { method:'PUT',    body: JSON.stringify(dados) }),
        excluir:       (id)        => apiRequest(`/associados/${id}`, { method:'DELETE' }),
        // Consulta pública de status (usada na página Associados do site)
        consultarStatus: (busca)   => apiRequest(`/associados/status?busca=${encodeURIComponent(busca)}`),
    },

    // Newsletter
    newsletter: {
        inscrever: (email) => apiRequest('/newsletter', { method:'POST', body: JSON.stringify({ email }) }),
        listar:    ()      => apiRequest('/newsletter'),
        excluir:   (id)    => apiRequest(`/newsletter/${id}`, { method:'DELETE' }),
    },

    // Mensagens de contato
    mensagens: {
        enviar:  (dados) => apiRequest('/mensagens', { method:'POST', body: JSON.stringify(dados) }),
        listar:  ()      => apiRequest('/mensagens'),
        excluir: (id)    => apiRequest(`/mensagens/${id}`, { method:'DELETE' }),
    },

    // Autenticação do painel admin
    auth: {
        login:  (email, senha) => apiRequest('/auth/login',  { method:'POST', body: JSON.stringify({ email, senha }) }),
        logout: ()             => apiRequest('/auth/logout', { method:'POST' }),
    },
};

/* Deixa o objeto API disponível para os outros scripts da página */
window.API = API;
