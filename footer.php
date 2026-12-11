        </div>
        
		<?php kp_cta_band(); ?>

		<footer id="footer" class="kp-footer">
			<div class="kp-footer__inner">
				<div class="kp-footer__cols">
					<div class="kp-footer__brand">
						<a class="kp-footer__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
							<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/logo-keypress-light.svg' ); ?>" alt="<?php esc_attr_e( 'Keypress Software Development Group: home', 'keypress' ); ?>" width="599" height="72" loading="lazy" decoding="async">
						</a>
						<div class="kp-footer__address">
							<?php echo wp_kses_post( (string) kp_footer_field( 'footer_left' ) ); ?>
						</div>
					</div>
					<div class="kp-footer__contact">
						<h2 class="kp-footer__h"><?php esc_html_e( 'Contact', 'keypress' ); ?></h2>
						<?php echo wp_kses_post( (string) kp_footer_field( 'footer_center' ) ); ?>
						<a href="https://www.linkedin.com/company/keypressgroup" target="_blank" rel="noopener" class="kp-footer__social"><span class="fab fa-linkedin" aria-hidden="true"></span> LinkedIn<span class="sr-only"> <?php esc_html_e( '(opens in a new tab)', 'keypress' ); ?></span></a>
					</div>
					<div class="kp-footer__menu">
						<h2 class="kp-footer__h"><?php esc_html_e( 'Explore', 'keypress' ); ?></h2>
						<?php
						wp_nav_menu(
							array(
								'theme_location'       => 'footer',
								'menu_class'           => 'list-unstyled',
								'container'            => 'nav',
								'container_aria_label' => __( 'Footer', 'keypress' ),
								'depth'                => 1,
								'fallback_cb'          => false,
							)
						);
						?>
					</div>
				</div>
				<div class="kp-footer__legal">
					<small>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Keypress Group PC</small>
					<?php kp_footer_legal_links(); ?>
				</div>
			</div>
		</footer>
		

        <!-- Start of HubSpot Embed Code -->
        <script type="text/javascript" id="hs-script-loader" async defer src="//js.hs-scripts.com/9491597.js"></script>
        <!-- End of HubSpot Embed Code -->

		<?php wp_footer(); ?>


	</body>
</html>
