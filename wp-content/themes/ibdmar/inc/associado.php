<?php
/**
 * Helpers reais pro fluxo Cadastro → Minha Área (Ranyer, 2026-08-22 — antes
 * fora de escopo, ver ibdmar-project memory). O CPT 'associado' é do
 * mu-plugin do Marcelo; usamos só via API pública (get_posts/get_field),
 * nunca registramos ele aqui.
 *
 * Mapeamento de status (o Figma pede 4 estados — Ativa/Em análise/
 * Pendente/Inativa — mas o campo real 'status_pagamento' só tem 2:
 * adimplente/inadimplente. Cobrimos o eixo que falta com o post_status
 * nativo do WP, sem alterar o campo do Marcelo):
 *   pending                              -> Em análise
 *   publish + status_pagamento=adimplente -> Ativa
 *   publish + status_pagamento=inadimplente -> Pendente
 *   qualquer outro (draft/trash/etc.)     -> Inativa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_get_associado_post( $user_id ) {
	if ( ! $user_id ) {
		return null;
	}

	$posts = get_posts(
		array(
			'post_type'      => 'associado',
			'post_status'    => array( 'publish', 'pending', 'draft' ),
			'posts_per_page' => 1,
			'meta_key'       => 'usuario_vinculado',
			'meta_value'     => $user_id,
		)
	);

	return ! empty( $posts ) ? $posts[0] : null;
}

/**
 * Decide o destino pós-login real de um usuário (staff / associado com
 * cadastro / logado sem cadastro). Fica aqui (não em page-login.php) porque
 * page-cadastro.php também precisa dela pro próprio redirect de "já logado"
 * — WordPress só carrega UM template de página por requisição, então uma
 * função definida dentro de outro arquivo de template nunca existiria nesse
 * contexto (bug real encontrado e corrigido em 2026-08-22 ao testar o fluxo
 * ponta a ponta: "Call to undefined function" ao acessar /cadastro/).
 *
 * "Staff" é quem pode usar o painel (ibdmar_pode_usar_painel(), em
 * inc/auth-security.php) — a mesma regra que as telas do painel checam, senão
 * alguém mandado pra lá seria devolvido pro login.
 */
function ibdmar_post_login_redirect_url( $user_id ) {
	if ( ibdmar_pode_usar_painel( $user_id ) ) {
		return home_url( '/administrativo/painel/' );
	}
	if ( ibdmar_get_associado_post( $user_id ) ) {
		return ibdmar_nav_translated_url( 'minha-area', '/minha-area/' );
	}
	return ibdmar_nav_translated_url( 'cadastro', '/cadastro/' );
}

function ibdmar_associado_status_badge( $associado_post ) {
	if ( ! $associado_post ) {
		return array( 'label' => '', 'class' => '' );
	}

	if ( 'pending' === $associado_post->post_status ) {
		return array( 'label' => __( 'Em análise', 'ibdmar' ), 'class' => 'em-analise' );
	}

	if ( 'publish' === $associado_post->post_status ) {
		$status_pagamento = function_exists( 'get_field' ) ? get_field( 'status_pagamento', $associado_post->ID ) : '';
		if ( 'adimplente' === $status_pagamento ) {
			return array( 'label' => __( 'Ativa', 'ibdmar' ), 'class' => 'ativa' );
		}
		return array( 'label' => __( 'Pendente', 'ibdmar' ), 'class' => 'pendente' );
	}

	return array( 'label' => __( 'Inativa', 'ibdmar' ), 'class' => 'inativa' );
}

/**
 * Nacionalidade do associado (2026-10-09, decisão do IBDMar): o CPF é
 * obrigatório só para brasileiros. Quem marca "Outra" no cadastro pode deixar
 * o CPF em branco; se preencher, ele é conferido como o de qualquer pessoa.
 * Fica no campo ACF 'nacionalidade' do associado (mu-plugin). Quem se
 * cadastrou antes, quando todo mundo precisava de CPF, conta como brasileiro.
 */
function ibdmar_nacionalidades() {
	return array(
		'brasileira'  => __( 'Brasileira', 'ibdmar' ),
		'estrangeira' => __( 'Outra', 'ibdmar' ),
	);
}

function ibdmar_nacionalidade_do_associado( $associado_id ) {
	$valor = function_exists( 'get_field' ) ? get_field( 'nacionalidade', $associado_id ) : '';
	return 'estrangeira' === $valor ? 'estrangeira' : 'brasileira';
}

