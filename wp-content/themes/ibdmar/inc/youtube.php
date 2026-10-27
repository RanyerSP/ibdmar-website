<?php
/**
 * Vídeos do YouTube (CPT 'video'): ID do vídeo a partir da URL e miniatura.
 *
 * Até 2026-10-21 a miniatura de um vídeo sem imagem destacada era a pública
 * do YouTube (i.ytimg.com/vi/<id>/hqdefault.jpg) direto no <img> da Home
 * (Ranyer, 2026-08-22). Isso fazia todo visitante baixar imagem de um
 * servidor do Google — que recebe o IP, o navegador e a página de origem —
 * antes de qualquer escolha no banner de cookies (LGPD), o mesmo motivo que
 * já tinha levado o mapa do rodapé para depois do aceite (assets/js/mapa.js).
 *
 * Agora a miniatura vira uma cópia local, gravada como imagem destacada do
 * vídeo: o download é feito pelo SERVIDOR, uma vez, ao salvar o vídeo (ou
 * pelo WP-Cron, se não deu na hora). O HTML público nunca mais aponta para
 * i.ytimg.com — sem a cópia, a Home mostra um fundo neutro do próprio tema.
 *
 * Duas marcas, para saber o que foi importado aqui e não estragar o que uma
 * pessoa escolheu:
 *  - no ANEXO, '_ibdmar_youtube_id' = ID do vídeo: a imagem veio do YouTube
 *    por esta rotina. Imagem destacada sem essa marca foi escolhida à mão e
 *    nunca é trocada. A mesma cópia é reaproveitada pelas traduções do vídeo
 *    (que copiam a imagem destacada do original) e ao salvar de novo.
 *  - no VÍDEO, '_ibdmar_thumb_youtube' = ID do vídeo cuja miniatura está
 *    como destacada. Trocar a URL do YouTube troca a miniatura junto.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ID do vídeo (11 caracteres) numa URL do YouTube: watch?v=, youtu.be/,
 * embed/, shorts/, live/ e youtube-nocookie.com.
 *
 * @param string $url URL do vídeo.
 * @return string ID, ou '' se a URL não for de um vídeo do YouTube.
 */
function ibdmar_youtube_video_id( $url ) {
	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}
	if ( ! preg_match( '#(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\s"\'<>]*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])#', $url, $matches ) ) {
		return '';
	}
	return $matches[1];
}

/**
 * URL crua do campo 'url_youtube' (o ACF, campo oembed, grava a URL no meta;
 * get_field() formatado devolveria o HTML do player).
 *
 * @param int $post_id Vídeo.
 * @return string
 */
function ibdmar_video_url_youtube( $post_id ) {
	return trim( (string) get_post_meta( $post_id, 'url_youtube', true ) );
}

/**
 * ID do vídeo cuja miniatura precisa ser importada para este post, ou ''
 * quando não há nada a fazer: sem URL do YouTube, imagem destacada escolhida
 * à mão, ou a destacada já é a miniatura deste mesmo vídeo.
 *
 * @param int $post_id Vídeo.
 * @return string
 */
function ibdmar_video_miniatura_pendente( $post_id ) {
	$video_id = ibdmar_youtube_video_id( ibdmar_video_url_youtube( $post_id ) );
	if ( '' === $video_id ) {
		return '';
	}
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb_id && wp_attachment_is_image( $thumb_id ) ) {
		$origem = (string) get_post_meta( $thumb_id, '_ibdmar_youtube_id', true );
		if ( '' === $origem || $origem === $video_id ) {
			return '';
		}
	}
	return $video_id;
}

/**
 * Anexo já importado para este vídeo do YouTube (por outro idioma do mesmo
 * vídeo, ou antes de a URL ir e voltar), com o arquivo ainda no disco.
 *
 * @param string $video_id ID do vídeo no YouTube.
 * @return int ID do anexo, ou 0.
 */
