<?php
/**
 * wp-admin: reservations inbox, enquiries, dish editing, dashboard widget.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ) {
		$screen = get_current_screen();
		$ours   = $screen && ( in_array( $screen->post_type, array( 'halden_booking', 'halden_enquiry', 'halden_dish' ), true ) || str_contains( $hook, 'halden' ) || 'index.php' === $hook );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_style( 'halden-admin', HALDEN_CORE_URL . 'assets/admin.css', array(), HALDEN_CORE_VERSION );
		wp_enqueue_script( 'halden-admin', HALDEN_CORE_URL . 'assets/admin.js', array(), HALDEN_CORE_VERSION, true );
		wp_localize_script(
			'halden-admin',
			'HaldenAdmin',
			array(
				'api'      => esc_url_raw( rest_url( 'halden/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'statuses' => halden_booking_statuses(),
				'capacity' => (int) halden_opt( 'capacity' ),
			)
		);
	}
);

/* ---------------------------------------------------------------- menu badge */
add_action(
	'admin_menu',
	static function () {
		global $menu;
		$unseen = halden_unseen_count();
		if ( ! $unseen ) {
			return;
		}
		foreach ( (array) $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=halden_booking' === $item[2] ) {
				$menu[ $i ][0] .= sprintf( ' <span class="awaiting-mod count-%1$d"><span class="pending-count">%1$d</span></span>', $unseen ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);

function halden_unseen_count(): int {
	return count(
		get_posts(
			array(
				'post_type'      => 'halden_booking',
				'posts_per_page' => 99,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array( array( 'key' => '_hb_seen', 'value' => '0' ) ),
			)
		)
	);
}

/* ---------------------------------------------------------------- reservations list (inbox) */
add_filter(
	'manage_halden_booking_posts_columns',
	static fn() => array(
		'cb'          => '<input type="checkbox" />',
		'title'       => __( 'Guest', 'halden-core' ),
		'hb_when'     => __( 'Date & time', 'halden-core' ),
		'hb_party'    => __( 'Party', 'halden-core' ),
		'hb_status'   => __( 'Status', 'halden-core' ),
		'hb_contact'  => __( 'Contact', 'halden-core' ),
		'hb_occasion' => __( 'Occasion & notes', 'halden-core' ),
		'hb_code'     => __( 'Code', 'halden-core' ),
		'date'        => __( 'Received', 'halden-core' ),
	)
);

add_action(
	'manage_halden_booking_posts_custom_column',
	static function ( string $col, int $id ) {
		$b = halden_booking_data( $id );
		switch ( $col ) {
			case 'hb_when':
				$d = DateTimeImmutable::createFromFormat( 'Y-m-d', $b['date'], wp_timezone() );
				printf( '<strong>%s</strong><br><span class="h-muted">%s</span>', esc_html( $d ? wp_date( 'D j M Y', $d->getTimestamp() ) : $b['date'] ), esc_html( halden_time_label( $b['time'] ) ) );
				break;
			case 'hb_party':
				printf( '<span class="h-party">%d</span>', (int) $b['party'] );
				break;
			case 'hb_status':
				printf( '<span class="h-pill h-pill--%1$s">%2$s</span>', esc_attr( $b['status'] ), esc_html( halden_booking_statuses()[ $b['status'] ] ?? $b['status'] ) );
				if ( ! $b['seen'] ) {
					echo ' <span class="h-new">' . esc_html__( 'New', 'halden-core' ) . '</span>';
				}
				break;
			case 'hb_contact':
				printf( '<a href="mailto:%1$s">%1$s</a><br><span class="h-muted">%2$s</span>', esc_attr( $b['email'] ), esc_html( $b['phone'] ) );
				break;
			case 'hb_occasion':
				echo esc_html( trim( $b['occasion'] . ( $b['occasion'] && $b['notes'] ? ' — ' : '' ) . wp_trim_words( $b['notes'], 12 ) ) );
				break;
			case 'hb_code':
				printf( '<code>%s</code><br><span class="h-muted">%s</span>', esc_html( $b['code'] ), esc_html( ucfirst( $b['source'] ) ) );
				break;
		}
	},
	10,
	2
);

add_filter( 'manage_edit-halden_booking_sortable_columns', static fn( $c ) => array_merge( $c, array( 'hb_when' => 'hb_when', 'hb_party' => 'hb_party' ) ) );

/* Status filter links + sorting + "upcoming" default. */
add_filter(
	'views_edit-halden_booking',
	static function ( array $views ): array {
		$base    = admin_url( 'edit.php?post_type=halden_booking' );
		$current = isset( $_GET['hb_status'] ) ? sanitize_key( $_GET['hb_status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$out     = array( 'all' => $views['all'] ?? '' );
		$out['upcoming'] = sprintf( '<a href="%s" class="%s">%s</a>', esc_url( add_query_arg( 'hb_status', 'upcoming', $base ) ), 'upcoming' === $current ? 'current' : '', esc_html__( 'Upcoming', 'halden-core' ) );
		foreach ( halden_booking_statuses() as $k => $label ) {
			$out[ $k ] = sprintf( '<a href="%s" class="%s">%s</a>', esc_url( add_query_arg( 'hb_status', $k, $base ) ), $current === $k ? 'current' : '', esc_html( $label ) );
		}
		return $out;
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( ! is_admin() || ! $q->is_main_query() || 'halden_booking' !== $q->get( 'post_type' ) ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification
		$status = isset( $_GET['hb_status'] ) ? sanitize_key( $_GET['hb_status'] ) : '';
		$meta   = array();
		if ( 'upcoming' === $status ) {
			$meta[] = array( 'key' => '_hb_date', 'value' => halden_now()->format( 'Y-m-d' ), 'compare' => '>=' );
			$meta[] = array( 'key' => '_hb_status', 'value' => halden_active_statuses(), 'compare' => 'IN' );
		} elseif ( $status ) {
			$meta[] = array( 'key' => '_hb_status', 'value' => $status );
		}
		$orderby = $q->get( 'orderby' );
		if ( 'hb_when' === $orderby || 'upcoming' === $status ) {
			$meta['hb_d'] = array( 'key' => '_hb_date', 'compare' => 'EXISTS' );
			$meta['hb_t'] = array( 'key' => '_hb_time', 'compare' => 'EXISTS' );
			$dir          = 'upcoming' === $status && ! $orderby ? 'ASC' : ( strtoupper( (string) $q->get( 'order' ) ) === 'DESC' ? 'DESC' : 'ASC' );
			$q->set( 'orderby', array( 'hb_d' => $dir, 'hb_t' => $dir ) );
		} elseif ( 'hb_party' === $orderby ) {
			$q->set( 'meta_key', '_hb_party' );
			$q->set( 'orderby', 'meta_value_num' );
		}
		if ( $meta ) {
			$q->set( 'meta_query', $meta );
		}
		// phpcs:enable
	}
);

/* Highlight unseen rows. */
add_filter(
	'post_class',
	static function ( array $classes, $class, int $id ): array {
		if ( is_admin() && 'halden_booking' === get_post_type( $id ) && ! get_post_meta( $id, '_hb_seen', true ) ) {
			$classes[] = 'h-unseen';
		}
		return $classes;
	},
	10,
	3
);

/* Bulk actions: confirm / cancel / mark seen. */
add_filter(
	'bulk_actions-edit-halden_booking',
	static function ( array $a ): array {
		unset( $a['edit'] );
		return array_merge( array( 'hb_confirm' => __( 'Mark confirmed', 'halden-core' ), 'hb_cancel' => __( 'Mark cancelled', 'halden-core' ), 'hb_seen' => __( 'Mark as read', 'halden-core' ) ), $a );
	}
);
add_filter(
	'handle_bulk_actions-edit-halden_booking',
	static function ( string $redirect, string $action, array $ids ): string {
		foreach ( $ids as $id ) {
			if ( 'hb_confirm' === $action ) {
				update_post_meta( $id, '_hb_status', 'confirmed' );
			} elseif ( 'hb_cancel' === $action ) {
				update_post_meta( $id, '_hb_status', 'cancelled' );
			}
			if ( in_array( $action, array( 'hb_confirm', 'hb_cancel', 'hb_seen' ), true ) ) {
				update_post_meta( $id, '_hb_seen', 1 );
			}
		}
		return $redirect;
	},
	10,
	3
);

/* Row actions: drop Quick Edit, add "View day". */
add_filter(
	'post_row_actions',
	static function ( array $actions, WP_Post $post ): array {
		if ( 'halden_booking' === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
			$actions['day'] = sprintf( '<a href="%s">%s</a>', esc_url( admin_url( 'admin.php?page=halden-schedule&date=' . get_post_meta( $post->ID, '_hb_date', true ) ) ), esc_html__( 'View day', 'halden-core' ) );
		}
		if ( 'halden_enquiry' === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
		}
		return $actions;
	},
	10,
	2
);

/* ---------------------------------------------------------------- reservation edit screen */
add_action(
	'add_meta_boxes',
	static function () {
		add_meta_box( 'halden_booking_box', __( 'Reservation details', 'halden-core' ), 'halden_booking_box', 'halden_booking', 'normal', 'high' );
		add_meta_box( 'halden_enquiry_box', __( 'Enquiry', 'halden-core' ), 'halden_enquiry_box', 'halden_enquiry', 'normal', 'high' );
		add_meta_box( 'halden_dish_box', __( 'Price, pairing & flags', 'halden-core' ), 'halden_dish_box', 'halden_dish', 'normal', 'high' );
		remove_meta_box( 'slugdiv', array( 'halden_booking', 'halden_enquiry' ), 'normal' );
	}
);

function halden_booking_box( WP_Post $post ): void {
	update_post_meta( $post->ID, '_hb_seen', 1 );
	$b = halden_booking_data( $post->ID );
	wp_nonce_field( 'halden_booking_save', 'halden_booking_nonce' );
	echo '<div class="h-box">';
	$src = array( 'web' => __( 'Booked online', 'halden-core' ), 'phone' => __( 'Booked by phone', 'halden-core' ), 'walk-in' => __( 'Walk-in', 'halden-core' ) );
	$by  = $src[ get_post_meta( $post->ID, '_hb_source', true ) ] ?? $src['web'];
	printf( '<p class="h-box__lead">%s <code>%s</code> · %s</p>', esc_html( $by ), esc_html( $b['code'] ), esc_html( $b['when'] ) );
	echo '<div class="h-grid">';
	$fields = array(
		'date'  => array( __( 'Date', 'halden-core' ), 'date' ),
		'time'  => array( __( 'Time', 'halden-core' ), 'time' ),
		'party' => array( __( 'Party size', 'halden-core' ), 'number' ),
		'name'  => array( __( 'Guest name', 'halden-core' ), 'text' ),
		'email' => array( __( 'Email', 'halden-core' ), 'email' ),
		'phone' => array( __( 'Phone', 'halden-core' ), 'text' ),
		'occasion' => array( __( 'Occasion', 'halden-core' ), 'text' ),
	);
	foreach ( $fields as $k => list( $label, $type ) ) {
		if ( 'time' === $k ) {
			printf( '<label><span>%s</span><select name="hb[time]">', esc_html( $label ) );
			foreach ( halden_slot_times() as $t ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $t ), selected( $b['time'], $t, false ), esc_html( halden_time_label( $t ) ) );
			}
			echo '</select></label>';
			continue;
		}
		printf( '<label><span>%1$s</span><input type="%2$s" name="hb[%3$s]" value="%4$s" %5$s></label>', esc_html( $label ), esc_attr( $type ), esc_attr( $k ), esc_attr( (string) $b[ $k ] ), 'party' === $k ? 'min="1" max="40"' : '' );
	}
	printf( '<label><span>%s</span><select name="hb[status]">', esc_html__( 'Status', 'halden-core' ) );
	foreach ( halden_booking_statuses() as $k => $label ) {
		printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $k ), selected( $b['status'], $k, false ), esc_html( $label ) );
	}
	echo '</select></label></div>';
	printf( '<label class="h-full"><span>%s</span><textarea name="hb[notes]" rows="3">%s</textarea></label>', esc_html__( 'Notes, allergies & requests', 'halden-core' ), esc_textarea( $b['notes'] ) );
	printf( '<p><a class="button" href="%s">%s</a></p>', esc_url( admin_url( 'admin.php?page=halden-schedule&date=' . $b['date'] ) ), esc_html__( 'Open this day in the schedule →', 'halden-core' ) );
	echo '</div>';
}

add_action(
	'save_post_halden_booking',
	static function ( int $id ) {
		if ( ! isset( $_POST['halden_booking_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['halden_booking_nonce'] ) ), 'halden_booking_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$in = isset( $_POST['hb'] ) ? (array) wp_unslash( $_POST['hb'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( isset( $in['date'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/', $in['date'] ) ) {
			update_post_meta( $id, '_hb_date', $in['date'] );
		}
		if ( isset( $in['time'] ) && in_array( $in['time'], halden_slot_times(), true ) ) {
			update_post_meta( $id, '_hb_time', $in['time'] );
		}
		if ( isset( $in['party'] ) ) {
			update_post_meta( $id, '_hb_party', max( 1, min( 40, (int) $in['party'] ) ) );
		}
		if ( isset( $in['status'] ) && isset( halden_booking_statuses()[ $in['status'] ] ) ) {
			update_post_meta( $id, '_hb_status', $in['status'] );
		}
		foreach ( array( 'name', 'phone', 'occasion' ) as $k ) {
			if ( isset( $in[ $k ] ) ) {
				update_post_meta( $id, '_hb_' . $k, sanitize_text_field( $in[ $k ] ) );
			}
		}
		if ( isset( $in['email'] ) ) {
			update_post_meta( $id, '_hb_email', sanitize_email( $in['email'] ) );
		}
		if ( isset( $in['notes'] ) ) {
			update_post_meta( $id, '_hb_notes', sanitize_textarea_field( $in['notes'] ) );
		}
	}
);

/* Keep the title in sync with the details. */
add_filter(
	'wp_insert_post_data',
	static function ( array $data, array $post ): array {
		if ( 'halden_booking' === $data['post_type'] && ! empty( $_POST['hb'] ) && isset( $_POST['halden_booking_nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$in                 = (array) wp_unslash( $_POST['hb'] ); // phpcs:ignore WordPress.Security
			$data['post_title'] = sanitize_text_field( $in['name'] ?? '' );
		}
		return $data;
	},
	10,
	2
);

/* ---------------------------------------------------------------- enquiries */
add_filter(
	'manage_halden_enquiry_posts_columns',
	static fn() => array(
		'cb'        => '<input type="checkbox" />',
		'title'     => __( 'Enquiry', 'halden-core' ),
		'he_date'   => __( 'Event date', 'halden-core' ),
		'he_space'  => __( 'Space', 'halden-core' ),
		'he_budget' => __( 'Budget', 'halden-core' ),
		'he_status' => __( 'Status', 'halden-core' ),
		'date'      => __( 'Received', 'halden-core' ),
	)
);
add_action(
	'manage_halden_enquiry_posts_custom_column',
	static function ( string $col, int $id ) {
		$g = static fn( $k ) => (string) get_post_meta( $id, '_he_' . $k, true );
		switch ( $col ) {
			case 'he_date':
				echo esc_html( $g( 'date' ) ? wp_date( 'D j M Y', strtotime( $g( 'date' ) . ' 12:00' ) ) : '—' );
				printf( '<br><span class="h-muted">%s</span>', esc_html( $g( 'type' ) ) );
				break;
			case 'he_space':
				echo esc_html( $g( 'space' ) ? $g( 'space' ) : '—' );
				printf( '<br><span class="h-muted">%d %s</span>', (int) $g( 'guests' ), esc_html__( 'guests', 'halden-core' ) );
				break;
			case 'he_budget':
				echo esc_html( $g( 'budget' ) ? $g( 'budget' ) : '—' );
				break;
			case 'he_status':
				$st = $g( 'status' ) ? $g( 'status' ) : 'new';
				echo '<select class="h-enq-status" data-id="' . (int) $id . '">';
				foreach ( halden_enquiry_statuses() as $k => $label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $k ), selected( $st, $k, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
		}
	},
	10,
	2
);

function halden_enquiry_box( WP_Post $post ): void {
	$labels = array(
		'name'    => __( 'Name', 'halden-core' ),
		'email'   => __( 'Email', 'halden-core' ),
		'phone'   => __( 'Phone', 'halden-core' ),
		'date'    => __( 'Preferred date', 'halden-core' ),
		'guests'  => __( 'Guests', 'halden-core' ),
		'space'   => __( 'Space', 'halden-core' ),
		'type'    => __( 'Occasion', 'halden-core' ),
		'budget'  => __( 'Budget', 'halden-core' ),
		'message' => __( 'Message', 'halden-core' ),
	);
	echo '<table class="widefat striped h-enq"><tbody>';
	foreach ( $labels as $k => $label ) {
		$v = (string) get_post_meta( $post->ID, '_he_' . $k, true );
		if ( 'email' === $k ) {
			$v = sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $v ) );
		} else {
			$v = nl2br( esc_html( $v ) );
		}
		printf( '<tr><th>%s</th><td>%s</td></tr>', esc_html( $label ), $v ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</tbody></table>';
	$st = (string) get_post_meta( $post->ID, '_he_status', true );
	echo '<p><label>' . esc_html__( 'Status', 'halden-core' ) . ' <select class="h-enq-status" data-id="' . (int) $post->ID . '">';
	foreach ( halden_enquiry_statuses() as $k => $label ) {
		printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $k ), selected( $st ? $st : 'new', $k, false ), esc_html( $label ) );
	}
	echo '</select></label> <span class="h-saved" hidden>' . esc_html__( 'Saved', 'halden-core' ) . '</span></p>';
}

/* ---------------------------------------------------------------- dishes */
function halden_dish_box( WP_Post $post ): void {
	wp_nonce_field( 'halden_dish_save', 'halden_dish_nonce' );
	$g = static fn( $k ) => get_post_meta( $post->ID, '_hd_' . $k, true );
	echo '<div class="h-grid">';
	printf( '<label><span>%s</span><input type="number" step="0.5" min="0" name="hd[price]" value="%s"></label>', esc_html__( 'Price (USD)', 'halden-core' ), esc_attr( (string) $g( 'price' ) ) );
	printf( '<label><span>%s</span><input type="text" name="hd[unit]" value="%s" placeholder="ea · for two · glass"></label>', esc_html__( 'Price unit (optional)', 'halden-core' ), esc_attr( (string) $g( 'unit' ) ) );
	printf( '<label><span>%s</span><input type="text" name="hd[origin]" value="%s" placeholder="Damariscotta River, ME"></label>', esc_html__( 'Sourced from', 'halden-core' ), esc_attr( (string) $g( 'origin' ) ) );
	printf( '<label><span>%s</span><input type="number" min="0" max="12" name="hd[tasting]" value="%s"></label>', esc_html__( 'Tasting-menu course # (0 = not on it)', 'halden-core' ), esc_attr( (string) (int) $g( 'tasting' ) ) );
	printf( '<label class="h-full"><span>%s</span><input type="text" name="hd[pairing]" value="%s" placeholder="2022 Grüner Veltliner, Wachau"></label>', esc_html__( 'Wine pairing', 'halden-core' ), esc_attr( (string) $g( 'pairing' ) ) );
	printf( '<label class="h-check"><input type="checkbox" name="hd[signature]" value="1" %s> %s</label>', checked( (bool) $g( 'signature' ), true, false ), esc_html__( 'Chef’s signature dish', 'halden-core' ) );
	echo '</div><p class="description">' . esc_html__( 'The excerpt is the menu description. The featured image is the floating preview on the Menu page. Course and dietary tags are on the right.', 'halden-core' ) . '</p>';
}

add_action(
	'save_post_halden_dish',
	static function ( int $id ) {
		if ( ! isset( $_POST['halden_dish_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['halden_dish_nonce'] ) ), 'halden_dish_save' ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		$in = isset( $_POST['hd'] ) ? (array) wp_unslash( $_POST['hd'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		update_post_meta( $id, '_hd_price', (float) ( $in['price'] ?? 0 ) );
		update_post_meta( $id, '_hd_unit', sanitize_text_field( $in['unit'] ?? '' ) );
		update_post_meta( $id, '_hd_origin', sanitize_text_field( $in['origin'] ?? '' ) );
		update_post_meta( $id, '_hd_tasting', (int) ( $in['tasting'] ?? 0 ) );
		update_post_meta( $id, '_hd_pairing', sanitize_text_field( $in['pairing'] ?? '' ) );
		update_post_meta( $id, '_hd_signature', ! empty( $in['signature'] ) );
	}
);

add_filter(
	'manage_halden_dish_posts_columns',
	static function ( array $cols ): array {
		$new = array( 'cb' => $cols['cb'], 'hd_thumb' => '', 'title' => __( 'Dish', 'halden-core' ), 'hd_price' => __( 'Price', 'halden-core' ) );
		unset( $cols['cb'], $cols['title'], $cols['date'] );
		return array_merge( $new, $cols, array( 'hd_flags' => __( 'Flags', 'halden-core' ) ) );
	}
);
add_action(
	'manage_halden_dish_posts_custom_column',
	static function ( string $col, int $id ) {
		if ( 'hd_thumb' === $col ) {
			echo get_the_post_thumbnail( $id, array( 56, 56 ), array( 'class' => 'h-thumb' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'hd_price' === $col ) {
			echo esc_html( halden_price( get_post_meta( $id, '_hd_price', true ), (string) get_post_meta( $id, '_hd_unit', true ) ) );
		} elseif ( 'hd_flags' === $col ) {
			if ( get_post_meta( $id, '_hd_signature', true ) ) {
				echo '<span class="h-pill h-pill--seated">' . esc_html__( 'Signature', 'halden-core' ) . '</span> ';
			}
			$t = (int) get_post_meta( $id, '_hd_tasting', true );
			if ( $t ) {
				printf( '<span class="h-pill h-pill--pending">%s %d</span>', esc_html__( 'Tasting', 'halden-core' ), (int) $t );
			}
		}
	},
	10,
	2
);
add_filter( 'manage_edit-halden_dish_sortable_columns', static fn( $c ) => array_merge( $c, array( 'hd_price' => 'hd_price' ) ) );
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ) {
		if ( is_admin() && $q->is_main_query() && 'halden_dish' === $q->get( 'post_type' ) ) {
			if ( 'hd_price' === $q->get( 'orderby' ) ) {
				$q->set( 'meta_key', '_hd_price' );
				$q->set( 'orderby', 'meta_value_num' );
			} elseif ( ! $q->get( 'orderby' ) ) {
				$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
			}
		}
	}
);

/* Course order + dietary abbreviation term fields. */
foreach ( array( 'halden_course' => array( 'halden_order', 'Menu order', 'number' ), 'halden_diet' => array( 'halden_abbr', 'Menu abbreviation (e.g. GF)', 'text' ) ) as $tax => $f ) {
	add_action(
		"{$tax}_add_form_fields",
		static function () use ( $f ) {
			printf( '<div class="form-field"><label for="%1$s">%2$s</label><input type="%3$s" name="%1$s" id="%1$s"></div>', esc_attr( $f[0] ), esc_html( $f[1] ), esc_attr( $f[2] ) );
		}
	);
	add_action(
		"{$tax}_edit_form_fields",
		static function ( WP_Term $term ) use ( $f ) {
			printf( '<tr class="form-field"><th><label for="%1$s">%2$s</label></th><td><input type="%3$s" name="%1$s" id="%1$s" value="%4$s"></td></tr>', esc_attr( $f[0] ), esc_html( $f[1] ), esc_attr( $f[2] ), esc_attr( (string) get_term_meta( $term->term_id, $f[0], true ) ) );
		}
	);
	$save = static function ( int $term_id ) use ( $f ) {
		if ( isset( $_POST[ $f[0] ] ) && current_user_can( 'manage_categories' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- core verifies the term form nonce.
			update_term_meta( $term_id, $f[0], sanitize_text_field( wp_unslash( $_POST[ $f[0] ] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	};
	add_action( "created_{$tax}", $save );
	add_action( "edited_{$tax}", $save );
}

/* ---------------------------------------------------------------- dashboard widget */
add_action(
	'wp_dashboard_setup',
	static function () {
		wp_add_dashboard_widget( 'halden_tonight', __( 'Halden — tonight', 'halden-core' ), 'halden_dashboard_widget' );
	}
);

function halden_dashboard_widget(): void {
	$today = halden_now()->format( 'Y-m-d' );
	$day   = halden_admin_day( $today );
	$cap   = (int) halden_opt( 'capacity' );
	echo '<div class="h-dash">';
	if ( ! $day['open'] ) {
		echo '<p class="h-dash__closed">' . esc_html__( 'Closed tonight.', 'halden-core' ) . '</p>';
	}
	printf(
		'<div class="h-dash__stats"><div><b>%d</b><span>%s</span></div><div><b>%d</b><span>%s</span></div><div><b>%d%%</b><span>%s</span></div><div><b>%d</b><span>%s</span></div></div>',
		(int) $day['covers'],
		esc_html__( 'covers booked', 'halden-core' ),
		count( $day['bookings'] ),
		esc_html__( 'tables', 'halden-core' ),
		$cap ? (int) round( $day['peak'] / $cap * 100 ) : 0,
		esc_html__( 'peak occupancy', 'halden-core' ),
		(int) halden_unseen_count(),
		esc_html__( 'new in inbox', 'halden-core' )
	);
	if ( $day['bookings'] ) {
		echo '<ul class="h-dash__list">';
		foreach ( array_slice( $day['bookings'], 0, 6 ) as $b ) {
			printf( '<li><span>%s</span><b>%s</b><em>%d</em><span class="h-pill h-pill--%s">%s</span></li>', esc_html( halden_time_label( $b['time'] ) ), esc_html( $b['name'] ), (int) $b['party'], esc_attr( $b['status'] ), esc_html( halden_booking_statuses()[ $b['status'] ] ?? '' ) );
		}
		echo '</ul>';
	}
	printf( '<p><a class="button button-primary" href="%s">%s</a> <a class="button" href="%s">%s</a></p>', esc_url( admin_url( 'admin.php?page=halden-schedule' ) ), esc_html__( 'Open schedule', 'halden-core' ), esc_url( admin_url( 'edit.php?post_type=halden_booking&hb_status=upcoming' ) ), esc_html__( 'Upcoming reservations', 'halden-core' ) );
	echo '</div>';
}

/* The whole menu fits on one screen in wp-admin. */
add_filter( 'edit_halden_dish_per_page', static fn( $n ) => max( (int) $n, 60 ) );
