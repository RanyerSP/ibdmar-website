<?php
/**
 * Envio de arquivos nas telas do Administrativo.
 *
 * Antes cada handler chamava media_handle_upload() direto e, quando dava
 * erro, não fazia nada com ele:
 *
 *     $id = media_handle_upload( 'capa', $post_id );
 *     if ( ! is_wp_error( $id ) ) { set_post_thumbnail( ... ); }
 *     // ...e o redirecionamento dizia "salvo com sucesso" de qualquer jeito.
 *
 * Resultado: uma foto de celular acima do limite do PHP produzia a mensagem
 * verde de sucesso e um post sem capa. Pior ainda desde que o formulário
 * mostra a pré-visualização — o operador viu a imagem na tela e tem prova
 * visual de que "funcionou".
 *
 * Aqui o erro é guardado num transient de curta duração, por usuário, e a
 * tela seguinte mostra um aviso dizendo o que foi salvo, o que não subiu e
 * por quê. O transient (e não a URL) carrega o motivo porque o texto vem do
 * WordPress, é variável e não deve ser refletido na barra de endereço.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Chave do transient das falhas do usuário atual.
 */
function ibdmar_admin_falhas_upload_chave() {
	return 'ibdmar_falhas_upload_' . get_current_user_id();
}

/**
 * Mensagem em português para os erros de upload do próprio PHP.
 *
 * media_handle_upload() devolve o texto do WordPress, que para o caso mais
 * comum (arquivo grande demais) fala em "upload_max_filesize directive in
 * php.ini" — inútil para quem só quer publicar uma notícia.
 *
 * @param int $codigo Constante UPLOAD_ERR_* vinda de $_FILES[...]['error'].
 * @return string Mensagem pronta, ou '' quando não é um erro do PHP.
 */
function ibdmar_admin_erro_php_upload( $codigo ) {
	switch ( $codigo ) {
		case UPLOAD_ERR_INI_SIZE:
		case UPLOAD_ERR_FORM_SIZE:
			return sprintf(
				/* translators: %s: tamanho máximo aceito pelo servidor, ex.: "8 MB". */
				__( 'o arquivo é maior que o limite do servidor (%s). Reduza a imagem e envie de novo.', 'ibdmar' ),
				size_format( wp_max_upload_size() )
			);
		case UPLOAD_ERR_PARTIAL:
			return __( 'o envio foi interrompido antes de terminar. Tente de novo.', 'ibdmar' );
		case UPLOAD_ERR_NO_TMP_DIR:
		case UPLOAD_ERR_CANT_WRITE:
		case UPLOAD_ERR_EXTENSION:
			return __( 'o servidor não conseguiu gravar o arquivo. Avise o suporte técnico.', 'ibdmar' );
	}

	return '';
}

/**
 * Envia um arquivo e anexa ao post, registrando a falha quando houver.
 *
 * @param string $campo   Nome do campo em $_FILES (ex.: 'capa').
 * @param int    $post_id Post ao qual o anexo pertence.
 * @param string $rotulo  Nome do campo em português, para a mensagem
 *                        (ex.: 'a capa', 'o PDF do livro').
 * @param string $rodape  Opcional: o que dizer no fim do aviso quando este
 *                        envio falhar, no lugar do "o resto já está salvo"
 *                        (que não vale quando o registro depende do arquivo).
 * @return int ID do anexo, ou 0 se falhou.
 */
function ibdmar_admin_enviar_arquivo( $campo, $post_id, $rotulo, $rodape = '' ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$ibdmar_codigo = isset( $_FILES[ $campo ]['error'] ) ? (int) $_FILES[ $campo ]['error'] : UPLOAD_ERR_OK;
	$ibdmar_php    = ibdmar_admin_erro_php_upload( $ibdmar_codigo );
	if ( $ibdmar_php ) {
		ibdmar_admin_registrar_falha_upload( $rotulo, $ibdmar_php, $rodape );
		return 0;
	}

	$ibdmar_id = media_handle_upload( $campo, $post_id );
	if ( is_wp_error( $ibdmar_id ) ) {
		ibdmar_admin_registrar_falha_upload( $rotulo, $ibdmar_id->get_error_message(), $rodape );
		return 0;
	}

	return (int) $ibdmar_id;
}

