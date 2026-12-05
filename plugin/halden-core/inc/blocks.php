<?php
/**
 * Dynamic (server-rendered) blocks. All are editable in the Site Editor;
 * the editor preview uses ServerSideRender, so what you see is exactly what ships.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'halden_register_blocks' );

function halden_register_blocks(): void {
	$v = HALDEN_CORE_VERSION;
	wp_register_style( 'halden-leaflet', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css', array(), '1.9.4' );
	wp_register_script( 'halden-leaflet', 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js', array(), '1.9.4', true );
	wp_register_style( 'halden-blocks', HALDEN_CORE_URL . 'assets/blocks.css', array(), $v );
	wp_register_script( 'halden-blocks-view', HALDEN_CORE_URL . 'assets/blocks-view.js', array(), $v, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_localize_script(
		'halden-blocks-view',
		'HaldenData',
		array(
			'api'      => esc_url_raw( rest_url( 'halden/v1/' ) ),
			'tiles'    => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
			'attrib'   => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
			'maxParty' => (int) halden_opt( 'max_party' ),
			'window'   => (int) halden_opt( 'window_days' ),
			'today'    => halden_now()->format( 'Y-m-d' ),
			'site'     => get_bloginfo( 'name' ),
			'address'  => halden_opt( 'address' ) . ', ' . halden_opt( 'city' ),
			'seatMin'  => (int) halden_opt( 'seat_minutes' ),
		)
	);
	wp_register_script(
		'halden-blocks-editor',
		HALDEN_CORE_URL . 'assets/blocks-editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
		$v,
		true
	);

	// ES modules (WP 6.5+ Script Modules API): Three.js from a CDN, mapped through WordPress's import map.
	if ( function_exists( 'wp_register_script_module' ) ) {
		$three = 'https://cdn.jsdelivr.net/npm/three@0.169.0/';
		wp_register_script_module( 'three', $three . 'build/three.module.js', array(), '0.169.0' );
		$addons = array( 'loaders/GLTFLoader.js', 'environments/RoomEnvironment.js', 'postprocessing/EffectComposer.js', 'postprocessing/RenderPass.js', 'postprocessing/UnrealBloomPass.js', 'postprocessing/OutputPass.js', 'postprocessing/ShaderPass.js', 'postprocessing/Pass.js', 'shaders/CopyShader.js', 'shaders/LuminosityHighPassShader.js', 'shaders/OutputShader.js' );
		foreach ( $addons as $addon ) {
			wp_register_script_module( 'three/addons/' . $addon, $three . 'examples/jsm/' . $addon, array( 'three' ), '0.169.0' );
		}
		wp_register_script_module(
			'halden-hearth',
			HALDEN_CORE_URL . 'assets/hearth.js',
			array( 'three', 'three/addons/loaders/GLTFLoader.js', 'three/addons/environments/RoomEnvironment.js', 'three/addons/postprocessing/EffectComposer.js', 'three/addons/postprocessing/RenderPass.js', 'three/addons/postprocessing/UnrealBloomPass.js', 'three/addons/postprocessing/OutputPass.js' ),
			$v
		);
	}

	$map_view = array( 'halden-leaflet', 'halden-blocks-view' );
	$common   = array(
		'category'              => 'halden',
		'editor_script_handles' => array( 'halden-blocks-editor' ),
		'style_handles'         => array( 'halden-blocks' ),
		'view_script_handles'   => array( 'halden-blocks-view' ),
		'supports'              => array( 'align' => array( 'wide', 'full' ), 'anchor' => true, 'html' => false ),
	);
	$str = static fn( $d ) => array( 'type' => 'string', 'default' => $d );

	$blocks = array(
		'hero'          => array(
			'title'      => 'Cinematic hero',
			'attributes' => array(
				'eyebrow' => $str( 'Wood-fire tasting kitchen · Port Wren, Maine' ),
				'heading' => $str( 'Cooked by fire. Served by the tide.' ),
				'text'    => $str( 'Thirty-six seats around one oak hearth, cooking what the boats, farms and foragers of the Maine coast bring to the door that morning.' ),
				'image1'  => $str( '' ),
				'image2'  => $str( '' ),
				'image3'  => $str( '' ),
				'ctaText' => $str( 'Reserve a table' ),
				'ctaUrl'  => $str( '/reserve/' ),
				'align'   => $str( 'full' ),
			),
		),
		'page-hero'     => array(
			'title'      => 'Page hero',
			'attributes' => array(
				'eyebrow' => $str( '' ),
				'heading' => $str( 'Page title' ),
				'text'    => $str( '' ),
				'image'   => $str( '' ),
				'demo'    => $str( 'room-dark.jpg' ),
				'align'   => $str( 'full' ),
			),
		),
		'hearth-scene'  => array(
			'title'      => '3D plated dish (WebGL)',
			'attributes' => array(
				'eyebrow' => $str( 'The signature · course four' ),
				'heading' => $str( 'Scallop, brown butter, smoke.' ),
				'model'   => $str( '' ),
				'align'   => $str( 'full' ),
			),
		),
		'signatures'    => array(
			'title'      => 'Signature dishes (horizontal)',
			'attributes' => array(
				'heading' => $str( 'From the hearth this week' ),
				'count'   => array( 'type' => 'number', 'default' => 6 ),
				'align'   => $str( 'full' ),
			),
		),
		'menu'          => array(
			'title'      => 'Menu (courses, dietary filters, hover preview)',
			'attributes' => array(
				'heading'     => $str( 'The menu' ),
				'intro'       => $str( 'Changes with the catch and the season. Every dish can be adapted — tell us about allergies when you book.' ),
				'showFilters' => array( 'type' => 'boolean', 'default' => true ),
				'align'       => $str( 'wide' ),
			),
		),
		'tasting'       => array(
			'title'      => 'Tasting menu journey',
			'attributes' => array(
				'heading' => $str( 'The Hearth Menu' ),
				'price'   => $str( '$185 per guest' ),
				'pairing' => $str( 'Wine pairing $110 · Zero-proof pairing $70' ),
				'align'   => $str( 'full' ),
			),
		),
		'reservation'   => array(
			'title'      => 'Table reservation',
			'attributes' => array(
				'heading' => $str( 'Reserve a table' ),
				'text'    => $str( 'Tables are released sixty days ahead. For eight or more, or to take the whole room, send a private dining enquiry.' ),
				'align'   => $str( 'wide' ),
			),
		),
		'chef'          => array(
			'title'      => 'Chef & story',
			'attributes' => array(
				'eyebrow' => $str( 'Chef-owner' ),
				'name'    => $str( 'Mara Ellison' ),
				'quote'   => $str( 'I want you to taste the weather of the day you came.' ),
				'text'    => $str( 'Mara grew up on a lobster boat out of Port Wren, cooked her way through kitchens in Copenhagen, San Sebastián and New York, and came home in 2019 with one idea: a single fire, a single menu, and nothing on the plate that travelled further than she had to drive.' ),
				'image'   => $str( '' ),
				'image2'  => $str( '' ),
				'align'   => $str( 'wide' ),
			),
		),
		'gallery'       => array(
			'title'      => 'Gallery (mosaic + lightbox)',
			'attributes' => array(
				'heading' => $str( 'Inside Halden' ),
				'ids'     => array( 'type' => 'array', 'default' => array(), 'items' => array( 'type' => 'number' ) ),
				'align'   => $str( 'full' ),
			),
		),
		'events'        => array(
			'title'      => 'Private dining (spaces + enquiry)',
			'attributes' => array(
				'heading' => $str( 'Gather around the fire' ),
				'text'    => $str( 'From a chef’s counter for ten to the whole room for sixty, every private event is cooked as a menu written for you.' ),
				'align'   => $str( 'wide' ),
			),
		),
		'visit'         => array(
			'title'      => 'Visit (map, hours, directions)',
			'view'       => $map_view,
			'styles'     => array( 'halden-leaflet', 'halden-blocks' ),
			'attributes' => array(
				'heading' => $str( 'Find us on the wharf' ),
				'text'    => $str( 'At the end of Wharf Lane, in the old sail loft above the harbor. Parking on Front Street; the dock has two guest moorings for those arriving by water.' ),
				'zoom'    => array( 'type' => 'number', 'default' => 15 ),
				'align'   => $str( 'wide' ),
			),
		),
		'press'         => array(
			'title'      => 'Press & guest words (placeholders)',
			'attributes' => array(
				'items' => array(
					'type'    => 'array',
					'default' => array(
						array( 'quote' => 'The kind of restaurant you plan a trip around — and then plan the next one before dessert arrives.', 'source' => 'Placeholder review', 'role' => 'Sample text for this demo' ),
						array( 'quote' => 'A scallop cooked over embers that I am still thinking about a month later.', 'source' => 'Placeholder review', 'role' => 'Sample text for this demo' ),
						array( 'quote' => 'Thirty-six seats, one fire, and the most generous hospitality on the coast.', 'source' => 'Placeholder review', 'role' => 'Sample text for this demo' ),
					),
				),
			),
		),
		'stats'         => array(
			'title'      => 'Animated numbers',
			'attributes' => array(
				'items' => array(
					'type'    => 'array',
					'default' => array(
						array( 'value' => 1, 'suffix' => '', 'label' => 'Oak hearth, lit every service' ),
						array( 'value' => 36, 'suffix' => '', 'label' => 'Seats around it' ),
						array( 'value' => 21, 'suffix' => '', 'label' => 'Farms, boats & foragers' ),
						array( 'value' => 40, 'suffix' => 'mi', 'label' => 'Furthest an ingredient travels' ),
					),
				),
			),
		),
		'hours'         => array(
			'title'      => 'Opening hours',
			'attributes' => array( 'showStatus' => array( 'type' => 'boolean', 'default' => true ) ),
		),
	);

	foreach ( $blocks as $slug => $def ) {
		$args                    = $common;
		$args['title']           = $def['title'];
		$args['attributes']      = $def['attributes'];
		$args['render_callback'] = static function ( array $attributes, string $content, WP_Block $block ) use ( $slug ) {
			$file = HALDEN_CORE_DIR . 'render/' . $slug . '.php';
			if ( ! file_exists( $file ) ) {
				return '';
			}
			ob_start();
			include $file;
			return (string) ob_get_clean();
		};
		if ( isset( $def['view'] ) ) {
			$args['view_script_handles'] = $def['view'];
		}
		if ( isset( $def['styles'] ) ) {
			$args['style_handles'] = $def['styles'];
		}
		register_block_type( 'halden/' . $slug, $args );
	}
}

add_filter(
	'block_categories_all',
	static function ( array $cats ): array {
		array_unshift( $cats, array( 'slug' => 'halden', 'title' => __( 'Halden', 'halden-core' ), 'icon' => null ) );
		return $cats;
	}
);

/** Wrapper attributes with our base class. */
function halden_wrapper( string $class, array $extra = array() ): string {
	return get_block_wrapper_attributes( array_merge( array( 'class' => $class ), $extra ) );
}

