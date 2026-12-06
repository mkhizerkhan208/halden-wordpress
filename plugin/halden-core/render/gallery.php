<?php
/**
 * Gallery: an asymmetric mosaic with staggered parallax, opening into a keyboard/swipe lightbox.
 * Uses the chosen media-library images, or the demo set.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$items = array();
if ( ! empty( $a['ids'] ) ) {
	foreach ( (array) $a['ids'] as $id ) {
		$items[] = array( (int) $id, '', '' );
	}
} else {
	$demo = array(
		array( 'room-dark.webp', 'Timber-lined dining room with candlelit tables' ),
		array( 'plating-tattoo.webp', 'Chefs plating small courses on the pass' ),
		array( 'oysters-ice.webp', 'Fresh oysters on crushed ice with lemon' ),
		array( 'oven-fire.webp', 'Logs burning inside a brick oven' ),
		array( 'wine-pour.webp', 'Red wine being poured into a glass' ),
		array( 'long-table.webp', 'A long table set for a dinner party with flowers and candles' ),
		array( 'dish-hake.webp', 'A plated fish course' ),
		array( 'grill-smoke.webp', 'Meat cooking on a grill over open flame and smoke' ),
		array( 'bread.webp', 'Hands holding a freshly baked loaf of sourdough' ),
		array( 'candles.webp', 'A candle glowing on a table at night' ),
	);
	$map = (array) get_option( 'halden_demo_media', array() );
	foreach ( $demo as list( $file, $alt ) ) {
		$items[] = array( (int) ( $map[ $file ] ?? 0 ), $file, $alt );
	}
}
?>
<section <?php echo halden_wrapper( 'h-gallery', array( 'data-h-gallery' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<header class="h-gallery__head">
		<p class="h-eyebrow"><?php esc_html_e( 'Gallery', 'halden-core' ); ?></p>
		<h2 class="h-gallery__title is-style-reveal"><?php echo esc_html( $a['heading'] ); ?></h2>
	</header>
	<ul class="h-gallery__grid">
		<?php
		foreach ( $items as $i => list( $id, $file, $alt ) ) :
			if ( $id && wp_attachment_is_image( $id ) ) {
				$full = wp_get_attachment_image_url( $id, 'full' );
				$alt  = $alt ? $alt : (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
				$img  = wp_get_attachment_image( $id, 'large', false, array( 'alt' => $alt, 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 760px) 50vw, 33vw' ) );
			} elseif ( $file ) {
				$full = halden_theme_img( $file );
				$img  = sprintf( '<img src="%s" alt="%s" loading="lazy" decoding="async">', esc_url( $full ), esc_attr( $alt ) );
			} else {
				continue;
			}
			?>
			<li class="h-gallery__item h-gallery__item--<?php echo (int) ( $i % 10 ); ?>" data-h-reveal>
				<button type="button" class="h-gallery__btn" data-full="<?php echo esc_url( $full ); ?>" data-alt="<?php echo esc_attr( $alt ); ?>" data-cursor="<?php esc_attr_e( 'View', 'halden-core' ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Open image: %s', 'halden-core' ), $alt ) ); ?>">
					<?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</button>
			</li>
		<?php endforeach; ?>
	</ul>
	<div class="h-lightbox" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Image viewer', 'halden-core' ); ?>" hidden>
		<button type="button" class="h-lightbox__close" aria-label="<?php esc_attr_e( 'Close', 'halden-core' ); ?>">×</button>
		<button type="button" class="h-lightbox__nav h-lightbox__prev" aria-label="<?php esc_attr_e( 'Previous image', 'halden-core' ); ?>">←</button>
		<figure class="h-lightbox__fig"><img alt=""><figcaption></figcaption></figure>
		<button type="button" class="h-lightbox__nav h-lightbox__next" aria-label="<?php esc_attr_e( 'Next image', 'halden-core' ); ?>">→</button>
		<span class="h-lightbox__count" aria-live="polite"></span>
	</div>
</section>
