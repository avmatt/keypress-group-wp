<?php
    get_header();
    the_post();
?>
	
	<div class="entry-content">
	    <?php the_content(); ?>
    </div>

<?php get_footer(); ?>