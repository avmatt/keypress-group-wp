<?php
/**
 * Page not found. Text is editable in Site Options > Page not found.
 *
 * @package keypress
 */

get_header();
?>

<main id="main" class="container kp-404">
	<p class="kp-404__code" aria-hidden="true">404</p>
	<h1 class="kp-404__title"><?php echo esc_html( kp_404_setting( 'heading' ) ); ?></h1>
	<p class="kp-404__text"><?php echo esc_html( kp_404_setting( 'text' ) ); ?></p>

	<div class="kp-404__search"><?php get_search_form(); ?></div>

	<nav aria-label="<?php esc_attr_e( 'Suggested pages', 'keypress' ); ?>">
		<ul class="kp-404__links">
			<?php foreach ( kp_404_links() as $kp_link ) : ?>
				<li><a class="kp-404__link" href="<?php echo esc_url( $kp_link['url'] ); ?>"><?php echo esc_html( $kp_link['label'] ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
</main>

<?php
get_footer();
