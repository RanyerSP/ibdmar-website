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

	$valor = get_field( 'arquivo_pdf', $post_id, false );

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
 * ATENÇÃO, SERVIDOR: o endereço direto do arquivo
 * (/wp-content/uploads/AAAA/MM/livro.pdf) CONTINUA abrindo para qualquer um
 * que o conheça: quem o serve é o servidor web, antes do PHP. Este download
 * só deixa de entregar o endereço. Para fechar de vez, os PDFs precisam sair
 * do caminho público (como os comprovantes, em uploads/ibdmar-privado/) ou
 * ser bloqueados por regra no servidor (.htaccess em uploads/, fora deste
 * repositório).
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

	if ( ! $publicacao || 'publicacao' !== $publicacao->post_type || 'publish' !== $publicacao->post_status ) {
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
