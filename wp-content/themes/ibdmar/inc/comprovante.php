<?php
/**
 * Comprovante de pagamento do associado — pasta privada + download com dono
 * verificado (2026-10-02).
 *
 * O PROBLEMA QUE ISSO RESOLVE
 *
 * O comprovante era gravado no caminho normal de uploads e a Minha Área
 * linkava o arquivo direto:
 *
 *     <a href="https://ibdmar.org/wp-content/uploads/2026/10/comprovante.pdf">
 *
 * Esse endereço é servido pelo próprio servidor web, ANTES do PHP rodar —
 * logo, sem sessão, sem login, sem checagem nenhuma. Qualquer pessoa com o
 * endereço baixava o comprovante, e endereços de upload são previsíveis
 * (comprovante.pdf, comprovante-1.pdf, comprovante-2.pdf...). Um documento
 * financeiro com nome e valor de outra pessoa: dado pessoal exposto, Art. 46
 * da LGPD (o controlador deve proteger o dado de acesso não autorizado).
 *
 * COMO FICA AGORA — três camadas, nessa ordem de importância:
 *
 *   1. O download passa pelo PHP (ibdmar_comprovante_download()), que só
 *      entrega o arquivo para o associado dono dele ou para a equipe. O link
 *      na tela deixa de ser o arquivo e passa a ser /?ibdmar_comprovante=ID.
 *   2. O arquivo sai do caminho normal e vai para uploads/ibdmar-privado/,
 *      com um .htaccess que nega acesso direto — assim nem o endereço real do
 *      arquivo funciona mais. Vale para o envio pelo painel e, desde
 *      2026-10-03, também para o campo "Comprovante" da tela do associado no
 *      wp-admin.
 *   3. O nome do arquivo ganha um prefixo aleatório, então mesmo que o
 *      .htaccess fosse ignorado por um servidor mal configurado, não há nome
 *      para adivinhar.
 *
 * E a página de anexo do WordPress (/?attachment_id=ID), que mostrava o link
 * do arquivo, responde 404 para comprovante (seção 4).
 *
 * ATENÇÃO, DEPLOY: a camada 2 depende de .htaccess, que o Apache e o
 * LiteSpeed (a Hostinger usa LiteSpeed) leem, mas o Nginx IGNORA. Se um dia o
 * site mudar para Nginx, é preciso negar /wp-content/uploads/ibdmar-privado/
 * na configuração do servidor. As camadas 1 e 3 valem em qualquer servidor.
 *
 * ATENÇÃO, DADOS ANTIGOS: comprovantes enviados antes desta mudança
 * continuam onde estavam (no caminho público). O download novo funciona para
 * eles, mas o arquivo antigo segue acessível pelo endereço direto. Para
 * fechar: reenviar o comprovante pelo painel (Associados > formulário), que
 * grava a cópia nova na pasta privada e, desde 2026-10-03, apaga o anexo
 * antigo (seção 5). Se o antigo não for apagado (ele não pertence ao
 * associado, ou está em uso em outro lugar), apagar à mão em Mídia.
 *
 * Desde 2026-10-21 há também o comando `wp ibdmar privado
 * mover-comprovantes-antigos` (seção 7), que move para a pasta privada, sem
 * reenvio, todo comprovante que ainda está fora dela — no homolog, pelo
 * workflow "Manutenção homolog", comando privado-mover-comprovantes.
 *
 * OUTROS ARQUIVOS PRIVADOS (2026-10-21): o PDF dos livros, que é benefício
 * de associado, também sai do caminho público, para a subpasta
 * uploads/ibdmar-privado/livros/ (seção 6; o download é
 * ibdmar_livro_pdf_download(), em inc/associado.php). Comprovante fica sempre
 * direto em uploads/ibdmar-privado/, nunca numa subpasta: é isso que deixa
 * ibdmar_comprovante_eh_comprovante() separar um do outro pelo lugar do
 * arquivo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Pasta dentro de wp-content/uploads/ onde os comprovantes ficam. */
const IBDMAR_COMPROVANTE_SUBDIR = 'ibdmar-privado';

/**
 * Subpasta de IBDMAR_COMPROVANTE_SUBDIR para o PDF dos livros (2026-10-21).
 * Ver "OUTROS ARQUIVOS PRIVADOS" no topo do arquivo.
 */
const IBDMAR_PRIVADO_SUBDIR_LIVROS = 'livros';

/* =========================================================================
 * 1. ENVIO — pasta privada e nome imprevisível
 * ========================================================================= */

/**
 * Envia o comprovante para a pasta privada.
 *
 * Embrulha ibdmar_admin_enviar_arquivo() (inc/admin-uploads.php, que já trata
 * os erros de upload) com dois filtros temporários, adicionados só durante
 * este envio e removidos logo depois — assim nenhum outro upload do site
 * (capa de notícia, PDF de publicação) cai na pasta privada por acidente.
 *
 * @param string $campo   Nome do campo em $_FILES.
 * @param int    $post_id Post 'associado' ao qual o anexo pertence.
 * @param string $rotulo  Nome do campo em português, para a mensagem de erro.
 * @return int ID do anexo, ou 0 se falhou.
 */
function ibdmar_comprovante_enviar( $campo, $post_id, $rotulo ) {
	ibdmar_comprovante_desviar_upload();

	$ibdmar_id = ibdmar_admin_enviar_arquivo( $campo, $post_id, $rotulo );

	ibdmar_comprovante_parar_desvio();

	return $ibdmar_id;
}

/**
 * Liga o desvio: o próximo arquivo enviado vai para a pasta privada, com nome
 * aleatório. Usado pelo envio do painel (acima) e pelo do wp-admin (abaixo).
 *
 * O filtro do nome entra com prioridade PHP_INT_MAX, depois de qualquer outro
 * filtro que mexa no arquivo. No caminho do wp-admin ele é ligado enquanto o
 * 'wp_handle_upload_prefilter' do ACF (prioridade 20) está rodando; o
 * WordPress inclui na mesma rodada um callback de prioridade maior adicionado
 * assim (WP_Hook::resort_active_iterations()).
 */
function ibdmar_comprovante_desviar_upload() {
	add_filter( 'upload_dir', 'ibdmar_comprovante_upload_dir' );
	add_filter( 'wp_handle_upload_prefilter', 'ibdmar_comprovante_nome_aleatorio', PHP_INT_MAX );

	ibdmar_comprovante_preparar_pasta();
}

/** Desliga o desvio de ibdmar_comprovante_desviar_upload(). */
function ibdmar_comprovante_parar_desvio() {
	remove_filter( 'wp_handle_upload_prefilter', 'ibdmar_comprovante_nome_aleatorio', PHP_INT_MAX );
	remove_filter( 'upload_dir', 'ibdmar_comprovante_upload_dir' );
}

/**
 * Comprovante enviado pelo wp-admin, no campo "Comprovante" da tela do
 * associado (campo de arquivo do ACF).
 *
 * No wp-admin o ACF não passa por ibdmar_comprovante_enviar(): o arquivo sobe
 * pela janela de Mídia do WordPress, num pedido à parte (async-upload.php), e
 * até 2026-10-03 ia para o caminho público (uploads/2026/10/), com o nome
 * original.
 *
 * O ACF chama 'acf/upload_prefilter/name=comprovante' só quando o envio vem
 * deste campo (ele reconhece o campo pelo _acfuploader do pedido), antes de o
 * arquivo ser gravado. O filtro é de validação e não muda o arquivo, então
 * aqui ele só liga o mesmo desvio do painel. O desvio se desliga sozinho
 * quando o arquivo termina de ser gravado ('wp_handle_upload'); se o envio
 * falhar antes, ele vai até o fim do pedido, que só tem este arquivo.
 *
 * @param array $erros   Erros de validação do ACF até aqui.
 * @param array $arquivo Arquivo enviado (não é alterado).
 * @param array $campo   Campo do ACF.
 * @return array Os mesmos erros.
 */
add_filter( 'acf/upload_prefilter/name=comprovante', 'ibdmar_comprovante_desviar_upload_acf', 10, 3 );
function ibdmar_comprovante_desviar_upload_acf( $erros, $arquivo, $campo ) {
	if ( empty( $erros ) ) {
		ibdmar_comprovante_desviar_upload();
		add_filter( 'wp_handle_upload', 'ibdmar_comprovante_fim_upload_acf' );
	}

	return $erros;
}

/** Filtro 'wp_handle_upload': o arquivo do wp-admin já foi gravado. */
function ibdmar_comprovante_fim_upload_acf( $upload ) {
	ibdmar_comprovante_parar_desvio();
	remove_filter( 'wp_handle_upload', 'ibdmar_comprovante_fim_upload_acf' );

	return $upload;
}

/**
 * Troca a subpasta do upload (normalmente /2026/10) pela pasta privada.
 * Filtro 'upload_dir' — só está ativo durante o desvio (acima).
 */
