<?php
/**
 * Halden theme setup.
 */

defined( 'ABSPATH' ) || exit;

define( 'HALDEN_THEME_VERSION', '1.0.0' );

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'editor-styles' );
		add_editor_style( array( halden_fonts_url(), 'assets/css/main.css' ) );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'post-thumbnails' );
		remove_theme_support( 'core-block-patterns' );
	}
);

function halden_fonts_url(): string {
	return 'https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,300..600;1,9..144,300..500&family=Instrument+Sans:wght@400..700&display=swap';
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$v = HALDEN_THEME_VERSION;
		wp_enqueue_style( 'halden-fonts', halden_fonts_url(), array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		wp_enqueue_style( 'halden', get_theme_file_uri( 'assets/css/main.css' ), array(), $v );

		wp_register_script( 'gsap', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js', array(), '3.12.5', array( 'in_footer' => true ) );
		wp_register_script( 'gsap-scrolltrigger', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js', array( 'gsap' ), '3.12.5', array( 'in_footer' => true ) );
		wp_register_script( 'lenis', 'https://cdn.jsdelivr.net/npm/lenis@1.1.13/dist/lenis.min.js', array(), '1.1.13', array( 'in_footer' => true ) );
		wp_enqueue_script( 'halden', get_theme_file_uri( 'assets/js/main.js' ), array( 'gsap', 'gsap-scrolltrigger', 'lenis' ), $v, array( 'in_footer' => true ) );
	}
);

add_action(
	'wp_head',
	static function () {
		echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="preconnect" href="https://cdn.jsdelivr.net">' . "\n";
		echo '<meta name="theme-color" content="#0f0d0b">' . "\n";
		echo '<link rel="icon" href="' . esc_url( get_theme_file_uri( 'assets/img/favicon.svg' ) ) . '" type="image/svg+xml">' . "\n";
		// Decide before first paint whether the preloader runs (first visit of the session only) — no flash either way.
		echo "<script>(function(){var h=document.documentElement;h.classList.add('js');try{if(sessionStorage.getItem('halden-seen')==='1'||matchMedia('(prefers-reduced-motion: reduce)').matches){h.classList.add('h-seen','is-loaded');}if(sessionStorage.getItem('halden-leaving')==='1'){sessionStorage.removeItem('halden-leaving');h.classList.add('h-arriving');}}catch(e){h.classList.add('h-seen','is-loaded');}})();</script>\n";
	},
	1
);

/* Preloader, page-transition curtain, cursor and grain live outside the block tree so they never flash. */
add_action(
	'wp_body_open',
	static function () {
		?>
		<div class="h-preloader" aria-hidden="true">
			<div class="h-preloader__inner">
				<svg class="h-preloader__flame" viewBox="0 0 60 90"><path d="M30 4c6 14 22 24 22 46a22 22 0 0 1-44 0c0-10 5-17 10-22 0 8 4 13 9 15-2-14 0-26 3-39z"/></svg>
				<span class="h-preloader__word"><span>H</span><span>a</span><span>l</span><span>d</span><span>e</span><span>n</span></span>
				<span class="h-preloader__count"><span data-h-count-load>0</span>%</span>
			</div>
		</div>
		<div class="h-curtain" aria-hidden="true"><span class="h-curtain__word">Halden</span></div>
		<div class="h-cursor" aria-hidden="true"><span class="h-cursor__label"></span></div>
		<div class="h-grain" aria-hidden="true"></div>
		<a class="skip-link screen-reader-text" href="#main"><?php esc_html_e( 'Skip to content', 'halden' ); ?></a>
		<?php
	}
);

add_action(
	'init',
	static function () {
		register_block_pattern_category( 'halden', array( 'label' => __( 'Halden', 'halden' ) ) );
		register_block_style( 'core/heading', array( 'name' => 'reveal', 'label' => __( 'Reveal on scroll', 'halden' ) ) );
		register_block_style( 'core/paragraph', array( 'name' => 'eyebrow', 'label' => __( 'Eyebrow', 'halden' ) ) );
		register_block_style( 'core/paragraph', array( 'name' => 'statement', 'label' => __( 'Statement (word reveal)', 'halden' ) ) );
		register_block_style( 'core/image', array( 'name' => 'parallax', 'label' => __( 'Parallax', 'halden' ) ) );
		register_block_style( 'core/button', array( 'name' => 'ghost', 'label' => __( 'Ghost', 'halden' ) ) );
		register_block_style( 'core/cover', array( 'name' => 'page-hero', 'label' => __( 'Page hero', 'halden' ) ) );
	}
);

/* Excerpts: shorter and without "[…]". */
add_filter( 'excerpt_length', static fn() => 24 );
add_filter( 'excerpt_more', static fn() => '…' );

/* Front-page body class (header over hero). */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( is_front_page() ) {
			$classes[] = 'h-is-home';
		}
		return $classes;
	}
);
