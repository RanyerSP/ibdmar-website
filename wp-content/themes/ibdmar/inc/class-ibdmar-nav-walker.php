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
		if ( $has_children ) {
			$atts['aria-haspopup'] = 'true';
			$atts['aria-expanded'] = 'false';
		}

		$attributes = '';
		foreach ( $atts as $key => $value ) {
			$attributes .= ' ' . $key . '="' . esc_attr( $value ) . '"';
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