function ibdmar_comprovante_upload_dir( $dirs ) {
	$dirs['subdir'] = '/' . IBDMAR_COMPROVANTE_SUBDIR;
	$dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
	$dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];

	return $dirs;
}

/**
 * Prefixa o nome do arquivo com 16 caracteres aleatórios, mantendo o nome
 * original depois do prefixo — o endereço fica impossível de adivinhar e a
 * equipe continua reconhecendo o arquivo na tela do painel (o prefixo é
 * escondido na exibição por ibdmar_comprovante_nome()).
 *
 * Filtro 'wp_handle_upload_prefilter' — roda antes de o arquivo ser gravado.
 */
function ibdmar_comprovante_nome_aleatorio( $arquivo ) {
	$arquivo['name'] = wp_generate_password( 16, false ) . '-' . $arquivo['name'];

	return $arquivo;
}

/**
 * Cria a pasta privada e grava os dois arquivos que a protegem:
 *
 *   - .htaccess: nega qualquer acesso direto (Apache/LiteSpeed). As duas
 *     sintaxes porque a do Apache mudou na versão 2.4.
 *   - index.php: se o servidor ignorar o .htaccess, ao menos a listagem do
 *     conteúdo da pasta não aparece. É o mesmo arquivo "vazio" que o próprio
 *     WordPress espalha pelas pastas dele.
 *
 * Roda a cada envio (não a cada visita). O index.php só é criado se faltar.
 * O .htaccess é reescrito sempre que o conteúdo estiver diferente do
 * esperado, não só quando falta: um arquivo editado à mão, cortado ou de uma
 * versão antiga destas regras deixaria a pasta aberta sem ninguém perceber,
 * porque a proteção é o conteúdo dele, não o fato de existir.
 */
function ibdmar_comprovante_preparar_pasta() {
	// false: não criar a pasta do mês — a pasta que interessa é a nossa, e o
	// filtro upload_dir já está ativo quando esta função é chamada.
	$ibdmar_uploads = wp_upload_dir( null, false );

	if ( empty( $ibdmar_uploads['path'] ) || ! empty( $ibdmar_uploads['error'] ) ) {
		return;
	}

	ibdmar_privado_preparar_pasta( $ibdmar_uploads['path'] );
}

/**
 * O trabalho de ibdmar_comprovante_preparar_pasta(), para uma pasta dada pelo
 * caminho completo (2026-10-21): serve também à subpasta dos livros e à
 * mudança de arquivos já enviados (seção 6), que não passam pelo filtro
 * upload_dir. A subpasta ganha os mesmos dois arquivos: o .htaccess da pasta
 * de cima já vale para ela no Apache e no LiteSpeed, mas a proteção não deve
 * depender de ninguém ter apagado ou editado aquele.
 *
 * @param string $ibdmar_pasta Caminho completo da pasta.
 * @return bool true se a pasta existe no fim.
 */
