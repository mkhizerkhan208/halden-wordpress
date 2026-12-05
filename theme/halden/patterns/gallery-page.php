<?php
/**
 * Title: Page — Gallery
 * Slug: halden/gallery-page
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"h-sec","style":{"spacing":{"padding":{"top":"calc(var(--wp--custom--header-height) + var(--wp--preset--spacing--50))","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec" style="padding-top:calc(var(--wp--custom--header-height) + var(--wp--preset--spacing--50));padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:halden/gallery {"align":"full"} /-->
</div>
<!-- /wp:group -->
<!-- wp:pattern {"slug":"halden/home-marquee"} /-->
