<?php
/**
 * Migration 11 (UI refresh A): page heroes and the footer legal menu.
 *
 * 1. On the home page, the service pages, Case Studies, Articles and About,
 *    replaces the first Cover block with the Hero block (acf/kp-hero),
 *    filled in from the table below: the page's headline, a drafted
 *    subhead, the Cover's image, the card (quiz on the home page, project
 *    starter on service pages) and a case study result. The Cover's markup
 *    is kept in post meta `_kp_pre_hero_cover` (and WordPress keeps a
 *    revision) so it can be put back.
 * 2. Turns on "Hide the closing call to action" on every page, article and
 *    case study whose content already ends with its own call to action: a
 *    button to the Contact page in its last block.
 * 3. Creates the "Footer legal" menu (Privacy Policy, Terms of Use) in the
 *    new `legal` location and takes those two links out of the footer menu.
 * 4. Sections with the brand blue (#4d93d8) as background and white or light
 *    grey text get the action blue (#1f5fbf): that text is 3.2:1 on the brand
 *    blue, 6.3:1 on the action blue. Sections with dark text keep the brand
 *    blue (4.8:1; it would be 2.5:1 on the action blue). The block comment
 *    and its HTML change together, so the blocks stay valid.
 *
 * Idempotent: a page whose first block is already the Hero is left alone,
 * an existing legal menu is kept.
 *
 * @package keypress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hero content per page, keyed by page path ('' = the front page).
 * Case studies are named by slug so the IDs don't matter.
 *
 * @return array<string, array<string, mixed>>
 */
function kp_migrate_11_pages() {
	$starter = array( 'card' => 'starter' );

	return array(
		''                                                 => array(
			'title'     => 'Custom software for businesses that have',
			'highlight' => 'outgrown off-the-shelf solutions.',
			'sub'       => 'U.S.-based software engineering specializing in custom business applications, legacy modernization, integrations, and business intelligence on the Microsoft stack.',
			'card'      => 'quiz',
		),
		'custom-software-development-services'             => $starter + array(
			'sub'        => 'Software built around how your business actually works: web applications, workflow automation and integrations on the Microsoft stack, from a U.S.-based team.',
			'case_study' => 'business-process-automation-software-manual-data-entry-3rd-party-integration',
		),
		'custom-web-app-development-services'              => $starter + array(
			'sub'        => 'Secure, browser-based applications for your staff, customers and partners, built on .NET, SQL Server and Azure.',
			'case_study' => 'rapid-development-of-a-telehealth-software-platform',
		),
		'business-process-automation'                      => $starter + array(
			'sub'        => 'Replace manual steps, re-keying and spreadsheet hand-offs with software that moves the work along for you.',
			'case_study' => 'custom-software-business-process-automation-ticket-processing',
		),
		'legacy-software-support'                          => $starter + array(
			'sub'        => 'Support, extend, migrate or rewrite the software your business runs on, one piece at a time, while it keeps running.',
			'case_study' => 'custom-software-business-process-automation-ticket-processing',
		),
		'ms-access-modernization-migration-services'       => $starter + array(
			'sub'        => 'For when Access just isn’t cutting it anymore: move your data to SQL Server and your screens to the web, one step at a time.',
			'system'     => 'access',
			'case_study' => 'custom-software-business-process-automation-ticket-processing',
		),
		'custom-software-for-business-process-improvement' => $starter + array(
			'sub'        => 'Find the bottlenecks in how work gets done, then build the software that removes them.',
			'case_study' => 'business-process-automation-software-manual-data-entry-3rd-party-integration',
		),
		'custom-integration-for-3rd-party-software'        => $starter + array(
			// The page had no <h1>: its headline was an h3.
			'title'      => 'Custom Software Integration for 3rd-Party Software & Apps',
			'sub'        => 'Connect your ERP, CRM, accounting and logistics software and outside APIs, so data moves on its own and lives in one place.',
			'case_study' => 'improving-customer-experience-with-custom-software',
		),
		'business-intelligence-software'                   => $starter + array(
			'sub'        => 'Dashboards and reports that pull from all of your systems, so leadership works from one version of the numbers.',
			'case_study' => 'custom-bi-software-helps-leadership-keep-pulse-on-organizational-performance',
		),
		'net-development'                                  => $starter + array(
			// Was ".NET Consultants.NET Software Development" (a line break lost).
			'title'      => '.NET Software Development & Consulting',
			'sub'        => 'C#, VB.NET and ASP.NET: new applications, upgrades of older .NET Framework systems, and ongoing support.',
			'system'     => 'dotnet',
			'case_study' => 'improving-customer-experience-with-custom-software',
		),
		'azure-development-and-consulting'                 => $starter + array(
			'sub'        => 'Build, move and run your business applications and data on Microsoft Azure.',
			'case_study' => 'rapid-development-of-a-telehealth-software-platform',
		),
		'sql-development'                                  => $starter + array(
			'sub'        => 'Database design, performance tuning, reporting and migrations to SQL Server, from developers who build on it every day.',
			'system'     => 'dotnet',
			'case_study' => 'on-prem-data-warehouse-enables-organization-to-build-power-bi-dashboards',
		),
		'microsoft-development-and-consulting'             => $starter + array(
			'title'      => 'Microsoft Consulting: Software Development on the Microsoft Stack',
			'sub'        => 'Custom applications, databases and integrations built on .NET, SQL Server, Azure and Power BI.',
			'case_study' => 'custom-bi-software-helps-leadership-keep-pulse-on-organizational-performance',
		),
		'case-studies'                                     => array(
			'sub'            => 'Real projects for real businesses: what was getting in the way, what we built, and what changed.',
			'hide_secondary' => true, // "View Our Work" would link to this page.
		),
		'articles'                                         => array(
			'sub' => 'Practical guides to modernizing, connecting and getting more out of your business software.',
		),
		'about'                                            => array(
			'sub' => 'A U.S.-based team building custom business software on the Microsoft stack.',
		),
	);
}

