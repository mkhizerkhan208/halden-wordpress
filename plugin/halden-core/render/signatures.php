<?php
/**
 * Signature dishes: a pinned, scroll-driven horizontal reel on desktop; a swipeable snap row on touch.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a      = $attributes;
$dishes = halden_dishes(
	array(
		'posts_per_page' => (int) $a['count'],
		'meta_query'     => array( array( 'key' => '_hd_signature', 'value' => '1' ) ),
	)
);
if ( ! $dishes ) {
	$dishes = halden_dishes( array( 'posts_per_page' => (int) $a['count'] ) );
}
$courses = array();
foreach ( halden_courses() as $c ) {
	$courses[ $c->slug ] = $c->name;
}
?>
<section <?php echo halden_wrapper( 'h-sig', array( 'data-h-reel' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="h-sig__sticky">
		<header class="h-sig__head">
			<p class="h-eyebrow"><?php esc_html_e( 'Signatures', 'halden-core' ); ?></p>
			<h2 class="h-sig__title is-style-reveal"><?php echo esc_html( $a['heading'] ); ?></h2>
			<a class="h-link" href="/menu/"><?php esc_html_e( 'The full menu', 'halden-core' ); ?> <span aria-hidden="true">→</span></a>
		</header>
		<div class="h-sig__track" data-h-reel-track>
			<?php foreach ( $dishes as $i => $d ) : ?>
				<article class="h-sig__card">
					<a href="/menu/#dish-<?php echo (int) $d['id']; ?>" class="h-sig__media" data-cursor="<?php esc_attr_e( 'Menu', 'halden-core' ); ?>">
						<?php if ( $d['image'] ) : ?>
							<?php echo get_the_post_thumbnail( $d['id'], 'large', array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => '(max-width: 760px) 80vw, 34vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php endif; ?>
						<span class="h-sig__num"><?php echo esc_html( sprintf( '%02d', $i + 1 ) ); ?></span>
					</a>
					<div class="h-sig__meta">
						<span class="h-sig__course"><?php echo esc_html( $courses[ $d['course'] ] ?? '' ); ?></span>
						<h3 class="h-sig__name"><?php echo esc_html( $d['title'] ); ?></h3>
						<p class="h-sig__desc"><?php echo esc_html( $d['desc'] ); ?></p>
						<span class="h-sig__price"><?php echo esc_html( $d['priceText'] ); ?></span>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<div class="h-sig__bar" aria-hidden="true"><i data-h-reel-bar></i></div>
	</div>
</section>
