<?php
/**
 * Cinematic hero: crossfading photographs with a slow push-in, drifting embers (canvas),
 * a character-by-character headline and a live "tables tonight" pill from the reservations API.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a       = $attributes;
$heading = (string) $a['heading'];
$parts   = preg_split( '/(?<=\.)\s+/', $heading, 2 );
$title   = esc_html( $parts[0] ) . ( isset( $parts[1] ) ? '<br><em>' . esc_html( $parts[1] ) . '</em>' : '' );
$imgs    = array(
	array( 'image1', 'hero-pour.webp', 'A chef spooning sauce over a plated dish in low light' ),
	array( 'image2', 'hearth-fire.webp', 'Flames rising through a charcoal grill' ),
	array( 'image3', 'room-round.webp', 'A dimly lit dining room with set tables' ),
);
?>
<section <?php echo halden_wrapper( 'h-hero', array( 'data-h-hero' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="h-hero__media" aria-hidden="true">
		<?php foreach ( $imgs as $i => list( $key, $file, $alt ) ) : ?>
			<?php if ( ! empty( $a[ $key ] ) ) : ?>
				<img src="<?php echo esc_url( $a[ $key ] ); ?>" alt="" class="<?php echo 0 === $i ? 'is-active' : ''; ?>" <?php echo 0 === $i ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
			<?php else : ?>
				<?php echo halden_demo_img( $file, 'full', '', array( 'class' => 0 === $i ? 'is-active' : '', 'loading' => 0 === $i ? 'eager' : 'lazy', 'fetchpriority' => 0 === $i ? 'high' : 'auto', 'sizes' => '100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php endif; ?>
		<?php endforeach; ?>
	</div>
	<canvas class="h-hero__embers" aria-hidden="true"></canvas>
	<div class="h-hero__shade" aria-hidden="true"></div>

	<div class="h-hero__inner">
		<p class="h-eyebrow h-hero__eyebrow" data-h-scramble><?php echo esc_html( $a['eyebrow'] ); ?></p>
		<h1 class="h-hero__title" data-h-chars><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></h1>
		<div class="h-hero__row">
			<p class="h-hero__text"><?php echo esc_html( $a['text'] ); ?></p>
			<div class="h-hero__actions">
				<a class="h-btn h-btn--ember" href="<?php echo esc_url( $a['ctaUrl'] ); ?>" data-magnetic><span><?php echo esc_html( $a['ctaText'] ); ?></span></a>
				<a class="h-btn h-btn--ghost" href="/menu/" data-magnetic><span><?php esc_html_e( 'See the menu', 'halden-core' ); ?></span></a>
			</div>
		</div>
	</div>

	<div class="h-hero__foot">
		<a class="h-live" href="/reserve/" data-h-live><i aria-hidden="true"></i><span><?php esc_html_e( 'Checking tables…', 'halden-core' ); ?></span></a>
		<span class="h-hero__scroll" aria-hidden="true"><span><?php esc_html_e( 'Scroll', 'halden-core' ); ?></span><i></i></span>
	</div>
</section>
