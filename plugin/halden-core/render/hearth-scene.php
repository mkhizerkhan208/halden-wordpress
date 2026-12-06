<?php
/**
 * The WebGL moment: the signature dish (modelled in Blender, rendered live in Three.js).
 * Scrolling orbits the camera down to the plate while steam rises and the hearth light flickers.
 * The Blender still is the poster, the no-WebGL fallback and the reduced-motion view.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$model = $a['model'] ? $a['model'] : get_theme_file_uri( 'assets/models/dish.glb' );
if ( function_exists( 'wp_enqueue_script_module' ) ) {
	wp_enqueue_script_module( 'halden-hearth' );
}
$stages = array(
	array( '01', __( 'Fire', 'halden-core' ), __( 'Diver scallops from the Damariscotta, seared forty seconds a side over white-hot oak.', 'halden-core' ) ),
	array( '02', __( 'Butter', 'halden-core' ), __( 'Beurre blanc mounted with brown butter and the scallop’s own roe, finished with lovage oil.', 'halden-core' ) ),
	array( '03', __( 'Smoke', 'halden-core' ), __( 'Served under a breath of seaweed smoke, lifted at the table. Course four of the Hearth Menu.', 'halden-core' ) ),
);
?>
<section <?php echo halden_wrapper( 'h-hearth', array( 'data-h-hearth' => esc_url( $model ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="h-hearth__sticky">
		<div class="h-hearth__stage">
			<img class="h-hearth__poster" src="<?php echo esc_url( halden_theme_img( 'dish-render.webp' ) ); ?>" alt="<?php esc_attr_e( 'Three seared scallops on a beurre blanc with microgreens and petals, on a dark stoneware plate (3D render)', 'halden-core' ); ?>" loading="lazy" decoding="async">
			<canvas class="h-hearth__canvas" aria-hidden="true"></canvas>
			<div class="h-hearth__vignette" aria-hidden="true"></div>
		</div>
		<div class="h-hearth__copy">
			<p class="h-eyebrow"><?php echo esc_html( $a['eyebrow'] ); ?></p>
			<h2 class="h-hearth__title"><?php echo esc_html( $a['heading'] ); ?></h2>
		</div>
		<ol class="h-hearth__steps">
			<?php foreach ( $stages as $i => list( $n, $t, $d ) ) : ?>
				<li class="h-hearth__step<?php echo 0 === $i ? ' is-on' : ''; ?>" data-step="<?php echo (int) $i; ?>">
					<span class="h-hearth__n"><?php echo esc_html( $n ); ?></span>
					<strong><?php echo esc_html( $t ); ?></strong>
					<span><?php echo esc_html( $d ); ?></span>
				</li>
			<?php endforeach; ?>
		</ol>
		<div class="h-hearth__progress" aria-hidden="true"><i></i></div>
		<p class="h-hearth__hint" aria-hidden="true"><?php esc_html_e( 'Real-time 3D · drag to turn the plate', 'halden-core' ); ?></p>
	</div>
</section>
