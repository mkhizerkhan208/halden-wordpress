<?php
/**
 * Structured data: Restaurant (with opening hours, reservations and the menu) for rich results.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_head',
	static function () {
		if ( ! is_front_page() && ! is_page( array( 'menu', 'visit', 'reserve' ) ) ) {
			return;
		}
		$s    = halden_settings();
		$days = array( 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday' );
		$close = gmdate( 'H:i', strtotime( '2000-01-01 ' . $s['last_seating'] ) + (int) $s['seat_minutes'] * 60 );
		$data = array(
			'@context'                  => 'https://schema.org',
			'@type'                     => 'Restaurant',
			'name'                      => get_bloginfo( 'name' ),
			'description'               => get_bloginfo( 'description' ),
			'url'                       => home_url( '/' ),
			'telephone'                 => $s['phone'],
			'email'                     => $s['email'],
			'servesCuisine'             => array( 'New American', 'Seafood', 'Wood-fired' ),
			'priceRange'                => '$$$$',
			'acceptsReservations'       => home_url( '/reserve/' ),
			'menu'                      => home_url( '/menu/' ),
			'address'                   => array(
				'@type'         => 'PostalAddress',
				'streetAddress' => $s['address'],
				'addressLocality' => trim( explode( ',', $s['city'] )[0] ),
				'addressCountry' => 'US',
			),
			'geo'                       => array( '@type' => 'GeoCoordinates', 'latitude' => (float) $s['lat'], 'longitude' => (float) $s['lng'] ),
			'openingHoursSpecification' => array(
				array(
					'@type'     => 'OpeningHoursSpecification',
					'dayOfWeek' => array_values( array_map( static fn( $d ) => $days[ (int) $d ], (array) $s['open_days'] ) ),
					'opens'     => $s['first_seating'],
					'closes'    => $close,
				),
			),
		);
		if ( is_page( 'menu' ) ) {
			$sections = array();
			foreach ( halden_courses() as $c ) {
				$items = halden_dishes( array( 'tax_query' => array( array( 'taxonomy' => 'halden_course', 'field' => 'term_id', 'terms' => $c->term_id ) ) ) );
				$sections[] = array(
					'@type'       => 'MenuSection',
					'name'        => wp_specialchars_decode( $c->name, ENT_QUOTES ),
					'hasMenuItem' => array_map(
						static fn( $d ) => array(
							'@type'       => 'MenuItem',
							'name'        => $d['title'],
							'description' => $d['desc'],
							'offers'      => array( '@type' => 'Offer', 'price' => $d['price'], 'priceCurrency' => 'USD' ),
						),
						$items
					),
				);
			}
			$data['hasMenu'] = array( '@type' => 'Menu', 'hasMenuSection' => $sections );
		}
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
	}
);
