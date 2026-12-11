        </div>
        
		<div id="footer" class="bg-dark text-light pt-5 pb-5 border-top border-dark">
		    <div class="container">
        	    <div class="row">
        	        <div class="col-md-4 mb-4">
        	            <?php the_field('footer_left', 'option'); ?>
        	        </div>
        	        <div class="col-md-4 mb-4">
        	            <?php the_field('footer_center', 'option'); ?>
	                    <a href="https://www.linkedin.com/company/keypressgroup" target="_blank" class="text-light"><span class="fab fa-linkedin h1"></span></a>
        	        </div>
        	        <div class="col-md-4 mb-4">
        	            <?php
        	                wp_nav_menu(array( 
                                'theme_location' => 'footer',
                                'menu_class' => 'list-unstyled',
                                'container' => false
                            ));
                        ?>
        	        </div>
        	    </div>
    	    </div>
        	    
    	    <div class="border-top border-dark mt-5">
    	        <div class="container">
            	    <div class="row mt-5">
            	        <div class="col-md-4 offset-md-4 text-center">
            	            <img class="w-100" src="<?php echo get_stylesheet_directory_uri(); ?>/assets/images/logo-keypress-gray.png" />
            	            <small class="text-muted">&copy; <?php echo date('Y'); ?> Keypress Group PC</small>
        	            </div>
            	    </div>
        	    </div>
    	    </div>
		</div>
		
		<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.0/umd/popper.min.js"></script>
        <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.0/js/bootstrap.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/typeit@5.10.1/dist/typeit.min.js"></script>
		<script src="<?php echo get_stylesheet_directory_uri(); ?>/assets/js/script.js"></script>

        <!-- Start of HubSpot Embed Code -->
        <script type="text/javascript" id="hs-script-loader" async defer src="//js.hs-scripts.com/9491597.js"></script>
        <!-- End of HubSpot Embed Code -->

		<?php wp_footer(); ?>


	</body>
<script>'undefined'=== typeof _trfq || (window._trfq = []);'undefined'=== typeof _trfd && (window._trfd=[]),_trfd.push({'tccl.baseHost':'secureserver.net'}),_trfd.push({'ap':'cpsh'},{'server':'a2plcpnl0141'}) // Monitoring performance to make your website faster. If you want to opt-out, please contact web hosting support.</script><script src='https://img1.wsimg.com/tcc/tcc_l.combined.1.0.6.min.js'></script><script>'undefined'=== typeof _trfq || (window._trfq = []);'undefined'=== typeof _trfd && (window._trfd=[]),_trfd.push({'tccl.baseHost':'secureserver.net'}),_trfd.push({'ap':'cpsh'},{'server':'a2plcpnl0141'}) // Monitoring performance to make your website faster. If you want to opt-out, please contact web hosting support.</script><script src='https://img1.wsimg.com/tcc/tcc_l.combined.1.0.6.min.js'></script></html>