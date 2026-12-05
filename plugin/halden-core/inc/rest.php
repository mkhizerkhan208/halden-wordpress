<?php
/**
 * REST API — namespace halden/v1.
 *
 * Public:  GET menu, GET availability, GET calendar, GET status, POST reservations, POST reservations/cancel, POST enquiries
 * Staff:   GET admin/day, POST admin/bookings, PATCH admin/bookings/{id}, PATCH admin/enquiries/{id}
 */

defined( 'ABSPATH' ) || exit;

add_action( 'rest_api_init', 'halden_register_rest' );

function halden_register_rest(): void {
	$ns    = 'halden/v1';
	$staff = static fn() => current_user_can( 'edit_posts' );
	$date  = array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$' );
	$party = array( 'type' => 'integer', 'minimum' => 1, 'maximum' => 40, 'default' => 2 );

	register_rest_route(
		$ns,
		'/menu',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => array(
				'course' => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_title' ),
				'diet'   => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
			),
			'callback'            => static function ( WP_REST_Request $r ) {
				$tax = array();
				if ( $r['course'] ) {
					$tax[] = array( 'taxonomy' => 'halden_course', 'field' => 'slug', 'terms' => $r['course'] );
				}
				if ( $r['diet'] ) {
					$tax[] = array( 'taxonomy' => 'halden_diet', 'field' => 'slug', 'terms' => array_map( 'sanitize_title', explode( ',', $r['diet'] ) ), 'operator' => 'AND' );
				}
				$courses = array_map( static fn( $t ) => array( 'slug' => $t->slug, 'name' => wp_specialchars_decode( $t->name, ENT_QUOTES ) ), halden_courses() );
				return rest_ensure_response( array( 'courses' => $courses, 'dishes' => halden_dishes( $tax ? array( 'tax_query' => $tax ) : array() ) ) );
			},
		)
	);

	register_rest_route(
		$ns,
		'/availability',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => array( 'date' => $date + array( 'required' => true ), 'party' => $party ),
			'callback'            => static fn( WP_REST_Request $r ) => rest_ensure_response( halden_availability( $r['date'], (int) $r['party'] ) ),
		)
	);

	register_rest_route(
		$ns,
		'/calendar',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => array(
				'month' => array( 'type' => 'string', 'pattern' => '^\d{4}-\d{2}$', 'required' => true ),
				'party' => $party,
			),
			'callback'            => static fn( WP_REST_Request $r ) => rest_ensure_response( array( 'month' => $r['month'], 'days' => halden_month( $r['month'], (int) $r['party'] ) ) ),
		)
	);

	// "Tables tonight" pill for the hero.
	register_rest_route(
		$ns,
		'/status',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function () {
				$now = halden_now();
				for ( $i = 0; $i < 14; $i++ ) {
					$d = $now->modify( "+$i day" )->format( 'Y-m-d' );
					$a = halden_availability( $d, 2 );
					$free = array_values( array_filter( $a['slots'], static fn( $s ) => $s['available'] ) );
					if ( $free ) {
						return rest_ensure_response(
							array(
								'date'  => $d,
								'today' => 0 === $i,
								'times' => array_slice( array_map( static fn( $s ) => $s['label'], $free ), 0, 3 ),
								'label' => ( 0 === $i ? __( 'Tables tonight', 'halden-core' ) : wp_date( 'l', strtotime( $d . ' 12:00' ) ) ) . ' · ' . $free[0]['label'],
							)
						);
					}
				}
				return rest_ensure_response( array( 'date' => '', 'label' => __( 'Join the waitlist', 'halden-core' ) ) );
			},
		)
	);

	register_rest_route(
		$ns,
		'/reservations',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'args'                => array(
				'date'     => $date + array( 'required' => true ),
				'time'     => array( 'type' => 'string', 'required' => true ),
				'party'    => $party + array( 'required' => true ),
				'name'     => array( 'type' => 'string', 'required' => true ),
				'email'    => array( 'type' => 'string', 'required' => true ),
				'phone'    => array( 'type' => 'string' ),
				'occasion' => array( 'type' => 'string' ),
				'notes'    => array( 'type' => 'string' ),
				'website'  => array( 'type' => 'string' ), // honeypot
			),
			'callback'            => static function ( WP_REST_Request $r ) {
				if ( ! empty( $r['website'] ) ) {
					return new WP_Error( 'halden_spam', __( 'Something went wrong.', 'halden-core' ), array( 'status' => 400 ) );
				}
				if ( ! halden_rate_ok( 'book', 6, 10 * MINUTE_IN_SECONDS ) ) {
					return new WP_Error( 'halden_rate', __( 'Too many attempts. Please call us instead.', 'halden-core' ), array( 'status' => 429 ) );
				}
				$res = halden_create_booking( $r->get_params() );
				return is_wp_error( $res ) ? $res : rest_ensure_response( array_diff_key( $res, array_flip( array( 'id', 'seen', 'source' ) ) ) );
			},
		)
	);

	register_rest_route(
		$ns,
		'/reservations/cancel',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'args'                => array(
				'code'  => array( 'type' => 'string', 'required' => true ),
				'email' => array( 'type' => 'string', 'required' => true ),
			),
			'callback'            => static function ( WP_REST_Request $r ) {
				if ( ! halden_rate_ok( 'cancel', 8, 10 * MINUTE_IN_SECONDS ) ) {
					return new WP_Error( 'halden_rate', __( 'Too many attempts.', 'halden-core' ), array( 'status' => 429 ) );
				}
				$res = halden_cancel_booking( (string) $r['code'], (string) $r['email'] );
				return is_wp_error( $res ) ? $res : rest_ensure_response( array( 'code' => $res['code'], 'status' => 'cancelled', 'when' => $res['when'] ) );
			},
		)
	);

	register_rest_route(
		$ns,
		'/enquiries',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => 'halden_rest_enquiry',
		)
	);

	// ---- Staff endpoints (cookie auth + wp_rest nonce).
	register_rest_route(
		$ns,
		'/admin/day',
		array(
			'methods'             => 'GET',
			'permission_callback' => $staff,
			'args'                => array( 'date' => $date + array( 'required' => true ) ),
			'callback'            => static fn( WP_REST_Request $r ) => rest_ensure_response( halden_admin_day( $r['date'] ) ),
		)
	);

	register_rest_route(
		$ns,
		'/admin/bookings',
		array(
			'methods'             => 'POST',
			'permission_callback' => $staff,
			'callback'            => static function ( WP_REST_Request $r ) {
				$res = halden_create_booking( $r->get_params(), true );
				return is_wp_error( $res ) ? $res : rest_ensure_response( $res );
			},
		)
	);

	register_rest_route(
		$ns,
		'/admin/bookings/(?P<id>\d+)',
		array(
			'methods'             => 'PATCH, POST',
			'permission_callback' => $staff,
			'callback'            => static function ( WP_REST_Request $r ) {
				$id = (int) $r['id'];
				if ( 'halden_booking' !== get_post_type( $id ) ) {
					return new WP_Error( 'halden_nf', 'Not found', array( 'status' => 404 ) );
				}
				$status = sanitize_key( (string) $r['status'] );
				if ( $status && isset( halden_booking_statuses()[ $status ] ) ) {
					update_post_meta( $id, '_hb_status', $status );
				}
				update_post_meta( $id, '_hb_seen', 1 );
				return rest_ensure_response( halden_booking_data( $id ) );
			},
		)
	);

	register_rest_route(
		$ns,
		'/admin/enquiries/(?P<id>\d+)',
		array(
			'methods'             => 'PATCH, POST',
			'permission_callback' => $staff,
			'callback'            => static function ( WP_REST_Request $r ) {
				$id     = (int) $r['id'];
				$status = sanitize_key( (string) $r['status'] );
				if ( 'halden_enquiry' !== get_post_type( $id ) || ! isset( halden_enquiry_statuses()[ $status ] ) ) {
					return new WP_Error( 'halden_bad', 'Bad request', array( 'status' => 400 ) );
				}
				update_post_meta( $id, '_he_status', $status );
				return rest_ensure_response( array( 'id' => $id, 'status' => $status ) );
			},
		)
	);
}

