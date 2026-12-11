<?php
/**
 * Bootstrap 4 walker for the main navigation (two levels).
 *
 * Top-level items become `li.nav-item > a.nav-link`. A top-level item with
 * children becomes a Bootstrap dropdown whose children are `a.dropdown-item`.
 * Only CSS classes starting with `kp-` (set in Appearance > Menus) are passed
 * through, so legacy icon classes on menu items don't render.
 *
 * KP_Mega_Walker (spec 02, services shelf) extends this class.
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
		$custom  = $this->kp_custom_classes( $item );
		$current = in_array( 'current-menu-item', $classes, true );
		$title   = $this->kp_title( $item, $args, $depth );
		$atts    = $this->kp_link_atts( $item );

		if ( 0 === $depth ) {
			$li_classes = array_merge( array( 'nav-item', 'kp-nav-item' ), $custom );
			if ( $this->has_children ) {
				$li_classes[] = 'dropdown';
			}
			if ( $current || in_array( 'current-menu-ancestor', $classes, true ) ) {
				$li_classes[] = 'active';
			}

			$atts['class'] = 'nav-link';
			if ( $this->has_children ) {
				$this->kp_toggle_id    = 'kp-nav-toggle-' . (int) $item->ID;
				$atts['id']            = $this->kp_toggle_id;
				$atts['class']        .= ' dropdown-toggle';
				$atts['data-toggle']   = 'dropdown';
				$atts['role']          = 'button';
				$atts['aria-haspopup'] = 'true';
				$atts['aria-expanded'] = 'false';
				$atts['target']        = '';
				$atts['rel']           = '';
			}

			$output .= '<li class="' . esc_attr( implode( ' ', $li_classes ) ) . '">';
			$output .= $this->kp_link( $atts, $title, $item, $args, $depth );
			return;
		}

		$link_classes = array_merge( array( 'dropdown-item' ), $custom );
		if ( $current ) {
			$link_classes[] = 'active';
		}
		$atts['class'] = implode( ' ', $link_classes );

		$output .= $this->kp_link( $atts, $title, $item, $args, $depth );
	}

	/**
	 * The item's CSS classes that start with `kp-`.
	 *
	 * @param WP_Post $item Menu item.
	 * @return string[]
	 */
	protected function kp_custom_classes( $item ) {
		$classes = empty( $item->classes ) ? array() : (array) $item->classes;

		return array_values(
			array_filter(
				$classes,
				function ( $class ) {
					return is_string( $class ) && 0 === strpos( $class, 'kp-' );
				}
			)
		);
	}

	/**
	 * Escaped menu item title, after the core nav_menu_item_title filter.
	 *
	 * @param WP_Post  $item  Menu item.
	 * @param stdClass $args  wp_nav_menu() arguments.
	 * @param int      $depth Depth.
	 * @return string
	 */
	protected function kp_title( $item, $args, $depth ) {
		return esc_html( apply_filters( 'nav_menu_item_title', $item->title, $item, $args, $depth ) );
	}

	/**
	 * Link attributes, built the way core's walker does so the
	 * nav_menu_link_attributes filter, Title Attribute and XFN all work.
	 *
	 * @param WP_Post $item Menu item.
	 * @return array
	 */
	protected function kp_link_atts( $item ) {
		$classes = empty( $item->classes ) ? array() : (array) $item->classes;

		$rel = empty( $item->xfn ) ? array() : preg_split( '/\s+/', trim( $item->xfn ) );
		if ( '_blank' === $item->target ) {
			$rel[] = 'noopener';
		}

		return array(
			'href'         => $item->url,
			'title'        => $item->attr_title,
			'target'       => $item->target,
			'rel'          => implode( ' ', array_unique( array_filter( $rel ) ) ),
			'aria-current' => in_array( 'current-menu-item', $classes, true ) ? 'page' : '',
		);
	}

	/**
	 * Build an <a> from attributes, after the core nav_menu_link_attributes filter.
	 *
	 * @param array    $atts  Attribute => value; empty values are dropped.
	 * @param string   $title Escaped link text.
	 * @param WP_Post  $item  Menu item.
	 * @param stdClass $args  wp_nav_menu() arguments.
	 * @param int      $depth Depth.
	 * @return string
	 */
	protected function kp_link( $atts, $title, $item, $args, $depth ) {
		$atts = apply_filters( 'nav_menu_link_attributes', $atts, $item, $args, $depth );

		$html = '';
		foreach ( (array) $atts as $name => $value ) {
			if ( is_scalar( $value ) && '' !== (string) $value ) {
				$value = 'href' === $name ? esc_url( $value ) : esc_attr( $value );
				$html .= ' ' . esc_attr( $name ) . '="' . $value . '"';
			}
		}

		return '<a' . $html . '>' . $title . '</a>';
	}

	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '</li>';
		}
	}
}