function ibdmar_privado_preparar_pasta( $ibdmar_pasta ) {
	if ( ! $ibdmar_pasta || ( ! file_exists( $ibdmar_pasta ) && ! wp_mkdir_p( $ibdmar_pasta ) ) ) {
		return false;
	}

	$ibdmar_regras = "# Gerado pelo tema IBDMAR — ver inc/comprovante.php.\n"
		. "# Nada nesta pasta pode ser baixado direto: os arquivos (comprovantes,\n"
		. "# PDF dos livros) saem só pelo PHP, que confere quem está pedindo.\n"
		. "<IfModule mod_authz_core.c>\n"
		. "\tRequire all denied\n"
		. "</IfModule>\n"
		. "<IfModule !mod_authz_core.c>\n"
		. "\tOrder allow,deny\n"
		. "\tDeny from all\n"
		. "</IfModule>\n";

	$ibdmar_htaccess = $ibdmar_pasta . '/.htaccess';
	$ibdmar_atual    = file_exists( $ibdmar_htaccess ) ? file_get_contents( $ibdmar_htaccess ) : false; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- arquivo local.

	if ( $ibdmar_atual !== $ibdmar_regras ) {
		file_put_contents( $ibdmar_htaccess, $ibdmar_regras ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- arquivo de configuração local, sem WP_Filesystem disponível fora do wp-admin.
	}

	$ibdmar_index = $ibdmar_pasta . '/index.php';
	if ( ! file_exists( $ibdmar_index ) ) {
		file_put_contents( $ibdmar_index, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- idem.
	}

	return is_dir( $ibdmar_pasta );
}

/* =========================================================================
 * 2. EXIBIÇÃO — o link que vai para a tela
 * ========================================================================= */

/**
 * Endereço do download protegido de um comprovante.
 *
 * Usar SEMPRE isto no lugar de $comprovante['url'] (que é o endereço do
 * arquivo em si, e é justamente o que não deve ir para a tela).
 *
 * @param array|int $comprovante Valor do campo ACF 'comprovante' (array) ou o
 *                               ID do anexo.
 * @return string Endereço, ou '' se não houver anexo.
 */
function ibdmar_comprovante_url( $comprovante ) {
	if ( is_array( $comprovante ) ) {
		// O ACF devolve as duas chaves ('ID' e 'id'); aceitar ambas evita um
		// link vazio se a versão do plugin mudar uma delas.
		$ibdmar_id = isset( $comprovante['ID'] ) ? (int) $comprovante['ID'] : 0;
		if ( ! $ibdmar_id && isset( $comprovante['id'] ) ) {
			$ibdmar_id = (int) $comprovante['id'];
		}
	} else {
		$ibdmar_id = (int) $comprovante;
	}

	if ( ! $ibdmar_id ) {
		return '';
	}

	return add_query_arg( 'ibdmar_comprovante', $ibdmar_id, home_url( '/' ) );
}

/**
 * Nome do arquivo para mostrar na tela, sem o prefixo aleatório que
 * ibdmar_comprovante_nome_aleatorio() adicionou. Arquivos antigos (sem
 * prefixo) passam intactos.
 *
 * @param array|string $comprovante Valor do campo ACF, ou o nome do arquivo.
 * @return string
 */
function ibdmar_comprovante_nome( $comprovante ) {
	$ibdmar_nome = is_array( $comprovante )
		? (string) ( isset( $comprovante['filename'] ) ? $comprovante['filename'] : '' )
		: (string) $comprovante;

	return (string) preg_replace( '/^[A-Za-z0-9]{16}-/', '', $ibdmar_nome );
}

/* =========================================================================
 * 3. DOWNLOAD — quem pode baixar o quê
 * ========================================================================= */

/**
 * Entrega o comprovante pedido em /?ibdmar_comprovante=ID, se quem pediu
 * tiver direito a ele.
 *
 * Em 'template_redirect' porque aí o WordPress já sabe quem está logado e
 * nada foi impresso na tela ainda (dá para mandar os cabeçalhos do arquivo).
 * Vale tanto para a Minha Área quanto para o painel: as duas são páginas do
 * site, não do wp-admin.
 *
 * Quem pode: o associado dono do cadastro, e a equipe com acesso ao painel
 * (mesma regra de inc/auth-security.php — a equipe precisa conferir o
 * comprovante para aprovar o pagamento).
 */
add_action( 'template_redirect', 'ibdmar_comprovante_download' );
function ibdmar_comprovante_download() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- leitura de arquivo, não altera nada; a autorização é feita abaixo.
	if ( empty( $_GET['ibdmar_comprovante'] ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- idem.
	$ibdmar_anexo_id = absint( $_GET['ibdmar_comprovante'] );

	// Sem sessão não há como saber se o arquivo é desta pessoa: manda logar.
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) );
		exit;
	}

	$ibdmar_anexo = $ibdmar_anexo_id ? get_post( $ibdmar_anexo_id ) : null;

	if ( ! $ibdmar_anexo || 'attachment' !== $ibdmar_anexo->post_type ) {
		ibdmar_comprovante_nao_encontrado();
	}

	// O anexo precisa ser o comprovante de um associado — não qualquer arquivo
	// da Mídia. Duas checagens: o anexo pertence a um post 'associado', e o
	// campo 'comprovante' desse associado aponta de volta para este anexo.
	// Só o post_parent não bastaria: ele é só uma etiqueta no anexo, e um
	// arquivo reaproveitado poderia carregar o parent de outro registro.
	$ibdmar_associado_id = (int) $ibdmar_anexo->post_parent;

	if ( ! $ibdmar_associado_id || 'associado' !== get_post_type( $ibdmar_associado_id ) ) {
		ibdmar_comprovante_nao_encontrado();
	}

	// Terceiro parâmetro false: devolve o valor cru do campo (o ID do anexo),
	// não o array formatado pelo ACF.
	$ibdmar_campo = function_exists( 'get_field' )
		? (int) get_field( 'comprovante', $ibdmar_associado_id, false )
		: 0;

	if ( $ibdmar_campo !== $ibdmar_anexo_id ) {
		ibdmar_comprovante_nao_encontrado();
	}

	$ibdmar_dono = function_exists( 'get_field' )
		? (int) get_field( 'usuario_vinculado', $ibdmar_associado_id, false )
		: 0;

	$ibdmar_pode = ( $ibdmar_dono && get_current_user_id() === $ibdmar_dono )
		|| ibdmar_pode_usar_painel();

	// Mesma resposta de "não existe" para quem não tem direito: um associado
	// testando números de ID não descobre quantos comprovantes existem nem
	// quais IDs são de outras pessoas.
	if ( ! $ibdmar_pode ) {
		ibdmar_comprovante_nao_encontrado();
	}

	$ibdmar_caminho = get_attached_file( $ibdmar_anexo_id );

	if ( ! $ibdmar_caminho || ! file_exists( $ibdmar_caminho ) ) {
		ibdmar_comprovante_nao_encontrado();
	}

	$ibdmar_ext  = strtolower( (string) pathinfo( $ibdmar_caminho, PATHINFO_EXTENSION ) );
	$ibdmar_tipo = get_post_mime_type( $ibdmar_anexo_id );

	// Se algum buffer de saída estiver aberto (plugin de cache, por exemplo),
	// o conteúdo dele sairia emendado no arquivo e corromperia o download.
	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}

	nocache_headers();
	header( 'Content-Type: ' . ( $ibdmar_tipo ? $ibdmar_tipo : 'application/octet-stream' ) );
	header( 'Content-Length: ' . filesize( $ibdmar_caminho ) );
	// 'attachment' (baixar) e não 'inline' (abrir na tela): além de combinar
	// com o botão "Baixar comprovante", um arquivo aberto na tela rodaria no
	// endereço do próprio site — um HTML ou SVG enviado como comprovante
	// poderia executar script como se fosse página nossa. Com 'attachment' +
	// nosniff isso não acontece.
	header( 'Content-Disposition: attachment; filename="comprovante-ibdmar' . ( $ibdmar_ext ? '.' . $ibdmar_ext : '' ) . '"' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex, nofollow' );

	readfile( $ibdmar_caminho ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- entrega do arquivo; WP_Filesystem carregaria tudo em memória.
	exit;
}

/**
 * Encerra o pedido como "não encontrado". Usado tanto quando o arquivo não
 * existe quanto quando existe mas não é de quem pediu — de propósito, para
 * não confirmar a existência do arquivo de outra pessoa.
 */
function ibdmar_comprovante_nao_encontrado() {
	wp_die(
		esc_html__( 'Arquivo não encontrado.', 'ibdmar' ),
		esc_html__( 'Arquivo não encontrado', 'ibdmar' ),
		array( 'response' => 404 )
	);
}

/* =========================================================================
 * 4. PÁGINA DE ANEXO — o comprovante não tem uma
 * ========================================================================= */

/**
 * O anexo é (ou foi) o comprovante de um associado? Basta um destes:
 *
 *   - pertence a um post 'associado' (post_parent);
 *   - o arquivo está direto na pasta privada (não numa subpasta dela);
 *   - é o valor do campo 'comprovante' de algum associado (um arquivo
 *     escolhido da biblioteca pode ter outro pai, ou nenhum).
 *
 * "Direto na pasta privada" desde 2026-10-21: o PDF dos livros também fica
 * nela, na subpasta livros/, e não é comprovante. O download dos livros
 * (ibdmar_livro_pdf_download(), em inc/associado.php) recusa todo anexo que
 * esta função diz ser comprovante; com a pasta inteira contando, recusaria
 * todos os livros.
 *
 * Para "é um arquivo privado, de qualquer tipo", ver ibdmar_anexo_privado().
 *
 * @param int $anexo_id ID do anexo.
 * @return bool
 */
function ibdmar_comprovante_eh_comprovante( $anexo_id ) {
	$anexo_id = (int) $anexo_id;
	$anexo    = $anexo_id ? get_post( $anexo_id ) : null;

	if ( ! $anexo || 'attachment' !== $anexo->post_type ) {
		return false;
	}

	if ( $anexo->post_parent && 'associado' === get_post_type( $anexo->post_parent ) ) {
		return true;
	}

	if ( ibdmar_comprovante_na_pasta_privada( $anexo_id ) ) {
		return true;
	}

	return (bool) ibdmar_comprovante_associados_com_anexo( $anexo_id );
}

/**
 * O arquivo do anexo está direto em uploads/ibdmar-privado/, onde só ficam
 * comprovantes? Arquivo de uma subpasta (o PDF dos livros, em livros/) não
 * conta desde 2026-10-21; para ele, ibdmar_anexo_na_pasta_privada().
 *
 * @param int $anexo_id ID do anexo.
 * @return bool
 */
function ibdmar_comprovante_na_pasta_privada( $anexo_id ) {
	$ibdmar_arquivo = get_attached_file( (int) $anexo_id, true );
	$ibdmar_pasta   = ibdmar_privado_pasta();

	if ( ! $ibdmar_arquivo || '' === $ibdmar_pasta ) {
		return false;
	}

	return wp_normalize_path( dirname( $ibdmar_arquivo ) ) === wp_normalize_path( $ibdmar_pasta );
}

/**
 * O arquivo do anexo está em qualquer lugar de uploads/ibdmar-privado/
 * (subpastas incluídas)? 2026-10-21.
 *
 * @param int $anexo_id ID do anexo.
 * @return bool
 */
function ibdmar_anexo_na_pasta_privada( $anexo_id ) {
	$ibdmar_arquivo = get_attached_file( (int) $anexo_id, true );
	$ibdmar_pasta   = ibdmar_privado_pasta();

	if ( ! $ibdmar_arquivo || '' === $ibdmar_pasta ) {
		return false;
	}

	return 0 === strpos( wp_normalize_path( $ibdmar_arquivo ), trailingslashit( wp_normalize_path( $ibdmar_pasta ) ) );
}

/**
 * O anexo é um arquivo privado: um comprovante
 * (ibdmar_comprovante_eh_comprovante()) ou qualquer arquivo da pasta privada,
 * como o PDF de um livro (2026-10-21).
 *
 * É o que vale para a página de anexo, o redirect para ela, o oEmbed e a API
 * de Mídia (abaixo). Antes de 2026-10-21 essas checagens usavam
 * ibdmar_comprovante_eh_comprovante(), que contava a pasta privada inteira;
 * ela passou a contar só a pasta de cima, e estas continuam valendo para o
 * PDF dos livros: a página de anexo dele mandaria (redirect_canonical(),
 * publicação é tipo público) para o endereço do arquivo, com o prefixo
 * aleatório que é a terceira camada da proteção.
 *
 * @param int $anexo_id ID do anexo.
 * @return bool
 */
function ibdmar_anexo_privado( $anexo_id ) {
	return ibdmar_comprovante_eh_comprovante( $anexo_id ) || ibdmar_anexo_na_pasta_privada( $anexo_id );
}

/**
 * Caminho completo de uploads/ibdmar-privado/ (ou de uma subpasta dela), sem
 * barra no fim. '' se a pasta de uploads não estiver configurada.
 *
 * O basedir não muda com o desvio do envio (ibdmar_comprovante_upload_dir()
 * só troca subdir, path e url), então esta função dá o mesmo resultado com o
 * desvio ligado ou não.
 *
 * @param string $subpasta Subpasta (ex.: IBDMAR_PRIVADO_SUBDIR_LIVROS), ou ''.
 * @return string
 */
function ibdmar_privado_pasta( $subpasta = '' ) {
	$ibdmar_uploads = wp_upload_dir( null, false );

	if ( empty( $ibdmar_uploads['basedir'] ) || ! empty( $ibdmar_uploads['error'] ) ) {
		return '';
	}

	$subpasta = trim( (string) $subpasta, '/' );

	return untrailingslashit( $ibdmar_uploads['basedir'] ) . '/' . IBDMAR_COMPROVANTE_SUBDIR . ( '' !== $subpasta ? '/' . $subpasta : '' );
}

/**
 * Associados cujo campo 'comprovante' aponta para este anexo, em qualquer
 * status (lixeira inclusive).
 *
 * @param int $anexo_id ID do anexo.
 * @param int $exceto   Associado a deixar de fora da busca.
 * @return int[] IDs dos associados.
 */
function ibdmar_comprovante_associados_com_anexo( $anexo_id, $exceto = 0 ) {
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'associado',
				'post_status'    => array_values( get_post_stati() ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'post__not_in'   => $exceto ? array( (int) $exceto ) : array(),
				'meta_key'       => 'comprovante', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- só em página de anexo e ao trocar/apagar comprovante.
				'meta_value'     => (string) (int) $anexo_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- idem.
				'lang'           => '',
				'no_found_rows'  => true,
			)
		)
	);
}

