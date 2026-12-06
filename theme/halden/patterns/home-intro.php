<?php
/**
 * Title: Home — intro statement
 * Slug: halden/home-intro
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"h-intro","style":{"spacing":{"padding":{"top":"var:preset|spacing|70","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-intro" style="padding-top:var(--wp--preset--spacing--70);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:paragraph {"align":"wide","className":"is-style-eyebrow"} -->
	<p class="alignwide is-style-eyebrow">One fire · One menu · Thirty-six seats</p>
	<!-- /wp:paragraph -->
	<!-- wp:paragraph {"align":"wide","className":"is-style-statement"} -->
	<p class="alignwide is-style-statement">We cook over a single oak hearth, with what the boats, farms and foragers of the Maine coast bring to the door that morning. Nothing travels further than forty miles. Nothing is wasted. Everything tastes, a little, of smoke.</p>
	<!-- /wp:paragraph -->
	<!-- wp:columns {"align":"wide","className":"h-intro__cols"} -->
	<div class="wp-block-columns alignwide h-intro__cols">
		<!-- wp:column {"width":"38%","className":"h-intro__col-a"} -->
		<div class="wp-block-column h-intro__col-a" style="flex-basis:38%">
			<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"is-style-parallax h-intro__img-a"} -->
			<figure class="wp-block-image size-large is-style-parallax h-intro__img-a"><img src="<?php echo $img( 'oysters-ice.webp' ); ?>" alt="Fresh oysters on crushed ice with lemon wedges"/></figure>
			<!-- /wp:image -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"width":"24%","verticalAlignment":"bottom","className":"h-intro__col-b"} -->
		<div class="wp-block-column is-vertically-aligned-bottom h-intro__col-b" style="flex-basis:24%">
			<!-- wp:paragraph {"className":"h-intro__note"} -->
			<p class="h-intro__note">Wednesday to Sunday from half past five. The Hearth Menu, eight courses, or the à la carte at the bar and the chef’s counter.</p>
			<!-- /wp:paragraph -->
			<!-- wp:paragraph {"className":"h-intro__link"} -->
			<p class="h-intro__link"><a href="/story/">Our story →</a></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"width":"38%","className":"h-intro__col-c"} -->
		<div class="wp-block-column h-intro__col-c" style="flex-basis:38%">
			<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"is-style-parallax h-intro__img-c"} -->
			<figure class="wp-block-image size-large is-style-parallax h-intro__img-c"><img src="<?php echo $img( 'oven-fire.webp' ); ?>" alt="Logs burning inside a brick oven"/></figure>
			<!-- /wp:image -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