/**
 * @param bool $dry_run Report only.
 */
function kp_migrate_11( $dry_run = false ) {
	$changed = false;

	foreach ( kp_migrate_11_pages() as $path => $config ) {
		$changed = kp_migrate_11_hero( $path, $config, $dry_run ) || $changed;
	}
	$changed = kp_migrate_11_hide_band_after_cta( $dry_run ) || $changed;
	$changed = kp_migrate_11_legal_menu( $dry_run ) || $changed;
	$changed = kp_migrate_11_section_blue( $dry_run ) || $changed;

	if ( $changed && ! $dry_run && function_exists( 'w3tc_flush_all' ) ) {
		w3tc_flush_all();
		WP_CLI::log( 'Flushed W3 Total Cache.' );
	}
}

/**
 * The page for a path ('' = front page).
 *
 * @param string $path Page path.
 * @return WP_Post|null
 */
function kp_migrate_11_page( $path ) {
	if ( '' === $path ) {
		$id = (int) get_option( 'page_on_front' );
		return $id ? get_post( $id ) : null;
	}
	return get_page_by_path( $path, OBJECT, 'page' );
}

/**
 * Plain text of the first heading inside a Cover (core/heading or Getwid's
 * advanced heading), preferring an h1.
 *
 * @param array $cover Parsed Cover block.
 * @return string
 */