/**
 * Responde 404 na página de anexo de um comprovante (/?attachment_id=N e os
 * outros endereços que levam à mesma página).
 *
 * Todo arquivo da Mídia tem uma página de anexo. No homolog ela redireciona
 * para o próprio arquivo (páginas de anexo desligadas, o padrão desde o
 * WordPress 6.4), e quem faz isso é redirect_canonical(), na prioridade 10
 * deste gancho. Só que o WordPress só redireciona quando o post a que o
 * anexo pertence é público, e 'associado' não é: para o comprovante de um
 * cadastro aprovado, o redirect não acontecia e o tema mostrava a página do
 * anexo (single.php) com o link para o arquivo, para qualquer visitante que
 * testasse números.
 *
 * Prioridade 1, antes de redirect_canonical(). Ele sai desta requisição por
 * precaução: num 404 com ?attachment_id= ele procura o anexo de novo e
 * redireciona para o endereço dele. Hoje esse endereço é o próprio
 * ?attachment_id= (nada acontece), mas passaria a ser
 * /associado/<nome-do-cadastro>/<anexo>/ se o tipo 'associado' um dia
 * ganhar endereço público.
 *
 * A resposta é a mesma de um ID que não existe (o 404 do tema), para não
 * confirmar que ali há um arquivo. Vale para todo mundo, equipe inclusive:
 * a equipe baixa o comprovante pelo painel. Os endereços que chegariam aqui
 * por redirect (/?p=N, /?page_id=N) são tratados logo abaixo.
 *
 * Desde 2026-10-21 vale para todo arquivo privado (ibdmar_anexo_privado()),
 * não só comprovante: o PDF dos livros também mora na pasta privada, e a
 * página de anexo dele, que é filho de uma publicação (tipo público),
 * redirecionaria para o endereço do arquivo.
 *
 * A checagem é "página de um post só, e esse post é um anexo", e não
 * is_attachment(): com ?post_type=attachment&name=<slug> (ou &p=N) o
 * WordPress acha o anexo como um post comum e só marca is_attachment()
 * quando o anexo não tem pai. Com &preview=true, que tira o
 * redirect_canonical() do caminho, o tema mostrava a mesma página com o link
 * do arquivo.
 */
add_action( 'template_redirect', 'ibdmar_comprovante_sem_pagina_de_anexo', 1 );
function ibdmar_comprovante_sem_pagina_de_anexo() {
	if ( ! is_singular() ) {
		return;
	}

	$ibdmar_anexo = get_queried_object();

	if ( ! $ibdmar_anexo instanceof WP_Post || 'attachment' !== $ibdmar_anexo->post_type || ! ibdmar_anexo_privado( $ibdmar_anexo->ID ) ) {
		return;
	}

	global $wp_query, $post;

	// set_404() só troca as marcações (is_404, is_attachment...); o anexo
	// continuaria na consulta e o index.php do tema o mostraria com o link.
	// Esvazia a consulta como fica num ID que não existe.
	$wp_query->set_404();
	$wp_query->posts             = array();
	$wp_query->post              = null;
	$wp_query->post_count        = 0;
	$wp_query->found_posts       = 0;
	$wp_query->max_num_pages     = 0;
	$wp_query->queried_object    = null;
	$wp_query->queried_object_id = 0;
	$post                        = null; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- o global foi preenchido com o anexo por WP::register_globals().

	status_header( 404 );
	nocache_headers();
	remove_action( 'template_redirect', 'redirect_canonical' );
}

/**
 * /?p=N e /?page_id=N com o ID de um comprovante: 404 direto, sem redirect.
 *
 * Esses endereços procuram post e página, não anexo, então não acham nada e
 * dão 404. Só que, no 404, redirect_canonical() procura o ID em qualquer
 * tipo de post e, achando o anexo, manda (301) para a página dele,
 * /?attachment_id=N, que cai no 404 acima. O arquivo não aparecia, mas o 301
 * no meio do caminho confirmava que existe um anexo naquele ID, e um ID
 * vazio dá 404 direto. Aqui o redirect é cancelado e os dois casos ficam
 * iguais.
 *
 * @param string|false $redirect_url Endereço para onde o WordPress mandaria.
 * @return string|false
 */
add_filter( 'redirect_canonical', 'ibdmar_comprovante_sem_redirect_para_anexo' );
function ibdmar_comprovante_sem_redirect_para_anexo( $redirect_url ) {
	if ( ! $redirect_url || ! is_404() ) {
		return $redirect_url;
	}

	// Os mesmos três parâmetros que redirect_canonical() olha no 404.
	$ibdmar_id = max( (int) get_query_var( 'p' ), (int) get_query_var( 'page_id' ), (int) get_query_var( 'attachment_id' ) );

	// Todo arquivo privado, como a página de anexo acima (2026-10-21).
	if ( $ibdmar_id && ibdmar_anexo_privado( $ibdmar_id ) ) {
		return false;
	}

	return $redirect_url;
}

/**
 * oEmbed (a "prévia de link" em /wp-json/oembed/1.0/embed?url=...) de um
 * comprovante: 404, como a página. Sem isto, a API devolvia 200 com o título
 * do anexo — o prefixo aleatório mais o nome original do arquivo, que costuma
 * trazer o nome de quem pagou — para qualquer visitante que testasse
 * ?attachment_id=N, e um ID vazio dá 404: varrendo os números, dava para
 * listar os comprovantes. O WordPress só confere se o anexo é "publicamente
 * visível", e o de um cadastro aprovado é (herda o status do associado).
 *
 * @param int $post_id ID que o WordPress achou para a URL pedida.
 * @return int
 */
add_filter( 'oembed_request_post_id', 'ibdmar_comprovante_sem_oembed' );
function ibdmar_comprovante_sem_oembed( $post_id ) {
	// Todo arquivo privado, como a página de anexo (2026-10-21).
	if ( $post_id && ibdmar_anexo_privado( $post_id ) ) {
		return 0;
	}

	return $post_id;
}

/**
 * Comprovante fora da API de Mídia (/wp-json/wp/v2/media) para quem não é da
 * equipe do painel (2026-10-21).
 *
 * A lista de Mídia da API mostrava, para qualquer conta logada (associado
 * incluído), o comprovante de todo cadastro aprovado: o WordPress libera o
 * anexo cujo post de origem está publicado, sem olhar se o tipo desse post é
 * público. A rota inteira já sai para quem não usa o wp-admin
 * (ibdmar_esconder_usuarios_da_api(), em inc/protecao-site.php); isto é a
 * segunda camada, para Colaborador e Autor, que usam o wp-admin mas não o
 * painel, e para o caso de a primeira mudar um dia.
 *
 * Na lista ('rest_attachment_query') saem da consulta os casos de
 * ibdmar_anexo_privado(): anexo de um 'associado', arquivo em qualquer lugar
 * da pasta privada (o PDF dos livros incluído, desde 2026-10-21, em
 * livros/) e anexo apontado pelo campo 'comprovante'. No item (/media/<id>,
 * e o _embed de outras rotas) a resposta é a mesma de um ID que não existe.
 *
 * @param array $args Argumentos da consulta de anexos.
 * @return array
 */