/** Image URL for an attribute, falling back to a theme demo photograph. */
function halden_img_attr( array $a, string $key, string $fallback ): string {
	return ! empty( $a[ $key ] ) ? esc_url( $a[ $key ] ) : esc_url( halden_theme_img( $fallback ) );
}

/** Media-library photo by its demo filename (so seeded images get srcset); falls back to the theme file. */
function halden_demo_img( string $file, string $size, string $alt, array $attr = array() ): string {
	$map = (array) get_option( 'halden_demo_media', array() );
	if ( ! empty( $map[ $file ] ) && wp_get_attachment_image_url( (int) $map[ $file ], $size ) ) {
		return wp_get_attachment_image( (int) $map[ $file ], $size, false, array_merge( array( 'alt' => $alt, 'loading' => 'lazy', 'decoding' => 'async' ), $attr ) );
	}
	$attrs = '';
	foreach ( array_merge( array( 'loading' => 'lazy', 'decoding' => 'async' ), $attr ) as $k => $v ) {
		$attrs .= sprintf( ' %s="%s"', esc_attr( $k ), esc_attr( (string) $v ) );
	}
	return sprintf( '<img src="%s" alt="%s"%s>', esc_url( halden_theme_img( $file ) ), esc_attr( $alt ), $attrs );
}