function kp_migrate_11_cover_heading( $cover ) {
	$first = '';
	foreach ( $cover['innerBlocks'] as $inner ) {
		if ( ! in_array( $inner['blockName'], array( 'core/heading', 'getwid/advanced-heading' ), true ) ) {
			continue;
		}
		$html = render_block( $inner );
		$text = trim( preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
		if ( '' === $text ) {
			continue;
		}
		if ( preg_match( '/<h1[\s>]/i', $html ) ) {
			return $text;
		}
		if ( '' === $first ) {
			$first = $text;
		}
	}
	return $first;
}

/**
 * ID of a published case study, by slug.
 *
 * @param string $slug Case study slug.
 * @return int 0 if missing.
 */
function kp_migrate_11_case_study( $slug ) {
	$post = get_page_by_path( $slug, OBJECT, 'case-study' );
	return $post && 'publish' === $post->post_status ? (int) $post->ID : 0;
}

/**
 * Build the Hero block markup.
 *
 * @param array $fields Field name (without kp_hero_) => value.
 * @return string
 */
function kp_migrate_11_block( $fields ) {
	$data = array();
	foreach ( $fields as $name => $value ) {
		$data[ 'kp_hero_' . $name ]  = $value;
		$data[ '_kp_hero_' . $name ] = 'field_kp_hero_' . $name;
	}
	return serialize_block(
		array(
			'blockName'    => 'acf/kp-hero',
			'attrs'        => array(
				'name'  => 'acf/kp-hero',
				'data'  => $data,
				'align' => 'full',
				'mode'  => 'preview',
			),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);
}

/**
 * Replace one page's Cover with the Hero.
 *
 * @param string $path    Page path.
 * @param array  $config  Hero content.
 * @param bool   $dry_run Report only.
 * @return bool Whether something changed (or would).
 */
function kp_migrate_11_hero( $path, $config, $dry_run ) {
	$label = '' === $path ? 'Home' : '/' . $path . '/';
	$page  = kp_migrate_11_page( $path );
	if ( ! $page ) {
		WP_CLI::warning( "{$label}: page not found, skipped." );
		return false;
	}

	$blocks = parse_blocks( $page->post_content );
	$index  = null;
	foreach ( $blocks as $i => $block ) {
		if ( 'acf/kp-hero' === $block['blockName'] ) {
			WP_CLI::log( "{$label} (#{$page->ID}): hero already in place." );
			return false;
		}
		if ( 'core/cover' === $block['blockName'] ) {
			$index = $i;
			break;
		}
		if ( $block['blockName'] && 'core/spacer' !== $block['blockName'] ) {
			break; // The hero must be at the top: don't reach a Cover further down.
		}
	}
	if ( null === $index ) {
		WP_CLI::warning( "{$label} (#{$page->ID}): no Cover block at the top, skipped." );
		return false;
	}

	$cover = $blocks[ $index ];
	$title = isset( $config['title'] ) ? $config['title'] : kp_migrate_11_cover_heading( $cover );
	if ( '' === $title ) {
		$title = get_the_title( $page );
	}

	$fields = array(
		'title'     => $title,
		'highlight' => $config['highlight'] ?? '',
		'sub'       => $config['sub'] ?? '',
		'image'     => isset( $cover['attrs']['id'] ) ? (int) $cover['attrs']['id'] : '',
		'card'      => $config['card'] ?? 'none',
	);
	if ( ! empty( $config['hide_secondary'] ) ) {
		$fields['hide_secondary'] = 1;
	}
	if ( ! empty( $config['system'] ) ) {
		$fields['system'] = $config['system'];
	}
	if ( ! empty( $config['case_study'] ) ) {
		$cs = kp_migrate_11_case_study( $config['case_study'] );
		if ( $cs ) {
			$fields['case_study'] = $cs;
		} else {
			WP_CLI::warning( "{$label}: case study \"{$config['case_study']}\" not found; no result line." );
		}
	}

	WP_CLI::log( sprintf( '%s (#%d): Cover -> Hero "%s%s" (card: %s).', $label, $page->ID, $title, '' !== $fields['highlight'] ? ' ' . $fields['highlight'] : '', $fields['card'] ) );

	if ( $dry_run ) {
		return true;
	}

	if ( ! get_post_meta( $page->ID, '_kp_pre_hero_cover', true ) ) {
		update_post_meta( $page->ID, '_kp_pre_hero_cover', wp_slash( serialize_block( $cover ) ) );
	}

	// Rebuild the content: everything before and after the Cover unchanged.
	$out = '';
	foreach ( $blocks as $i => $block ) {
		$out .= $i === $index ? kp_migrate_11_block( $fields ) . "\n\n" : serialize_block( $block );
	}

	kses_remove_filters(); // The CLI has no user; keep the block markup as-is.
	$result = wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => wp_slash( $out ),
		),
		true
	);
	kses_init_filters();

	if ( is_wp_error( $result ) ) {
		WP_CLI::warning( "{$label}: " . $result->get_error_message() );
		return false;
	}

	return true;
}

