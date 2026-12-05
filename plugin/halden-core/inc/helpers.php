<?php
/**
 * Shared helpers: settings, formatting, dietary labels.
 */

defined( 'ABSPATH' ) || exit;

/** Default restaurant settings (Settings → Halden overrides these). */
function halden_defaults(): array {
	return array(
		'capacity'      => 36,        // covers that can be seated at the same time
		'pacing'        => 14,        // max covers arriving in one slot (kitchen pacing)
		'seat_minutes'  => 120,       // how long a table is held
		'interval'      => 30,        // minutes between seatings
		'first_seating' => '17:30',
		'last_seating'  => '21:30',
		'open_days'     => array( 0, 3, 4, 5, 6 ), // 0 = Sunday … 6 = Saturday
		'max_party'     => 8,
		'window_days'   => 60,
		'lead_minutes'  => 120,
		'closed_dates'  => '',
		'phone'         => '+1 (207) 555-0148',
		'email'         => 'table@halden.example',
		'address'       => '14 Wharf Lane',
		'city'          => 'Port Wren, Maine 04870',
		'lat'           => 43.8507,
		'lng'           => -69.6281,
		'notify_email'  => '',
	);
}

function halden_settings(): array {
	$saved = get_option( 'halden_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), halden_defaults() );
}

function halden_opt( string $key ) {
	$s = halden_settings();
	return $s[ $key ] ?? null;
}

/** Price as "$46" or "$6 ea". */
function halden_price( $price, string $unit = '' ): string {
	if ( '' === $price || null === $price ) {
		return '';
	}
	if ( ! is_numeric( $price ) ) {
		return esc_html( (string) $price );
	}
	$p = (float) $price;
	$s = '$' . ( floor( $p ) == $p ? number_format( $p ) : number_format( $p, 2 ) );
	return $unit ? $s . ' ' . $unit : $s;
}

/** Dietary tag → short code shown on the menu. */
function halden_diet_abbr( WP_Term $term ): string {
	$abbr = (string) get_term_meta( $term->term_id, 'halden_abbr', true );
	return $abbr ? $abbr : strtoupper( substr( $term->slug, 0, 2 ) );
}

/** 24h "19:30" → "7:30 pm". */
function halden_time_label( string $hm ): string {
	$t = DateTime::createFromFormat( 'H:i', $hm, wp_timezone() );
	return $t ? strtolower( $t->format( 'g:i a' ) ) : $hm;
}

/** Restaurant "now" in its own timezone. */
function halden_now(): DateTimeImmutable {
	return new DateTimeImmutable( 'now', wp_timezone() );
}

/** Day names for the hours list. */
function halden_day_names(): array {
	return array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
}

/** Human opening hours, e.g. [ 'Wednesday – Sunday' => '5:30 pm – 11:30 pm', 'Monday – Tuesday' => 'Closed' ]. */
function halden_hours_rows(): array {
	$s     = halden_settings();
	$open  = array_map( 'intval', (array) $s['open_days'] );
	$close = gmdate( 'H:i', strtotime( '2000-01-01 ' . $s['last_seating'] ) + (int) $s['seat_minutes'] * 60 );
	$label = halden_time_label( $s['first_seating'] ) . ' – ' . halden_time_label( $close );
	$names = halden_day_names();
	// Week starting Monday, grouped into consecutive runs.
	$order = array( 1, 2, 3, 4, 5, 6, 0 );
	$rows  = array();
	$run   = array();
	$state = null;
	foreach ( $order as $d ) {
		$is = in_array( $d, $open, true );
		if ( null !== $state && $is !== $state ) {
			$rows[] = array( $run, $state );
			$run    = array();
		}
		$run[] = $d;
		$state = $is;
	}
	$rows[] = array( $run, $state );
	$out = array();
	foreach ( $rows as list( $days, $is ) ) {
		$k         = count( $days ) > 1 ? $names[ $days[0] ] . ' – ' . $names[ end( $days ) ] : $names[ $days[0] ];
		$out[ $k ] = $is ? $label : __( 'Closed', 'halden-core' );
	}
	return $out;
}

/** Status labels for reservations. */
function halden_booking_statuses(): array {
	return array(
		'confirmed' => __( 'Confirmed', 'halden-core' ),
		'pending'   => __( 'Pending', 'halden-core' ),
		'seated'    => __( 'Seated', 'halden-core' ),
		'completed' => __( 'Completed', 'halden-core' ),
		'cancelled' => __( 'Cancelled', 'halden-core' ),
		'no-show'   => __( 'No-show', 'halden-core' ),
	);
}

/** Statuses that hold a table. */
function halden_active_statuses(): array {
	return array( 'confirmed', 'pending', 'seated' );
}

function halden_enquiry_statuses(): array {
	return array(
		'new'     => __( 'New', 'halden-core' ),
		'replied' => __( 'Replied', 'halden-core' ),
		'booked'  => __( 'Booked', 'halden-core' ),
		'closed'  => __( 'Closed', 'halden-core' ),
	);
}

/** Simple per-IP rate limit. Returns true when the action is allowed. */
function halden_rate_ok( string $bucket, int $max, int $seconds ): bool {
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'na';
	$key = 'halden_rl_' . $bucket . '_' . md5( $ip );
	$n   = (int) get_transient( $key );
	if ( $n >= $max ) {
		return false;
	}
	set_transient( $key, $n + 1, $seconds );
	return true;
}

/** Theme image URL, for demo defaults. */
function halden_theme_img( string $file ): string {
	return get_theme_file_uri( 'assets/img/' . $file );
}