/**
 * Guarda uma falha para a próxima tela mostrar.
 *
 * @param string $rotulo  Nome do campo em português.
 * @param string $motivo  Explicação já em texto.
 * @param string $rodape  Opcional, ver ibdmar_admin_enviar_arquivo().
 */
function ibdmar_admin_registrar_falha_upload( $rotulo, $motivo, $rodape = '' ) {
	$ibdmar_falhas   = get_transient( ibdmar_admin_falhas_upload_chave() );
	$ibdmar_falhas   = is_array( $ibdmar_falhas ) ? $ibdmar_falhas : array();
	$ibdmar_falhas[] = array(
		'rotulo' => (string) $rotulo,
		'motivo' => (string) $motivo,
		'rodape' => (string) $rodape,
	);

	set_transient( ibdmar_admin_falhas_upload_chave(), $ibdmar_falhas, MINUTE_IN_SECONDS );
}

/**
 * Lê e apaga as falhas registradas.
 *
 * @return array Lista de array( 'rotulo' => ..., 'motivo' => ... ).
 */
function ibdmar_admin_consumir_falhas_upload() {
	$ibdmar_falhas = get_transient( ibdmar_admin_falhas_upload_chave() );
	if ( ! is_array( $ibdmar_falhas ) || ! $ibdmar_falhas ) {
		return array();
	}

	delete_transient( ibdmar_admin_falhas_upload_chave() );

	return $ibdmar_falhas;
}

/**
 * Imprime o aviso de falha de envio, se houver.
 *
 * Quando um arquivo falha, esta mensagem substitui a de sucesso: dizer
 * "salvo com sucesso" e "o arquivo não subiu" ao mesmo tempo é contraditório
 * e o operador acredita na primeira.
 *
 * @param string $introducao Frase inicial da tela, terminada em dois-pontos,
 *                            ex.: 'A notícia foi salva, mas houve problema no envio:'.
 * @return bool true se imprimiu o aviso (a tela deve pular a mensagem de sucesso).
 */
function ibdmar_admin_aviso_falha_upload( $introducao ) {
	$ibdmar_falhas = ibdmar_admin_consumir_falhas_upload();
	if ( ! $ibdmar_falhas ) {
		return false;
	}

	// Lista em vez de frase corrida: com dois arquivos falhando, as
	// explicações emendavam uma na outra e viravam um parágrafo ilegível.
	$ibdmar_itens = '';
	foreach ( $ibdmar_falhas as $ibdmar_falha ) {
		$ibdmar_itens .= sprintf(
			'<li>%s</li>',
			esc_html(
				sprintf(
					/* translators: 1: nome do campo, ex.: "a capa"; 2: motivo da falha. */
					__( 'Não foi possível enviar %1$s — %2$s', 'ibdmar' ),
					$ibdmar_falha['rotulo'],
					$ibdmar_falha['motivo']
				)
			)
		);
	}

	// Rodapé: o texto próprio de cada falha que tiver um (ex.: documento de
	// evento, que não é cadastrado sem o arquivo) e o texto padrão se alguma
	// falha não tiver.
	$ibdmar_rodapes = array();
	foreach ( $ibdmar_falhas as $ibdmar_falha ) {
		$ibdmar_rodapes[] = ! empty( $ibdmar_falha['rodape'] )
			? $ibdmar_falha['rodape']
			: __( 'O resto do conteúdo já está salvo: abra o registro de novo e reenvie só o arquivo.', 'ibdmar' );
	}
	$ibdmar_rodape_html = '';
	foreach ( array_unique( $ibdmar_rodapes ) as $ibdmar_rodape ) {
		$ibdmar_rodape_html .= '<p>' . esc_html( $ibdmar_rodape ) . '</p>';
	}

	printf(
		'<div class="ibdmar-admin__notice ibdmar-admin__notice--warning" role="alert">'
			. '<p class="ibdmar-admin__notice-title">%s</p>'
			. '<ul class="ibdmar-admin__notice-list">%s</ul>'
			. '%s'
		. '</div>',
		esc_html( $introducao ),
		$ibdmar_itens, // já escapado item a item acima.
		$ibdmar_rodape_html // já escapado acima.
	);

	return true;
}
