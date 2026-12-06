<?php
/**
 * Title: Home — private dining teaser
 * Slug: halden/home-events
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"h-sec h-teaser","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec h-teaser" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:columns {"verticalAlignment":"center","align":"wide","className":"h-teaser__cols"} -->
	<div class="wp-block-columns alignwide are-vertically-aligned-center h-teaser__cols">
		<!-- wp:column {"verticalAlignment":"center","width":"56%"} -->
		<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:56%">
			<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"is-style-parallax h-teaser__img"} -->
			<figure class="wp-block-image size-large is-style-parallax h-teaser__img"><img src="<?php echo $img( 'long-table.webp' ); ?>" alt="A long table set for a dinner party with flowers and candles"/></figure>
			<!-- /wp:image -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"verticalAlignment":"center","width":"44%","className":"h-teaser__copy"} -->
		<div class="wp-block-column is-vertically-aligned-center h-teaser__copy" style="flex-basis:44%">
			<!-- wp:paragraph {"className":"is-style-eyebrow"} -->
			<p class="is-style-eyebrow">Private dining</p>
			<!-- /wp:paragraph -->
			<!-- wp:heading {"className":"is-style-reveal"} -->
			<h2 class="wp-block-heading is-style-reveal">The whole fire,<br><em>for one night.</em></h2>
			<!-- /wp:heading -->
			<!-- wp:paragraph {"className":"h-muted"} -->
			<p class="h-muted">A chef’s counter for ten, a cellar room for eighteen, or the whole loft and harbor deck for sixty. Every private menu is written for the people around the table.</p>
			<!-- /wp:paragraph -->
			<!-- wp:buttons -->
			<div class="wp-block-buttons"><!-- wp:button -->
			<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="/private-dining/">Plan an event</a></div>
			<!-- /wp:button --><!-- wp:button {"className":"is-style-ghost"} -->
			<div class="wp-block-button is-style-ghost"><a class="wp-block-button__link wp-element-button" href="/gallery/">See the rooms</a></div>
			<!-- /wp:button --></div>
			<!-- /wp:buttons -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
