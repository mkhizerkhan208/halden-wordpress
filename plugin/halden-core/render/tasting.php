<?php
/**
 * Tasting-menu journey: dishes flagged with a course number, in order.
 * A sticky photograph crossfades as each course scrolls into focus; the pairing toggle reveals the wines.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a      = $attributes;
$dishes = array_values(
	array_filter(
		halden_dishes(
			array(
				'meta_key'   => '_hd_tasting', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value' => 0, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_compare' => '>',
				'meta_type'  => 'NUMERIC',
			)
		),
		static fn( $d ) => $d['tasting'] > 0
	)
);
usort( $dishes, static fn( $x, $y ) => $x['tasting'] <=> $y['tasting'] );
if ( ! $dishes ) {
	return;
}
?>
<section <?php echo halden_wrapper( 'h-tasting', array( 'data-h-tasting' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="h-tasting__inner">
		<div class="h-tasting__visual" aria-hidden="true">
			<div class="h-tasting__frame">
				<?php foreach ( $dishes as $i => $d ) : ?>
					<?php if ( $d['image'] ) : ?>
						<img src="<?php echo esc_url( $d['image'] ); ?>" alt="" class="<?php echo 0 === $i ? 'is-on' : ''; ?>" data-i="<?php echo (int) $i; ?>" loading="lazy" decoding="async">
					<?php endif; ?>
				<?php endforeach; ?>
				<span class="h-tasting__big" data-h-tasting-num>01</span>
			</div>
		</div>
		<div class="h-tasting__copy">
			<header class="h-tasting__head">
				<p class="h-eyebrow"><?php esc_html_e( 'Eight courses · about three hours', 'halden-core' ); ?></p>
				<h2 class="h-tasting__title is-style-reveal"><?php echo esc_html( $a['heading'] ); ?></h2>
				<p class="h-tasting__price"><?php echo esc_html( $a['price'] ); ?><span><?php echo esc_html( $a['pairing'] ); ?></span></p>
				<button type="button" class="h-toggle" aria-pressed="false" data-h-pairing><span class="h-toggle__knob" aria-hidden="true"></span><?php esc_html_e( 'Show wine pairing', 'halden-core' ); ?></button>
			</header>
			<ol class="h-tasting__list">
				<?php foreach ( $dishes as $i => $d ) : ?>
					<li class="h-tasting__course<?php echo 0 === $i ? ' is-on' : ''; ?>" data-i="<?php echo (int) $i; ?>">
						<span class="h-tasting__n"><?php echo esc_html( sprintf( '%02d', $d['tasting'] ) ); ?></span>
						<div>
							<h3><?php echo esc_html( $d['title'] ); ?></h3>
							<p><?php echo esc_html( $d['desc'] ); ?></p>
							<?php if ( $d['pairing'] ) : ?>
								<p class="h-tasting__pair"><span aria-hidden="true">◦</span> <?php echo esc_html( $d['pairing'] ); ?></p>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
			<a class="h-btn h-btn--ember" href="/reserve/" data-magnetic><span><?php esc_html_e( 'Book the Hearth Menu', 'halden-core' ); ?></span></a>
		</div>
	</div>
</section>
