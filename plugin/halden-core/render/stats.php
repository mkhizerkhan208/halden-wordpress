<?php
/**
 * Numbers that count up when they enter the viewport.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;
?>
<section <?php echo halden_wrapper( 'h-stats' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<?php foreach ( (array) $attributes['items'] as $s ) : ?>
		<div class="h-stat" data-h-reveal>
			<span class="h-stat__num"><span data-h-count-to="<?php echo esc_attr( (string) $s['value'] ); ?>"><?php echo esc_html( (string) $s['value'] ); ?></span><?php echo esc_html( $s['suffix'] ); ?></span>
			<span class="h-stat__label"><?php echo esc_html( $s['label'] ); ?></span>
		</div>
	<?php endforeach; ?>
</section>
