<?php
/**
 * Reservation engine.
 *
 * Capacity model (how a real dining room is run):
 *  - a table is held for `seat_minutes` (default 2 h) from the booking time;
 *  - at no moment may the covers in the room exceed `capacity`;
 *  - no more than `pacing` covers may arrive in one slot, so the kitchen is never slammed.
 * A slot is offered only if the new party fits on every interval it would occupy.
 * Writes are serialised per date with an atomic option lock, so two guests can never take the last table.
 */

defined( 'ABSPATH' ) || exit;

/** Minutes since midnight for "HH:MM". */
function halden_min( string $hm ): int {
	list( $h, $m ) = array_map( 'intval', explode( ':', $hm ) + array( 0, 0 ) );
	return $h * 60 + $m;
}

function halden_hm( int $min ): string {
	return sprintf( '%02d:%02d', intdiv( $min, 60 ), $min % 60 );
}

/** All seating times for a service, e.g. 17:30 … 21:30. */
function halden_slot_times(): array {
	$s     = halden_settings();
	$out   = array();
	$step  = max( 15, (int) $s['interval'] );
	$first = halden_min( $s['first_seating'] );
	$last  = halden_min( $s['last_seating'] );
	for ( $m = $first; $m <= $last; $m += $step ) {
		$out[] = halden_hm( $m );
	}
	return $out;
}

/** Why a date can't be booked ('' when it can). */
function halden_date_block_reason( string $date ): string {
	$s  = halden_settings();
	$tz = wp_timezone();
	$d  = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $tz );
	if ( ! $d || $d->format( 'Y-m-d' ) !== $date ) {
		return 'invalid';
	}
	$today = halden_now()->setTime( 0, 0 );
	if ( $d < $today ) {
		return 'past';
	}
	if ( $d > $today->modify( '+' . (int) $s['window_days'] . ' days' ) ) {
		return 'out';
	}
	if ( ! in_array( (int) $d->format( 'w' ), array_map( 'intval', (array) $s['open_days'] ), true ) ) {
		return 'closed';
	}
	$closed = array_filter( array_map( 'trim', preg_split( '/[\s,]+/', (string) $s['closed_dates'] ) ) );
	if ( in_array( $date, $closed, true ) ) {
		return 'closed';
	}
	return '';
}

/** Active bookings for a date range, grouped by date: [ date => [ [time, party, id], … ] ]. */
function halden_bookings_between( string $from, string $to, int $exclude = 0 ): array {
	$ids = get_posts(
		array(
			'post_type'      => 'halden_booking',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'AND',
				array( 'key' => '_hb_date', 'value' => array( $from, $to ), 'compare' => 'BETWEEN', 'type' => 'CHAR' ),
				array( 'key' => '_hb_status', 'value' => halden_active_statuses(), 'compare' => 'IN' ),
			),
		)
	);
	$out = array();
	foreach ( $ids as $id ) {
		if ( $id === $exclude ) {
			continue;
		}
		$d           = (string) get_post_meta( $id, '_hb_date', true );
		$out[ $d ][] = array( (string) get_post_meta( $id, '_hb_time', true ), (int) get_post_meta( $id, '_hb_party', true ), $id );
	}
	return $out;
}

/**
 * Slot availability for a day.
 *
 * @param array $bookings [ [time, party, id], … ] for that date.
 * @return array [ [ 'time' => '19:30', 'label' => '7:30 pm', 'available' => bool, 'remaining' => int, 'inRoom' => int, 'arriving' => int ], … ]
 */
function halden_day_slots( string $date, int $party, array $bookings, bool $enforce_lead = true ): array {
	$s     = halden_settings();
	$cap   = (int) $s['capacity'];
	$pace  = (int) $s['pacing'];
	$step  = max( 15, (int) $s['interval'] );
	$hold  = max( $step, (int) $s['seat_minutes'] );
	$times = halden_slot_times();
	$now   = halden_now();
	$lead  = $now->modify( '+' . (int) $s['lead_minutes'] . ' minutes' );

	// Covers in the room and arriving, per interval.
	$room   = array();
	$arrive = array();
	foreach ( $bookings as list( $t, $p ) ) {
		$start             = halden_min( $t );
		$arrive[ $start ]  = ( $arrive[ $start ] ?? 0 ) + $p;
		for ( $m = $start; $m < $start + $hold; $m += $step ) {
			$room[ $m ] = ( $room[ $m ] ?? 0 ) + $p;
		}
	}

	$out = array();
	foreach ( $times as $t ) {
		$start = halden_min( $t );
		$peak  = 0;
		for ( $m = $start; $m < $start + $hold; $m += $step ) {
			$peak = max( $peak, $room[ $m ] ?? 0 );
		}
		$remaining = max( 0, min( $cap - $peak, $pace - ( $arrive[ $start ] ?? 0 ) ) );
		$ok        = $remaining >= $party;
		if ( $ok && $enforce_lead ) {
			$at = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $date . ' ' . $t, wp_timezone() );
			$ok = $at && $at > $lead;
		}
		$out[] = array(
			'time'      => $t,
			'label'     => halden_time_label( $t ),
			'available' => $ok,
			'remaining' => $remaining,
			'inRoom'    => $room[ $start ] ?? 0,
			'arriving'  => $arrive[ $start ] ?? 0,
		);
	}
	return $out;
}

