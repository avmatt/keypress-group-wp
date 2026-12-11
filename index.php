<?php get_header(); ?>

<div class="layout-media">
    <div class="position-relative overflow-hidden" style="height: 250px; background: url('https://keypressgroup.com/wp-content/uploads/2018/05/breather-163392-unsplash-1200x801.jpg') 50% 70%; background-size: cover;">
        <div class="position-absolute w-100 h-100 bg-black" style="opacity: 0.3;"></div>
        <table class="position-absolute w-100 h-100 text-white text-center"><tr><td>
            <h2>Keypress Blog</h2>
            Insights, Case Studies, and Resources
        </td></tr></table>
    </div>
</div>

<div class="container py-5">
    <div class="row">
        <div class="col-sm-8" data-kp-reveal-group>
            <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
            
            	<div class="mb-5">
        	        <?php if(has_post_thumbnail()): ?>
        	            <a href="<?php the_permalink(); ?>" class="d-block mb-2" style="height: 200px; background: url('<?php the_post_thumbnail_url('medium'); ?>') center center no-repeat; background-size: cover;"></a>
        	        <?php endif; ?>
        	        <a class="text-dark h1" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
        	        <small class="d-block text-muted">Published by <strong><?php the_author(); ?></strong> on <strong><?php the_date(); ?></strong> in <strong><?php the_category(', '); ?></strong></small>
        	        
        	        <div class="mt-3">
        	            <?php the_excerpt(); ?>
    	            </div>
        	        
        	        <div class="mt-3">
        	            <a href="<?php the_permalink(); ?>" class="btn btn-outline-primary">Read More</a>
	                </div>
            	</div>
            	
            <?php endwhile; endif; ?>
        </div>
        <div class="col-sm-4">
            <strong>Topics</strong>
            <br />
            <?php if(is_home()): ?>
                <strong><a href="/insights">All</a></strong>
            <?php else: ?>
                <a href="/insights">All</a>
            <?php endif; ?>
            <?php
                $categories = get_categories();
                foreach ( $categories as $category ) {
                    $category_link = get_category_link( $category->term_id );
                    if(is_category($category->cat_ID)) {
                        echo '<br /><strong><a href="' . $category_link . '">' . $category->name . '</a></strong>';
                    } else {
                        echo '<br /><a href="' . $category_link . '">' . $category->name . '</a>';
                    }
                }
            ?>
            
            <strong class="d-block mt-4">Mentions</strong>
            <?php
                $tags = get_tags();
                foreach ( $tags as $tag ) {
                    $tag_link = get_tag_link( $tag->term_id );
                    if(is_tag($tag->name)) {
                        echo '<strong><a href="' . $tag_link . '">#' . $tag->name . '</a></strong><br />';
                    } else {
                        echo '<a href="' . $tag_link . '">#' . $tag->name . '</a><br />';
                    }
                }
            ?>
            </ul>
        </div>
    </div>
</div>

<?php get_footer(); ?>