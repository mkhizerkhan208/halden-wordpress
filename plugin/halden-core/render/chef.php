<?php
/**
 * Chef & story: a tall photograph uncovered by a clip-path wipe with inner parallax,
 * an inset second image, the chef's words and a short timeline.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a        = $attributes;
$timeline = array(
	array( '2004', __( 'Hauling traps with her father off Port Wren', 'halden-core' ) ),
	array( '2011', __( 'Line cook in Copenhagen; learns to cook with fire', 'halden-core' ) ),
	array( '2015', __( 'Sous chef in San Sebastián, then New York', 'halden-core' ) ),
	array( '2019', __( 'Lights the hearth in the old sail loft', 'halden-core' ) ),
);
?>
<section <?php echo halden_wrapper( 'h-chef' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="h-chef__media">
		<figure class="h-chef__main" data-h-wipe>
			<?php if ( $a['image'] ) : ?>
				<img src="<?php echo esc_url( $a['image'] ); ?>" alt="<?php echo esc_attr( sprintf( __( 'Chef %s plating at the pass', 'halden-core' ), $a['name'] ) ); ?>" loading="lazy" data-h-parallax>
			<?php else : ?>
				<?php echo halden_demo_img( 'plating-hands.webp', 'large', __( 'A chef’s hands placing herbs on a small plated course with tweezers', 'halden-core' ), array( 'data-h-parallax' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php endif; ?>
		</figure>
		<figure class="h-chef__inset" data-h-wipe>
			<?php if ( $a['image2'] ) : ?>
				<img src="<?php echo esc_url( $a['image2'] ); ?>" alt="" loading="lazy">
			<?php else : ?>
				<?php echo halden_demo_img( 'fire-chef.webp', 'medium_large', __( 'A cook tending a wood fire in a steel smoker', 'halden-core' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php endif; ?>
		</figure>
	</div>
	<div class="h-chef__copy">
		<p class="h-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
		<h2 class="h-chef__name is-style-reveal"><?php echo esc_html( $a['name'] ); ?></h2>
		<blockquote class="h-chef__quote"><p>“<?php echo esc_html( $a['quote'] ); ?>”</p></blockquote>
		<p class="h-chef__text"><?php echo esc_html( $a['text'] ); ?></p>
		<ol class="h-chef__time">
			<?php foreach ( $timeline as list( $y, $t ) ) : ?>
				<li data-h-reveal><b><?php echo esc_html( $y ); ?></b><span><?php echo esc_html( $t ); ?></span></li>
			<?php endforeach; ?>
		</ol>
		<svg class="h-chef__sig" viewBox="0 0 260 70" aria-label="<?php echo esc_attr( $a['name'] ); ?>" role="img"><path d="M8 52c14-30 22-44 26-40s-10 40-6 40 16-34 22-34-4 30 2 30 12-22 18-22-2 18 4 18 10-14 16-14 0 12 6 12c10 0 14-26 22-26s-6 30 2 30 12-16 18-16-2 14 6 14 14-20 22-20-4 18 4 18 16-12 30-14"/></svg>
	</div>
</section>