add_filter( 'rest_attachment_query', 'ibdmar_comprovante_fora_da_api' );
function ibdmar_comprovante_fora_da_api( $args ) {
	if ( ibdmar_pode_usar_painel() ) {
		return $args;
	}

	global $wpdb;

	$ibdmar_associados = get_posts(
		array(
			'post_type'      => 'associado',
			'post_status'    => array_values( get_post_stati() ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'lang'           => '',
			'no_found_rows'  => true,
		)
	);
	if ( $ibdmar_associados ) {
		$args['post_parent__not_in'] = array_merge(
			isset( $args['post_parent__not_in'] ) ? (array) $args['post_parent__not_in'] : array(),
			array_map( 'intval', $ibdmar_associados )
		);
	}

	$ibdmar_campos = $wpdb->get_col( "SELECT pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = 'comprovante' AND p.post_type = 'associado' AND pm.meta_value <> ''" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- consulta só da API de Mídia, para quem não é da equipe.
	$ibdmar_campos = array_filter( array_map( 'intval', (array) $ibdmar_campos ) );
	if ( $ibdmar_campos ) {
		$args['post__not_in'] = array_merge(
			isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(),
			$ibdmar_campos
		);
	}

	// _wp_attached_file é o caminho relativo a uploads/ (ex.:
	// ibdmar-privado/abc…-comprovante.pdf). O WordPress põe % dos dois lados.
	$ibdmar_meta = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();
	$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- idem.
		'relation' => 'AND',
		array(
			'key'     => '_wp_attached_file',
			'value'   => IBDMAR_COMPROVANTE_SUBDIR . '/',
			'compare' => 'NOT LIKE',
		),
	);
	if ( $ibdmar_meta ) {
		$args['meta_query'][] = $ibdmar_meta;
	}

	return $args;
}

/**
 * Segunda metade de ibdmar_comprovante_fora_da_api(): um comprovante pedido
 * pelo ID (ou embutido em outra resposta) vira "ID inválido", com o mesmo
 * código e o mesmo texto que o WordPress usa para um ID que não existe.
 * Desde 2026-10-21 vale para todo arquivo privado (ibdmar_anexo_privado()),
 * como a lista.
 *
 * @param WP_REST_Response $resposta Resposta do anexo.
 * @param WP_Post          $anexo    Anexo.
 * @return WP_REST_Response|WP_Error
 */
add_filter( 'rest_prepare_attachment', 'ibdmar_comprovante_fora_da_api_item', 10, 2 );
function ibdmar_comprovante_fora_da_api_item( $resposta, $anexo ) {
	if ( ! $anexo instanceof WP_Post || ibdmar_pode_usar_painel() || ! ibdmar_anexo_privado( $anexo->ID ) ) {
		return $resposta;
	}

	return new WP_Error(
		'rest_post_invalid_id',
		__( 'Invalid post ID.' ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- o texto do próprio WordPress, de propósito (ver acima).
		array( 'status' => 404 )
	);
}

/* =========================================================================
 * 5. COMPROVANTE QUE SAI DE USO — o arquivo sai junto
 * ========================================================================= */

/**
 * Apaga de vez (banco e disco) o anexo de um comprovante que saiu de uso.
 *
 * Só apaga se o anexo pertence a este associado (post_parent), não é o
 * comprovante de outro associado e não é a imagem destacada de nenhum post.
 * Um arquivo escolhido da biblioteca e reaproveitado fica onde está.
 *
 * @param int $anexo_id     ID do anexo.
 * @param int $associado_id Associado de quem o comprovante era.
 * @return bool true se apagou.
 */
function ibdmar_comprovante_descartar( $anexo_id, $associado_id ) {
	$anexo_id     = (int) $anexo_id;
	$associado_id = (int) $associado_id;
	$anexo        = $anexo_id ? get_post( $anexo_id ) : null;

	if ( ! $anexo || 'attachment' !== $anexo->post_type || ! $associado_id || (int) $anexo->post_parent !== $associado_id ) {
		return false;
	}

	if ( ibdmar_comprovante_associados_com_anexo( $anexo_id, $associado_id ) ) {
		return false;
	}

	global $wpdb;
	$ibdmar_destaque = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s LIMIT 1", (string) $anexo_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- consulta pontual, só ao trocar/apagar comprovante.
	if ( $ibdmar_destaque ) {
		return false;
	}

	return (bool) wp_delete_attachment( $anexo_id, true );
}

/**
 * Troca de comprovante: o arquivo anterior é apagado.
 *
 * Antes ele ficava na Mídia e no disco: um documento financeiro que ninguém
 * mais usava, sem dono na tela, e que a exclusão do cadastro não levava
 * junto. O filtro do ACF pega as duas telas que trocam o comprovante: o
 * painel (update_field() em inc/admin-associados.php) e a tela do associado
 * no wp-admin. Nesse ponto o banco ainda tem o valor anterior.
 *
 * Esvaziar o campo não apaga o arquivo; ele sai quando o cadastro for
 * apagado de vez (abaixo), o que inclui a limpeza automática da lixeira.
 *
 * @param mixed      $valor   Valor novo (ID do anexo).
 * @param int|string $post_id Post do campo.
 * @param array      $campo   Campo do ACF.
 * @return mixed O mesmo valor.
 */
add_filter( 'acf/update_value/name=comprovante', 'ibdmar_comprovante_ao_trocar', 10, 3 );
function ibdmar_comprovante_ao_trocar( $valor, $post_id, $campo ) {
	if ( ! is_numeric( $post_id ) || 'associado' !== get_post_type( (int) $post_id ) ) {
		return $valor;
	}

	$ibdmar_anterior = (int) get_post_meta( (int) $post_id, 'comprovante', true );
	$ibdmar_novo     = is_numeric( $valor ) ? (int) $valor : 0;

	if ( $ibdmar_anterior && $ibdmar_novo && $ibdmar_anterior !== $ibdmar_novo ) {
		ibdmar_comprovante_descartar( $ibdmar_anterior, (int) $post_id );
	}

	return $valor;
}

/**
 * Associado apagado de vez: apaga o comprovante atual e qualquer outro
 * arquivo dele que esteja na pasta privada (um comprovante enviado no
 * wp-admin e não usado, por exemplo). Os outros anexos do associado ficam,
 * como o WordPress faz.
 *
 * ATENÇÃO, LIXEIRA: "apagado de vez" não depende de alguém esvaziar a
 * lixeira. O "Excluir" do painel só manda o associado para a lixeira
 * (wp_trash_post() em inc/admin-associados.php), e nessa hora o comprovante
 * fica. Mas o WordPress esvazia a lixeira sozinho: o cron diário
 * 'wp_scheduled_delete' passa wp_delete_post() em tudo o que está lá há mais
 * de EMPTY_TRASH_DAYS dias (30, se o wp-config.php não definir outro valor),
 * e é aí que esta função roda. Na prática, o associado excluído pelo painel
 * perde o comprovante, no banco e no disco, uns 30 dias depois. O cadastro
 * em si (número, categoria, datas, status de pagamento) já sumia nessa mesma
 * limpeza antes desta função existir; o que mudou é que o arquivo não fica
 * mais solto na Mídia, sem cadastro.
 *
 * Guardar o comprovante depois de excluído o cadastro (retenção contábil,
 * LGPD Art. 16, I) é decisão do jurídico. Se for preciso, dá para: baixar o
 * arquivo antes de excluir; sair desta função quando quem apaga é a limpeza
 * automática (doing_action( 'wp_scheduled_delete' )), e aí o arquivo volta a
 * ficar solto na Mídia como antes; ou aumentar EMPTY_TRASH_DAYS no
 * wp-config.php, que vale para o site inteiro (0 desliga a lixeira e faz o
 * "Excluir" apagar na hora). O pedido de exclusão da Minha Área não passa
 * por aqui: ele mantém o cadastro e o comprovante (ibdmar_apagar_associado()
 * em inc/privacidade.php).
 *
 * Roda antes de o WordPress soltar os anexos do post e apagar os campos.
 */
add_action( 'before_delete_post', 'ibdmar_comprovante_apagar_com_associado' );
function ibdmar_comprovante_apagar_com_associado( $post_id ) {
	if ( 'associado' !== get_post_type( $post_id ) ) {
		return;
	}

	$ibdmar_anexos = array( (int) get_post_meta( $post_id, 'comprovante', true ) );

	$ibdmar_filhos = get_children(
		array(
			'post_parent' => (int) $post_id,
			'post_type'   => 'attachment',
			'fields'      => 'ids',
		)
	);
	foreach ( $ibdmar_filhos as $ibdmar_filho ) {
		if ( ibdmar_comprovante_na_pasta_privada( $ibdmar_filho ) ) {
			$ibdmar_anexos[] = (int) $ibdmar_filho;
		}
	}

	foreach ( array_unique( array_filter( $ibdmar_anexos ) ) as $ibdmar_anexo_id ) {
		ibdmar_comprovante_descartar( $ibdmar_anexo_id, $post_id );
	}
}

/* =========================================================================
 * 6. ARQUIVO JÁ ENVIADO QUE PASSA A SER PRIVADO (2026-10-21)
 * ========================================================================= */

/**
 * Move para a pasta privada um anexo que já está na Mídia, fora dela.
 *
 * A seção 1 desvia o arquivo na hora do envio; esta move um que já foi
 * gravado no caminho público (uploads/AAAA/MM/): o PDF de um livro, que o
 * painel envia pelo caminho normal e só depois grava no campo 'arquivo_pdf'
 * (ver ibdmar_livro_pdf_para_privado(), em inc/associado.php), e os
 * comprovantes enviados antes de 2026-10-02 (comando da seção 7).
 *
 * O anexo continua o mesmo (mesmo ID, mesmo post_parent, mesmo campo que o
 * aponta); mudam o arquivo no disco e o caminho gravado nele:
 *
 *   - o arquivo e os tamanhos gerados a partir dele (a miniatura de um PDF,
 *     as versões menores de uma imagem, a original de uma imagem reduzida e
 *     as cópias de uma imagem editada) vão juntos para a pasta privada, com
 *     o mesmo prefixo aleatório de ibdmar_comprovante_nome_aleatorio() —
 *     a terceira camada da proteção vale também para o que é movido;
 *   - _wp_attached_file e os metadados passam a apontar para lá, então
 *     get_attached_file() (que os downloads usam) acha o arquivo no lugar
 *     novo;
 *   - outro anexo que aponte para o mesmo arquivo (a cópia que o Polylang
 *     cria para cada idioma quando a tradução da Mídia está ligada) é
 *     atualizado junto, senão ficaria apontando para um arquivo que não
 *     existe mais.
 *
 * O guid do anexo fica como está: o WordPress não o usa para achar o
 * arquivo, e a regra dele é nunca mudar o guid.
 *
 * Se um dos arquivos não puder ser movido, os já movidos voltam para o
 * lugar e nada é gravado no banco.
 *
 * @param int    $anexo_id ID do anexo.
 * @param string $subpasta Subpasta da pasta privada: '' para comprovante,
 *                         IBDMAR_PRIVADO_SUBDIR_LIVROS para o PDF de livro.
 * @return array|WP_Error array( 'de' => caminho antigo, 'para' => caminho
 *                        novo (relativos a uploads/), 'movido' => bool,
 *                        'irmaos' => IDs dos outros anexos atualizados ).
 */
function ibdmar_mover_anexo_para_privado( $anexo_id, $subpasta = '' ) {
	$anexo_id = (int) $anexo_id;
	$subpasta = trim( (string) $subpasta, '/' );

	if ( ! $anexo_id || 'attachment' !== get_post_type( $anexo_id ) ) {
		return new WP_Error( 'ibdmar_privado_nao_anexo', 'não é um anexo da Mídia' );
	}

	// Só nomes simples: o valor vira parte de um caminho no disco.
	if ( '' !== $subpasta && ! preg_match( '/^[a-z0-9-]+$/', $subpasta ) ) {
		return new WP_Error( 'ibdmar_privado_subpasta', 'subpasta inválida' );
	}

	$ibdmar_relativo = (string) get_post_meta( $anexo_id, '_wp_attached_file', true );
	$ibdmar_origem   = get_attached_file( $anexo_id, true );
	$ibdmar_destino  = ibdmar_privado_pasta( $subpasta );

	if ( '' === $ibdmar_relativo || ! $ibdmar_origem ) {
		return new WP_Error( 'ibdmar_privado_sem_caminho', 'o anexo não tem arquivo gravado (_wp_attached_file)' );
	}
	if ( '' === $ibdmar_destino ) {
		return new WP_Error( 'ibdmar_privado_sem_uploads', 'pasta de uploads indisponível' );
	}

	$ibdmar_pasta_origem = dirname( $ibdmar_origem );

	if ( wp_normalize_path( $ibdmar_pasta_origem ) === wp_normalize_path( $ibdmar_destino ) ) {
		return array(
			'de'     => $ibdmar_relativo,
			'para'   => $ibdmar_relativo,
			'movido' => false,
			'irmaos' => array(),
		);
	}

	if ( ! file_exists( $ibdmar_origem ) ) {
		return new WP_Error( 'ibdmar_privado_sem_arquivo', 'o arquivo não existe no disco: ' . $ibdmar_relativo );
	}

	// A pasta de cima sempre, com o .htaccess dela, e a subpasta se houver.
	if ( ! ibdmar_privado_preparar_pasta( ibdmar_privado_pasta() ) || ( '' !== $subpasta && ! ibdmar_privado_preparar_pasta( $ibdmar_destino ) ) || ! wp_is_writable( $ibdmar_destino ) ) {
		return new WP_Error( 'ibdmar_privado_pasta', 'não foi possível criar ou gravar na pasta privada: ' . $ibdmar_destino );
	}

	$ibdmar_prefixo = wp_generate_password( 16, false );
	$ibdmar_nomes   = array(); // nome antigo => nome novo, para não mover duas vezes o mesmo arquivo.
	$ibdmar_mover   = array(); // caminho antigo => caminho novo.

	$ibdmar_novo_nome = function ( $nome ) use ( &$ibdmar_nomes, &$ibdmar_mover, $ibdmar_prefixo, $ibdmar_pasta_origem, $ibdmar_destino ) {
		$nome = wp_basename( (string) $nome );
		if ( '' === $nome ) {
			return $nome;
		}
		if ( isset( $ibdmar_nomes[ $nome ] ) ) {
			return $ibdmar_nomes[ $nome ];
		}
		// Tamanho que já não está no disco: o nome fica, não há o que mover.
		if ( ! file_exists( $ibdmar_pasta_origem . '/' . $nome ) ) {
			return $nome;
		}
		// wp_unique_filename() só se o nome já existir (com o prefixo
		// aleatório, praticamente nunca): sem isso, ela põe "-1" em todo
		// nome que termina como um tamanho de imagem ("-150x150").
		$novo = $ibdmar_prefixo . '-' . $nome;
		if ( file_exists( $ibdmar_destino . '/' . $novo ) ) {
			$novo = wp_unique_filename( $ibdmar_destino, $novo );
		}

		$ibdmar_nomes[ $nome ] = $novo;

		$ibdmar_mover[ $ibdmar_pasta_origem . '/' . $nome ] = $ibdmar_destino . '/' . $novo;

		return $novo;
	};

	$ibdmar_nome_principal = $ibdmar_novo_nome( wp_basename( $ibdmar_origem ) );

	$ibdmar_meta = wp_get_attachment_metadata( $anexo_id, true );
	if ( is_array( $ibdmar_meta ) ) {
		if ( ! empty( $ibdmar_meta['sizes'] ) && is_array( $ibdmar_meta['sizes'] ) ) {
			foreach ( $ibdmar_meta['sizes'] as $ibdmar_tamanho => $ibdmar_dados ) {
				if ( ! empty( $ibdmar_dados['file'] ) ) {
					$ibdmar_meta['sizes'][ $ibdmar_tamanho ]['file'] = $ibdmar_novo_nome( $ibdmar_dados['file'] );
				}
			}
		}
		if ( ! empty( $ibdmar_meta['original_image'] ) ) {
			$ibdmar_meta['original_image'] = $ibdmar_novo_nome( $ibdmar_meta['original_image'] );
		}
	}

	$ibdmar_backup = get_post_meta( $anexo_id, '_wp_attachment_backup_sizes', true );
	if ( is_array( $ibdmar_backup ) ) {
		foreach ( $ibdmar_backup as $ibdmar_tamanho => $ibdmar_dados ) {
			if ( is_array( $ibdmar_dados ) && ! empty( $ibdmar_dados['file'] ) ) {
				$ibdmar_backup[ $ibdmar_tamanho ]['file'] = $ibdmar_novo_nome( $ibdmar_dados['file'] );
			}
		}
	}

	$ibdmar_movidos = array();
	foreach ( $ibdmar_mover as $ibdmar_de => $ibdmar_para ) {
		if ( ! ibdmar_privado_mover_arquivo( $ibdmar_de, $ibdmar_para ) ) {
			foreach ( $ibdmar_movidos as $ibdmar_voltar_de => $ibdmar_voltar_para ) {
				ibdmar_privado_mover_arquivo( $ibdmar_voltar_para, $ibdmar_voltar_de );
			}
			return new WP_Error( 'ibdmar_privado_mover', 'não foi possível mover ' . wp_basename( $ibdmar_de ) . ' (nada foi alterado)' );
		}
		$ibdmar_movidos[ $ibdmar_de ] = $ibdmar_para;
	}

	update_attached_file( $anexo_id, $ibdmar_destino . '/' . $ibdmar_nome_principal );
	$ibdmar_novo_relativo = (string) get_post_meta( $anexo_id, '_wp_attached_file', true );

	if ( is_array( $ibdmar_meta ) ) {
		// Imagens guardam o caminho também nos metadados.
		if ( isset( $ibdmar_meta['file'] ) ) {
			$ibdmar_meta['file'] = $ibdmar_novo_relativo;
		}
		wp_update_attachment_metadata( $anexo_id, $ibdmar_meta );
	}
	if ( is_array( $ibdmar_backup ) ) {
		update_post_meta( $anexo_id, '_wp_attachment_backup_sizes', $ibdmar_backup );
	}

	// Outros anexos do mesmo arquivo (cópias do Polylang por idioma). Lidos
	// pelo caminho antigo, que ainda é o deles. Quem decide se o arquivo pode
	// ir para a pasta privada confere estes também (para o PDF dos livros,
	// ibdmar_livro_pdf_motivo_para_nao_mover(), em inc/associado.php).
	$ibdmar_irmaos = ibdmar_privado_anexos_do_mesmo_arquivo( $anexo_id, $ibdmar_relativo );
	foreach ( $ibdmar_irmaos as $ibdmar_irmao ) {
		update_post_meta( $ibdmar_irmao, '_wp_attached_file', $ibdmar_novo_relativo );
		if ( is_array( $ibdmar_meta ) ) {
			update_post_meta( $ibdmar_irmao, '_wp_attachment_metadata', $ibdmar_meta );
		}
		clean_post_cache( $ibdmar_irmao );
	}

	clean_post_cache( $anexo_id );

	return array(
		'de'     => $ibdmar_relativo,
		'para'   => $ibdmar_novo_relativo,
		'movido' => true,
		'irmaos' => $ibdmar_irmaos,
	);
}

/**
 * Move um arquivo no disco. rename() não atravessa sistemas de arquivos
 * diferentes; nesse caso, copia e apaga o original.
 *
 * @param string $de   Caminho atual.
 * @param string $para Caminho novo.
 * @return bool
 */
function ibdmar_privado_mover_arquivo( $de, $para ) {
	if ( @rename( $de, $para ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.rename_rename -- a falha é tratada logo abaixo.
		return true;
	}

	if ( @copy( $de, $para ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- idem.
		if ( @unlink( $de ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink -- idem.
			return true;
		}
		// Sem apagar o original, a cópia não fica: o arquivo continuaria
		// público e o banco apontaria para a cópia.
		@unlink( $para ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink -- idem.
	}

	return false;
}

/**
 * Os OUTROS anexos que apontam para o mesmo arquivo deste (mesmo
 * _wp_attached_file): as cópias que o Polylang cria para cada idioma quando
 * a tradução da Mídia está ligada. ibdmar_mover_anexo_para_privado() muda o
 * caminho deles junto (2026-10-21).
 *
 * @param int    $anexo_id ID do anexo.
 * @param string $relativo Opcional: o caminho a procurar, se já não for o
 *                         gravado no anexo.
 * @return int[] IDs, sem o próprio anexo.
 */
function ibdmar_privado_anexos_do_mesmo_arquivo( $anexo_id, $relativo = '' ) {
	global $wpdb;

	$anexo_id = (int) $anexo_id;
	$relativo = '' !== (string) $relativo ? (string) $relativo : (string) get_post_meta( $anexo_id, '_wp_attached_file', true );

	if ( '' === $relativo ) {
		return array();
	}

	return array_map(
		'intval',
		$wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s AND post_id <> %d", $relativo, $anexo_id ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- só ao mover um arquivo (painel ou comando).
	);
}

/**
 * Todos os arquivos de um anexo, relativos a uploads/: o próprio e os
 * tamanhos gerados a partir dele (miniatura do PDF, versões de imagem,
 * original de imagem reduzida, cópias de imagem editada) — os mesmos que
 * ibdmar_mover_anexo_para_privado() leva junto (2026-10-21).
 *
 * @param int $anexo_id ID do anexo.
 * @return string[]
 */
function ibdmar_privado_arquivos_do_anexo( $anexo_id ) {
	$relativo = (string) get_post_meta( (int) $anexo_id, '_wp_attached_file', true );

	if ( '' === $relativo ) {
		return array();
	}

	$pasta    = dirname( $relativo );
	$pasta    = '.' === $pasta ? '' : $pasta . '/';
	$arquivos = array( $relativo );
	$nomes    = array();

	$meta = wp_get_attachment_metadata( (int) $anexo_id, true );
	if ( is_array( $meta ) ) {
		foreach ( ( isset( $meta['sizes'] ) && is_array( $meta['sizes'] ) ? $meta['sizes'] : array() ) as $dados ) {
			if ( ! empty( $dados['file'] ) ) {
				$nomes[] = $dados['file'];
			}
		}
		if ( ! empty( $meta['original_image'] ) ) {
			$nomes[] = $meta['original_image'];
		}
	}

	$backup = get_post_meta( (int) $anexo_id, '_wp_attachment_backup_sizes', true );
	if ( is_array( $backup ) ) {
		foreach ( $backup as $dados ) {
			if ( is_array( $dados ) && ! empty( $dados['file'] ) ) {
				$nomes[] = $dados['file'];
			}
		}
	}

	foreach ( $nomes as $nome ) {
		$arquivos[] = $pasta . wp_basename( (string) $nome );
	}

	return array_values( array_unique( $arquivos ) );
}

/**
 * Posts que linkam o arquivo direto no conteúdo (pelo caminho relativo a
 * uploads/). Esses links param de abrir quando o arquivo vai para a pasta
 * privada: o comando da seção 7 avisa quais são, e o PDF de livro linkado
 * assim não é movido (ibdmar_livro_pdf_motivo_para_nao_mover(), em
 * inc/associado.php, 2026-10-21).
 *
 * @param string|string[] $relativos Caminho(s) relativo(s) a uploads/
 *                                   (ver ibdmar_privado_arquivos_do_anexo()).
 * @return int[] IDs dos posts.
 */
function ibdmar_privado_posts_que_linkam( $relativos ) {
	global $wpdb;

	$condicoes = array();
	$valores   = array();
	foreach ( array_filter( array_map( 'strval', (array) $relativos ) ) as $relativo ) {
		$condicoes[] = 'post_content LIKE %s';
		$valores[]   = '%' . $wpdb->esc_like( '/uploads/' . $relativo ) . '%';
	}

	if ( ! $condicoes ) {
		return array();
	}

	return array_map(
		'intval',
		$wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type NOT IN ('revision', 'attachment') AND post_status <> 'auto-draft' AND (" . implode( ' OR ', $condicoes ) . ')', $valores ) ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- só ao gravar o PDF de um livro e no comando da seção 7; as condições são geradas acima, uma por caminho.
	);
}

/* =========================================================================
 * 7. WP-CLI — arquivos que já estavam no caminho público (2026-10-21)
 * ========================================================================= */

/*
 *   wp ibdmar privado mover-pdfs-livros [--executar]
 *   wp ibdmar privado mover-comprovantes-antigos [--executar]
 *
 * Sem --executar, só listam o que moveriam. Podem rodar quantas vezes for
 * preciso: o que já está na pasta privada é pulado. No homolog rodam pelo
 * workflow "Manutenção homolog" (.github/workflows/manutencao-homolog.yml),
 * comandos privado-mover-pdfs-livros e privado-mover-comprovantes.
 *
 * Moram aqui, no tema, e não no mu-plugin com os outros `wp ibdmar`, porque
 * dependem das funções deste arquivo. O WP-CLI carrega o tema por padrão;
 * com --skip-themes eles não aparecem.
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'ibdmar privado mover-pdfs-livros',
		'ibdmar_cli_privado_mover_pdfs_livros',
		array(
			'shortdesc' => 'Move para uploads/ibdmar-privado/livros/ o PDF dos livros (campo arquivo_pdf das publicações) que ainda está no caminho público.',
			'synopsis'  => array(
				array(
					'type'        => 'flag',
					'name'        => 'executar',
					'optional'    => true,
					'description' => 'Move de verdade. Sem esta flag, só mostra o que moveria.',
				),
			),
		)
	);

	WP_CLI::add_command(
		'ibdmar privado mover-comprovantes-antigos',
		'ibdmar_cli_privado_mover_comprovantes_antigos',
		array(
			'shortdesc' => 'Move para uploads/ibdmar-privado/ os comprovantes de associado enviados antes da pasta privada (2026-10-02), que ainda estão no caminho público.',
			'synopsis'  => array(
				array(
					'type'        => 'flag',
					'name'        => 'executar',
					'optional'    => true,
					'description' => 'Move de verdade. Sem esta flag, só mostra o que moveria.',
				),
			),
		)
	);
}

/**
 * Posts de um tipo em qualquer status e idioma (lixeira inclusive): um livro
 * ou cadastro na lixeira ainda aponta para o arquivo, e pode voltar.
 *
 * @param string $tipo Tipo de post.
 * @return int[]
 */
function ibdmar_cli_privado_ids_do_tipo( $tipo ) {
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => $tipo,
				'post_status'    => array_values( get_post_stati() ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'lang'           => '',
				'no_found_rows'  => true,
			)
		)
	);
}

/**
 * "#12 (pt, publish) Título" para a listagem dos comandos.
 *
 * @param int $post_id Post.
 * @return string
 */
function ibdmar_cli_privado_rotulo( $post_id ) {
	$idioma = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id ) : '';

	return sprintf(
		'#%d (%s%s) "%s"',
		$post_id,
		'' !== $idioma ? $idioma . ', ' : '',
		get_post_status( $post_id ),
		mb_strimwidth( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ), 0, 60, '…', 'UTF-8' )
	);
}

/**
 * Parte comum dos dois comandos: lista, e com --executar move, cada anexo.
 *
 * @param array    $candidatos ID do anexo => lista de textos "de quem é".
 * @param string   $subpasta   Subpasta de destino.
 * @param bool     $executar   Mover de verdade.
 * @param callable $pular      Recebe o ID do anexo; devolve '' ou o motivo
 *                             para não mover.
 * @param callable $depois     Opcional: roda depois de mover cada anexo
 *                             (recebe o ID).
 */
function ibdmar_cli_privado_mover( $candidatos, $subpasta, $executar, $pular, $depois = null ) {
	WP_CLI::log(
		$executar
			? '== EXECUTANDO — move os arquivos =='
			: '== SIMULAÇÃO — nada é movido (use --executar pra valer) =='
	);
	WP_CLI::log( 'Destino: ' . _wp_relative_upload_path( ibdmar_privado_pasta( $subpasta ) ) . '/' );
	WP_CLI::log( '' );

	$movidos     = 0;
	$ja_na_pasta = 0;
	$pulados     = 0;
	$falharam    = 0;

	ksort( $candidatos );

	foreach ( $candidatos as $anexo_id => $donos ) {
		$relativo = (string) get_post_meta( $anexo_id, '_wp_attached_file', true );
		$titulo   = sprintf( '#%d %s', $anexo_id, '' !== $relativo ? $relativo : '(sem arquivo gravado)' );
		$de_quem  = $donos ? ' — ' . implode( '; ', array_unique( $donos ) ) : '';

		if ( 'attachment' !== get_post_type( $anexo_id ) ) {
			WP_CLI::warning( sprintf( '#%d não é um anexo da Mídia%s; pulado.', $anexo_id, $de_quem ) );
			$pulados++;
			continue;
		}

		if ( wp_normalize_path( dirname( (string) get_attached_file( $anexo_id, true ) ) ) === wp_normalize_path( ibdmar_privado_pasta( $subpasta ) ) ) {
			$ja_na_pasta++;
			continue;
		}

		$motivo = call_user_func( $pular, $anexo_id );
		if ( '' !== $motivo ) {
			WP_CLI::warning( sprintf( '%s: %s%s; pulado.', $titulo, $motivo, $de_quem ) );
			$pulados++;
			continue;
		}

		if ( ! file_exists( (string) get_attached_file( $anexo_id, true ) ) ) {
			WP_CLI::warning( sprintf( '%s: o arquivo não existe no disco%s; pulado.', $titulo, $de_quem ) );
			$pulados++;
			continue;
		}

		WP_CLI::log( $titulo . $de_quem );

		// Para o PDF dos livros isto não aparece: com link no conteúdo, ele é
		// pulado antes, pelo motivo de $pular (2026-10-21). Fica para os
		// comprovantes, que vão para a pasta privada de qualquer jeito.
		foreach ( ibdmar_privado_posts_que_linkam( ibdmar_privado_arquivos_do_anexo( $anexo_id ) ) as $post_id ) {
			WP_CLI::log( '    atenção: linkado direto no conteúdo de ' . ibdmar_cli_privado_rotulo( $post_id ) . ' — esse link vai parar de abrir.' );
		}

		if ( ! $executar ) {
			$movidos++;
			continue;
		}

		$resultado = ibdmar_mover_anexo_para_privado( $anexo_id, $subpasta );
		if ( is_wp_error( $resultado ) ) {
			WP_CLI::warning( sprintf( '%s: %s.', $titulo, $resultado->get_error_message() ) );
			$falharam++;
			continue;
		}

		WP_CLI::log( '    -> ' . $resultado['para'] . ( $resultado['irmaos'] ? ' (e os anexos #' . implode( ', #', $resultado['irmaos'] ) . ', do mesmo arquivo)' : '' ) );

		if ( $depois ) {
			call_user_func( $depois, $anexo_id );
		}
		$movidos++;
	}

	WP_CLI::log( '' );
	WP_CLI::log( sprintf( '%d arquivo(s) já na pasta privada.', $ja_na_pasta ) );
	if ( $pulados ) {
		WP_CLI::log( sprintf( '%d pulado(s) (avisos acima).', $pulados ) );
	}

	if ( ! $executar ) {
		WP_CLI::log( sprintf( 'SIMULAÇÃO: %d arquivo(s) seriam movidos. Rode de novo com --executar para mover.', $movidos ) );
		return;
	}

	if ( $falharam ) {
		WP_CLI::error( sprintf( '%d arquivo(s) movido(s), %d falharam (avisos acima). Os que falharam ficaram onde estavam.', $movidos, $falharam ) );
	}

	WP_CLI::success( sprintf( '%d arquivo(s) movido(s).', $movidos ) );
}

/**
 * `wp ibdmar privado mover-pdfs-livros`: o PDF de cada publicação (campo
 * 'arquivo_pdf', em qualquer idioma e status) e os PDFs anexados a uma
 * publicação (post_parent) — estes são as versões antigas que o painel
 * deixou na Mídia ao trocar o PDF de um livro, e também são o livro. Vão
 * para uploads/ibdmar-privado/livros/.
 *
 * Fica onde está, com aviso e o motivo, o anexo que
 * ibdmar_livro_pdf_motivo_para_nao_mover() (inc/associado.php) recusa:
 * comprovante, arquivo que não é PDF, ou PDF que também é usado por algo
 * público — anexado a outro tipo de post, apontado por um campo de outro
 * tipo de post (a portaria tem um campo com o mesmo nome), imagem destacada,
 * ou linkado direto no conteúdo de algum post (2026-10-21). Campo que guarda a URL do arquivo em vez do ID do anexo
 * passa a guardar o ID, senão o download deixaria de achar o arquivo pelo
 * endereço antigo.
 */
function ibdmar_cli_privado_mover_pdfs_livros( $args, $assoc_args ) {
	$executar = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'executar', false );

	$candidatos  = array();
	$campos_url  = array(); // ID do anexo => publicações cujo campo guarda a URL.
	$publicacoes = ibdmar_cli_privado_ids_do_tipo( 'publicacao' );

	foreach ( $publicacoes as $post_id ) {
		$valor = get_post_meta( $post_id, 'arquivo_pdf', true );
		if ( '' === $valor || null === $valor || false === $valor ) {
			continue;
		}

		$anexo_id = ibdmar_livro_pdf_anexo_do_valor( $valor );
		if ( ! $anexo_id ) {
			WP_CLI::warning( sprintf( 'Livro %s: o campo arquivo_pdf (%s) não aponta para um anexo da Mídia; nada a mover.', ibdmar_cli_privado_rotulo( $post_id ), is_scalar( $valor ) ? (string) $valor : gettype( $valor ) ) );
			continue;
		}

		$candidatos[ $anexo_id ][] = 'PDF de ' . ibdmar_cli_privado_rotulo( $post_id );
		if ( ! is_numeric( $valor ) ) {
			$campos_url[ $anexo_id ][] = $post_id;
		}
	}

	if ( $publicacoes ) {
		$filhos = get_posts(
			array(
				'post_type'       => 'attachment',
				'post_status'     => 'any',
				'post_mime_type'  => 'application/pdf',
				'post_parent__in' => $publicacoes,
				'posts_per_page'  => -1,
				'fields'          => 'ids',
				'lang'            => '',
				'no_found_rows'   => true,
			)
		);
		foreach ( $filhos as $anexo_id ) {
			$candidatos[ (int) $anexo_id ][] = 'anexado a ' . ibdmar_cli_privado_rotulo( (int) wp_get_post_parent_id( $anexo_id ) );
		}
	}

	WP_CLI::log( sprintf( '%d publicação(ões) lidas, %d PDF(s) encontrados.', count( $publicacoes ), count( $candidatos ) ) );

	ibdmar_cli_privado_mover(
		$candidatos,
		IBDMAR_PRIVADO_SUBDIR_LIVROS,
		$executar,
		'ibdmar_livro_pdf_motivo_para_nao_mover',
		function ( $anexo_id ) use ( $campos_url ) {
			if ( empty( $campos_url[ $anexo_id ] ) ) {
				return;
			}
			foreach ( $campos_url[ $anexo_id ] as $post_id ) {
				update_post_meta( $post_id, 'arquivo_pdf', (string) $anexo_id );
				WP_CLI::log( sprintf( '    campo arquivo_pdf de #%d: a URL antiga virou o ID do anexo (%d).', $post_id, $anexo_id ) );
			}
		}
	);
}

/**
 * `wp ibdmar privado mover-comprovantes-antigos`: os comprovantes, pelos
 * mesmos critérios de ibdmar_comprovante_eh_comprovante() — anexo de um
 * 'associado' (post_parent) ou apontado pelo campo 'comprovante' de um, em
 * qualquer status —, que ainda não estão direto em uploads/ibdmar-privado/.
 * São os enviados antes de 2026-10-02 (ver "ATENÇÃO, DADOS ANTIGOS" no topo
 * do arquivo).
 */
function ibdmar_cli_privado_mover_comprovantes_antigos( $args, $assoc_args ) {
	$executar = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'executar', false );

	$candidatos = array();
	$associados = ibdmar_cli_privado_ids_do_tipo( 'associado' );

	foreach ( $associados as $associado_id ) {
		$anexo_id = (int) get_post_meta( $associado_id, 'comprovante', true );
		if ( $anexo_id ) {
			$candidatos[ $anexo_id ][] = 'comprovante de ' . ibdmar_cli_privado_rotulo( $associado_id );
		}
	}

	if ( $associados ) {
		$filhos = get_posts(
			array(
				'post_type'       => 'attachment',
				'post_status'     => 'any',
				'post_parent__in' => $associados,
				'posts_per_page'  => -1,
				'fields'          => 'ids',
				'lang'            => '',
				'no_found_rows'   => true,
			)
		);
		foreach ( $filhos as $anexo_id ) {
			$candidatos[ (int) $anexo_id ][] = 'anexado a ' . ibdmar_cli_privado_rotulo( (int) wp_get_post_parent_id( $anexo_id ) );
		}
	}

	WP_CLI::log( sprintf( '%d cadastro(s) de associado lidos, %d comprovante(s) encontrados.', count( $associados ), count( $candidatos ) ) );

	ibdmar_cli_privado_mover(
		$candidatos,
		'',
		$executar,
		function () {
			return '';
		}
	);
}
