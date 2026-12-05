<?php
/**
 * Reservations → Schedule: the host-stand view of a service.
 * A 14-day strip, the evening's occupancy curve against capacity, and every arrival by seating with live status changes.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'edit.php?post_type=halden_booking', __( 'Schedule', 'halden-core' ), __( 'Schedule', 'halden-core' ), 'edit_posts', 'halden-schedule', 'halden_schedule_page', 0 );
	}
);

/** Everything the schedule needs for one date. */
function halden_admin_day( string $date ): array {
	$ids = get_posts(
		array(
			'post_type'      => 'halden_booking',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( array( 'key' => '_hb_date', 'value' => $date ) ),
		)
	);
	$bookings = array_map( 'halden_booking_data', $ids );
	usort( $bookings, static fn( $a, $b ) => strcmp( $a['time'], $b['time'] ) ?: strcmp( $a['name'], $b['name'] ) );
	$active = array_values( array_filter( $bookings, static fn( $b ) => in_array( $b['status'], halden_active_statuses(), true ) || 'completed' === $b['status'] ) );
	$slots  = halden_day_slots( $date, 1, array_map( static fn( $b ) => array( $b['time'], $b['party'], $b['id'] ), $active ), false );
	$reason = halden_date_block_reason( $date );
	return array(
		'date'     => $date,
		'label'    => wp_date( 'l, F j, Y', strtotime( $date . ' 12:00' ) ),
		'open'     => ! in_array( $reason, array( 'closed', 'invalid' ), true ),
		'covers'   => array_sum( array_map( static fn( $b ) => $b['party'], $active ) ),
		'peak'     => $slots ? max( array_map( static fn( $s ) => $s['inRoom'], $slots ) ) : 0,
		'slots'    => $slots,
		'bookings' => $bookings,
	);
}

