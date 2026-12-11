<?php
/**
 * Search form, used by get_search_form() (search results, 404).
 *
 * @package keypress
 */

$kp_search_id = wp_unique_id( 'kp-search-' );
?>
<form role="search" method="get" class="kp-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="sr-only" for="<?php echo esc_attr( $kp_search_id ); ?>"><?php esc_html_e( 'Search the site', 'keypress' ); ?></label>
	<input type="search" id="<?php echo esc_attr( $kp_search_id ); ?>" class="kp-search__input form-control" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search the site', 'keypress' ); ?>">
	<button type="submit" class="kp-search__button"><?php esc_html_e( 'Search', 'keypress' ); ?></button>
</form>
