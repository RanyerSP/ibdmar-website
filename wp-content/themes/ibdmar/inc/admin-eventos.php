<?php
/**
 * Handlers de Eventos (Congressos) — salvar/excluir evento e gerenciar
 * Galeria de fotos, Documentos e Colaborações Temporárias, todos a partir de
 * page-admin-evento-form.php (nenhum tem tela própria — decisão do Ranyer,
 * 2026-08-23, todos só aparecem mesmo na página pública do congresso).
 * Mesmo padrão nonce+admin-post.php das outras seções.
 *
 * Galeria: mídia nativa anexada ao post via post_parent (sem campo ACF —
 * "gallery" é recurso do ACF PRO, que este projeto não tem — mesma leitura
 * já usada em single-evento.php, ver ibdmar-project memory).
 *
 * Documentos/Colaborações: CPTs próprios já existentes no tema
 * (evento_documento/evento_colaboracao, inc/post-types.php +
 * inc/acf-fields.php), ligados ao evento por um campo ACF post_object
 * ('evento') — já eram geríveis pelo wp-admin genérico, só ganharam esta UI
 * dedicada agora.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Fotos da galeria de um evento (anexos com post_parent = evento).
 *
 * (2026-10-21) A capa também é anexada ao evento (media_handle_upload com
 * post_parent), então aparecia na galeria pública e na do painel — e
 * "Excluir" na galeria apagava a capa. Agora a galeria deixa de fora a capa
 * atual de cada evento (cobre as capas antigas, enviadas antes desta
 * mudança) e todo anexo marcado com '_ibdmar_capa_evento' (as capas
 * enviadas daqui em diante e as que foram substituídas).
 *
 * Usada em single-evento.php, page-admin-evento-form.php e
 * page-admin-eventos.php (contagem), para as três verem a mesma lista.
 *
 * @param int|int[] $evento_ids Evento(s) a que as fotos estão anexadas.
 * @return WP_Post[]
 */
