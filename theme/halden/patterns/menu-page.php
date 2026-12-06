<?php
/**
 * Title: Page — Menu
 * Slug: halden/menu-page
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:halden/page-hero {"eyebrow":"Changes with the catch","heading":"The menu. Written each morning.","text":"À la carte at the bar and chef’s counter, or the eight-course Hearth Menu in the dining room. Prices in USD.","demo":"dish-dim.webp","align":"full"} /-->
<!-- wp:group {"align":"full","className":"h-sec h-light","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"bone","textColor":"soot","layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec h-light has-soot-color has-bone-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:halden/menu {"heading":"À la carte","align":"wide"} /-->
</div>
<!-- /wp:group -->
<!-- wp:halden/tasting {"align":"full"} /-->
