<?php
/**
 * Title: Page — Reserve
 * Slug: halden/reserve-page
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"h-sec h-reserve","style":{"spacing":{"padding":{"top":"calc(var(--wp--custom--header-height) + var(--wp--preset--spacing--50))","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec h-reserve" style="padding-top:calc(var(--wp--custom--header-height) + var(--wp--preset--spacing--50));padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:halden/reservation {"align":"wide"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"h-sec h-light h-faq","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"bone","textColor":"soot","layout":{"type":"constrained","contentSize":"880px"}} -->
<div class="wp-block-group alignfull h-sec h-light h-faq has-soot-color has-bone-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:heading {"className":"is-style-reveal"} -->
	<h2 class="wp-block-heading is-style-reveal">Good to <em>know</em></h2>
	<!-- /wp:heading -->
	<!-- wp:details -->
	<details class="wp-block-details"><summary>Can you cater for allergies and diets?</summary><!-- wp:paragraph -->
	<p>Yes. Every dish is cooked to order and most can be adapted. Tell us when you book and remind your server on the night; for severe allergies we will call you beforehand.</p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
	<!-- wp:details -->
	<details class="wp-block-details"><summary>What if we are running late?</summary><!-- wp:paragraph -->
	<p>We hold tables for fifteen minutes. Please call if you are delayed; the fire waits for no one, but we will always try.</p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
	<!-- wp:details -->
	<details class="wp-block-details"><summary>Is there a dress code?</summary><!-- wp:paragraph -->
	<p>No. Come as you are: boat shoes and sweaters are as welcome as anniversaries in their best.</p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
	<!-- wp:details -->
	<details class="wp-block-details"><summary>Do you take larger groups?</summary><!-- wp:paragraph -->
	<p>Online bookings are for up to eight guests. For more, or to take a room or the whole restaurant, send a <a href="/private-dining/">private dining enquiry</a>.</p>
	<!-- /wp:paragraph --></details>
	<!-- /wp:details -->
</div>
<!-- /wp:group -->