/**
 * Turn on "Hide the closing call to action" where the content already ends
 * with its own: the last block (spacers and empty paragraphs aside) holds a
 * button that links to the Contact page.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would).
 */
function kp_migrate_11_hide_band_after_cta( $dry_run ) {
	$posts = get_posts(
		array(
			'post_type'      => array( 'page', 'article', 'case-study' ),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- one-off CLI migration.
				array(
					'key'     => 'kp_hide_cta_band',
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);

	$changed = false;
	foreach ( $posts as $post ) {
		$last = null;
		foreach ( parse_blocks( $post->post_content ) as $block ) {
			if ( ! $block['blockName'] || 'core/spacer' === $block['blockName'] ) {
				continue;
			}
			if ( 'core/paragraph' === $block['blockName'] && '' === trim( wp_strip_all_tags( $block['innerHTML'] ) ) ) {
				continue;
			}
			$last = $block;
		}
		if ( ! $last || ! kp_migrate_11_links_to_contact( render_block( $last ) ) ) {
			continue;
		}

		WP_CLI::log( sprintf( 'Hiding the closing call to action on #%d %s/%s: it ends with its own.', $post->ID, $post->post_type, $post->post_name ) );
		$changed = true;
		if ( ! $dry_run ) {
			update_post_meta( $post->ID, 'kp_hide_cta_band', 1 );
			update_post_meta( $post->ID, '_kp_hide_cta_band', 'field_kp_hide_cta_band' );
		}
	}

	if ( ! $changed ) {
		WP_CLI::log( 'Closing call to action: no more pages to hide it on.' );
	}
	return $changed;
}

/**
 * Does this HTML hold a button that links to the Contact page?
 *
 * @param string $html Rendered block.
 * @return bool
 */
function kp_migrate_11_links_to_contact( $html ) {
	if ( false === strpos( $html, 'wp-block-button__link' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return false;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag( 'a' ) ) {
		$class = (string) $tags->get_attribute( 'class' );
		$path  = (string) wp_parse_url( (string) $tags->get_attribute( 'href' ), PHP_URL_PATH );
		if ( false !== strpos( $class, 'wp-block-button__link' ) && 0 === strpos( trailingslashit( $path ), '/contact/' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Footer legal menu: Privacy Policy and Terms of Use, out of the footer menu.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would).
 */
function kp_migrate_11_legal_menu( $dry_run ) {
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	if ( ! empty( $locations['legal'] ) && wp_get_nav_menu_object( $locations['legal'] ) ) {
		WP_CLI::log( 'Footer legal menu: already in place.' );
		return false;
	}

	$pages = array();
	foreach ( array( 'privacy-policy', 'terms-of-use' ) as $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $page && 'publish' === $page->post_status ) {
			$pages[] = $page;
		} else {
			WP_CLI::warning( "Footer legal menu: no published page /{$slug}/." );
		}
	}
	if ( ! $pages ) {
		return false;
	}

	WP_CLI::log( 'Footer legal menu: creating "Footer legal" (' . implode( ', ', wp_list_pluck( $pages, 'post_title' ) ) . ') and taking those links out of the footer menu.' );
	if ( $dry_run ) {
		return true;
	}

	$menu = wp_get_nav_menu_object( 'Footer legal' );
	$id   = $menu ? (int) $menu->term_id : wp_create_nav_menu( 'Footer legal' );
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( 'Footer legal menu: ' . $id->get_error_message() );
		return false;
	}

	$existing = wp_list_pluck( (array) wp_get_nav_menu_items( $id ), 'object_id' );
	foreach ( $pages as $page ) {
		if ( in_array( (string) $page->ID, array_map( 'strval', $existing ), true ) ) {
			continue;
		}
		wp_update_nav_menu_item(
			$id,
			0,
			array(
				'menu-item-object-id' => $page->ID,
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
			)
		);
	}

	$locations['legal'] = $id;
	set_theme_mod( 'nav_menu_locations', $locations );

	// Remove the two links from the footer menu (they're in the legal row now).
	if ( ! empty( $locations['footer'] ) ) {
		$ids = wp_list_pluck( $pages, 'ID' );
		foreach ( (array) wp_get_nav_menu_items( $locations['footer'] ) as $item ) {
			$is_page = 'post_type' === $item->type && in_array( (int) $item->object_id, $ids, true );
			$is_url  = 'custom' === $item->type && preg_match( '~/(privacy-policy|terms-of-use)/?$~', (string) $item->url );
			if ( $is_page || $is_url ) {
				WP_CLI::log( "  Footer menu: removing \"{$item->title}\"." );
				wp_delete_post( $item->ID, true );
			}
		}
	}

	return true;
}

/**
 * Brand-blue section backgrounds -> action blue, only where the text is light.
 *
 * White or light grey text on the brand blue is 3.2:1 (fails AA); on the
 * action blue it is 6.3:1. Dark text is the other way round (4.8:1 on the
 * brand blue, 2.5:1 on the action blue), so blocks without a light text
 * colour keep the brand blue.
 *
 * @param bool $dry_run Report only.
 * @return bool Whether something changed (or would).
 */
function kp_migrate_11_section_blue( $dry_run ) {
	global $wpdb;

	$ids = $wpdb->get_col(
		"SELECT ID FROM {$wpdb->posts}
		WHERE post_type IN ('page','post','article','case-study','wp_block')
		AND post_status IN ('publish','draft','pending','private','future')
		AND LOWER(post_content) LIKE '%background%#4d93d8%'"
	);

	$changed = false;
	foreach ( $ids as $id ) {
		$count   = 0;
		$blocks  = kp_migrate_11_recolour_blocks( parse_blocks( get_post_field( 'post_content', (int) $id, 'raw' ) ), $count );
		if ( ! $count ) {
			continue;
		}
		WP_CLI::log( sprintf( 'Brand-blue backgrounds with light text -> action blue: #%d %s (%d).', $id, get_post_field( 'post_name', (int) $id ), $count ) );
		$changed = true;
		if ( $dry_run ) {
			continue;
		}
		kses_remove_filters();
		wp_update_post(
			array(
				'ID'           => (int) $id,
				'post_content' => wp_slash( serialize_blocks( $blocks ) ),
			)
		);
		kses_init_filters();
	}

	if ( ! $changed ) {
		WP_CLI::log( 'Brand-blue backgrounds with light text: none left.' );
	}
	return $changed;
}

/**
 * Does a block set a light text colour (white or light grey)?
 *
 * @param array $attrs Block attributes.
 * @return bool
 */
function kp_migrate_11_has_light_text( $attrs ) {
	if ( isset( $attrs['textColor'] ) && in_array( $attrs['textColor'], array( 'white', 'light-gray' ), true ) ) {
		return true;
	}
	$text = isset( $attrs['style']['color']['text'] ) ? strtolower( (string) $attrs['style']['color']['text'] ) : '';
	return in_array( $text, array( '#fff', '#ffffff', '#f8f9fa', 'white' ), true );
}

/**
 * Walk the blocks; recolour those with the brand blue background and light
 * text, in the comment attributes and the block's own HTML together.
 *
 * @param array $blocks Parsed blocks.
 * @param int   $count  Incremented per recoloured block.
 * @return array
 */
function kp_migrate_11_recolour_blocks( $blocks, &$count ) {
	foreach ( $blocks as $i => $block ) {
		$bg = isset( $block['attrs']['style']['color']['background'] ) ? strtolower( (string) $block['attrs']['style']['color']['background'] ) : '';
		if ( '#4d93d8' === $bg && kp_migrate_11_has_light_text( $block['attrs'] ) ) {
			$block['attrs']['style']['color']['background'] = '#1f5fbf';
			foreach ( $block['innerContent'] as $k => $chunk ) {
				if ( is_string( $chunk ) ) {
					$block['innerContent'][ $k ] = str_ireplace( 'background-color:#4d93d8', 'background-color:#1f5fbf', $chunk );
				}
			}
			$block['innerHTML'] = str_ireplace( 'background-color:#4d93d8', 'background-color:#1f5fbf', $block['innerHTML'] );
			++$count;
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$block['innerBlocks'] = kp_migrate_11_recolour_blocks( $block['innerBlocks'], $count );
		}
		$blocks[ $i ] = $block;
	}
	return $blocks;
}
