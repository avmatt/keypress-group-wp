<?php
/**
 * Bootstrap 4 walker for the main navigation (two levels).
 *
 * Top-level items become `li.nav-item > a.nav-link`. A top-level item with
 * children becomes a Bootstrap dropdown whose children are `a.dropdown-item`.
 * Only CSS classes starting with `kp-` (set in Appearance > Menus) are passed
 * through, so legacy icon classes on menu items don't render.
 *
 * Spec 02 (services shelf) is expected to extend this class.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KP_Nav_Walker extends Walker_Nav_Menu {

	/**
	 * ID of the current dropdown toggle, for aria-labelledby.
	 *
	 * @var string
	 */
	protected $kp_toggle_id = '';

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '<div class="dropdown-menu dropdown-menu-right" aria-labelledby="' . esc_attr( $this->kp_toggle_id ) . '">';
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= '</div>';
	}

	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item    = $data_object;
		$classes = empty( $item->classes ) ? array() : (array) $item->classes;
		$custom  = array_filter(
			$classes,
			function ( $class ) {
				return is_string( $class ) && 0 === strpos( $class, 'kp-' );
			}
		);
		$current = in_array( 'current-menu-item', $classes, true );
		$title   = esc_html( apply_filters( 'nav_menu_item_title', $item->title, $item, $args, $depth ) );

		$link_attrs = '';
		if ( ! empty( $item->target ) ) {
			$link_attrs .= ' target="' . esc_attr( $item->target ) . '"';
			if ( '_blank' === $item->target ) {
				$link_attrs .= ' rel="noopener"';
			}
		}
		if ( $current ) {
			$link_attrs .= ' aria-current="page"';
		}

		if ( 0 === $depth ) {
			$li_classes = array_merge( array( 'nav-item', 'kp-nav-item' ), $custom );
			if ( $this->has_children ) {
				$li_classes[] = 'dropdown';
			}
			if ( $current || in_array( 'current-menu-ancestor', $classes, true ) ) {
				$li_classes[] = 'active';
			}

			$output .= '<li class="' . esc_attr( implode( ' ', $li_classes ) ) . '">';

			if ( $this->has_children ) {
				$this->kp_toggle_id = 'kp-nav-toggle-' . (int) $item->ID;
				$output            .= '<a href="' . esc_url( $item->url ) . '" id="' . esc_attr( $this->kp_toggle_id ) . '" class="nav-link dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">' . $title . '</a>';
			} else {
				$output .= '<a href="' . esc_url( $item->url ) . '" class="nav-link"' . $link_attrs . '>' . $title . '</a>';
			}
			return;
		}

		$link_classes = array_merge( array( 'dropdown-item' ), $custom );
		if ( $current ) {
			$link_classes[] = 'active';
		}
		$output .= '<a href="' . esc_url( $item->url ) . '" class="' . esc_attr( implode( ' ', $link_classes ) ) . '"' . $link_attrs . '>' . $title . '</a>';
	}

	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '</li>';
		}
	}
}
