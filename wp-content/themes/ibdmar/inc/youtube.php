<?php
/**
 * Helper pra extrair o ID de um vídeo a partir de uma URL do YouTube (watch,
 * youtu.be ou embed) e montar a miniatura pública oficial — não precisa de
 * API key. Usado como fallback quando um post 'video' não tem imagem
 * destacada nativa (Ranyer, 2026-08-22).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_youtube_thumbnail_url( $url ) {
	if ( ! $url ) {
		return '';
	}

	if ( ! preg_match( '#(?:youtube\.com/(?:watch\?v=|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,})#', $url, $matches ) ) {
		return '';
	}

	return 'https://i.ytimg.com/vi/' . $matches[1] . '/hqdefault.jpg';
}
