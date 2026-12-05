<?php
/**
 * Title: Home — journal
 * Slug: halden/home-journal
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:group {"align":"full","className":"h-sec h-journal-teaser","style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained","wideSize":"1480px"}} -->
<div class="wp-block-group alignfull h-sec h-journal-teaser" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--60)">
	<!-- wp:group {"align":"wide","className":"h-sec__head","layout":{"type":"flex","justifyContent":"space-between","verticalAlignment":"bottom","flexWrap":"wrap"}} -->
	<div class="wp-block-group alignwide h-sec__head">
		<!-- wp:heading {"className":"is-style-reveal"} -->
		<h2 class="wp-block-heading is-style-reveal">From the <em>journal</em></h2>
		<!-- /wp:heading -->
		<!-- wp:paragraph {"className":"h-link-arrow"} -->
		<p class="h-link-arrow"><a href="/journal/">All entries →</a></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
	<!-- wp:query {"queryId":7,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false},"align":"wide","className":"h-posts"} -->
	<div class="wp-block-query alignwide h-posts">
		<!-- wp:post-template {"layout":{"type":"grid","columnCount":3}} -->
			<!-- wp:group {"className":"h-post-card","layout":{"type":"default"}} -->
			<div class="wp-block-group h-post-card">
				<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"4/5","className":"h-post-card__img"} /-->
				<!-- wp:group {"className":"h-post-card__meta","layout":{"type":"flex","flexWrap":"wrap"}} -->
				<div class="wp-block-group h-post-card__meta"><!-- wp:post-terms {"term":"category"} /--><!-- wp:post-date /--></div>
				<!-- /wp:group -->
				<!-- wp:post-title {"level":3,"isLink":true,"className":"h-post-card__title"} /-->
			</div>
			<!-- /wp:group -->
		<!-- /wp:post-template -->
	</div>
	<!-- /wp:query -->
</div>
<!-- /wp:group -->
