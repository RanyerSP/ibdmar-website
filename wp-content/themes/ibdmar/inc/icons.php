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
