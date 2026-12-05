<?php
/**
 * Title: Page — Visit
 * Slug: halden/visit-page
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"h-sec","style":{"spacing":{"padding":{"top":"calc(var(--wp--custom--header-height) + var(--wp--preset--spacing--50))","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec" style="padding-top:calc(var(--wp--custom--header-height) + var(--wp--preset--spacing--50));padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:halden/visit {"align":"wide"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"h-sec h-light h-faq","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"bone","textColor":"soot","layout":{"type":"constrained","contentSize":"880px"}} -->
<div class="wp-block-group alignfull h-sec h-light h-faq has-soot-color has-bone-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:heading {"className":"is-style-reveal"} -->
	<h2 class="wp-block-heading is-style-reveal">Getting <em>here</em></h2>
	<!-- /wp:heading -->
	<!-- wp:details -->
	<details class="wp-block-details"><summary>Parking</summary><!-- wp:paragraph -->
	<p>Free on Front Street after 5 pm, and in the harbor lot two minutes’ walk away.</p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
	<!-- wp:details -->
	<details class="wp-block-details"><summary>Arriving by boat</summary><!-- wp:paragraph -->
	<p>Two guest moorings at the town dock. Radio the harbormaster on channel 9 and mention your reservation.</p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
	<!-- wp:details -->
	<details class="wp-block-details"><summary>Accessibility</summary><!-- wp:paragraph -->
	<p>A lift from the Wharf Lane entrance reaches the dining room and the accessible restroom. Let us know if we can help in any other way.</p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
</div>
<!-- /wp:group -->