function ibdmar_evento_galeria_fotos( $evento_ids ) {
	$evento_ids = array_values( array_filter( array_map( 'absint', (array) $evento_ids ) ) );
	if ( ! $evento_ids ) {
		return array();
	}

	$capas = array_values( array_filter( array_map( 'get_post_thumbnail_id', $evento_ids ) ) );

	return get_posts(
		array(
			'post_type'       => 'attachment',
			'post_status'     => 'inherit',
			'post_mime_type'  => 'image',
			'post_parent__in' => $evento_ids,
			'post__not_in'    => $capas,
			'posts_per_page'  => -1,
			'orderby'         => 'menu_order',
			'order'           => 'ASC',
			'lang'            => '',
			'meta_query'      => array(
				array(
					'key'     => '_ibdmar_capa_evento',
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);
}

function ibdmar_admin_evento_save_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	if ( ! isset( $_POST['ibdmar_admin_evento_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_evento_nonce'] ) ), 'ibdmar_admin_evento_save' ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/eventos/formulario/?post_id=' . ibdmar_admin_post_id_bruto() ) );
	}

	$ibdmar_post_id       = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$ibdmar_titulo        = isset( $_POST['titulo'] ) ? sanitize_text_field( wp_unslash( $_POST['titulo'] ) ) : '';
	$ibdmar_status        = isset( $_POST['status'] ) && 'publish' === $_POST['status'] ? 'publish' : 'draft';
	$ibdmar_resumo        = isset( $_POST['resumo'] ) ? sanitize_textarea_field( wp_unslash( $_POST['resumo'] ) ) : '';
	$ibdmar_conteudo      = isset( $_POST['conteudo'] ) ? wp_kses_post( wp_unslash( $_POST['conteudo'] ) ) : '';
	$ibdmar_local         = isset( $_POST['local'] ) ? sanitize_text_field( wp_unslash( $_POST['local'] ) ) : '';
	$ibdmar_data_inicio   = isset( $_POST['data_inicio'] ) ? sanitize_text_field( wp_unslash( $_POST['data_inicio'] ) ) : '';
	$ibdmar_data_fim      = isset( $_POST['data_fim'] ) ? sanitize_text_field( wp_unslash( $_POST['data_fim'] ) ) : '';
	$ibdmar_link_inscricao = isset( $_POST['link_inscricao'] ) ? esc_url_raw( wp_unslash( $_POST['link_inscricao'] ) ) : '';

	if ( '' === $ibdmar_titulo ) {
		wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
		exit;
	}

	$ibdmar_postarr = array(
		'post_type'    => 'evento',
		'post_title'   => $ibdmar_titulo,
		'post_excerpt' => $ibdmar_resumo,
		'post_content' => $ibdmar_conteudo,
		'post_status'  => $ibdmar_status,
	);

	$ibdmar_is_new = ! $ibdmar_post_id || 'evento' !== get_post_type( $ibdmar_post_id );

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
			wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_post_id . '&ibdmar_erro=1' ) );
			exit;
		}
	}

	if ( is_wp_error( $ibdmar_post_id ) || ! $ibdmar_post_id ) {
		wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?ibdmar_erro=1' ) );
		exit;
	}

	if ( $ibdmar_is_new && function_exists( 'pll_default_language' ) && function_exists( 'PLL' ) ) {
		PLL()->model->post->set_language( $ibdmar_post_id, pll_default_language() );
	}

	if ( $ibdmar_is_new && 'publish' === $ibdmar_status_final ) {
		wp_update_post( array( 'ID' => $ibdmar_post_id, 'post_status' => 'publish' ) );
	}

	if ( function_exists( 'update_field' ) ) {
		update_field( 'local', $ibdmar_local, $ibdmar_post_id );
		// Input HTML5 type="date" manda "AAAA-MM-DD"; o campo real
		// (date_picker) guarda no formato "AAAAMMDD".
		update_field( 'data_inicio', str_replace( '-', '', $ibdmar_data_inicio ), $ibdmar_post_id );
		update_field( 'data_fim', str_replace( '-', '', $ibdmar_data_fim ), $ibdmar_post_id );
		update_field( 'link_inscricao', $ibdmar_link_inscricao, $ibdmar_post_id );
	}

	if ( ! empty( $_FILES['capa']['name'] ) ) {
		$ibdmar_capa_antiga    = (int) get_post_thumbnail_id( $ibdmar_post_id );
		$ibdmar_capa_attach_id = ibdmar_admin_enviar_arquivo( 'capa', $ibdmar_post_id, __( 'a capa', 'ibdmar' ) );
		if ( $ibdmar_capa_attach_id ) {
			// (2026-10-21) Marca a capa para ela não entrar na galeria (ver
			// ibdmar_evento_galeria_fotos()). A capa substituída também é
			// marcada, senão ela "caía" na galeria ao deixar de ser a capa
			// atual. Não é apagada: as traduções do evento podem apontar
			// para ela como capa.
			update_post_meta( $ibdmar_capa_attach_id, '_ibdmar_capa_evento', 1 );
			if ( $ibdmar_capa_antiga && $ibdmar_capa_antiga !== $ibdmar_capa_attach_id && (int) get_post_field( 'post_parent', $ibdmar_capa_antiga ) === $ibdmar_post_id ) {
				update_post_meta( $ibdmar_capa_antiga, '_ibdmar_capa_evento', 1 );
			}
			set_post_thumbnail( $ibdmar_post_id, $ibdmar_capa_attach_id );
		}
	}

	wp_safe_redirect( home_url( '/administrativo/eventos/?ibdmar_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_evento_save', 'ibdmar_admin_evento_save_handler' );

function ibdmar_admin_evento_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0;

	if ( ! $ibdmar_post_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_evento_delete_' . $ibdmar_post_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( 'evento' === get_post_type( $ibdmar_post_id ) ) {
		// (2026-11-01) A lista mostra uma linha por publicação, então o
		// "Excluir" leva as versões nos outros idiomas junto — senão elas
		// ficariam publicadas, sem nenhuma linha no painel para achá-las.
		// Ver ibdmar_admin_lixeira_com_traducoes() em inc/admin-traducoes.php.
		ibdmar_admin_lixeira_com_traducoes( $ibdmar_post_id );
	}

	wp_safe_redirect( home_url( '/administrativo/eventos/?ibdmar_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_evento_delete', 'ibdmar_admin_evento_delete_handler' );

function ibdmar_admin_evento_foto_upload_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_evento_id = isset( $_POST['evento_id'] ) ? absint( $_POST['evento_id'] ) : 0;

	if ( ! $ibdmar_evento_id || 'evento' !== get_post_type( $ibdmar_evento_id ) || ! isset( $_POST['ibdmar_admin_evento_foto_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_evento_foto_nonce'] ) ), 'ibdmar_admin_evento_foto_upload_' . $ibdmar_evento_id ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/eventos/formulario/?post_id=' . ibdmar_admin_post_id_bruto( 'evento_id' ) ) );
	}

	// (2026-10-21) Sem nenhuma foto escolhida, a tela dizia "Fotos enviadas
	// com sucesso". Agora avisa que nada foi selecionado.
	if ( empty( $_FILES['fotos']['name'][0] ) ) {
		wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_status=sem_fotos' ) );
		exit;
	}

	if ( ! empty( $_FILES['fotos']['name'][0] ) ) {
		$ibdmar_file_count = count( $_FILES['fotos']['name'] );
		for ( $ibdmar_i = 0; $ibdmar_i < $ibdmar_file_count; $ibdmar_i++ ) {
			if ( empty( $_FILES['fotos']['name'][ $ibdmar_i ] ) ) {
				continue;
			}
			$ibdmar_single_file = array(
				'name'     => $_FILES['fotos']['name'][ $ibdmar_i ],
				'type'     => $_FILES['fotos']['type'][ $ibdmar_i ],
				'tmp_name' => $_FILES['fotos']['tmp_name'][ $ibdmar_i ],
				'error'    => $_FILES['fotos']['error'][ $ibdmar_i ],
				'size'     => $_FILES['fotos']['size'][ $ibdmar_i ],
			);
			$_FILES['ibdmar_foto_unica'] = $ibdmar_single_file;
			ibdmar_admin_enviar_arquivo(
				'ibdmar_foto_unica',
				$ibdmar_evento_id,
				sprintf(
					/* translators: %s: nome do arquivo da foto. */
					__( 'a foto "%s"', 'ibdmar' ),
					$ibdmar_single_file['name']
				)
			);
		}
		unset( $_FILES['ibdmar_foto_unica'] );
	}

	wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_evento_foto_upload', 'ibdmar_admin_evento_foto_upload_handler' );

function ibdmar_admin_evento_foto_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_attach_id = isset( $_GET['attachment_id'] ) ? absint( $_GET['attachment_id'] ) : 0;
	$ibdmar_evento_id = isset( $_GET['evento_id'] ) ? absint( $_GET['evento_id'] ) : 0;

	// (2026-10-21) O nonce agora inclui o evento: antes era só o anexo, e o
	// evento_id vinha solto na URL — o handler conferia o anexo contra um
	// evento_id que o próprio cliente escolhia. Além disso o pai do anexo
	// precisa ser de fato um evento, e a capa atual nunca é apagada por aqui.
	if ( ! $ibdmar_attach_id || ! $ibdmar_evento_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_evento_foto_delete_' . $ibdmar_evento_id . '_' . $ibdmar_attach_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	$ibdmar_attachment = get_post( $ibdmar_attach_id );
	if (
		$ibdmar_attachment
		&& 'attachment' === $ibdmar_attachment->post_type
		&& (int) $ibdmar_attachment->post_parent === $ibdmar_evento_id
		&& 'evento' === get_post_type( $ibdmar_attachment->post_parent )
		&& (int) get_post_thumbnail_id( $ibdmar_evento_id ) !== $ibdmar_attach_id
	) {
		wp_delete_attachment( $ibdmar_attach_id, true );
	}

	wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_evento_foto_delete', 'ibdmar_admin_evento_foto_delete_handler' );

function ibdmar_admin_evento_doc_save_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_evento_id = isset( $_POST['evento_id'] ) ? absint( $_POST['evento_id'] ) : 0;

	if ( ! $ibdmar_evento_id || 'evento' !== get_post_type( $ibdmar_evento_id ) || ! isset( $_POST['ibdmar_admin_evento_doc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_evento_doc_nonce'] ) ), 'ibdmar_admin_evento_doc_upload_' . $ibdmar_evento_id ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/eventos/formulario/?post_id=' . ibdmar_admin_post_id_bruto( 'evento_id' ) ) );
	}

	$ibdmar_titulo = isset( $_POST['doc_titulo'] ) ? sanitize_text_field( wp_unslash( $_POST['doc_titulo'] ) ) : '';

	if ( '' === $ibdmar_titulo || empty( $_FILES['doc_arquivo']['name'] ) ) {
		wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_doc_status=erro' ) );
		exit;
	}

	$ibdmar_doc_id = wp_insert_post(
		array(
			'post_type'   => 'evento_documento',
			'post_title'  => $ibdmar_titulo,
			'post_status' => 'publish',
		),
		true
	);

	if ( is_wp_error( $ibdmar_doc_id ) || ! $ibdmar_doc_id ) {
		wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_doc_status=erro' ) );
		exit;
	}

	if ( function_exists( 'update_field' ) ) {
		update_field( 'evento', $ibdmar_evento_id, $ibdmar_doc_id );
	}

	$ibdmar_arquivo_attach_id = ibdmar_admin_enviar_arquivo(
		'doc_arquivo',
		$ibdmar_doc_id,
		__( 'o documento', 'ibdmar' ),
		__( 'Sem o arquivo, o documento não foi cadastrado: envie o documento de novo.', 'ibdmar' )
	);

	// Até 2026-09-30, se o arquivo não subisse (tamanho, tipo não aceito), o
	// documento ficava cadastrado sem arquivo: a página pública o pulava, mas
	// ele continuava na lista do painel, sem como anexar o arquivo depois.
	// Agora ele é apagado; o motivo da falha aparece no aviso da tela.
	if ( ! $ibdmar_arquivo_attach_id ) {
		wp_delete_post( $ibdmar_doc_id, true );
		wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_doc_status=erro' ) );
		exit;
	}

	if ( function_exists( 'update_field' ) ) {
		update_field( 'arquivo', $ibdmar_arquivo_attach_id, $ibdmar_doc_id );
	}

	wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_doc_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_evento_doc_save', 'ibdmar_admin_evento_doc_save_handler' );

function ibdmar_admin_evento_doc_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_doc_id    = isset( $_GET['doc_id'] ) ? absint( $_GET['doc_id'] ) : 0;
	$ibdmar_evento_id = isset( $_GET['evento_id'] ) ? absint( $_GET['evento_id'] ) : 0;

	if ( ! $ibdmar_doc_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_evento_doc_delete_' . $ibdmar_doc_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( 'evento_documento' === get_post_type( $ibdmar_doc_id ) ) {
		wp_trash_post( $ibdmar_doc_id );
	}

	wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_doc_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_evento_doc_delete', 'ibdmar_admin_evento_doc_delete_handler' );

function ibdmar_admin_evento_colab_save_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_evento_id = isset( $_POST['evento_id'] ) ? absint( $_POST['evento_id'] ) : 0;

	if ( ! $ibdmar_evento_id || 'evento' !== get_post_type( $ibdmar_evento_id ) || ! isset( $_POST['ibdmar_admin_evento_colab_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ibdmar_admin_evento_colab_nonce'] ) ), 'ibdmar_admin_evento_colab_upload_' . $ibdmar_evento_id ) ) {
		// Nada é gravado: a pessoa volta ao próprio formulário e recupera o
		// que digitou pelo rascunho local. Ver inc/admin-formularios.php.
		ibdmar_admin_sessao_expirada( home_url( '/administrativo/eventos/formulario/?post_id=' . ibdmar_admin_post_id_bruto( 'evento_id' ) ) );
	}

	$ibdmar_nome = isset( $_POST['colab_nome'] ) ? sanitize_text_field( wp_unslash( $_POST['colab_nome'] ) ) : '';

	if ( '' === $ibdmar_nome ) {
		wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_colab_status=erro' ) );
		exit;
	}

	$ibdmar_colab_id = wp_insert_post(
		array(
			'post_type'   => 'evento_colaboracao',
			'post_title'  => $ibdmar_nome,
			'post_status' => 'publish',
		),
		true
	);

	if ( is_wp_error( $ibdmar_colab_id ) || ! $ibdmar_colab_id ) {
		wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_colab_status=erro' ) );
		exit;
	}

	if ( function_exists( 'update_field' ) ) {
		update_field( 'evento', $ibdmar_evento_id, $ibdmar_colab_id );
	}

	if ( ! empty( $_FILES['colab_logo']['name'] ) ) {
		$ibdmar_logo_attach_id = ibdmar_admin_enviar_arquivo( 'colab_logo', $ibdmar_colab_id, __( 'a logo do parceiro', 'ibdmar' ) );
		if ( $ibdmar_logo_attach_id ) {
			set_post_thumbnail( $ibdmar_colab_id, $ibdmar_logo_attach_id );
		}
	}

	wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_colab_status=salvo' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_evento_colab_save', 'ibdmar_admin_evento_colab_save_handler' );

function ibdmar_admin_evento_colab_delete_handler() {
	if ( ! ibdmar_pode_usar_painel() ) {
		wp_die( esc_html__( 'Sem permissão.', 'ibdmar' ) );
	}

	$ibdmar_colab_id  = isset( $_GET['colab_id'] ) ? absint( $_GET['colab_id'] ) : 0;
	$ibdmar_evento_id = isset( $_GET['evento_id'] ) ? absint( $_GET['evento_id'] ) : 0;

	if ( ! $ibdmar_colab_id || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'ibdmar_admin_evento_colab_delete_' . $ibdmar_colab_id ) ) {
		wp_die( esc_html__( 'Sessão expirada, tente novamente.', 'ibdmar' ) );
	}

	if ( 'evento_colaboracao' === get_post_type( $ibdmar_colab_id ) ) {
		wp_trash_post( $ibdmar_colab_id );
	}

	wp_safe_redirect( home_url( '/administrativo/eventos/formulario/?post_id=' . $ibdmar_evento_id . '&ibdmar_colab_status=excluido' ) );
	exit;
}
add_action( 'admin_post_ibdmar_admin_evento_colab_delete', 'ibdmar_admin_evento_colab_delete_handler' );