/* =========================================================================
 * PDF DOS LIVROS — download só para associado com anuidade em dia
 * (2026-10-21)
 * ========================================================================= */

/**
 * Pode baixar o PDF dos livros? A mesma regra que page-livros.php usava
 * direto no modelo desde 2026-08-22: equipe do painel (ibdmar_pode_usar_painel())
 * ou associado com cadastro "Ativa" (aprovado e adimplente, ver
 * ibdmar_associado_status_badge()). Sai do modelo para valer igual na tela e
 * no download (ibdmar_livro_pdf_download(), abaixo).
 *
 * @param int|null $user_id Usuário a checar. Padrão: o usuário logado.
 * @return bool
 */
function ibdmar_pode_baixar_livros( $user_id = null ) {
	$user_id = null === $user_id ? get_current_user_id() : (int) $user_id;

	if ( ! $user_id ) {
		return false;
	}

	if ( ibdmar_pode_usar_painel( $user_id ) ) {
		return true;
	}

	$associado = ibdmar_get_associado_post( $user_id );
	if ( ! $associado ) {
		return false;
	}

	$badge = ibdmar_associado_status_badge( $associado );
	return 'ativa' === $badge['class'];
}

/**
 * Endereço do download protegido do PDF de uma publicação
 * (/?ibdmar_livro=ID). Usar SEMPRE isto na tela, nunca o valor do campo
 * 'arquivo_pdf', que é o endereço do arquivo em si.
 *
 * @param int $post_id Publicação.
 * @return string
 */
function ibdmar_livro_pdf_url( $post_id ) {
	return add_query_arg( 'ibdmar_livro', (int) $post_id, home_url( '/' ) );
}

/**
 * Anexo do PDF de uma publicação. O painel grava no campo o ID do anexo
 * (inc/admin-publicacoes.php) e o ACF devolve a URL (return_format 'url', no
 * mu-plugin); o valor cru (terceiro parâmetro false) é o ID. Um valor que
 * seja uma URL (gravado por outro caminho) é resolvido por
 * attachment_url_to_postid().
 *
 * @param int $post_id Publicação.
 * @return int ID do anexo, ou 0.
 */
function ibdmar_livro_pdf_anexo( $post_id ) {
	if ( ! function_exists( 'get_field' ) ) {
		return 0;
	}

	return ibdmar_livro_pdf_anexo_do_valor( get_field( 'arquivo_pdf', $post_id, false ) );
}

/**
 * A parte de ibdmar_livro_pdf_anexo() que interpreta o valor cru do campo
 * (2026-10-21). Separada para quem já tem o valor na mão: o gancho que move
 * o PDF para a pasta privada (abaixo) recebe o valor recém-gravado, e o ACF
 * ainda pode ter o anterior em cache nesse momento; o comando de WP-CLI lê
 * direto do banco.
 *
 * @param mixed $valor ID do anexo, array do ACF ou URL.
 * @return int ID do anexo, ou 0.
 */
function ibdmar_livro_pdf_anexo_do_valor( $valor ) {
	if ( is_numeric( $valor ) ) {
		return (int) $valor;
	}
	if ( is_array( $valor ) ) {
		return isset( $valor['ID'] ) ? (int) $valor['ID'] : ( isset( $valor['id'] ) ? (int) $valor['id'] : 0 );
	}
	if ( is_string( $valor ) && '' !== $valor ) {
		return (int) attachment_url_to_postid( $valor );
	}

	return 0;
}

/**
 * Entrega o PDF pedido em /?ibdmar_livro=ID para quem pode baixar
 * (ibdmar_pode_baixar_livros()). Mesmo esquema do download do comprovante
 * (ibdmar_comprovante_download(), em inc/comprovante.php).
 *
 * Até 2026-10-21 a página Livros só escondia o link de quem não era
 * associado; o link era o endereço do arquivo em uploads/, que abria para
 * qualquer pessoa que o tivesse (repassado, ou tirado da API de Mídia e da de
 * publicações, que agora também o escondem — inc/protecao-site.php).
 *
 * O arquivo em si: até 2026-10-21 ficava em /wp-content/uploads/AAAA/MM/,
 * que o servidor web entrega a quem tiver o endereço, antes do PHP. Desde
 * então o PDF vai para uploads/ibdmar-privado/livros/, que o .htaccess da
 * pasta privada fecha (inc/comprovante.php), assim que é gravado no campo
 * 'arquivo_pdf' (ibdmar_livro_pdf_para_privado(), abaixo). Os que já
 * estavam no ar saem com `wp ibdmar privado mover-pdfs-livros` (no homolog,
 * workflow "Manutenção homolog", comando privado-mover-pdfs-livros).
 * get_attached_file() acha o arquivo no lugar novo.
 *
 * Publicação que não está publicada (rascunho, agendada) só baixa para a
 * equipe do painel (2026-10-21), que confere o PDF antes de publicar o
 * livro; antes, era "não encontrado" para todo mundo.
 */
