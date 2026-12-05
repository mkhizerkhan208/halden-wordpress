<?php
/**
 * Press & guest words — clearly labelled placeholders for the demo.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$items = (array) $attributes['items'];
if ( ! $items ) {
	return;
}
?>
<section <?php echo halden_wrapper( 'h-press', array( 'data-h-press' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<p class="h-eyebrow"><?php esc_html_e( 'Kind words', 'halden-core' ); ?> <span class="h-press__flag"><?php esc_html_e( 'Placeholder reviews — demo content', 'halden-core' ); ?></span></p>
	<div class="h-press__viewport">
		<?php foreach ( $items as $i => $q ) : ?>
			<figure class="h-press__item<?php echo 0 === $i ? ' is-on' : ''; ?>" data-i="<?php echo (int) $i; ?>" <?php echo 0 === $i ? '' : 'aria-hidden="true"'; ?>>
				<blockquote><p><?php echo esc_html( $q['quote'] ); ?></p></blockquote>
				<figcaption><strong><?php echo esc_html( $q['source'] ); ?></strong><span><?php echo esc_html( $q['role'] ); ?></span></figcaption>
			</figure>
		<?php endforeach; ?>
	</div>
	<div class="h-press__dots" role="tablist" aria-label="<?php esc_attr_e( 'Choose a quote', 'halden-core' ); ?>">
		<?php foreach ( $items as $i => $q ) : ?>
			<button type="button" role="tab" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" data-i="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Quote %d', 'halden-core' ), $i + 1 ) ); ?>"><i></i></button>
		<?php endforeach; ?>
	</div>
</section>
