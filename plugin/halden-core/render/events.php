<?php
/**
 * Private dining: three spaces as cards (select one to prefill the form) and the enquiry form.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a      = $attributes;
$spaces = array(
	array( 'The Chef’s Counter', '6–10 guests', 'Eight stools at the hearth, cooked for by Mara herself. A menu written for the night.', 'From $2,400', 'plating-tweezers.webp', 'A chef garnishing a small dish at the counter' ),
	array( 'The Cellar Room', '12–18 guests', 'Stone walls, one long oak table and 400 bottles. Wine-led dinners and quiet celebrations.', 'From $4,800', 'table-glow.webp', 'A long table set with plates and candles' ),
	array( 'The Whole Loft', '30–60 guests', 'The entire restaurant and harbor deck: rehearsal dinners, launches and long summer evenings.', 'From $18,000', 'long-table.webp', 'A long dinner-party table with flowers and candles' ),
);
?>
<section <?php echo halden_wrapper( 'h-events', array( 'data-h-events' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<header class="h-events__head">
		<p class="h-eyebrow"><?php esc_html_e( 'Private dining', 'halden-core' ); ?></p>
		<h2 class="h-events__title is-style-reveal"><?php echo esc_html( $a['heading'] ); ?></h2>
		<p class="h-events__text"><?php echo esc_html( $a['text'] ); ?></p>
	</header>
	<div class="h-spaces" role="radiogroup" aria-label="<?php esc_attr_e( 'Choose a space', 'halden-core' ); ?>">
		<?php foreach ( $spaces as $i => list( $name, $cap, $desc, $price, $file, $alt ) ) : ?>
			<button type="button" class="h-space" role="radio" aria-checked="false" data-space="<?php echo esc_attr( $name ); ?>" data-h-reveal>
				<span class="h-space__media"><?php echo halden_demo_img( $file, 'large', $alt, array( 'sizes' => '(max-width: 760px) 100vw, 33vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
				<span class="h-space__body">
					<span class="h-space__cap"><?php echo esc_html( $cap ); ?></span>
					<span class="h-space__name"><?php echo esc_html( $name ); ?></span>
					<span class="h-space__desc"><?php echo esc_html( $desc ); ?></span>
					<span class="h-space__price"><?php echo esc_html( $price ); ?> <small><?php esc_html_e( 'minimum spend', 'halden-core' ); ?></small></span>
				</span>
				<span class="h-space__tick" aria-hidden="true">✓</span>
			</button>
		<?php endforeach; ?>
	</div>

	<form class="h-enquiry" data-h-enquiry novalidate>
		<h3 class="h-enquiry__title"><?php esc_html_e( 'Tell us about your evening', 'halden-core' ); ?></h3>
		<div class="h-details__grid">
			<label><span><?php esc_html_e( 'Your name', 'halden-core' ); ?> *</span><input name="name" required autocomplete="name"></label>
			<label><span><?php esc_html_e( 'Email', 'halden-core' ); ?> *</span><input name="email" type="email" required autocomplete="email"></label>
			<label><span><?php esc_html_e( 'Phone', 'halden-core' ); ?></span><input name="phone" type="tel" autocomplete="tel"></label>
			<label><span><?php esc_html_e( 'Preferred date', 'halden-core' ); ?></span><input name="date" type="date" min="<?php echo esc_attr( halden_now()->format( 'Y-m-d' ) ); ?>"></label>
			<label><span><?php esc_html_e( 'Guests', 'halden-core' ); ?> *</span><input name="guests" type="number" min="2" max="200" value="12" required></label>
			<label><span><?php esc_html_e( 'Space', 'halden-core' ); ?></span>
				<select name="space">
					<option value=""><?php esc_html_e( 'Not sure yet', 'halden-core' ); ?></option>
					<?php foreach ( $spaces as $s ) : ?><option><?php echo esc_html( $s[0] ); ?></option><?php endforeach; ?>
				</select>
			</label>
			<label><span><?php esc_html_e( 'Occasion', 'halden-core' ); ?></span>
				<select name="type"><option><?php esc_html_e( 'Celebration', 'halden-core' ); ?></option><option><?php esc_html_e( 'Rehearsal dinner', 'halden-core' ); ?></option><option><?php esc_html_e( 'Corporate dinner', 'halden-core' ); ?></option><option><?php esc_html_e( 'Wine dinner', 'halden-core' ); ?></option><option><?php esc_html_e( 'Other', 'halden-core' ); ?></option></select>
			</label>
			<label><span><?php esc_html_e( 'Budget', 'halden-core' ); ?></span>
				<select name="budget"><option value=""><?php esc_html_e( 'Prefer not to say', 'halden-core' ); ?></option><option>$2,500 – $5,000</option><option>$5,000 – $10,000</option><option>$10,000 – $25,000</option><option>$25,000+</option></select>
			</label>
			<label class="h-details__full"><span><?php esc_html_e( 'Anything we should know?', 'halden-core' ); ?></span><textarea name="message" rows="4"></textarea></label>
			<label class="h-hp" aria-hidden="true"><span>Website</span><input name="website" tabindex="-1" autocomplete="off"></label>
		</div>
		<p class="h-book__err" role="alert" hidden></p>
		<button type="submit" class="h-btn h-btn--ember"><span><?php esc_html_e( 'Send enquiry', 'halden-core' ); ?></span></button>
		<p class="h-enquiry__ok" role="status" aria-live="polite" hidden></p>
	</form>
</section>
