<?php
/**
 * Services "shelf" mega menu walker (spec 02).
 *
 * A top-level menu item with the CSS class `kp-mega` renders as a button that
 * opens a full-width panel:
 *
 *   Level 1  "Services"            -> <button aria-expanded aria-controls>
 *   Level 2  group headings (#)    -> a heading labelling a list
 *   Level 3  service pages         -> links in that list
 *   + the featured case study card (ACF fields on the level-1 item).
 *
 * A level-2 item with no children and a real URL is shown as a plain link
 * (consecutive ones share an unlabelled list), so the shelf still works
 * before the menu has been regrouped. Every other menu item renders exactly
 * as KP_Nav_Walker renders it.
 *
 * Behaviour: assets/js/kp-shelf.js. Styles: assets/css/kp-shelf.css.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class KP_Mega_Walker extends KP_Nav_Walker {

	/**
	 * Render the `kp-mega` item and its whole subtree; hand everything else
	 * to the parent walker.
	 */
	public function display_element( $element, &$children_elements, $max_depth, $depth, $args, &$output ) {
		if ( ! $element || 0 !== (int) $depth || ! in_array( 'kp-mega', $this->kp_custom_classes( $element ), true ) ) {
			// Outside the shelf the menu keeps its two levels (depth is 3 for the shelf).
			if ( $element && (int) $depth >= 2 ) {
				return;
			}
			parent::display_element( $element, $children_elements, $max_depth, $depth, $args, $output );
			return;
		}

		$args = is_array( $args ) && isset( $args[0] ) ? $args[0] : $args;
		$id   = $element->{$this->db_fields['id']};

		$groups = array();
		foreach ( $this->kp_take_children( $id, $children_elements ) as $child ) {
			$groups[] = array(
				'item'  => $child,
				'links' => $this->kp_take_children( $child->{$this->db_fields['id']}, $children_elements ),
			);
		}

		$output .= $this->kp_render_shelf( $element, $groups, $args );
	}

	/**
	 * Remove and return an item's children, dropping any deeper descendants
	 * (the shelf has three levels) so the walker doesn't print them as orphans.
	 *
	 * @param int   $parent_id         Menu item ID.
	 * @param array $children_elements Walker's children, keyed by parent ID.
	 * @return WP_Post[]
	 */
	protected function kp_take_children( $parent_id, &$children_elements ) {
		if ( empty( $children_elements[ $parent_id ] ) ) {
			return array();
		}

		$children = $children_elements[ $parent_id ];
		unset( $children_elements[ $parent_id ] );

		return $children;
	}

	/**
	 * Is this a heading-only item (Custom Link with URL # or empty)?
	 *
	 * @param WP_Post $item Menu item.
	 * @return bool
	 */
	protected function kp_is_heading( $item ) {
		$url = trim( (string) $item->url );
		return 'custom' === $item->type && ( '' === $url || '#' === $url );
	}

	/**
	 * @param WP_Post  $item   The `kp-mega` menu item.
	 * @param array    $groups [ [ 'item' => WP_Post, 'links' => WP_Post[] ], ... ].
	 * @param stdClass $args   wp_nav_menu() arguments.
	 * @return string
	 */
	protected function kp_render_shelf( $item, $groups, $args ) {
		$classes  = empty( $item->classes ) ? array() : (array) $item->classes;
		$item_id  = (int) $item->ID;
		$panel_id = 'kp-shelf-' . $item_id;

		$li_classes = array_merge( array( 'nav-item', 'kp-nav-item' ), $this->kp_custom_classes( $item ) );
		if ( array_intersect( array( 'current-menu-item', 'current-menu-ancestor' ), $classes ) ) {
			$li_classes[] = 'active';
		}

		// Columns: headed groups, with runs of childless links merged into one list.
		$columns = array();
		$loose   = array();
		foreach ( $groups as $group ) {
			if ( empty( $group['links'] ) && ! $this->kp_is_heading( $group['item'] ) ) {
				$loose[] = $group['item'];
				continue;
			}
			if ( $loose ) {
				$columns[] = array( 'heading' => null, 'links' => $loose );
				$loose     = array();
			}
			$columns[] = array( 'heading' => $group['item'], 'links' => $group['links'] );
		}
		if ( $loose ) {
			$columns[] = array( 'heading' => null, 'links' => $loose );
		}

		$html  = '<li class="' . esc_attr( implode( ' ', $li_classes ) ) . '" data-kp-mega>';
		$html .= '<button type="button" class="nav-link kp-mega__toggle" id="' . esc_attr( 'kp-mega-toggle-' . $item_id ) . '" aria-expanded="false" aria-controls="' . esc_attr( $panel_id ) . '">';
		$html .= '<span>' . $this->kp_title( $item, $args, 0 ) . '</span>';
		$html .= '<svg class="kp-mega__caret" aria-hidden="true" focusable="false" width="10" height="10" viewBox="0 0 10 10"><path d="M1.5 3.5 5 7l3.5-3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$html .= '</button>';

		$html .= '<div class="kp-shelf" id="' . esc_attr( $panel_id ) . '"><div class="kp-shelf__clip"><div class="kp-shelf__inner">';

		$i = 0;
		foreach ( $columns as $column ) {
			$html .= '<div class="kp-shelf__col kp-shelf__group" style="--kp-i:' . (int) $i++ . '">';
			$html .= $this->kp_render_group( $column['heading'], $column['links'], $args );
			$html .= '</div>';
		}

		$featured = function_exists( 'kp_shelf_featured' ) ? kp_shelf_featured( $item_id ) : null;
		if ( $featured ) {
			$html .= '<div class="kp-shelf__col kp-shelf__feature" style="--kp-i:' . (int) $i . '">';
			$html .= '<a class="kp-shelf__card" href="' . esc_url( $featured['url'] ) . '">';
			$html .= '<span class="kp-shelf__eyebrow">' . esc_html( $featured['eyebrow'] ) . '</span>';
			$html .= '<span class="kp-shelf__card-title">' . esc_html( $featured['title'] ) . '</span>';
			if ( '' !== $featured['outcome'] ) {
				$html .= '<span class="kp-shelf__card-text">' . esc_html( $featured['outcome'] ) . '</span>';
			}
			$html .= '<span class="kp-shelf__card-more" aria-hidden="true">' . esc_html( $featured['more'] ) . ' &rarr;</span>';
			$html .= '</a></div>';
		}

		$html .= '</div></div></div></li>';

		return $html;
	}

	/**
	 * One column: an optional heading and its list of links.
	 *
	 * @param WP_Post|null $heading Level-2 item, or null for loose links.
	 * @param WP_Post[]    $links   Items to link.
	 * @param stdClass     $args    wp_nav_menu() arguments.
	 * @return string
	 */
	protected function kp_render_group( $heading, $links, $args ) {
		$html     = '';
		$labelled = '';

		if ( $heading ) {
			$heading_id = 'kp-shelf-group-' . (int) $heading->ID;
			$labelled   = ' aria-labelledby="' . esc_attr( $heading_id ) . '"';
			$title      = $this->kp_title( $heading, $args, 1 );

			if ( $this->kp_is_heading( $heading ) ) {
				$html .= '<span class="kp-shelf__heading" id="' . esc_attr( $heading_id ) . '">' . $title . '</span>';
			} else {
				$atts          = $this->kp_link_atts( $heading );
				$atts['class'] = 'kp-shelf__heading';
				$atts['id']    = $heading_id;
				$html         .= $this->kp_link( $atts, $title, $heading, $args, 1 );
			}
		}

		if ( $links ) {
			$html .= '<ul class="kp-shelf__links"' . $labelled . '>';
			foreach ( $links as $link ) {
				$depth = $heading ? 2 : 1;
				$atts  = $this->kp_link_atts( $link );
				$class = array_merge( array( 'kp-shelf__link' ), $this->kp_custom_classes( $link ) );

				$atts['class'] = implode( ' ', $class );
				$html         .= '<li>' . $this->kp_link( $atts, $this->kp_title( $link, $args, $depth ), $link, $args, $depth ) . '</li>';
			}
			$html .= '</ul>';
		}

		return $html;
	}
}
