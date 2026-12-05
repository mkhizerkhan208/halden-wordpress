<?php
/**
 * Title: Home — marquee
 * Slug: halden/home-marquee
 * Categories: halden
 * Inserter: yes
 */

defined( 'ABSPATH' ) || exit;
$img = static fn( $f ) => esc_url( get_theme_file_uri( 'assets/img/' . $f ) );
?>
<!-- wp:html -->
<div class="h-marquee alignfull" aria-hidden="true">
	<div class="h-marquee__track">
		<span>Fire</span><i>✦</i><span><em>Tide</em></span><i>✦</i><span>Field</span><i>✦</i><span><em>Smoke</em></span><i>✦</i><span>Salt</span><i>✦</i><span><em>Oak</em></span><i>✦</i>
		<span>Fire</span><i>✦</i><span><em>Tide</em></span><i>✦</i><span>Field</span><i>✦</i><span><em>Smoke</em></span><i>✦</i><span>Salt</span><i>✦</i><span><em>Oak</em></span><i>✦</i>
	</div>
</div>
<!-- /wp:html -->