add_action( 'template_redirect', 'ibdmar_livro_pdf_download' );
function ibdmar_livro_pdf_download() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- leitura de arquivo, não altera nada; a autorização é feita abaixo.
	if ( empty( $_GET['ibdmar_livro'] ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- idem.
	$post_id = absint( $_GET['ibdmar_livro'] );

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( ibdmar_nav_translated_url( 'entrar', '/entrar/' ) );
		exit;
	}

	$publicacao = $post_id ? get_post( $post_id ) : null;

	if ( ! $publicacao || 'publicacao' !== $publicacao->post_type || ( 'publish' !== $publicacao->post_status && ! ibdmar_pode_usar_painel() ) ) {
		ibdmar_comprovante_nao_encontrado();
	}

	if ( ! ibdmar_pode_baixar_livros() ) {
		wp_die(
			esc_html__( 'O PDF dos livros é exclusivo para associados com a anuidade em dia.', 'ibdmar' ),
			esc_html__( 'Acesso restrito', 'ibdmar' ),
			array(
				'response'  => 403,
				'link_url'  => esc_url( ibdmar_nav_translated_url( 'minha-area', '/minha-area/' ) ),
				'link_text' => esc_html__( 'Ir para a Minha Área', 'ibdmar' ),
			)
		);
	}

	$anexo_id = ibdmar_livro_pdf_anexo( $post_id );
	$anexo    = $anexo_id ? get_post( $anexo_id ) : null;

	// Só PDF, e nunca um comprovante (um anexo escolhido por engano da
	// biblioteca não pode virar um jeito de baixar o comprovante de alguém).
	// O PDF do livro na pasta privada não conta como comprovante: ele fica na
	// subpasta livros/ (ver ibdmar_comprovante_eh_comprovante()).
	if (
		! $anexo || 'attachment' !== $anexo->post_type ||
		'application/pdf' !== get_post_mime_type( $anexo_id ) ||
		ibdmar_comprovante_eh_comprovante( $anexo_id )
	) {
		ibdmar_comprovante_nao_encontrado();
	}

	$caminho = get_attached_file( $anexo_id );

	if ( ! $caminho || ! file_exists( $caminho ) || 'pdf' !== strtolower( (string) pathinfo( $caminho, PATHINFO_EXTENSION ) ) ) {
		ibdmar_comprovante_nao_encontrado();
	}

	$nome = sanitize_file_name( $publicacao->post_name ? $publicacao->post_name : 'livro-ibdmar' );

	while ( ob_get_level() > 0 ) {
		ob_end_clean();
	}

	nocache_headers();
	header( 'Content-Type: application/pdf' );
	header( 'Content-Length: ' . filesize( $caminho ) );
	header( 'Content-Disposition: attachment; filename="' . $nome . '.pdf"' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Robots-Tag: noindex, nofollow' );

	readfile( $caminho ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- entrega do arquivo; WP_Filesystem carregaria tudo em memória.
	exit;
}

/**
 * Por que este anexo NÃO deve ir para a pasta privada como PDF de livro
 * (2026-10-21)? '' quando pode ir; senão, os motivos, separados por "; ".
 *
 * Fica de fora:
 *
 *   - o que não é anexo, ou não é PDF (o download só entrega PDF);
 *   - comprovante de associado (ibdmar_comprovante_eh_comprovante()): tem a
 *     pasta dele, e o download dos livros o recusa de qualquer jeito;
 *   - PDF que também é usado por algo público. Um PDF escolhido da
 *     biblioteca para o livro pode ser o mesmo arquivo da portaria (página do
 *     Estatuto) ou do documento de um evento; movido, ele passaria a dar 403
 *     lá, sem aviso nenhum. Conta como uso público:
 *       - estar anexado (post_parent) a um post que não é publicação, como o
 *         evento_documento, que o painel cria como pai do arquivo;
 *       - ser o valor de um campo de arquivo de um post que não é
 *         publicação: os campos de arquivo do site ('arquivo_pdf' da
 *         portaria, 'arquivo' do documento de evento e do comunicado,
 *         'estatuto_arquivo') e qualquer outro campo do ACF (a meta "_campo"
 *         com a chave field_...), pelo ID ou pela URL;
 *       - ser imagem destacada (_thumbnail_id) de qualquer post;
 *       - estar linkado direto no conteúdo de qualquer post, ele ou um dos
 *         tamanhos gerados dele (ibdmar_privado_posts_que_linkam(), em
 *         inc/comprovante.php).
 *
 * Tudo isso vale para o anexo E para os outros anexos do mesmo arquivo
 * (ibdmar_privado_anexos_do_mesmo_arquivo(), as cópias do Polylang por
 * idioma): ibdmar_mover_anexo_para_privado() muda o caminho de todos juntos,
 * então um uso público de qualquer um deles quebraria. Até a revisão de
 * 2026-10-21 só o 'arquivo_pdf' de outro tipo, e só deste anexo, era
 * conferido.
 *
 * Quem chama deixa o arquivo onde está: o gancho abaixo registra o motivo no
 * log de erros, e o comando de WP-CLI o mostra como pulado.
 *
 * @param int $anexo_id ID do anexo.
 * @return string
 */
function ibdmar_livro_pdf_motivo_para_nao_mover( $anexo_id ) {
	global $wpdb;

	$anexo_id = (int) $anexo_id;

	if ( ! $anexo_id || 'attachment' !== get_post_type( $anexo_id ) ) {
		return 'não é um anexo da Mídia';
	}

	if ( 'application/pdf' !== get_post_mime_type( $anexo_id ) ) {
		return 'não é PDF (' . get_post_mime_type( $anexo_id ) . ')';
	}

	$grupo   = array_merge( array( $anexo_id ), ibdmar_privado_anexos_do_mesmo_arquivo( $anexo_id ) );
	$motivos = array();

	foreach ( $grupo as $id ) {
		$quem = $id === $anexo_id ? '' : ' (pela cópia #' . $id . ', do mesmo arquivo)';

		if ( ibdmar_comprovante_eh_comprovante( $id ) ) {
			$motivos[] = 'é comprovante de associado' . $quem;
		}

		$pai = (int) wp_get_post_parent_id( $id );
		if ( $pai && get_post_type( $pai ) && 'publicacao' !== get_post_type( $pai ) ) {
			$motivos[] = 'está anexado a ' . get_post_type( $pai ) . ' #' . $pai . $quem;
		}
	}

	// IDs e URLs do grupo: o campo pode guardar qualquer um dos dois.
	$valores = array();
	foreach ( $grupo as $id ) {
		$valores[] = (string) $id;
		$url       = wp_get_attachment_url( $id );
		if ( $url ) {
			$valores[] = $url;
		}
	}
	$valores = array_values( array_unique( $valores ) );
	$marcas  = implode( ', ', array_fill( 0, count( $valores ), '%s' ) );

	// Campo de outro tipo de post. Os campos de arquivo do site entram pelo
	// nome, mesmo sem a referência do ACF (um valor gravado direto na meta);
	// os demais, só com ela, para um número qualquer que coincida com o ID
	// (um contador, um ano) não travar o livro.
	$campos = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- só ao gravar o PDF de um livro e no comando de WP-CLI.
		$wpdb->prepare(
			"SELECT DISTINCT pm.post_id, pm.meta_key, p.post_type FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			WHERE p.post_type NOT IN ('publicacao', 'revision', 'attachment') AND pm.meta_value IN ({$marcas})
			AND ( pm.meta_key IN ('arquivo_pdf', 'arquivo', 'estatuto_arquivo', 'comprovante')
				OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} r WHERE r.post_id = pm.post_id AND r.meta_key = CONCAT('_', pm.meta_key) AND r.meta_value LIKE %s ) )", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $marcas são só os %s gerados acima, um por valor.
			array_merge( $valores, array( 'field_%' ) )
		)
	);
	foreach ( (array) $campos as $campo ) {
		$motivos[] = sprintf( 'é o campo %s de %s #%d', $campo->meta_key, $campo->post_type, $campo->post_id );
	}

	$destaques = $wpdb->get_results( "SELECT DISTINCT pm.post_id, p.post_type FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = '_thumbnail_id' AND pm.meta_value IN ('" . implode( "', '", array_map( 'intval', $grupo ) ) . "') AND p.post_type <> 'revision'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.NotPrepared -- só inteiros (intval acima).
	foreach ( (array) $destaques as $destaque ) {
		$motivos[] = sprintf( 'é a imagem destacada de %s #%d', $destaque->post_type, $destaque->post_id );
	}

	// O grupo inteiro aponta para o mesmo arquivo: basta o caminho de um.
	$links = ibdmar_privado_posts_que_linkam( ibdmar_privado_arquivos_do_anexo( $anexo_id ) );
	foreach ( $links as $post_id ) {
		$motivos[] = sprintf( 'está linkado direto no conteúdo de %s #%d', get_post_type( $post_id ), $post_id );
	}

	return implode( '; ', array_unique( $motivos ) );
}

