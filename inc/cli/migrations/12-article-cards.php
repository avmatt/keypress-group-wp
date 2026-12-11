<?php
/**
 * Migration 12 (UI refresh B): store each article's reading time.
 *
 * Articles saved after the deploy store it themselves (save_post_article in
 * inc/articles.php). This fills it in for existing ones, so the cards never
 * have to count words on a page view. Idempotent: an article whose stored
 * value matches its last edit is skipped.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_12( $dry_run = false ) {
	if ( ! function_exists( 'kp_article_count_minutes' ) ) {
		WP_CLI::error( 'inc/articles.php is not loaded.' );
	}

	$articles = get_posts(
		array(
			'post_type'      => KP_ARTICLE_TYPE,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
		)
	);

	$done = 0;
	foreach ( $articles as $post ) {
		$stored = get_post_meta( $post->ID, '_kp_read_min', true );
		if ( is_array( $stored ) && isset( $stored['at'] ) && $stored['at'] === $post->post_modified_gmt ) {
			continue;
		}
		$minutes = kp_article_count_minutes( $post );
		WP_CLI::log( sprintf( 'Reading time: #%d %s, %d min.', $post->ID, $post->post_name, $minutes ) );
		++$done;
		if ( ! $dry_run ) {
			update_post_meta(
				$post->ID,
				'_kp_read_min',
				array(
					'at'  => $post->post_modified_gmt,
					'min' => $minutes,
				)
			);
		}
	}

	WP_CLI::log( $done ? "{$done} article(s) updated." : 'Every article already has its reading time.' );
}