/** Availability for one date. */
function halden_availability( string $date, int $party ): array {
	$reason = halden_date_block_reason( $date );
	if ( $reason ) {
		return array( 'date' => $date, 'open' => false, 'reason' => $reason, 'slots' => array() );
	}
	$all   = halden_bookings_between( $date, $date );
	$slots = halden_day_slots( $date, $party, $all[ $date ] ?? array() );
	return array(
		'date'   => $date,
		'open'   => (bool) array_filter( $slots, static fn( $s ) => $s['available'] ),
		'reason' => array_filter( $slots, static fn( $s ) => $s['available'] ) ? '' : 'full',
		'slots'  => $slots,
	);
}

/** Month overview: [ 'Y-m-d' => open|limited|full|closed|past|out ]. */
function halden_month( string $ym, int $party ): array {
	$tz    = wp_timezone();
	$first = DateTimeImmutable::createFromFormat( '!Y-m-d', $ym . '-01', $tz );
	if ( ! $first ) {
		return array();
	}
	$last = $first->modify( 'last day of this month' );
	$all  = halden_bookings_between( $first->format( 'Y-m-d' ), $last->format( 'Y-m-d' ) );
	$out  = array();
	for ( $d = $first; $d <= $last; $d = $d->modify( '+1 day' ) ) {
		$date   = $d->format( 'Y-m-d' );
		$reason = halden_date_block_reason( $date );
		if ( $reason ) {
			$out[ $date ] = $reason;
			continue;
		}
		$free         = count( array_filter( halden_day_slots( $date, $party, $all[ $date ] ?? array() ), static fn( $s ) => $s['available'] ) );
		$out[ $date ] = 0 === $free ? 'full' : ( $free <= 3 ? 'limited' : 'open' );
	}
	return $out;
}

/** Atomic per-date lock (works on MySQL and SQLite: add_option fails if the row exists). */
function halden_lock( string $date ): bool {
	$key = 'halden_lock_' . $date;
	for ( $i = 0; $i < 40; $i++ ) {
		if ( add_option( $key, time(), '', false ) ) {
			return true;
		}
		$held = (int) get_option( $key );
		if ( $held && $held < time() - 15 ) { // stale lock
			delete_option( $key );
			continue;
		}
		usleep( 100000 );
	}
	return false;
}

function halden_unlock( string $date ): void {
	delete_option( 'halden_lock_' . $date );
}

/** Short human code, e.g. HLD-7KQ3. */
function halden_booking_code(): string {
	$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	do {
		$code = 'HLD-';
		for ( $i = 0; $i < 4; $i++ ) {
			$code .= $alphabet[ random_int( 0, strlen( $alphabet ) - 1 ) ];
		}
		$exists = get_posts( array( 'post_type' => 'halden_booking', 'meta_key' => '_hb_code', 'meta_value' => $code, 'fields' => 'ids', 'posts_per_page' => 1, 'post_status' => 'any' ) );
	} while ( $exists );
	return $code;
}

/**
 * Create a reservation after re-checking capacity inside the lock.
 *
 * @return array|WP_Error booking data.
 */
