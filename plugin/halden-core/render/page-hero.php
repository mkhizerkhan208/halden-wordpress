<?php
/**
 * Page hero: a full-bleed photograph that settles from a slow zoom as the title rises line by line,
 * then drifts with the scroll (parallax) and dims as the page begins.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a     = $attributes;
$parts = preg_split( '/(?<=\.)\s+/', (string) $a['heading'], 2 );
$title = esc_html( $parts[0] ) . ( isset( $parts[1] ) ? '<br><em>' . esc_html( $parts[1] ) . '</em>' : '' );
?>
<section <?php echo halden_wrapper( 'h-phero', array( 'data-h-phero' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="h-phero__media" aria-hidden="true">
		<?php if ( $a['image'] ) : ?>
			<img src="<?php echo esc_url( $a['image'] ); ?>" alt="" fetchpriority="high">
		<?php else : ?>
			<?php echo halden_demo_img( $a['demo'], 'full', '', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php endif; ?>
	</div>
	<div class="h-phero__inner">
		<?php if ( $a['eyebrow'] ) : ?><p class="h-eyebrow" data-h-scramble><?php echo esc_html( $a['eyebrow'] ); ?></p><?php endif; ?>
		<h1 class="h-phero__title is-style-reveal"><?php echo $title; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></h1>
		<?php if ( $a['text'] ) : ?><p class="h-phero__text"><?php echo esc_html( $a['text'] ); ?></p><?php endif; ?>
	</div>
</section>