function ibdmar_video_anexo_existente( $video_id ) {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 5,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'no_found_rows'  => true,
			'lang'           => '', // Polylang: anexos de qualquer idioma.
			'meta_query'     => array(
				array(
					'key'   => '_ibdmar_youtube_id',
					'value' => $video_id,
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		$arquivo = get_attached_file( $id );
		if ( $arquivo && file_exists( $arquivo ) ) {
			return (int) $id;
		}
	}
	return 0;
}

/**
 * Baixa a miniatura do YouTube (hqdefault; sem ela, mqdefault) e cria o
 * anexo na Mídia, preso ao vídeo (post_parent). Único lugar que monta a URL
 * de i.ytimg.com — e só o servidor a acessa; ibdmar_youtube_thumbnail_url(),
 * que devolvia essa URL para o <img> da Home, saiu em 2026-10-21.
 * 'hqdefault' é 480x360 (4:3, com faixas pretas acima e abaixo do vídeo
 * 16:9); 'mqdefault', 320x180 (16:9).
 *
 * @param string  $video_id ID do vídeo no YouTube.
 * @param WP_Post $post     Post 'video'.
 * @return int|WP_Error ID do anexo.
 */
function ibdmar_video_baixar_miniatura( $video_id, $post ) {
	// Fora do wp-admin (WP-Cron, REST, WP-CLI) estas funções não vêm carregadas.
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$erro = new WP_Error( 'ibdmar_miniatura_sem_resposta', 'Miniatura do YouTube indisponível.' );
	foreach ( array( 'hqdefault', 'mqdefault' ) as $qualidade ) {
		$url = 'https://i.ytimg.com/vi/' . $video_id . '/' . $qualidade . '.jpg';
		// 15s em vez dos 300s padrão: isto roda dentro do "Salvar" do vídeo.
		$tmp = download_url( $url, 15 );
		if ( is_wp_error( $tmp ) ) {
			$erro = $tmp;
			continue; // vídeo removido/privado responde 404 — tenta a outra.
		}
		if ( 'image/jpeg' !== wp_get_image_mime( $tmp ) ) {
			wp_delete_file( $tmp );
			$erro = new WP_Error( 'ibdmar_miniatura_invalida', 'A resposta do YouTube não é uma imagem JPEG.' );
			continue;
		}

		$anexo_id = media_handle_sideload(
			array(
				'name'     => 'youtube-' . $video_id . '.jpg',
				'tmp_name' => $tmp,
			),
			$post->ID,
			$post->post_title
		);
		if ( is_wp_error( $anexo_id ) ) {
			if ( file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			// Falha ao gravar na Mídia (pasta, cota): a outra qualidade não resolve.
			return $anexo_id;
		}

		update_post_meta( $anexo_id, '_ibdmar_youtube_id', $video_id );
		// Mesma meta que o media_sideload_image() do WordPress grava.
		update_post_meta( $anexo_id, '_source_url', esc_url_raw( $url ) );
		return (int) $anexo_id;
	}
	return $erro;
}

/**
 * Importa (ou reaproveita) a miniatura e a põe como imagem destacada.
 * Pode ser chamada quantas vezes for: sem nada pendente, não faz nada.
 *
 * @param int $post_id Vídeo.
 * @return string|WP_Error 'importada', 'reaproveitada', 'ok' (nada a fazer)
 *                         ou 'em-andamento' (outra requisição já está nisso).
 */
function ibdmar_video_importar_miniatura( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post || 'video' !== $post->post_type ) {
		return new WP_Error( 'ibdmar_video_invalido', 'Não é um post do tipo video.' );
	}

	$video_id = ibdmar_video_miniatura_pendente( $post->ID );
	if ( '' === $video_id ) {
		// Destacada escolhida à mão: a marca no vídeo deixa de valer.
		$thumb_id = (int) get_post_thumbnail_id( $post->ID );
		if ( $thumb_id && '' === (string) get_post_meta( $thumb_id, '_ibdmar_youtube_id', true ) ) {
			delete_post_meta( $post->ID, '_ibdmar_thumb_youtube' );
		}
		return 'ok';
	}

	// Salvar no wp-admin e o WP-Cron podem chegar juntos; sem a trava, cada
	// um baixaria a sua cópia.
	$trava = 'ibdmar_yt_miniatura_' . $video_id;
	if ( get_transient( $trava ) ) {
		return 'em-andamento';
	}
	set_transient( $trava, 1, 2 * MINUTE_IN_SECONDS );

	try {
		$status   = 'reaproveitada';
		$anexo_id = ibdmar_video_anexo_existente( $video_id );
		if ( ! $anexo_id ) {
			$anexo_id = ibdmar_video_baixar_miniatura( $video_id, $post );
			if ( is_wp_error( $anexo_id ) ) {
				// Vídeo + hora da falha: a Home não reagenda antes de 6 horas.
				update_post_meta( $post->ID, '_ibdmar_thumb_youtube_erro', $video_id . '|' . time() );
				return $anexo_id;
			}
			$status = 'importada';
		}

		set_post_thumbnail( $post->ID, $anexo_id );
		update_post_meta( $post->ID, '_ibdmar_thumb_youtube', $video_id );
		delete_post_meta( $post->ID, '_ibdmar_thumb_youtube_erro' );
		wp_clear_scheduled_hook( 'ibdmar_importar_miniatura_video', array( (int) $post->ID ) );
		return $status;
	} finally {
		delete_transient( $trava );
	}
}

/**
 * Agenda a importação no WP-Cron (evento único; não duplica se já houver
 * um na fila para o mesmo vídeo).
 *
 * @param int $post_id Vídeo.
 * @param int $atraso  Segundos até rodar.
 */
function ibdmar_video_agendar_miniatura( $post_id, $atraso = 0 ) {
	$args = array( (int) $post_id );
	if ( wp_next_scheduled( 'ibdmar_importar_miniatura_video', $args ) ) {
		return;
	}
	wp_schedule_single_event( time() + (int) $atraso, 'ibdmar_importar_miniatura_video', $args );
}

add_action( 'ibdmar_importar_miniatura_video', 'ibdmar_video_importar_miniatura_cron' );
function ibdmar_video_importar_miniatura_cron( $post_id ) {
	$resultado = ibdmar_video_importar_miniatura( (int) $post_id );
	if ( is_wp_error( $resultado ) ) {
		error_log( sprintf( 'IBDMar: miniatura do vídeo %d não importada (%s).', (int) $post_id, $resultado->get_error_message() ) );
	}
}

/**
 * Ao salvar o vídeo. Prioridade 20 em 'save_post' (não 'save_post_video',
 * que roda antes): o ACF grava os campos no 'save_post' com prioridade 10,
 * então só aqui a URL nova do YouTube já está no banco. Se o download falhar
 * (YouTube fora, rede), o WP-Cron tenta de novo em 15 minutos.
 *
 * @param int     $post_id ID.
 * @param WP_Post $post    Post.
 */
add_action( 'save_post', 'ibdmar_video_miniatura_ao_salvar', 20, 2 );
function ibdmar_video_miniatura_ao_salvar( $post_id, $post ) {
	if ( ! ( $post instanceof WP_Post ) || 'video' !== $post->post_type ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || in_array( $post->post_status, array( 'auto-draft', 'trash' ), true ) ) {
		return;
	}
	// Sem nada pendente, só confere a marca (não acessa a rede).
	if ( is_wp_error( ibdmar_video_importar_miniatura( $post_id ) ) ) {
		ibdmar_video_agendar_miniatura( $post_id, 15 * MINUTE_IN_SECONDS );
	}
}

// Pela REST API (editor de blocos, integrações) os campos do ACF são gravados
// depois do 'save_post'; este gancho roda quando tudo já foi gravado.
add_action(
	'rest_after_insert_video',
	function ( $post ) {
		ibdmar_video_miniatura_ao_salvar( $post->ID, $post );
	}
);

/**
 * Miniatura do card de vídeo (template-parts/sections/videos-home.php).
 *
 *  - Imagem escolhida à mão: moldura de imagem inteira (inc/moldura.php).
 *  - Miniatura importada do YouTube: <img> com srcset/width/height da cópia
 *    local, em cover (home.css corta as faixas pretas do hqdefault 4:3).
 *  - Sem imagem: fundo neutro do tema (nenhuma requisição externa) e a
 *    importação vai para o WP-Cron — vídeo cadastrado antes desta rotina,
 *    ou cuja importação no salvar falhou. Depois de uma falha, só tenta de
 *    novo 6 horas depois (vídeo removido do YouTube não vira um download por
 *    visita).
 *
 * @param int    $post_id Vídeo.
 * @param string $sizes   Atributo sizes do <img>.
 * @return string HTML.
 */
function ibdmar_video_miniatura_html( $post_id, $sizes ) {
	$video_id = ibdmar_youtube_video_id( ibdmar_video_url_youtube( $post_id ) );
	$thumb_id = (int) get_post_thumbnail_id( $post_id );

	if ( $thumb_id && wp_attachment_is_image( $thumb_id ) ) {
		$origem = (string) get_post_meta( $thumb_id, '_ibdmar_youtube_id', true );
		if ( '' === $origem ) {
			return ibdmar_moldura(
				$thumb_id,
				array(
					'class' => 'ibdmar-video-card__thumb-img',
					'sizes' => $sizes,
					'alt'   => '',
				)
			);
		}
		if ( $video_id && $origem !== $video_id ) {
			// URL trocada sem passar pelo "Salvar" (ex.: WP-CLI): mostra a
			// miniatura anterior enquanto a nova não chega.
			ibdmar_video_agendar_miniatura_se_preciso( $post_id, $video_id );
		}
		return wp_get_attachment_image(
			$thumb_id,
			'full',
			false,
			array(
				'class'    => 'ibdmar-video-card__thumb-img',
				'sizes'    => $sizes,
				'alt'      => '',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
	}

	if ( $video_id ) {
		ibdmar_video_agendar_miniatura_se_preciso( $post_id, $video_id );
	}
	return '<span class="ibdmar-video-card__thumb-placeholder" aria-hidden="true"></span>';
}

/**
 * Agenda a importação, a menos que a última tentativa para este mesmo vídeo
 * tenha falhado há menos de 6 horas.
 *
 * @param int    $post_id  Vídeo.
 * @param string $video_id ID do vídeo no YouTube.
 */
function ibdmar_video_agendar_miniatura_se_preciso( $post_id, $video_id ) {
	$erro = (string) get_post_meta( $post_id, '_ibdmar_thumb_youtube_erro', true );
	if ( '' !== $erro ) {
		list( $video_erro, $quando ) = array_pad( explode( '|', $erro, 2 ), 2, 0 );
		if ( $video_erro === $video_id && time() - (int) $quando < 6 * HOUR_IN_SECONDS ) {
			return;
		}
	}
	ibdmar_video_agendar_miniatura( $post_id );
}

/**
 * wp ibdmar videos importar-miniaturas [--executar]
 *
 * Para os vídeos já cadastrados (antes de 2026-10-21 nenhum tinha a cópia
 * local): lista os que estão sem miniatura ou com a de outro vídeo e, com
 * --executar, importa. Pode rodar quantas vezes for preciso: o que já está
 * certo é pulado, e imagem escolhida à mão nunca é trocada.
 */
if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'ibdmar videos importar-miniaturas',
		'ibdmar_cli_videos_importar_miniaturas',
		array(
			'shortdesc' => 'Copia para a Mídia a miniatura do YouTube dos vídeos que ainda não a têm como imagem destacada.',
			'synopsis'  => array(
				array(
					'type'        => 'flag',
					'name'        => 'executar',
					'optional'    => true,
					'description' => 'Baixa e grava as miniaturas. Sem esta flag, só mostra o que faria.',
				),
			),
		)
	);
}

/**
 * @param array $args       Posicionais (nenhum).
 * @param array $assoc_args Flags.
 */
function ibdmar_cli_videos_importar_miniaturas( $args, $assoc_args ) {
	$executar = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'executar', false );

	$ids = get_posts(
		array(
			'post_type'      => 'video',
			'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
			'lang'           => '', // todos os idiomas.
		)
	);

	$contagem = array(
		'pendentes'  => 0,
		'importadas' => 0,
		'falhas'     => 0,
		'em_dia'     => 0,
		'manuais'    => 0,
		'sem_url'    => 0,
	);

	foreach ( $ids as $id ) {
		$url      = ibdmar_video_url_youtube( $id );
		$video_id = ibdmar_youtube_video_id( $url );
		$titulo   = get_the_title( $id );

		if ( '' === $video_id ) {
			$contagem['sem_url']++;
			if ( '' !== $url ) {
				WP_CLI::warning( sprintf( '#%d "%s": URL não reconhecida como vídeo do YouTube (%s).', $id, $titulo, $url ) );
			}
			continue;
		}

		if ( '' === ibdmar_video_miniatura_pendente( $id ) ) {
			$thumb_id = (int) get_post_thumbnail_id( $id );
			if ( '' === (string) get_post_meta( $thumb_id, '_ibdmar_youtube_id', true ) ) {
				$contagem['manuais']++;
			} else {
				$contagem['em_dia']++;
			}
			continue;
		}

		$contagem['pendentes']++;
		if ( ! $executar ) {
			WP_CLI::log( sprintf( '#%d "%s": importaria a miniatura de %s.', $id, $titulo, $video_id ) );
			continue;
		}

		$resultado = ibdmar_video_importar_miniatura( $id );
		if ( is_wp_error( $resultado ) ) {
			$contagem['falhas']++;
			WP_CLI::warning( sprintf( '#%d "%s": %s', $id, $titulo, $resultado->get_error_message() ) );
		} else {
			$contagem['importadas']++;
			WP_CLI::log( sprintf( '#%d "%s": %s (%s).', $id, $titulo, $resultado, $video_id ) );
		}
	}

	$resumo = sprintf(
		'%d vídeo(s): %d pendente(s), %d já em dia, %d com imagem escolhida à mão (mantida), %d sem URL do YouTube.',
		count( $ids ),
		$contagem['pendentes'],
		$contagem['em_dia'],
		$contagem['manuais'],
		$contagem['sem_url']
	);
	if ( ! $executar ) {
		WP_CLI::success( $resumo . ' Nada foi gravado — rode de novo com --executar.' );
		return;
	}
	if ( $contagem['falhas'] ) {
		WP_CLI::warning( sprintf( '%d falha(s); rode de novo mais tarde.', $contagem['falhas'] ) );
	}
	WP_CLI::success( sprintf( '%s %d importada(s)/reaproveitada(s).', $resumo, $contagem['importadas'] ) );
}
