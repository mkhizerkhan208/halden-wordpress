<?php
/**
 * Title: Page — Our Story
 * Slug: halden/story-page
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:halden/page-hero {"eyebrow":"Our story","heading":"One fire. Lit in 2019.","text":"In an 1880s sail loft above the harbor, a chef who grew up on a lobster boat built a kitchen around a single oak hearth.","demo":"hearth-fire.webp","align":"full"} /-->
<!-- wp:group {"align":"full","className":"h-sec","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|50"}}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--50)">
	<!-- wp:paragraph {"align":"wide","className":"is-style-statement"} -->
	<p class="alignwide is-style-statement">There is no gas line at Halden. Every plate passes over, beside or under the fire. It makes us slower, and it makes us listen: to the wood, to the weather, and to the twenty-one boats, farms and foragers who decide what we cook.</p>
	<!-- /wp:paragraph -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"h-sec","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|60"},"blockGap":"var:preset|spacing|60"}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:halden/chef {"align":"wide"} /-->
	<!-- wp:halden/stats {"align":"wide"} /-->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"h-sec h-values","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"char","layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec h-values has-char-background-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:heading {"align":"wide","className":"is-style-reveal"} -->
	<h2 class="wp-block-heading alignwide is-style-reveal">What we <em>believe</em></h2>
	<!-- /wp:heading -->
	<!-- wp:columns {"align":"wide","className":"h-values__cols"} -->
	<div class="wp-block-columns alignwide h-values__cols">
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"h-values__img"} -->
			<figure class="wp-block-image size-large h-values__img"><img src="<?php echo $img( 'coals.webp' ); ?>" alt="Burning firewood glowing in a fire pit"/></figure>
			<!-- /wp:image -->
			<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Fire</h3><!-- /wp:heading -->
			<!-- wp:paragraph {"className":"h-muted"} --><p class="h-muted">Seasoned oak and apple wood from a single woodlot in Waldo County, split by hand and dried for two winters.</p><!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"h-values__img"} -->
			<figure class="wp-block-image size-large h-values__img"><img src="<?php echo $img( 'oyster-single.webp' ); ?>" alt="A single oyster shell on a dark surface"/></figure>
			<!-- /wp:image -->
			<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Tide</h3><!-- /wp:heading -->
			<!-- wp:paragraph {"className":"h-muted"} --><p class="h-muted">Day boats, hand divers and river farms. If the boats stay in, the menu changes — and we tell you why.</p><!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
		<!-- wp:column -->
		<div class="wp-block-column">
			<!-- wp:image {"sizeSlug":"large","linkDestination":"none","className":"h-values__img"} -->
			<figure class="wp-block-image size-large h-values__img"><img src="<?php echo $img( 'herbs.webp' ); ?>" alt="A wooden bowl of fresh herbs on a table"/></figure>
			<!-- /wp:image -->
			<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">Field</h3><!-- /wp:heading -->
			<!-- wp:paragraph {"className":"h-muted"} --><p class="h-muted">Two Coves Farm grows a third of what we cook. What the kitchen cannot use goes back to their soil.</p><!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
<!-- wp:group {"align":"full","className":"h-sec h-light","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"backgroundColor":"bone","textColor":"soot","layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec h-light has-soot-color has-bone-background-color has-text-color has-background" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:halden/press {"align":"wide"} /-->
</div>
<!-- /wp:group -->
