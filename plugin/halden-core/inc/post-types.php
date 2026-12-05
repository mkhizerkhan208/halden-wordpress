<?php
/**
 * Content model: dishes (menu), courses, dietary tags, reservations and event enquiries.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'halden_register_post_types' );

function halden_register_post_types(): void {
	// Menu items.
	register_post_type(
		'halden_dish',
		array(
			'labels'        => array(
				'name'          => __( 'Menu', 'halden-core' ),
				'singular_name' => __( 'Dish', 'halden-core' ),
				'add_new_item'  => __( 'Add dish', 'halden-core' ),
				'edit_item'     => __( 'Edit dish', 'halden-core' ),
				'all_items'     => __( 'All dishes', 'halden-core' ),
				'menu_name'     => __( 'Menu', 'halden-core' ),
				'search_items'  => __( 'Search dishes', 'halden-core' ),
				'not_found'     => __( 'No dishes yet.', 'halden-core' ),
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_rest'  => true,
			'menu_position' => 21,
			'menu_icon'     => 'dashicons-carrot',
			'supports'      => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
			'hierarchical'  => false,
		)
	);

	register_taxonomy(
		'halden_course',
		'halden_dish',
		array(
			'labels'            => array(
				'name'          => __( 'Courses', 'halden-core' ),
				'singular_name' => __( 'Course', 'halden-core' ),
				'add_new_item'  => __( 'Add course', 'halden-core' ),
			),
			'hierarchical'      => true,
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
		)
	);

	register_taxonomy(
		'halden_diet',
		'halden_dish',
		array(
			'labels'            => array(
				'name'          => __( 'Dietary tags', 'halden-core' ),
				'singular_name' => __( 'Dietary tag', 'halden-core' ),
				'add_new_item'  => __( 'Add dietary tag', 'halden-core' ),
			),
			'hierarchical'      => false,
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
		)
	);

	// Reservations (private).
	register_post_type(
		'halden_booking',
		array(
			'labels'          => array(
				'name'          => __( 'Reservations', 'halden-core' ),
				'singular_name' => __( 'Reservation', 'halden-core' ),
				'edit_item'     => __( 'Reservation', 'halden-core' ),
				'all_items'     => __( 'Inbox', 'halden-core' ),
				'search_items'  => __( 'Search reservations', 'halden-core' ),
				'not_found'     => __( 'No reservations yet.', 'halden-core' ),
				'menu_name'     => __( 'Reservations', 'halden-core' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => false,
			'menu_position'   => 20,
			'menu_icon'       => 'dashicons-calendar-alt',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);

	// Private-event enquiries (private).
	register_post_type(
		'halden_enquiry',
		array(
			'labels'        => array(
				'name'          => __( 'Event enquiries', 'halden-core' ),
				'singular_name' => __( 'Event enquiry', 'halden-core' ),
				'edit_item'     => __( 'Event enquiry', 'halden-core' ),
				'all_items'     => __( 'Event enquiries', 'halden-core' ),
				'not_found'     => __( 'No enquiries yet.', 'halden-core' ),
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_menu'  => 'edit.php?post_type=halden_booking',
			'show_in_rest'  => false,
			'supports'      => array( 'title' ),
			'capabilities'  => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'  => true,
		)
	);

	// Dish meta, exposed to REST so it is editable from the block editor and the API.
	$dish_meta = array(
		'_hd_price'     => array( 'type' => 'number', 'default' => 0 ),
		'_hd_unit'      => array( 'type' => 'string', 'default' => '' ),
		'_hd_signature' => array( 'type' => 'boolean', 'default' => false ),
		'_hd_tasting'   => array( 'type' => 'integer', 'default' => 0 ),
		'_hd_pairing'   => array( 'type' => 'string', 'default' => '' ),
		'_hd_origin'    => array( 'type' => 'string', 'default' => '' ),
	);
	foreach ( $dish_meta as $key => $def ) {
		register_post_meta(
			'halden_dish',
			$key,
			array(
				'type'          => $def['type'],
				'single'        => true,
				'default'       => $def['default'],
				'show_in_rest'  => true,
				'auth_callback' => static fn() => current_user_can( 'edit_posts' ),
			)
		);
	}
	register_term_meta( 'halden_diet', 'halden_abbr', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true ) );
	register_term_meta( 'halden_course', 'halden_order', array( 'type' => 'integer', 'single' => true, 'show_in_rest' => true ) );
}

/** Courses in menu order. */
function halden_courses(): array {
	$terms = get_terms( array( 'taxonomy' => 'halden_course', 'hide_empty' => true ) );
	if ( is_wp_error( $terms ) ) {
		return array();
	}
	usort( $terms, static fn( $a, $b ) => (int) get_term_meta( $a->term_id, 'halden_order', true ) <=> (int) get_term_meta( $b->term_id, 'halden_order', true ) );
	return $terms;
}

/** A dish as a plain array (shared by blocks and REST). */
function halden_dish_data( WP_Post $p ): array {
	$diet   = get_the_terms( $p, 'halden_diet' );
	$course = get_the_terms( $p, 'halden_course' );
	$thumb  = get_post_thumbnail_id( $p );
	return array(
		'id'        => $p->ID,
		'title'     => get_the_title( $p ),
		'desc'      => wp_strip_all_tags( $p->post_excerpt ),
		'price'     => (float) get_post_meta( $p->ID, '_hd_price', true ),
		'priceText' => halden_price( get_post_meta( $p->ID, '_hd_price', true ), (string) get_post_meta( $p->ID, '_hd_unit', true ) ),
		'signature' => (bool) get_post_meta( $p->ID, '_hd_signature', true ),
		'tasting'   => (int) get_post_meta( $p->ID, '_hd_tasting', true ),
		'pairing'   => (string) get_post_meta( $p->ID, '_hd_pairing', true ),
		'origin'    => (string) get_post_meta( $p->ID, '_hd_origin', true ),
		'course'    => $course && ! is_wp_error( $course ) ? $course[0]->slug : '',
		'diet'      => $diet && ! is_wp_error( $diet ) ? array_map( static fn( $t ) => array( 'slug' => $t->slug, 'name' => wp_specialchars_decode( $t->name, ENT_QUOTES ), 'abbr' => halden_diet_abbr( $t ) ), $diet ) : array(),
		'image'     => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'large' ) : '',
		'imageSm'   => $thumb ? (string) wp_get_attachment_image_url( $thumb, 'medium_large' ) : '',
		'alt'       => $thumb ? (string) get_post_meta( $thumb, '_wp_attachment_image_alt', true ) : '',
	);
}

function halden_dishes( array $args = array() ): array {
	$q = get_posts(
		array_merge(
			array(
				'post_type'      => 'halden_dish',
				'posts_per_page' => 200,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'no_found_rows'  => true,
			),
			$args
		)
	);
	return array_map( 'halden_dish_data', $q );
}
