        </div>
        
		<footer id="footer" class="bg-dark text-light pt-5 pb-5 border-top border-dark">
		    <div class="container">
        	    <div class="row">
        	        <div class="col-md-4 mb-4">
        	            <?php echo wp_kses_post( (string) kp_footer_field( 'footer_left' ) ); ?>
        	        </div>
        	        <div class="col-md-4 mb-4">
        	            <?php echo wp_kses_post( (string) kp_footer_field( 'footer_center' ) ); ?>
	                    <a href="https://www.linkedin.com/company/keypressgroup" target="_blank" rel="noopener" class="text-light kp-footer-social"><span class="fab fa-linkedin h1" aria-hidden="true"></span><span class="sr-only"><?php esc_html_e( 'Keypress on LinkedIn (opens in a new tab)', 'keypress' ); ?></span></a>
        	        </div>
        	        <div class="col-md-4 mb-4">
        	            <?php
        	            wp_nav_menu(
        	                array(
        	                    'theme_location'       => 'footer',
        	                    'menu_class'           => 'list-unstyled',
        	                    'container'            => 'nav',
        	                    'container_aria_label' => __( 'Footer', 'keypress' ),
        	                    'fallback_cb'          => false,
        	                )
        	            );
        	            ?>
        	        </div>
        	    </div>
    	    </div>
        	    
    	    <div class="border-top border-dark mt-5">
    	        <div class="container">
            	    <div class="row mt-5">
            	        <div class="col-md-4 offset-md-4 text-center">
            	            <img class="w-100 img-fluid" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/logo-keypress-gray.png' ); ?>" alt="<?php esc_attr_e( 'Keypress Software Development Group', 'keypress' ); ?>" width="471" height="100" loading="lazy" />
            	            <small class="text-muted">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Keypress Group PC</small>
        	            </div>
            	    </div>
        	    </div>
    	    </div>
		</footer>
		
		<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.0/umd/popper.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.0/js/bootstrap.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/typeit@5.10.1/dist/typeit.min.js"></script>
		<script src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/js/script.js' ); ?>"></script>

        <!-- Start of HubSpot Embed Code -->
        <script type="text/javascript" id="hs-script-loader" async defer src="//js.hs-scripts.com/9491597.js"></script>
        <!-- End of HubSpot Embed Code -->

		<?php wp_footer(); ?>


	</body>
</html>