function halden_schedule_page(): void {
	// phpcs:ignore WordPress.Security.NonceVerification
	$date = isset( $_GET['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['date'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : halden_now()->format( 'Y-m-d' );
	$day  = halden_admin_day( $date );
	$cap  = (int) halden_opt( 'capacity' );
	$base = admin_url( 'admin.php?page=halden-schedule' );
	$d    = new DateTimeImmutable( $date, wp_timezone() );

	// 14-day strip starting on the Monday of this week.
	$start = $d->modify( 'monday this week' );
	$range = halden_bookings_between( $start->format( 'Y-m-d' ), $start->modify( '+13 days' )->format( 'Y-m-d' ) );
	?>
	<div class="wrap h-sched" data-date="<?php echo esc_attr( $date ); ?>">
		<div class="h-sched__head">
			<div>
				<h1 class="wp-heading-inline"><?php esc_html_e( 'Service schedule', 'halden-core' ); ?></h1>
				<p class="h-sched__date"><?php echo esc_html( $day['label'] ); ?><?php echo $day['open'] ? '' : ' · <strong>' . esc_html__( 'Closed', 'halden-core' ) . '</strong>'; ?></p>
			</div>
			<div class="h-sched__nav">
				<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $d->modify( '-1 day' )->format( 'Y-m-d' ), $base ) ); ?>" aria-label="<?php esc_attr_e( 'Previous day', 'halden-core' ); ?>">←</a>
				<a class="button" href="<?php echo esc_url( $base ); ?>"><?php esc_html_e( 'Today', 'halden-core' ); ?></a>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'date', $d->modify( '+1 day' )->format( 'Y-m-d' ), $base ) ); ?>" aria-label="<?php esc_attr_e( 'Next day', 'halden-core' ); ?>">→</a>
				<form method="get" class="h-sched__jump"><input type="hidden" name="page" value="halden-schedule"><input type="date" name="date" value="<?php echo esc_attr( $date ); ?>" onchange="this.form.submit()" aria-label="<?php esc_attr_e( 'Jump to date', 'halden-core' ); ?>"></form>
				<button type="button" class="button button-primary" data-h-add><?php esc_html_e( '+ Phone booking', 'halden-core' ); ?></button>
			</div>
		</div>

		<nav class="h-strip" aria-label="<?php esc_attr_e( 'Two weeks', 'halden-core' ); ?>">
			<?php
			for ( $i = 0; $i < 14; $i++ ) {
				$x      = $start->modify( "+$i day" );
				$xd     = $x->format( 'Y-m-d' );
				$covers = array_sum( array_map( static fn( $b ) => $b[1], $range[ $xd ] ?? array() ) );
				$closed = 'closed' === halden_date_block_reason( $xd );
				$max    = $cap * 3; // a full night turns the room roughly three times
				printf(
					'<a href="%1$s" class="h-strip__day%2$s%3$s"><span class="h-strip__dow">%4$s</span><span class="h-strip__num">%5$s</span><span class="h-strip__bar"><i style="height:%6$d%%"></i></span><span class="h-strip__cov">%7$s</span></a>',
					esc_url( add_query_arg( 'date', $xd, $base ) ),
					$xd === $date ? ' is-current' : '',
					$closed ? ' is-closed' : '',
					esc_html( wp_date( 'D', $x->getTimestamp() ) ),
					esc_html( $x->format( 'j' ) ),
					(int) min( 100, round( $covers / max( 1, $max ) * 100 ) ),
					$closed ? esc_html__( 'Closed', 'halden-core' ) : esc_html( sprintf( _n( '%d cover', '%d covers', $covers, 'halden-core' ), $covers ) )
				);
			}
			?>
		</nav>

		<div class="h-kpis">
			<div><b><?php echo (int) $day['covers']; ?></b><span><?php esc_html_e( 'Covers', 'halden-core' ); ?></span></div>
			<div><b><?php echo count( array_filter( $day['bookings'], static fn( $b ) => in_array( $b['status'], halden_active_statuses(), true ) ) ); ?></b><span><?php esc_html_e( 'Active tables', 'halden-core' ); ?></span></div>
			<div><b><?php echo (int) $day['peak']; ?> / <?php echo (int) $cap; ?></b><span><?php esc_html_e( 'Peak in room', 'halden-core' ); ?></span></div>
			<div><b><?php echo count( array_filter( $day['bookings'], static fn( $b ) => '' !== $b['notes'] ) ); ?></b><span><?php esc_html_e( 'With notes / allergies', 'halden-core' ); ?></span></div>
		</div>

		<section class="h-curve" aria-label="<?php esc_attr_e( 'Occupancy through the evening', 'halden-core' ); ?>">
			<h2><?php esc_html_e( 'Room occupancy', 'halden-core' ); ?> <small><?php printf( esc_html__( 'capacity %d covers, tables held %d min', 'halden-core' ), (int) $cap, (int) halden_opt( 'seat_minutes' ) ); ?></small></h2>
			<div class="h-curve__bars">
				<?php
				foreach ( $day['slots'] as $s ) {
					$pct = $cap ? min( 100, round( $s['inRoom'] / $cap * 100 ) ) : 0;
					printf(
						'<div class="h-curve__col%4$s" title="%1$s: %2$d in room, %3$d arriving"><span class="h-curve__val">%2$d</span><span class="h-curve__bar"><i style="height:%5$d%%"></i></span><span class="h-curve__t">%1$s</span></div>',
						esc_attr( $s['label'] ),
						(int) $s['inRoom'],
						(int) $s['arriving'],
						$pct >= 100 ? ' is-full' : ( $pct >= 80 ? ' is-high' : '' ),
						(int) $pct
					);
				}
				?>
			</div>
		</section>

		<section class="h-arrivals">
			<h2><?php esc_html_e( 'Arrivals', 'halden-core' ); ?></h2>
			<?php if ( ! $day['bookings'] ) : ?>
				<p class="h-empty"><?php esc_html_e( 'No reservations for this date yet.', 'halden-core' ); ?></p>
			<?php endif; ?>
			<?php
			$by = array();
			foreach ( $day['bookings'] as $b ) {
				$by[ $b['time'] ][] = $b;
			}
			foreach ( $by as $time => $list ) {
				$covers = array_sum( array_map( static fn( $b ) => in_array( $b['status'], halden_active_statuses(), true ) ? $b['party'] : 0, $list ) );
				printf( '<div class="h-seating"><div class="h-seating__time"><b>%s</b><span>%s</span></div><div class="h-seating__list">', esc_html( halden_time_label( $time ) ), esc_html( sprintf( _n( '%d cover', '%d covers', $covers, 'halden-core' ), $covers ) ) );
				foreach ( $list as $b ) {
					?>
					<article class="h-res h-res--<?php echo esc_attr( $b['status'] ); ?>" data-id="<?php echo (int) $b['id']; ?>">
						<div class="h-res__party" aria-label="<?php esc_attr_e( 'Party size', 'halden-core' ); ?>"><?php echo (int) $b['party']; ?></div>
						<div class="h-res__main">
							<a class="h-res__name" href="<?php echo esc_url( get_edit_post_link( $b['id'] ) ); ?>"><?php echo esc_html( $b['name'] ); ?></a>
							<?php if ( ! $b['seen'] ) : ?><span class="h-new"><?php esc_html_e( 'New', 'halden-core' ); ?></span><?php endif; ?>
							<div class="h-res__meta"><?php echo esc_html( implode( ' · ', array_filter( array( $b['code'], $b['phone'], $b['occasion'], ucfirst( $b['source'] ) ) ) ) ); ?></div>
							<?php if ( $b['notes'] ) : ?><div class="h-res__notes"><?php echo esc_html( $b['notes'] ); ?></div><?php endif; ?>
						</div>
						<label class="screen-reader-text" for="h-st-<?php echo (int) $b['id']; ?>"><?php esc_html_e( 'Status', 'halden-core' ); ?></label>
						<select id="h-st-<?php echo (int) $b['id']; ?>" class="h-res__status" data-h-status>
							<?php foreach ( halden_booking_statuses() as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $b['status'], $k ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</article>
					<?php
				}
				echo '</div></div>';
			}
			?>
		</section>

		<dialog class="h-dialog" data-h-dialog>
			<form method="dialog" class="h-dialog__form" data-h-add-form>
				<h2><?php esc_html_e( 'Phone / walk-in booking', 'halden-core' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Staff bookings skip the online lead time and party limit, but still respect room capacity.', 'halden-core' ); ?></p>
				<div class="h-grid">
					<label><span><?php esc_html_e( 'Date', 'halden-core' ); ?></span><input type="date" name="date" value="<?php echo esc_attr( $date ); ?>" required></label>
					<label><span><?php esc_html_e( 'Time', 'halden-core' ); ?></span><select name="time"><?php foreach ( halden_slot_times() as $t ) : ?><option value="<?php echo esc_attr( $t ); ?>"><?php echo esc_html( halden_time_label( $t ) ); ?></option><?php endforeach; ?></select></label>
					<label><span><?php esc_html_e( 'Party', 'halden-core' ); ?></span><input type="number" name="party" min="1" max="40" value="2" required></label>
					<label><span><?php esc_html_e( 'Source', 'halden-core' ); ?></span><select name="source"><option value="phone"><?php esc_html_e( 'Phone', 'halden-core' ); ?></option><option value="walk-in"><?php esc_html_e( 'Walk-in', 'halden-core' ); ?></option></select></label>
					<label><span><?php esc_html_e( 'Guest name', 'halden-core' ); ?></span><input type="text" name="name" required></label>
					<label><span><?php esc_html_e( 'Phone', 'halden-core' ); ?></span><input type="tel" name="phone"></label>
					<label class="h-full"><span><?php esc_html_e( 'Email (optional)', 'halden-core' ); ?></span><input type="email" name="email"></label>
					<label class="h-full"><span><?php esc_html_e( 'Notes', 'halden-core' ); ?></span><textarea name="notes" rows="2"></textarea></label>
				</div>
				<p class="h-dialog__err" role="alert" hidden></p>
				<div class="h-dialog__actions">
					<button type="button" class="button" data-h-close><?php esc_html_e( 'Cancel', 'halden-core' ); ?></button>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Add booking', 'halden-core' ); ?></button>
				</div>
			</form>
		</dialog>
	</div>
	<?php
}
