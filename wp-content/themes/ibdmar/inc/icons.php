<?php
/**
 * Ícones SVG inline usados no tema (herdam currentColor, sem requisição HTTP extra).
 * Formas padrão de UI (chevron, hambúrguer, fechar) — o Figma [IDM-12] lista esses
 * ícones nomeados mas sem export vetorial disponível neste ambiente; o traçado
 * abaixo segue o estilo de linha (stroke) visto nos screenshots do Design System.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ibdmar_icon( $name, $args = array() ) {
	$defaults = array(
		'size'  => 16,
		'class' => '',
	);
	$args = wp_parse_args( $args, $defaults );
	$size = (int) $args['size'];
	$class = $args['class'] ? ' class="' . esc_attr( $args['class'] ) . '"' : '';

	$paths = array(
		'chevron-down' => '<path d="M4 6l4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
		'menu'         => '<path d="M3 5h14M3 10h14M3 15h14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
		'close'        => '<path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>',
		'email'        => '<path d="M3 5h14v10H3z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" fill="none"/><path d="M3.5 5.5l6.5 5 6.5-5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
		'map-pin'      => '<path d="M10 18s6-5.686 6-10a6 6 0 10-12 0c0 4.314 6 10 6 10z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" fill="none"/><circle cx="10" cy="8" r="2" stroke="currentColor" stroke-width="1.3" fill="none"/>',
		'instagram'    => '<rect x="3" y="3" width="14" height="14" rx="4" stroke="currentColor" stroke-width="1.3" fill="none"/><circle cx="10" cy="10" r="3.3" stroke="currentColor" stroke-width="1.3" fill="none"/><circle cx="14" cy="6" r="0.9" fill="currentColor"/>',
		'facebook'     => '<path d="M12 17v-6h2l.4-3H12V6.2c0-.9.3-1.5 1.6-1.5H14.5V2.1C14.2 2 13.4 2 12.5 2 10.6 2 9.3 3.1 9.3 5.4V8H7.3v3H9.3v6h2.7z" fill="currentColor"/>',
		'youtube'      => '<rect x="3" y="5.5" width="14" height="9" rx="2.5" stroke="currentColor" stroke-width="1.3" fill="none"/><path d="M8.5 8.3l4 1.7-4 1.7z" fill="currentColor"/>',
		'linkedin'     => '<rect x="3" y="3" width="14" height="14" rx="2" stroke="currentColor" stroke-width="1.3" fill="none"/><rect x="6" y="8.3" width="1.6" height="6" fill="currentColor"/><circle cx="6.8" cy="6" r="1" fill="currentColor"/><path d="M9.3 14.3V8.3H10.9v.9c.4-.6 1-1 2-1 1.6 0 2.4 1 2.4 2.7v3.4H13.7v-3c0-.9-.3-1.5-1.2-1.5-.6 0-1.2.4-1.2 1.5v3H9.3z" fill="currentColor"/>',
		'spotify'      => '<circle cx="10" cy="10" r="7" stroke="currentColor" stroke-width="1.3" fill="none"/><path d="M6 8.7c2.5-.7 5.4-.5 7.6.8M6.4 11c2-.5 4.4-.4 6.1.7M6.8 13.1c1.6-.4 3.5-.3 4.8.5" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" fill="none"/>',
		'arrow-right'  => '<path d="M4 10h12M11 5l5 5-5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
		'play'         => '<path d="M7 5.5v9l8-4.5z" fill="currentColor"/>',
		'file'         => '<path d="M6 2.5h6l4 4v11a1 1 0 01-1 1H6a1 1 0 01-1-1v-14a1 1 0 011-1z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" fill="none"/><path d="M12 2.5v4h4" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" fill="none"/>',
		'download'     => '<path d="M10 3v10M6 9l4 4 4-4M4 16.5h12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
		'graduation-cap' => '<path d="M10 4L2 8l8 4 8-4-8-4z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" fill="none"/><path d="M5 10v4c0 1 2 2.5 5 2.5s5-1.5 5-2.5v-4" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" fill="none"/><path d="M17 8.5V13" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>',
		'document'     => '<path d="M5 3h10v14l-5-3-5 3z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" fill="none"/>',
		'people'       => '<circle cx="7" cy="7" r="2.5" stroke="currentColor" stroke-width="1.3" fill="none"/><circle cx="14" cy="8.5" r="2" stroke="currentColor" stroke-width="1.3" fill="none"/><path d="M2.5 17c0-3 2-4.5 4.5-4.5s4.5 1.5 4.5 4.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" fill="none"/><path d="M12 13c2.2 0 4 1.3 4 4" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" fill="none"/>',
		'badge'        => '<circle cx="10" cy="7.5" r="4.5" stroke="currentColor" stroke-width="1.3" fill="none"/><path d="M7 11.3L6 18l4-2 4 2-1-6.7" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" fill="none"/>',
		'eye'          => '<path d="M2 10s3-5.5 8-5.5 8 5.5 8 5.5-3 5.5-8 5.5-8-5.5-8-5.5z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" fill="none"/><circle cx="10" cy="10" r="2.3" stroke="currentColor" stroke-width="1.3" fill="none"/>',
		'image'        => '<rect x="2.5" y="4" width="15" height="12" rx="2" stroke="currentColor" stroke-width="1.3" fill="none"/><circle cx="7" cy="8.2" r="1.3" stroke="currentColor" stroke-width="1.2" fill="none"/><path d="M3.2 13.4l3.6-3.1 3.1 2.6 2.6-2.2 4.3 3.6" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" fill="none"/>',
		'eye-off'      => '<path d="M2 10s3-5.5 8-5.5c1.6 0 2.9.5 4 1.2M18 10s-1.3 2.4-3.6 3.9M10 15.5c-5 0-8-5.5-8-5.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" fill="none"/><path d="M8.4 8.4a2.3 2.3 0 003.2 3.2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" fill="none"/><path d="M3 3l14 14" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}

	return sprintf(
		'<svg%1$s width="%2$d" height="%2$d" viewBox="0 0 20 20" fill="none" aria-hidden="true" focusable="false">%3$s</svg>',
		$class,
		$size,
		$paths[ $name ]
	);
}
