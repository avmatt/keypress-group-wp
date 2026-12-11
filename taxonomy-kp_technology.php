<?php
/**
 * Technology archive (spec 08): every case study with one technology, e.g.
 * /case-studies/technology/power-bi/. Linked from the filter chips on
 * /case-studies/ and the results strip of each case study.
 *
 * @package keypress
 */

get_header();

$kp_term = get_queried_object();
$kp_ids  = wp_list_pluck( $GLOBALS['wp_query']->posts, 'ID' );
?>

<main id="main" class="entry-content kp-cs-archive">
	<h1 class="kp-cs-archive__title">
		<?php
		/* translators: %s: technology name, e.g. Power BI. */
		printf( esc_html__( '%s case studies', 'keypress' ), esc_html( single_term_title( '', false ) ) );
		?>
	</h1>
	<?php if ( $kp_term instanceof WP_Term && '' !== trim( $kp_term->description ) ) : ?>
		<div class="kp-cs-archive__intro"><?php echo wp_kses_post( wpautop( $kp_term->description ) ); ?></div>
	<?php endif; ?>

	<?php echo kp_case_study_chips(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>

	<?php if ( $kp_ids ) : ?>
		<?php echo kp_case_study_list( $kp_ids, array( 'featured' => true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
	<?php else : ?>
		<p><?php esc_html_e( 'No case studies yet.', 'keypress' ); ?></p>
	<?php endif; ?>
</main>

<?php
get_footer();
