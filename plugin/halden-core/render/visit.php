<?php
/**
 * Visit: OpenStreetMap (Leaflet, toned to the palette with CSS), address, live hours, directions.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a = $attributes;
$s = halden_settings();
$q = rawurlencode( $s['address'] . ', ' . $s['city'] );
?>
<section <?php echo halden_wrapper( 'h-visit' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="h-visit__copy">
		<p class="h-eyebrow"><?php esc_html_e( 'Visit', 'halden-core' ); ?></p>
		<h2 class="h-visit__title is-style-reveal"><?php echo esc_html( $a['heading'] ); ?></h2>
		<p class="h-visit__text"><?php echo esc_html( $a['text'] ); ?></p>
		<address class="h-visit__addr">
			<?php echo esc_html( $s['address'] ); ?><br><?php echo esc_html( $s['city'] ); ?><br>
			<a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', (string) $s['phone'] ) ); ?>"><?php echo esc_html( $s['phone'] ); ?></a> · <a href="mailto:<?php echo esc_attr( $s['email'] ); ?>"><?php echo esc_html( $s['email'] ); ?></a>
		</address>
		<?php echo render_block( array( 'blockName' => 'halden/hours', 'attrs' => array( 'showStatus' => true ), 'innerBlocks' => array(), 'innerHTML' => '', 'innerContent' => array() ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="h-visit__actions">
			<a class="h-btn h-btn--ember" href="https://www.openstreetmap.org/directions?to=<?php echo esc_attr( $s['lat'] . ',' . $s['lng'] ); ?>" target="_blank" rel="noopener" data-magnetic><span><?php esc_html_e( 'Get directions', 'halden-core' ); ?></span></a>
			<a class="h-btn h-btn--ghost" href="/reserve/" data-magnetic><span><?php esc_html_e( 'Reserve', 'halden-core' ); ?></span></a>
		</div>
	</div>
	<div class="h-visit__map">
		<div class="h-map" data-h-map data-lat="<?php echo esc_attr( (string) $s['lat'] ); ?>" data-lng="<?php echo esc_attr( (string) $s['lng'] ); ?>" data-zoom="<?php echo (int) $a['zoom']; ?>" data-label="<?php echo esc_attr( get_bloginfo( 'name' ) . ' — ' . $s['address'] ); ?>" role="region" aria-label="<?php esc_attr_e( 'Map showing the restaurant location', 'halden-core' ); ?>"></div>
		<p class="h-visit__mapnote"><?php esc_html_e( 'Halden and Port Wren are fictional; the map shows a stand-in harbor on the Maine coast.', 'halden-core' ); ?></p>
	</div>
</section>
