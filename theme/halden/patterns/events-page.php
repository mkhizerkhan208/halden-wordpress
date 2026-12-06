<?php
/**
 * Title: Page — Private Dining
 * Slug: halden/events-page
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:halden/page-hero {"eyebrow":"Private dining & events","heading":"Your table. Your night.","text":"Rehearsal dinners, wine dinners, launches and long celebrations, cooked over the fire for six to sixty.","demo":"table-glow.webp","align":"full"} /-->
<!-- wp:group {"align":"full","className":"h-sec","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:halden/events {"align":"wide"} /-->
</div>
<!-- /wp:group -->