/** Private dining enquiry. */
function halden_rest_enquiry( WP_REST_Request $r ) {
	if ( ! empty( $r['website'] ) ) {
		return new WP_Error( 'halden_spam', __( 'Something went wrong.', 'halden-core' ), array( 'status' => 400 ) );
	}
	if ( ! halden_rate_ok( 'enquiry', 4, 10 * MINUTE_IN_SECONDS ) ) {
		return new WP_Error( 'halden_rate', __( 'Too many attempts. Please email us instead.', 'halden-core' ), array( 'status' => 429 ) );
	}
	$name   = sanitize_text_field( (string) $r['name'] );
	$email  = sanitize_email( (string) $r['email'] );
	$guests = (int) $r['guests'];
	if ( ! $name || ! is_email( $email ) ) {
		return new WP_Error( 'halden_contact', __( 'Please add your name and a valid email address.', 'halden-core' ), array( 'status' => 400 ) );
	}
	if ( $guests < 2 || $guests > 200 ) {
		return new WP_Error( 'halden_guests', __( 'Please tell us roughly how many guests (2–200).', 'halden-core' ), array( 'status' => 400 ) );
	}
	$space = sanitize_text_field( (string) $r['space'] );
	if ( ! in_array( $space, array( 'The Chef’s Counter', 'The Cellar Room', 'The Whole Loft' ), true ) ) {
		$space = ''; // only the three real rooms; anything else reads as "Any space"
	}
	$id    = wp_insert_post(
		array(
			'post_type'   => 'halden_enquiry',
			'post_status' => 'publish',
			'post_title'  => sprintf( '%s · %d guests · %s', $name, $guests, $space ? $space : 'Any space' ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	$meta = array(
		'name'    => $name,
		'email'   => $email,
		'phone'   => sanitize_text_field( (string) $r['phone'] ),
		'date'    => preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $r['date'] ) ? (string) $r['date'] : '',
		'guests'  => $guests,
		'space'   => $space,
		'type'    => sanitize_text_field( (string) $r['type'] ),
		'budget'  => sanitize_text_field( (string) $r['budget'] ),
		'message' => sanitize_textarea_field( (string) $r['message'] ),
		'status'  => 'new',
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, '_he_' . $k, $v );
	}
	$to = halden_opt( 'notify_email' ) ? halden_opt( 'notify_email' ) : get_option( 'admin_email' );
	wp_mail( $to, sprintf( 'Private dining enquiry: %s (%d guests)', $name, $guests ), print_r( $meta, true ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	return rest_ensure_response( array( 'ok' => true, 'message' => __( 'Thank you. Our events team will reply within one business day.', 'halden-core' ) ) );
}
