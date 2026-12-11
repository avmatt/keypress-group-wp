<?php
/**
 * Listing template: search results, category and tag pages, and the posts
 * page (/insights/). Articles and case studies are listed too (see
 * kp_listing_post_types()).
 *
 * @package keypress
 */

get_header();

$kp_posts_page = (int) get_option( 'page_for_posts' );
$kp_all_url    = $kp_posts_page ? get_permalink( $kp_posts_page ) : home_url( '/' );
$kp_banner     = $kp_posts_page ? get_the_post_thumbnail_url( $kp_posts_page, 'large' ) : '';
if ( ! $kp_banner ) {
	$kp_banner = content_url( 'uploads/2018/05/breather-163392-unsplash-1200x801.jpg' );
}
?>

<div class="kp-listing-hero" style="background-image: url('<?php echo esc_url( $kp_banner ); ?>');">
	<div class="kp-listing-hero__inner">
		<h1 class="kp-listing-hero__title"><?php echo esc_html( kp_listing_title() ); ?></h1>
		<?php if ( ! is_search() ) : ?>
			<p class="kp-listing-hero__sub"><?php esc_html_e( 'Insights, Case Studies, and Resources', 'keypress' ); ?></p>
		<?php endif; ?>
	</div>
</div>

<main id="main" class="container py-5">
	<div class="row">
		<div class="col-lg-8" data-kp-reveal-group>
			<?php if ( have_posts() ) : ?>
				<?php
				while ( have_posts() ) :
					the_post();
					$kp_type = get_post_type_object( get_post_type() );
					?>
					<article <?php post_class( 'kp-listing-item' ); ?>>
						<?php if ( has_post_thumbnail() && ! post_password_required() ) : ?>
							<a href="<?php the_permalink(); ?>" class="kp-listing-item__media" tabindex="-1" aria-hidden="true">
								<?php the_post_thumbnail( 'medium_large', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
							</a>
						<?php endif; ?>
						<p class="kp-listing-item__meta">
							<?php if ( $kp_type && 'post' !== $kp_type->name ) : ?>
								<span class="kp-listing-item__type"><?php echo esc_html( $kp_type->labels->singular_name ); ?></span>
							<?php endif; ?>
							<?php if ( 'page' !== get_post_type() ) : ?>
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
							<?php endif; ?>
						</p>
						<h2 class="kp-listing-item__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
						<div class="kp-listing-item__excerpt"><?php the_excerpt(); ?></div>
					</article>
				<?php endwhile; ?>

				<?php
				the_posts_pagination(
					array(
						'mid_size'           => 1,
						'prev_text'          => __( 'Previous', 'keypress' ),
						'next_text'          => __( 'Next', 'keypress' ),
						'screen_reader_text' => __( 'More results', 'keypress' ),
					)
				);
				?>
			<?php else : ?>
				<div class="kp-listing-empty">
					<p><?php is_search() ? esc_html_e( 'Nothing matched your search. Try different words.', 'keypress' ) : esc_html_e( 'Nothing here yet.', 'keypress' ); ?></p>
					<?php get_search_form(); ?>
				</div>
			<?php endif; ?>
		</div>

		<aside class="col-lg-4 kp-listing-side" aria-label="<?php esc_attr_e( 'Browse', 'keypress' ); ?>">
			<?php if ( have_posts() ) : ?>
				<div class="kp-listing-side__search"><?php get_search_form(); ?></div>
			<?php endif; ?>

			<?php $kp_categories = get_categories(); ?>
			<?php if ( $kp_categories ) : ?>
				<h2 class="kp-listing-side__heading"><?php esc_html_e( 'Topics', 'keypress' ); ?></h2>
				<ul class="kp-listing-side__list">
					<li><a href="<?php echo esc_url( $kp_all_url ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'All', 'keypress' ); ?></a></li>
					<?php foreach ( $kp_categories as $kp_cat ) : ?>
						<li><a href="<?php echo esc_url( get_category_link( $kp_cat->term_id ) ); ?>"<?php echo is_category( $kp_cat->term_id ) ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $kp_cat->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>

			<?php $kp_tags = get_tags(); ?>
			<?php if ( $kp_tags ) : ?>
				<h2 class="kp-listing-side__heading"><?php esc_html_e( 'Mentions', 'keypress' ); ?></h2>
				<ul class="kp-listing-side__list kp-listing-side__list--tags">
					<?php foreach ( $kp_tags as $kp_tag ) : ?>
						<li><a href="<?php echo esc_url( get_tag_link( $kp_tag->term_id ) ); ?>"<?php echo is_tag( $kp_tag->term_id ) ? ' aria-current="page"' : ''; ?>>#<?php echo esc_html( $kp_tag->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</aside>
	</div>
</main>

<?php
get_footer();