function halden_create_booking( array $in, bool $staff = false ) {
	$s      = halden_settings();
	$date   = (string) ( $in['date'] ?? '' );
	$time   = (string) ( $in['time'] ?? '' );
	$party  = (int) ( $in['party'] ?? 0 );
	$name   = trim( sanitize_text_field( $in['name'] ?? '' ) );
	$email  = sanitize_email( $in['email'] ?? '' );
	$phone  = sanitize_text_field( $in['phone'] ?? '' );
	$notes  = sanitize_textarea_field( $in['notes'] ?? '' );
	$occ    = sanitize_text_field( $in['occasion'] ?? '' );
	$source = $staff ? sanitize_key( $in['source'] ?? 'phone' ) : 'web';

	if ( $party < 1 || ( ! $staff && $party > (int) $s['max_party'] ) || $party > 40 ) {
		return new WP_Error( 'halden_party', sprintf( __( 'Online bookings are for 1–%d guests. For larger groups, send a private dining enquiry.', 'halden-core' ), (int) $s['max_party'] ), array( 'status' => 400 ) );
	}
	if ( '' === $name || ( ! $staff && ! is_email( $email ) ) ) {
		return new WP_Error( 'halden_contact', __( 'Please add your name and a valid email address.', 'halden-core' ), array( 'status' => 400 ) );
	}
	if ( ! in_array( $time, halden_slot_times(), true ) ) {
		return new WP_Error( 'halden_time', __( 'Please choose one of the listed times.', 'halden-core' ), array( 'status' => 400 ) );
	}
	$reason = halden_date_block_reason( $date );
	if ( $reason && ! ( $staff && 'out' === $reason ) ) {
		return new WP_Error( 'halden_date', __( 'That date is not available for booking.', 'halden-core' ), array( 'status' => 400 ) );
	}

	if ( ! halden_lock( $date ) ) {
		return new WP_Error( 'halden_busy', __( 'We are busy confirming another table. Please try again in a moment.', 'halden-core' ), array( 'status' => 503 ) );
	}
	try {
		$all   = halden_bookings_between( $date, $date );
		$slots = halden_day_slots( $date, $party, $all[ $date ] ?? array(), ! $staff );
		$slot  = current( array_filter( $slots, static fn( $x ) => $x['time'] === $time ) );
		if ( ! $slot || ! $slot['available'] ) {
			return new WP_Error( 'halden_full', __( 'Sorry — that time was just taken. Please choose another.', 'halden-core' ), array( 'status' => 409, 'slots' => $slots ) );
		}
		$code = halden_booking_code();
		$id   = wp_insert_post(
			array(
				'post_type'   => 'halden_booking',
				'post_status' => 'publish',
				'post_title'  => $name,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$meta = array(
			'_hb_date'     => $date,
			'_hb_time'     => $time,
			'_hb_party'    => $party,
			'_hb_name'     => $name,
			'_hb_email'    => $email,
			'_hb_phone'    => $phone,
			'_hb_notes'    => $notes,
			'_hb_occasion' => $occ,
			'_hb_status'   => 'confirmed',
			'_hb_code'     => $code,
			'_hb_source'   => $source,
			'_hb_seen'     => $staff ? 1 : 0,
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, $k, $v );
		}
	} finally {
		halden_unlock( $date );
	}

	$data = halden_booking_data( (int) $id );
	if ( ! $staff ) {
		halden_booking_emails( $data );
	}
	do_action( 'halden_booking_created', $data );
	return $data;
}

function halden_booking_data( int $id ): array {
	$g = static fn( $k ) => get_post_meta( $id, '_hb_' . $k, true );
	$d = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $g( 'date' ) . ' ' . $g( 'time' ), wp_timezone() );
	return array(
		'id'        => $id,
		'code'      => (string) $g( 'code' ),
		'date'      => (string) $g( 'date' ),
		'time'      => (string) $g( 'time' ),
		'party'     => (int) $g( 'party' ),
		'name'      => (string) $g( 'name' ),
		'email'     => (string) $g( 'email' ),
		'phone'     => (string) $g( 'phone' ),
		'notes'     => (string) $g( 'notes' ),
		'occasion'  => (string) $g( 'occasion' ),
		'status'    => (string) $g( 'status' ),
		'source'    => (string) $g( 'source' ),
		'seen'      => (bool) $g( 'seen' ),
		'when'      => $d ? wp_date( 'l, F j', $d->getTimestamp() ) . ' at ' . halden_time_label( (string) $g( 'time' ) ) : '',
		'startIso'  => $d ? $d->format( 'c' ) : '',
		'endIso'    => $d ? $d->modify( '+' . (int) halden_opt( 'seat_minutes' ) . ' minutes' )->format( 'c' ) : '',
	);
}

/** Confirmation to the guest + notification to the restaurant. */
function halden_booking_emails( array $b ): void {
	$site = get_bloginfo( 'name' );
	$body = sprintf(
		"Dear %s,\n\nYour table for %d is confirmed for %s.\nConfirmation code: %s\n\nWe hold tables for 15 minutes. To change or cancel, reply to this email or call %s.\n\n%s\n%s, %s",
		$b['name'],
		$b['party'],
		$b['when'],
		$b['code'],
		halden_opt( 'phone' ),
		$site,
		halden_opt( 'address' ),
		halden_opt( 'city' )
	);
	wp_mail( $b['email'], sprintf( '%s — table confirmed (%s)', $site, $b['code'] ), $body );
	$to = halden_opt( 'notify_email' ) ? halden_opt( 'notify_email' ) : get_option( 'admin_email' );
	wp_mail( $to, sprintf( 'New booking: %s, %d guests, %s', $b['name'], $b['party'], $b['when'] ), $body . "\n\nNotes: " . $b['notes'] . "\nOccasion: " . $b['occasion'] );
}

/** Guest self-service cancellation (code + email must match). */
function halden_cancel_booking( string $code, string $email ) {
	$ids = get_posts(
		array(
			'post_type'      => 'halden_booking',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array(
				array( 'key' => '_hb_code', 'value' => strtoupper( trim( $code ) ) ),
				array( 'key' => '_hb_email', 'value' => sanitize_email( $email ) ),
			),
		)
	);
	if ( ! $ids ) {
		return new WP_Error( 'halden_nf', __( 'We could not find a booking with that code and email.', 'halden-core' ), array( 'status' => 404 ) );
	}
	update_post_meta( $ids[0], '_hb_status', 'cancelled' );
	update_post_meta( $ids[0], '_hb_seen', 0 );
	return halden_booking_data( (int) $ids[0] );
}
