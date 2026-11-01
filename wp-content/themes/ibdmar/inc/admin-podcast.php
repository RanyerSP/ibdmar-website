<?php
/**
 * Handlers de salvar/excluir do formulário próprio de Podcast
 * (page-admin-podcast-form.php / page-admin-podcast.php).
 *
 * Mesmo padrão nonce+admin-post.php de inc/admin-publicacoes.php. Sempre fixa
 * a taxonomia 'tipo_publicacao' em "Podcast" — esta tela não cria Livro/Revista.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_admin_podcast_save_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	if ( ! isset( $_POST['ibdmar_admin_podcast_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_podcast_nonce'] ) ), 'ibdmar_admin_podcast_save' ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/podcast/formulario/?post_id=' . ibdmar_admin_post_id_bruto() ) );
	}

	$ibdmar_post_id      = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$ibdmar_titulo       = isset( $_POST['titulo'] ) ? sanitize_text_field( wp_unslash( $_POST['titulo'] ) ) : '';
	$ibdmar_status       = isset( $_POST['status'] ) && 'publish' === $_POST['status'] ? 'publish' : 'draft';
	$ibdmar_convidado    = isset( $_POST['convidado'] ) ? sanitize_textarea_field( wp_unslash( $_POST['convidado'] ) ) : '';
	$ibdmar_duracao      = isset( $_POST['duracao'] ) ? sanitize_text_field( wp_unslash( $_POST['duracao'] ) ) : '';
	// (2026-10-21) absint( '' ) dá 0, e o 0 gravado voltava no formulário
	// como value="0" num campo min="1" — o navegador bloqueava o próximo
	// Salvar. Sem número (vazio ou <= 0) grava vazio.
	$ibdmar_numero_ep    = isset( $_POST['numero_episodio'] ) ? absint( $_POST['numero_episodio'] ) : 0;
	$ibdmar_numero_ep    = $ibdmar_numero_ep > 0 ? $ibdmar_numero_ep : '';
	$ibdmar_link_youtube = isset( $_POST['link_youtube'] ) ? esc_url_raw( wp_unslash( $_POST['link_youtube'] ) ) : '';
	$ibdmar_link_spotify = isset( $_POST['link_spotify'] ) ? esc_url_raw( wp_unslash( $_POST['link_spotify'] ) ) : '';

	if ( '' === $ibdmar_titulo ) {
		wp_safe_redirect( home_url( '/administrativo/podcast/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
		exit;
	}

	$ibdmar_postarr = array(
		'post_type'    => 'publicacao',
		'post_title'   => $ibdmar_titulo,
		'post_excerpt' => $ibdmar_convidado,
		'post_status'  => $ibdmar_status,
	);

	$ibdmar_is_new = ! $ibdmar_post_id || 'publicacao' !== get_post_type( $ibdmar_post_id );

	// Ver comentário equivalente em inc/admin-noticias.php: insere sempre
	// como rascunho primeiro pra atribuir o idioma Polylang antes de
	// publicar de fato, senão o hook de tradução automática do mu-plugin
	// (que roda em transition_post_status, durante o wp_insert_post) nunca
	// vê o idioma 'pt' já atribuído e desiste sem agendar a tradução.
	$ibdmar_status_final = $ibdmar_postarr['post_status'];
	if ( $ibdmar_is_new ) {
		$ibdmar_postarr['post_status'] = 'draft';
		$ibdmar_post_id                = wp_insert_post( $ibdmar_postarr, true );
	} else {
		$ibdmar_postarr['ID'] = $ibdmar_post_id;
		// (2026-10-21) Com erro (ex.: falha no banco), antes seguia como se
		// tivesse salvo e mostrava "salvo com sucesso". Agora volta ao
		// formulário com o aviso de erro; o rascunho local guarda o texto.
		if ( is_wp_error( wp_update_post( $ibdmar_postarr, true ) ) ) {
			wp_safe_redirect( home_url( '/administrativo/podcast/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
			exit;
		}
	}

	if ( is_wp_error( $ibdmar_post_id ) || ! $ibdmar_post_id ) {
		wp_safe_redirect( home_url( '/administrativo/podcast/formulario/?ibdmar_erro=1' ) );
		exit;
	}

	if ( $ibdmar_is_new && function_exists( 'pll_default_language' ) && function_exists( 'PLL' ) ) {
		PLL()->model->post->set_language( $ibdmar_post_id, pll_default_language() );
	}

	if ( $ibdmar_is_new && 'publish' === $ibdmar_status_final ) {
		wp_update_post( array( 'ID' => $ibdmar_post_id, 'post_status' => 'publish' ) );
	}

	wp_set_object_terms( $ibdmar_post_id, array( 'podcast' ), 'tipo_publicacao', false );

	if ( function_exists( 'update_field' ) ) {
		update_field( 'duracao', $ibdmar_duracao, $ibdmar_post_id );
		update_field( 'link_youtube', $ibdmar_link_youtube, $ibdmar_post_id );
		update_field( 'link_spotify', $ibdmar_link_spotify, $ibdmar_post_id );
		update_field( 'numero_episodio', $ibdmar_numero_ep, $ibdmar_post_id );
	}

	if ( ! empty( $_FILES['capa']['name'] ) ) {
		$ibdmar_capa_attach_id = ibdmar_admin_enviar_arquivo( 'capa', $ibdmar_post_id, __( 'a capa', 'ibdmar' ) );
		if ( $ibdmar_capa_attach_id ) {
			set_post_thumbnail( $ibdmar_post_id, $ibdmar_capa_attach_id );
		}
	}

	wp_safe_redirect( home_url( '/administrativo/podcast/?ibdmar_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_podcast_save', 'ibdmar_admin_podcast_save_handler' );

function ibdmar_admin_podcast_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

	if ( ! $ibdmar_post_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_podcast_delete_' . $ibdmar_post_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( 'publicacao' === get_post_type( $ibdmar_post_id ) ) {
		// (2026-11-01) A lista mostra uma linha por publicação, então o
		// "Excluir" leva as versões nos outros idiomas junto — senão elas
		// ficariam publicadas, sem nenhuma linha no painel para achá-las.
		// Ver ibdmar_admin_lixeira_com_traducoes() em inc/admin-traducoes.php.
		ibdmar_admin_lixeira_com_traducoes( $ibdmar_post_id );
	}

	wp_safe_redirect( home_url( '/administrativo/podcast/?ibdmar_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_podcast_delete', 'ibdmar_admin_podcast_delete_handler' );
