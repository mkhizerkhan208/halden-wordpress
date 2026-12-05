<?php
/**
 * Opening hours from Reservations → Settings, with an "open now / opens at" status.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$s      = halden_settings();
$now    = halden_now();
$open   = in_array( (int) $now->format( 'w' ), array_map( 'intval', (array) $s['open_days'] ), true ) && '' === halden_date_block_reason( $now->format( 'Y-m-d' ) );
$mins   = (int) $now->format( 'G' ) * 60 + (int) $now->format( 'i' );
$start  = halden_min( $s['first_seating'] );
$end    = halden_min( $s['last_seating'] ) + (int) $s['seat_minutes'];
$status = '';
if ( $open && $mins >= $start && $mins < $end ) {
	$status = array( 'is-open', __( 'Open now', 'halden-core' ) );
} elseif ( $open && $mins < $start ) {
	$status = array( 'is-later', sprintf( __( 'Opens today at %s', 'halden-core' ), halden_time_label( $s['first_seating'] ) ) );
} else {
	$status = array( 'is-closed', __( 'Closed now', 'halden-core' ) );
}
?>
<div <?php echo halden_wrapper( 'h-hours' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php if ( ! empty( $attributes['showStatus'] ) ) : ?>
		<p class="h-hours__status <?php echo esc_attr( $status[0] ); ?>"><i aria-hidden="true"></i><?php echo esc_html( $status[1] ); ?></p>
	<?php endif; ?>
	<dl class="h-hours__list">
		<?php foreach ( halden_hours_rows() as $days => $time ) : ?>
			<div><dt><?php echo esc_html( $days ); ?></dt><dd><?php echo esc_html( $time ); ?></dd></div>
		<?php endforeach; ?>
	</dl>
</div>
