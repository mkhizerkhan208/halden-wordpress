<?php
/**
 * Demo content importer (Playground blueprint and Reservations → Settings).
 * Everything is fictional. Photographs are from Unsplash (Unsplash License) and ship with the theme.
 */

defined( 'ABSPATH' ) || exit;

/** Import a theme image into the media library once; returns the attachment ID. */
function halden_seed_image( string $file, string $alt ): int {
	$map = (array) get_option( 'halden_demo_media', array() );
	if ( isset( $map[ $file ] ) && get_post( $map[ $file ] ) ) {
		return (int) $map[ $file ];
	}
	$path = get_theme_file_path( 'assets/img/' . $file );
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$upload = wp_upload_bits( 'halden-' . $file, null, file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment(
		array(
			'post_mime_type' => wp_check_filetype( $upload['file'] )['type'] ?: 'image/jpeg',
			'post_title'     => $alt,
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	$map[ $file ] = $id;
	update_option( 'halden_demo_media', $map, false );
	return (int) $id;
}

function halden_seed_term( string $name, string $tax, array $meta = array(), string $desc = '' ): int {
	$t = term_exists( $name, $tax );
	if ( ! $t ) {
		$t = wp_insert_term( $name, $tax, array( 'description' => $desc ) );
	}
	$id = is_wp_error( $t ) ? 0 : (int) ( is_array( $t ) ? $t['term_id'] : $t );
	foreach ( $meta as $k => $v ) {
		update_term_meta( $id, $k, $v );
	}
	return $id;
}

function halden_seed_post( array $args ): int {
	$existing = get_page_by_path( $args['post_name'], OBJECT, $args['post_type'] );
	if ( $existing ) {
		return (int) $existing->ID;
	}
	$args['post_status'] = 'publish';
	$id                  = wp_insert_post( $args );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_halden_demo', 1 );
	}
	return is_wp_error( $id ) ? 0 : (int) $id;
}

/** Only the sizes the theme uses, so the import is quick (WordPress Playground included). */
function halden_seed_sizes( array $sizes ): array {
	return array_intersect_key( $sizes, array_flip( array( 'medium', 'medium_large', 'large' ) ) );
}

function halden_seed_demo(): void {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 900 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
	update_option( 'timezone_string', 'America/New_York' );
	add_filter( 'intermediate_image_sizes_advanced', 'halden_seed_sizes' );

	$alts = array(
		'hero-pour.webp'        => 'A chef spooning sauce over a plated dish in low light',
		'hearth-fire.webp'      => 'Flames rising through a charcoal grill',
		'room-round.webp'       => 'A dimly lit dining room with set tables',
		'room-dark.webp'        => 'Timber-lined dining room with candlelit tables',
		'plating-hands.webp'    => 'A chef’s hands placing herbs on a small plated course with tweezers',
		'plating-tweezers.webp' => 'A chef garnishing a small dish at the counter',
		'plating-tattoo.webp'   => 'Chefs plating small courses on the pass',
		'pass-plates.webp'      => 'A cook finishing a plated dish in the kitchen',
		'fire-chef.webp'        => 'A cook tending a wood fire in a steel smoker',
		'oven-fire.webp'        => 'Logs burning inside a brick oven',
		'grill-smoke.webp'      => 'Meat cooking on a grill over open flame and smoke',
		'coals.webp'            => 'Burning firewood glowing in a fire pit',
		'herbs.webp'            => 'A wooden bowl of fresh herbs on a table',
		'wine-pour.webp'        => 'Red wine being poured into a glass',
		'long-table.webp'       => 'A long table set for a dinner party with flowers and candles',
		'table-glow.webp'       => 'A long table set with plates and candles',
		'candles.webp'          => 'A candle glowing on a table at night',
		'oysters-ice.webp'      => 'Fresh oysters on crushed ice with lemon wedges',
		'oyster-single.webp'    => 'A single oyster shell on a dark surface',
		'razor-clams.webp'      => 'Razor clams with orange sauce and microgreens on a white plate',
		'dish-small.webp'       => 'A small plated course on a dark ceramic dish beside a glass of wine',
		'bread.webp'            => 'Hands holding a freshly baked loaf of sourdough',
		'mussels.webp'          => 'Cooked mussels arranged in a circle on a plate',
		'mushrooms.webp'        => 'A cluster of brown mushrooms on a black background',
		'dish-sauce-jug.webp'   => 'Sauce being poured from a small jug over a plated dish',
		'dish-swoosh.webp'      => 'A plated dish with a dark sauce swoosh on a white plate',
		'dish-black-bowl.webp'  => 'A cooked dish served on a black round plate',
		'dish-bowl-dark.webp'   => 'A colourful dish in a white bowl in low light, a glass of white wine behind',
		'dish-halibut.webp'     => 'A white plate topped with fish and vegetables',
		'dish-hake.webp'        => 'A plated fish course',
		'ribeye.webp'           => 'Grilled meat on a black pan',
		'dish-dark-plate.webp'  => 'A plate of food on a table beside a glass of wine',
		'dish-dim.webp'         => 'A fine-dining dish with wine in dim light',
		'choc.webp'             => 'A chocolate cake with strawberry and berries on a white plate',
		'custard.webp'          => 'A caramel custard with a caramel shard in a white bowl',
		'pistachio.webp'        => 'A green dessert with edible flowers and gold dust',
		'dessert-bowl.webp'     => 'Ice cream with nuts and an orange crisp in a ceramic bowl',
		'oldfashioned.webp'     => 'A bartender pouring amber liquid into a glass with ice',
		'cocktail-red.webp'     => 'A dark cocktail with a cherry in a stemmed glass',
		'zero-proof.webp'       => 'Three colourful drinks on a dark reflective surface',
	);
	$img = array();
	foreach ( $alts as $file => $alt ) {
		$img[ $file ] = halden_seed_image( $file, $alt );
	}

	// Dietary tags.
	$diet = array(
		'Vegetarian'    => 'V',
		'Vegan'         => 'VG',
		'Gluten-free'   => 'GF',
		'Dairy-free'    => 'DF',
		'Contains nuts' => 'N',
		'Shellfish'     => 'SF',
	);
	$diet_ids = array();
	foreach ( $diet as $name => $abbr ) {
		$diet_ids[ $abbr ] = halden_seed_term( $name, 'halden_diet', array( 'halden_abbr' => $abbr ) );
	}

	// Courses.
	$courses = array(
		'Raw & Cured'    => array( 1, 'From the cold water, barely touched.' ),
		'From the Hearth' => array( 2, 'Cooked over the oak fire in the middle of the room.' ),
		'Garden'         => array( 3, 'From Two Coves Farm, ten miles inland.' ),
		'Mains'          => array( 4, 'To share, or not. Cooked to order.' ),
		'Sweet'          => array( 5, 'Pastry by Ines Duarte.' ),
		'Bar'            => array( 6, 'Cocktails, and a zero-proof list we are proud of.' ),
	);
	$course_ids = array();
	foreach ( $courses as $name => list( $order, $desc ) ) {
		$course_ids[ $name ] = halden_seed_term( $name, 'halden_course', array( 'halden_order' => $order ), $desc );
	}

	// title, course, description, price, unit, image, diet, signature, tasting, pairing, origin
	$dishes = array(
		array( 'Port Wren oysters', 'Raw & Cured', 'Half a dozen, cucumber mignonette, smoked kelp.', 24, 'half dozen', 'oysters-ice.webp', array( 'GF', 'DF', 'SF' ), false, 0, '', 'Damariscotta River, ME' ),
		array( 'Embered oyster', 'Raw & Cured', 'Roasted in the shell over oak, seaweed brown butter.', 6, 'ea', 'oyster-single.webp', array( 'GF', 'SF' ), true, 1, 'NV Grower Champagne, Vallée de la Marne', 'Damariscotta River, ME' ),
		array( 'Razor clams', 'Raw & Cured', 'Sea buckthorn, nasturtium, cured egg yolk.', 22, '', 'razor-clams.webp', array( 'GF', 'DF', 'SF' ), false, 2, '2023 Muscadet Sèvre et Maine sur lie', 'Casco Bay, ME' ),
		array( 'Cured halibut', 'Raw & Cured', 'Burnt cucumber, horseradish whey, dill oil.', 21, '', 'dish-small.webp', array( 'GF' ), false, 0, '', 'Day boat, Port Wren' ),
		array( 'Hearth bread', 'From the Hearth', 'Sourdough baked in the embers, cultured butter, whey caramel.', 9, '', 'bread.webp', array( 'V' ), false, 3, '2022 Grüner Veltliner, Kamptal', 'Heritage wheat, Aroostook County' ),
		array( 'Mussels, cider & lardo', 'From the Hearth', 'Mussels opened over the fire in dry cider, smoked lardo, grilled bread.', 21, '', 'mussels.webp', array( 'DF', 'SF' ), false, 0, '', 'Pemaquid, ME' ),
		array( 'Coal-roasted mushrooms', 'From the Hearth', 'Hen of the woods, confit egg yolk, pine salt.', 18, '', 'mushrooms.webp', array( 'V', 'GF' ), false, 0, '', 'Foraged, Lincoln County' ),
		array( 'Scallop, brown butter, smoke', 'From the Hearth', 'Diver scallops seared over oak, beurre blanc with brown butter, lovage oil.', 32, '', 'dish-sauce-jug.webp', array( 'GF', 'SF' ), true, 4, '2021 Chablis 1er Cru, Montée de Tonnerre', 'Hand-dived, Damariscotta' ),
		array( 'Beetroot in its own juice', 'Garden', 'Goat curd, sorrel, toasted buckwheat.', 17, '', 'dish-swoosh.webp', array( 'V', 'GF' ), false, 0, '', 'Two Coves Farm' ),
		array( 'Charred carrots', 'Garden', 'Black garlic, carrot-top salsa verde, hazelnut.', 16, '', 'dish-black-bowl.webp', array( 'VG', 'GF', 'DF', 'N' ), false, 0, '', 'Two Coves Farm' ),
		array( 'Late tomatoes', 'Garden', 'Smoked tomato water, lovage, rye crumb.', 16, '', 'dish-bowl-dark.webp', array( 'VG', 'DF' ), false, 0, '', 'Two Coves Farm' ),
		array( 'Halibut, mussel butter', 'Mains', 'Line-caught halibut, sea herbs, mussel butter sauce.', 48, '', 'dish-halibut.webp', array( 'GF', 'SF' ), false, 5, '2020 Saint-Aubin, Burgundy', 'Day boat, Port Wren' ),
		array( 'Hake over oak', 'Mains', 'Saffron, fennel, smoked potato.', 42, '', 'dish-hake.webp', array( 'GF' ), false, 0, '', 'Gulf of Maine' ),
		array( 'Dry-aged ribeye', 'Mains', '45-day dry-aged, bone marrow, charred onion, ember jus.', 136, 'for two', 'ribeye.webp', array( 'GF', 'DF' ), true, 0, '', 'North Star Farm, Waldoboro' ),
		array( 'Duck, cherry, beet', 'Mains', 'Aged duck roasted on the bone, sour cherry, beet.', 52, '', 'dish-dark-plate.webp', array( 'GF', 'DF' ), false, 6, '2019 Pinot Noir, Willamette Valley', 'Hidden Brook Farm' ),
		array( 'Lamb, smoked yoghurt', 'Mains', 'Lamb loin cooked over vine cuttings, smoked yoghurt, charred greens.', 54, '', 'dish-dim.webp', array( 'GF' ), false, 0, '', 'Seal Cove, ME' ),
		array( 'Dark chocolate, cherry', 'Sweet', '70% chocolate fondant, cherry, crème fraîche.', 16, '', 'choc.webp', array( 'V' ), false, 0, '', '' ),
		array( 'Burnt honey custard', 'Sweet', 'Caramel tuile, flaked sea salt.', 15, '', 'custard.webp', array( 'V', 'GF' ), false, 7, '2017 Sauternes, half glass', 'Wildflower honey, Union' ),
		array( 'Pistachio & elderflower', 'Sweet', 'Pistachio sponge, elderflower cream, white chocolate.', 17, '', 'pistachio.webp', array( 'V', 'N' ), true, 0, '', '' ),
		array( 'Brown-butter ice cream', 'Sweet', 'Sour apple, oat crumble, cider caramel.', 14, '', 'dessert-bowl.webp', array( 'V' ), false, 8, 'Ice cider, Northeast Kingdom', '' ),
		array( 'Smoked Old Fashioned', 'Bar', 'Rye, maple, oak smoke, orange.', 19, '', 'oldfashioned.webp', array( 'VG', 'GF', 'DF' ), false, 0, '', '' ),
		array( 'The Wharf Manhattan', 'Bar', 'Bourbon, sweet vermouth, salt-cured cherry.', 18, '', 'cocktail-red.webp', array( 'VG', 'DF' ), false, 0, '', '' ),
		array( 'Sea buckthorn spritz', 'Bar', 'Zero-proof: sea buckthorn, thyme, tonic.', 12, '', 'zero-proof.webp', array( 'VG', 'GF', 'DF' ), false, 0, '', '' ),
	);
	foreach ( $dishes as $order => $d ) {
		list( $title, $course, $desc, $price, $unit, $image, $tags, $sig, $tasting, $pairing, $origin ) = $d;
		$id = halden_seed_post(
			array(
				'post_type'    => 'halden_dish',
				'post_title'   => $title,
				'post_name'    => sanitize_title( $title ),
				'post_excerpt' => $desc,
				'menu_order'   => $order,
			)
		);
		if ( ! $id ) {
			continue;
		}
		if ( ! empty( $img[ $image ] ) ) {
			set_post_thumbnail( $id, $img[ $image ] );
		}
		wp_set_object_terms( $id, array( $course_ids[ $course ] ), 'halden_course' );
		wp_set_object_terms( $id, array_map( static fn( $t ) => $diet_ids[ $t ], $tags ), 'halden_diet' );
		update_post_meta( $id, '_hd_price', $price );
		update_post_meta( $id, '_hd_unit', $unit );
		update_post_meta( $id, '_hd_signature', $sig );
		update_post_meta( $id, '_hd_tasting', $tasting );
		update_post_meta( $id, '_hd_pairing', $pairing );
		update_post_meta( $id, '_hd_origin', $origin );
	}

	// Pages.
	$home    = halden_seed_post( array( 'post_type' => 'page', 'post_title' => 'Home', 'post_name' => 'home', 'post_content' => '' ) );
	$journal = halden_seed_post( array( 'post_type' => 'page', 'post_title' => 'Journal', 'post_name' => 'journal', 'post_content' => '' ) );
	$pages   = array(
		'menu'          => array( 'Menu', 'halden/menu-page' ),
		'reserve'       => array( 'Reserve', 'halden/reserve-page' ),
		'story'         => array( 'Our Story', 'halden/story-page' ),
		'private-dining' => array( 'Private Dining', 'halden/events-page' ),
		'gallery'       => array( 'Gallery', 'halden/gallery-page' ),
		'visit'         => array( 'Visit', 'halden/visit-page' ),
	);
	foreach ( $pages as $slug => list( $title, $pattern ) ) {
		$pid = halden_seed_post( array( 'post_type' => 'page', 'post_title' => $title, 'post_name' => $slug, 'post_content' => '<!-- wp:pattern {"slug":"' . $pattern . '"} /-->' ) );
		if ( $pid ) {
			update_post_meta( $pid, '_wp_page_template', 'page-wide' );
		}
	}

	// Journal.
	$posts = array(
		array( 'Why we cook everything over one fire', 'coals.webp', 'Kitchen', 'There is no gas line at Halden. Every dish passes over, beside or under the oak hearth — here is why we chose the hard way.' ),
		array( 'Dawn on the Damariscotta with our oyster farmer', 'oysters-ice.webp', 'Producers', 'Low tide, four degrees and a flask of coffee: a morning on the river with the family that has grown our oysters since the day we opened.' ),
		array( 'Writing the Hearth Menu: eight courses, three hours', 'pass-plates.webp', 'Menu', 'How a tasting menu comes together — what we learn from the boats on Monday, the farm on Tuesday, and the first service on Wednesday.' ),
	);
	$inline = array( 'fire-chef.webp', 'oyster-single.webp', 'plating-hands.webp' );
	foreach ( $posts as $k => $p ) {
		$in_id  = (int) ( $img[ $inline[ $k ] ] ?? 0 );
		$figure = $in_id ? '<!-- wp:image {"id":' . $in_id . ',"sizeSlug":"large","align":"wide"} --><figure class="wp-block-image alignwide size-large">' . wp_get_attachment_image( $in_id, 'large', false, array( 'class' => 'wp-image-' . $in_id ) ) . '<figcaption class="wp-element-caption">' . esc_html( $alts[ $inline[ $k ] ] ) . '</figcaption></figure><!-- /wp:image -->' : '';
		$pid    = halden_seed_post(
			array(
				'post_type'    => 'post',
				'post_title'   => $p[0],
				'post_name'    => sanitize_title( $p[0] ),
				'post_excerpt' => $p[3],
				'post_content' => '<!-- wp:paragraph {"className":"h-lede"} --><p class="h-lede">' . esc_html( $p[3] ) . '</p><!-- /wp:paragraph -->'
					. '<!-- wp:paragraph --><p>This is sample editorial content for the Halden theme demo. Journal posts use the standard WordPress editor, so the team can publish producer stories, menu notes and event news without touching code.</p><!-- /wp:paragraph -->'
					. '<!-- wp:paragraph --><p>Cooking over live fire means no two services taste quite the same. The oak burns hotter on a dry week, the coals settle differently when the wind comes off the harbor, and the cooks learn to read all of it by sound and smell before they ever look at a thermometer.</p><!-- /wp:paragraph -->'
					. $figure
					. '<!-- wp:quote --><blockquote class="wp-block-quote"><p>Fire forgives nothing and flatters everything.</p><cite>Sample pull quote</cite></blockquote><!-- /wp:quote -->'
					. '<!-- wp:heading {"level":3} --><h3 class="wp-block-heading">What changes, and what never does</h3><!-- /wp:heading -->'
					. '<!-- wp:paragraph --><p>Every block here, from pull quotes to galleries, inherits the theme’s typography and colour system automatically, in the editor and on the site.</p><!-- /wp:paragraph -->'
					. '<!-- wp:paragraph --><p>What never changes is the order of things: the fire is lit at two, the bread goes in at four, and the first guests sit down at half past five to a room that already smells of smoke and butter.</p><!-- /wp:paragraph -->',
			)
		);
		if ( $pid ) {
			set_post_thumbnail( $pid, $img[ $p[1] ] );
			wp_set_post_categories( $pid, array( halden_seed_term( $p[2], 'category' ) ) );
		}
	}

	// Remove WordPress's default sample content.
	foreach ( array( 'hello-world' => 'post', 'sample-page' => 'page' ) as $slug => $type ) {
		$p = get_page_by_path( $slug, OBJECT, $type );
		if ( $p ) {
			wp_delete_post( $p->ID, true );
		}
	}

	// Site settings.
	update_option( 'blogname', 'Halden' );
	update_option( 'blogdescription', 'Wood-fire tasting kitchen · Port Wren, Maine' );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	update_option( 'page_for_posts', $journal );
	update_option( 'posts_per_page', 9 );
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/%postname%/' ); // updates the option AND the live rewrite object, so the flush below uses it
	if ( ! get_option( 'halden_settings' ) ) {
		update_option( 'halden_settings', halden_defaults() );
	}

	halden_seed_bookings();
	halden_seed_enquiries();
	update_option( 'halden_demo_seeded', time() );

	// Demo polish: skip WordPress's welcome panel and editor guides for the admin.
	foreach ( get_users( array( 'role' => 'administrator', 'fields' => 'ID' ) ) as $uid ) {
		update_user_meta( $uid, 'show_welcome_panel', 0 );
		$prefs                   = (array) get_user_meta( $uid, 'wp_persisted_preferences', true );
		$prefs['core/edit-post'] = array_merge( (array) ( $prefs['core/edit-post'] ?? array() ), array( 'welcomeGuide' => false ) );
		$prefs['core/edit-site'] = array_merge( (array) ( $prefs['core/edit-site'] ?? array() ), array( 'welcomeGuide' => false, 'welcomeGuideStyles' => false, 'welcomeGuidePage' => false, 'welcomeGuideTemplate' => false ) );
		$prefs['_modified']      = gmdate( 'c' );
		update_user_meta( $uid, 'wp_persisted_preferences', $prefs );
	}
	remove_filter( 'intermediate_image_sizes_advanced', 'halden_seed_sizes' );
	flush_rewrite_rules();
}

/** Three weeks of believable reservations around "today", so the schedule, inbox and calendar have life. */
function halden_seed_bookings(): void {
	if ( get_posts( array( 'post_type' => 'halden_booking', 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'any' ) ) ) {
		return;
	}
	mt_srand( 42 );
	$first = array( 'Avery', 'Jordan', 'Priya', 'Mateo', 'Hannah', 'Theo', 'Naomi', 'Elliot', 'Grace', 'Samuel', 'Iris', 'Owen', 'Lena', 'Marcus', 'Clara', 'Felix', 'Ruth', 'Daniel', 'Maya', 'Julian', 'Esme', 'Rafael', 'Nora', 'Caleb', 'Ines', 'Leo', 'Ada', 'Wes' );
	$last  = array( 'Whitaker', 'Okafor', 'Lindqvist', 'Moreau', 'Calloway', 'Brennan', 'Sato', 'Hale', 'Ferreira', 'Pike', 'Ashby', 'Delacroix', 'Nakamura', 'Holt', 'Varga', 'Quinn', 'Abernathy', 'Castillo', 'Rowe', 'Eriksen' );
	$occ   = array( '', '', '', 'Anniversary', 'Birthday', 'Date night', '', 'Business', '' );
	$notes = array( '', '', '', '', 'Shellfish allergy (one guest)', 'Window table if possible', 'Celebrating 10 years', 'One vegetarian guest', 'Nut allergy — severe', 'Arriving by boat', 'High chair please', '' );
	$times = halden_slot_times();
	$today = halden_now()->setTime( 0, 0 );
	$n     = 0;

	for ( $off = -4; $off <= 18; $off++ ) {
		$day  = $today->modify( "$off day" );
		$date = $day->format( 'Y-m-d' );
		if ( 'closed' === halden_date_block_reason( $date ) || ( $off < 0 && ! in_array( (int) $day->format( 'w' ), array_map( 'intval', (array) halden_opt( 'open_days' ) ), true ) ) ) {
			continue;
		}
		$dow    = (int) $day->format( 'w' );
		$target = in_array( $dow, array( 5, 6 ), true ) ? 30 : ( 0 === $dow ? 18 : 12 ); // bookings to attempt
		if ( $off > 12 ) {
			$target = (int) ( $target / 3 );
		}
		// Make the next Saturday sell out between 7 and 9 pm, to show the capacity engine.
		$sellout = 6 === $dow && $off >= 0 && $off <= 7;
		// …and the next Friday completely full, so the calendar shows a "fully booked" day.
		$full = 5 === $dow && $off >= 1 && $off <= 8;
		if ( $full ) {
			$target = 160;
		}
		for ( $i = 0; $i < $target; $i++ ) {
			$t     = $sellout ? $times[ 2 + ( $i % 5 ) ] : ( $full ? $times[ $i % count( $times ) ] : $times[ mt_rand( 0, count( $times ) - 1 ) ] );
			$party = $full ? ( $i < 120 ? 2 : 1 ) : array( 2, 2, 2, 2, 3, 4, 4, 2, 5, 6, 2, 3 )[ mt_rand( 0, 11 ) ];
			$all   = halden_bookings_between( $date, $date );
			$slot  = current( array_filter( halden_day_slots( $date, $party, $all[ $date ] ?? array(), false ), static fn( $s ) => $s['time'] === $t ) );
			if ( ! $slot || ! $slot['available'] ) {
				continue;
			}
			$fn     = $first[ mt_rand( 0, count( $first ) - 1 ) ];
			$ln     = $last[ mt_rand( 0, count( $last ) - 1 ) ];
			$name   = "$fn $ln";
			$status = 'confirmed';
			if ( $off < 0 ) {
				$status = mt_rand( 0, 14 ) ? 'completed' : 'no-show';
			} elseif ( 0 === $off && halden_min( $t ) < (int) halden_now()->format( 'G' ) * 60 ) {
				$status = 'seated';
			} elseif ( $full ) {
				$status = 'confirmed';
			} elseif ( ! mt_rand( 0, 13 ) ) {
				$status = 'cancelled';
			} elseif ( ! mt_rand( 0, 9 ) ) {
				$status = 'pending';
			}
			// "Received" is always in the past (a future post_date would make WordPress schedule the post).
			$recv = $today->modify( ( min( $off, 0 ) - mt_rand( 1, 20 ) ) . ' day' )->setTime( mt_rand( 8, 22 ), mt_rand( 0, 59 ) );
			if ( $off > 0 && mt_rand( 0, 2 ) ) {
				$recv = halden_now()->modify( '-' . mt_rand( 20, 60 * 24 * 6 ) . ' minutes' );
			}
			$id = wp_insert_post(
				array(
					'post_type'   => 'halden_booking',
					'post_status' => 'publish',
					'post_title'  => $name,
					'post_date'   => $recv->format( 'Y-m-d H:i:s' ),
				)
			);
			if ( ! $id || is_wp_error( $id ) ) {
				continue;
			}
			$n++;
			$meta = array(
				'date'     => $date,
				'time'     => $t,
				'party'    => $party,
				'name'     => $name,
				'email'    => strtolower( $fn . '.' . $ln ) . '@example.com',
				'phone'    => sprintf( '+1 (207) 555-%04d', mt_rand( 100, 9999 ) ),
				'notes'    => $notes[ mt_rand( 0, count( $notes ) - 1 ) ],
				'occasion' => $occ[ mt_rand( 0, count( $occ ) - 1 ) ],
				'status'   => $status,
				'code'     => halden_booking_code(),
				'source'   => mt_rand( 0, 4 ) ? 'web' : 'phone',
				'seen'     => ( $off >= 0 && $off <= 9 && ! mt_rand( 0, 6 ) ) ? 0 : 1,
			);
			foreach ( $meta as $k => $v ) {
				update_post_meta( $id, '_hb_' . $k, $v );
			}
		}
	}
	mt_srand();
}

function halden_seed_enquiries(): void {
	if ( get_posts( array( 'post_type' => 'halden_enquiry', 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'any' ) ) ) {
		return;
	}
	$today = halden_now();
	$list  = array(
		array( 'Eleanor Pryce', 'eleanor.pryce@example.com', 46, 'The Whole Loft', 'Rehearsal dinner', '$10,000 – $25,000', 'Rehearsal dinner the night before our wedding on the island. Would love the deck at sunset if the weather holds.', 'new', 38 ),
		array( 'Northlight Studio', 'events@northlight.example', 14, 'The Cellar Room', 'Corporate dinner', '$5,000 – $10,000', 'Team dinner after our annual retreat. Two vegetarians and one coeliac.', 'replied', 19 ),
		array( 'Tomás Ibarra', 'tomas.ibarra@example.com', 8, 'The Chef’s Counter', 'Celebration', '$2,500 – $5,000', 'My father’s 70th. He was a fisherman out of Port Clyde — anything with the local catch would mean a lot.', 'booked', 11 ),
	);
	foreach ( $list as list( $name, $email, $guests, $space, $type, $budget, $msg, $status, $in ) ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'halden_enquiry',
				'post_status' => 'publish',
				'post_title'  => sprintf( '%s · %d guests · %s', $name, $guests, $space ),
			)
		);
		$meta = array(
			'name'    => $name,
			'email'   => $email,
			'phone'   => '',
			'date'    => $today->modify( "+$in day" )->format( 'Y-m-d' ),
			'guests'  => $guests,
			'space'   => $space,
			'type'    => $type,
			'budget'  => $budget,
			'message' => $msg,
			'status'  => $status,
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_he_' . $k, $v );
		}
	}
}
