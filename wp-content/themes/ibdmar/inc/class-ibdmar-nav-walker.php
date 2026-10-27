<?php
/**
 * Walker do menu principal: acrescenta o chevron (Figma [IDM-12] "setas/chevrons")
 * nos itens que têm submenu e os atributos aria-* para o toggle em nav.js.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IBDMAR_Nav_Walker extends Walker_Nav_Menu {

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$indent = str_repeat( "\t", $depth );
		$output .= "\n{$indent}<ul class=\"ibdmar-nav__submenu\">\n";
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$indent = str_repeat( "\t", $depth );
		$output .= "{$indent}</ul>\n";
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		$has_children = in_array( 'menu-item-has-children', $item->classes, true );

		$li_classes = array( 'ibdmar-nav__item' );
		if ( $has_children ) {
			$li_classes[] = 'ibdmar-nav__item--has-children';
		}
		if ( $depth > 0 ) {
			$li_classes[] = 'ibdmar-nav__subitem';
		}

		$output .= '<li class="' . esc_attr( implode( ' ', $li_classes ) ) . '">';

		$atts = array(
			'href'  => ! empty( $item->url ) ? $item->url : '#',
			'class' => 0 === $depth ? 'ibdmar-nav__link' : 'ibdmar-nav__sublink',
		);

		/**
		 * 2026-10-21: o walker ignorava o que a equipe marca no item em
		 * Aparência > Menus — "Abrir em nova aba" (target), XFN (rel) e o
		 * atributo de título. Agora repassa os três; com target="_blank" o rel
		 * ganha "noopener" (a aba aberta não consegue mexer nesta via
		 * window.opener), como os links externos do fallback (nav-fallback.php).
		 */
		if ( ! empty( $item->target ) ) {
			$atts['target'] = $item->target;
		}
		$rel = ! empty( $item->xfn ) ? preg_split( '/\s+/', trim( $item->xfn ) ) : array();
		if ( '_blank' === ( $item->target ?? '' ) && ! in_array( 'noopener', $rel, true ) ) {
			$rel[] = 'noopener';
		}
		if ( $rel ) {
			$atts['rel'] = implode( ' ', $rel );
		}
		if ( ! empty( $item->attr_title ) ) {
			$atts['title'] = $item->attr_title;
		}
		// 2026-10-21 (acessibilidade): item da página atual anuncia "página
		// atual" no leitor de tela (o WP já calcula $item->current).
		if ( ! empty( $item->current ) ) {
			$atts['aria-current'] = 'page';
		}

		if ( $has_children ) {
			$atts['aria-haspopup'] = 'true';
			$atts['aria-expanded'] = 'false';
		}

		$attributes = '';
		foreach ( $atts as $key => $value ) {
			// 2026-10-21: href passa por esc_url() (esc_attr() deixava passar
			// esquema "javascript:" de um link personalizado do menu).
			$value       = 'href' === $key ? esc_url( $value ) : esc_attr( $value );
			$attributes .= ' ' . $key . '="' . $value . '"';
		}

		$output .= '<a' . $attributes . '>';
		$output .= '<span class="ibdmar-nav__label">' . esc_html( $item->title ) . '</span>';
		if ( $has_children ) {
			$output .= ibdmar_icon( 'chevron-down', array( 'class' => 'ibdmar-nav__chevron', 'size' => 13 ) );
		}
		$output .= '</a>';
	}

	public function end_el( &$output, $item, $depth = 0, $args = null ) {
		$output .= "</li>\n";
	}
}