/**
 * PDF gravado no campo 'arquivo_pdf' de uma publicação vai para a pasta
 * privada, uploads/ibdmar-privado/livros/ (2026-10-21).
 *
 * O painel envia o PDF pelo caminho normal de uploads
 * (ibdmar_admin_enviar_arquivo(), em inc/admin-uploads.php) e grava o ID no
 * campo com update_field() (inc/admin-publicacoes.php); o wp-admin grava o
 * mesmo campo pelo ACF ao salvar o post; a tradução automática copia o valor
 * para as traduções (mu-plugin). Os três terminam em update_metadata(), que
 * dispara 'added_post_meta' (campo novo) ou 'updated_post_meta' (valor
 * diferente do anterior) — então o gancho é o da meta, não o de cada tela.
 * O arquivo fica no caminho público só entre o envio e a gravação do campo:
 * no painel, o mesmo pedido; no wp-admin, até salvar o post. Os que já
 * estavam no ar saem com `wp ibdmar privado mover-pdfs-livros`
 * (inc/comprovante.php).
 *
 * Mover não muda o ID do anexo, então o campo continua certo; se ele guardar
 * a URL (gravado por outro caminho), passa a guardar o ID, que é o que o ACF
 * grava, senão o download não acharia o arquivo pelo endereço antigo. Se não
 * der para mover, o livro segue funcionando com o arquivo onde está e o
 * motivo vai para o log de erros do PHP.
 *
 * @param int    $meta_id  ID da meta.
 * @param int    $post_id  Post.
 * @param string $meta_key Nome da meta.
 * @param mixed  $valor    Valor gravado.
 */
add_action( 'added_post_meta', 'ibdmar_livro_pdf_para_privado', 10, 4 );
add_action( 'updated_post_meta', 'ibdmar_livro_pdf_para_privado', 10, 4 );
function ibdmar_livro_pdf_para_privado( $meta_id, $post_id, $meta_key, $valor ) {
	if ( 'arquivo_pdf' !== $meta_key || 'publicacao' !== get_post_type( $post_id ) ) {
		return;
	}

	$anexo_id = ibdmar_livro_pdf_anexo_do_valor( $valor );

	if ( ! $anexo_id || ibdmar_anexo_na_pasta_privada( $anexo_id ) ) {
		return;
	}

	$motivo = ibdmar_livro_pdf_motivo_para_nao_mover( $anexo_id );
	if ( '' !== $motivo ) {
		error_log( sprintf( 'IBDMar: PDF #%d do livro #%d ficou no caminho público: %s.', $anexo_id, $post_id, $motivo ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- registro para a equipe técnica, sem tela onde mostrar.
		return;
	}

	$resultado = ibdmar_mover_anexo_para_privado( $anexo_id, IBDMAR_PRIVADO_SUBDIR_LIVROS );
	if ( is_wp_error( $resultado ) ) {
		error_log( sprintf( 'IBDMar: não foi possível mover o PDF #%d do livro #%d para a pasta privada: %s.', $anexo_id, $post_id, $resultado->get_error_message() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- idem.
		return;
	}

	// Este update_post_meta() volta a este gancho, que para logo no começo:
	// o anexo já está na pasta privada.
	if ( ! is_numeric( $valor ) ) {
		update_post_meta( $post_id, 'arquivo_pdf', (string) $anexo_id );
	}
}
