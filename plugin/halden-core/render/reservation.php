<?php
/**
 * Table reservation: guests → live calendar → time slots (capacity checked) → details → confirmation.
 * Talks to halden/v1 (calendar, availability, reservations). The server re-checks capacity inside a lock.
 *
 * @var array $attributes
 */

defined( 'ABSPATH' ) || exit;

$a   = $attributes;
$max = (int) halden_opt( 'max_party' );
?>
<section <?php echo halden_wrapper( 'h-book', array( 'data-h-book' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
	<div class="h-book__intro">
		<p class="h-eyebrow"><?php esc_html_e( 'Reservations', 'halden-core' ); ?></p>
		<h2 class="h-book__title is-style-reveal"><?php echo esc_html( $a['heading'] ); ?></h2>
		<p class="h-book__text"><?php echo esc_html( $a['text'] ); ?></p>
		<ul class="h-book__facts">
			<li><span><?php esc_html_e( 'Service', 'halden-core' ); ?></span><?php echo esc_html( implode( ' · ', array_map( static fn( $k, $v ) => $k . ' ' . $v, array_keys( halden_hours_rows() ), halden_hours_rows() ) ) ); ?></li>
			<li><span><?php esc_html_e( 'Tables held', 'halden-core' ); ?></span><?php printf( esc_html__( '%d minutes; we hold late tables for 15 minutes', 'halden-core' ), (int) halden_opt( 'seat_minutes' ) ); ?></li>
			<li><span><?php esc_html_e( 'By phone', 'halden-core' ); ?></span><a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', (string) halden_opt( 'phone' ) ) ); ?>"><?php echo esc_html( halden_opt( 'phone' ) ); ?></a></li>
		</ul>
		<button type="button" class="h-link h-book__manage-toggle" aria-expanded="false" aria-controls="h-manage"><?php esc_html_e( 'Have a booking? Cancel it here', 'halden-core' ); ?></button>
		<form class="h-book__manage" id="h-manage" hidden data-h-manage>
			<label><span><?php esc_html_e( 'Confirmation code', 'halden-core' ); ?></span><input name="code" required placeholder="HLD-XXXX" autocomplete="off"></label>
			<label><span><?php esc_html_e( 'Email used to book', 'halden-core' ); ?></span><input name="email" type="email" required autocomplete="email"></label>
			<button class="h-btn h-btn--ghost" type="submit"><span><?php esc_html_e( 'Cancel booking', 'halden-core' ); ?></span></button>
			<p class="h-book__msg" role="status" aria-live="polite"></p>
		</form>
	</div>

	<div class="h-book__panel" data-step="1">
		<ol class="h-book__steps" aria-label="<?php esc_attr_e( 'Booking steps', 'halden-core' ); ?>">
			<li data-s="1" class="is-on"><span>1</span><?php esc_html_e( 'Guests', 'halden-core' ); ?></li>
			<li data-s="2"><span>2</span><?php esc_html_e( 'Date', 'halden-core' ); ?></li>
			<li data-s="3"><span>3</span><?php esc_html_e( 'Time', 'halden-core' ); ?></li>
			<li data-s="4"><span>4</span><?php esc_html_e( 'Details', 'halden-core' ); ?></li>
		</ol>

		<div class="h-book__body">
			<!-- 1 · Guests -->
			<fieldset class="h-book__party">
				<legend class="h-book__label"><?php esc_html_e( 'How many guests?', 'halden-core' ); ?></legend>
				<div class="h-party" role="radiogroup" aria-label="<?php esc_attr_e( 'Party size', 'halden-core' ); ?>">
					<?php for ( $i = 1; $i <= $max; $i++ ) : ?>
						<button type="button" role="radio" aria-checked="<?php echo 2 === $i ? 'true' : 'false'; ?>" data-party="<?php echo (int) $i; ?>"><?php echo (int) $i; ?></button>
					<?php endfor; ?>
					<a class="h-party__more" href="/private-dining/"><?php echo esc_html( ( $max + 1 ) . '+' ); ?><span><?php esc_html_e( 'Private dining', 'halden-core' ); ?></span></a>
				</div>
			</fieldset>

			<!-- 2 · Date -->
			<div class="h-cal" data-h-cal>
				<div class="h-cal__head">
					<button type="button" class="h-cal__nav" data-cal="-1" aria-label="<?php esc_attr_e( 'Previous month', 'halden-core' ); ?>">←</button>
					<h3 class="h-cal__month" aria-live="polite">&nbsp;</h3>
					<button type="button" class="h-cal__nav" data-cal="1" aria-label="<?php esc_attr_e( 'Next month', 'halden-core' ); ?>">→</button>
				</div>
				<div class="h-cal__dow" aria-hidden="true"><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span><span>Su</span></div>
				<div class="h-cal__grid" role="grid" aria-label="<?php esc_attr_e( 'Choose a date', 'halden-core' ); ?>"></div>
				<p class="h-cal__legend"><span class="is-open"><?php esc_html_e( 'Available', 'halden-core' ); ?></span><span class="is-limited"><?php esc_html_e( 'Few tables', 'halden-core' ); ?></span><span class="is-full"><?php esc_html_e( 'Fully booked', 'halden-core' ); ?></span><span class="is-closed"><?php esc_html_e( 'Closed', 'halden-core' ); ?></span></p>
			</div>

			<!-- 3 · Time -->
			<div class="h-times" data-h-times hidden>
				<h3 class="h-book__label" data-h-times-title><?php esc_html_e( 'Choose a time', 'halden-core' ); ?></h3>
				<div class="h-times__grid" role="radiogroup" aria-label="<?php esc_attr_e( 'Available times', 'halden-core' ); ?>"></div>
				<p class="h-times__note"></p>
			</div>

			<!-- 4 · Details -->
			<form class="h-details" data-h-details hidden novalidate>
				<div class="h-details__summary" data-h-summary></div>
				<div class="h-details__grid">
					<label><span><?php esc_html_e( 'Full name', 'halden-core' ); ?> *</span><input name="name" required autocomplete="name"></label>
					<label><span><?php esc_html_e( 'Email', 'halden-core' ); ?> *</span><input name="email" type="email" required autocomplete="email"></label>
					<label><span><?php esc_html_e( 'Phone', 'halden-core' ); ?></span><input name="phone" type="tel" autocomplete="tel"></label>
					<label><span><?php esc_html_e( 'Occasion', 'halden-core' ); ?></span>
						<select name="occasion">
							<option value=""><?php esc_html_e( 'None', 'halden-core' ); ?></option>
							<option><?php esc_html_e( 'Birthday', 'halden-core' ); ?></option>
							<option><?php esc_html_e( 'Anniversary', 'halden-core' ); ?></option>
							<option><?php esc_html_e( 'Date night', 'halden-core' ); ?></option>
							<option><?php esc_html_e( 'Business', 'halden-core' ); ?></option>
							<option><?php esc_html_e( 'Celebration', 'halden-core' ); ?></option>
						</select>
					</label>
					<label class="h-details__full"><span><?php esc_html_e( 'Allergies, dietary needs or requests', 'halden-core' ); ?></span><textarea name="notes" rows="3" placeholder="<?php esc_attr_e( 'e.g. one guest is pescatarian; window table if possible', 'halden-core' ); ?>"></textarea></label>
					<label class="h-hp" aria-hidden="true"><span>Website</span><input name="website" tabindex="-1" autocomplete="off"></label>
				</div>
				<p class="h-book__err" role="alert" hidden></p>
				<div class="h-details__actions">
					<button type="button" class="h-link" data-h-back><?php esc_html_e( '← Change time', 'halden-core' ); ?></button>
					<button type="submit" class="h-btn h-btn--ember"><span><?php esc_html_e( 'Confirm reservation', 'halden-core' ); ?></span></button>
				</div>
				<p class="h-details__fine"><?php esc_html_e( 'You will receive a confirmation email. This is a demo site — no real table is held and no card is requested.', 'halden-core' ); ?></p>
			</form>

			<!-- 5 · Confirmed -->
			<div class="h-done" data-h-done hidden tabindex="-1">
				<div class="h-done__seal" aria-hidden="true"><svg viewBox="0 0 80 80"><circle cx="40" cy="40" r="37"/><path d="M24 41l11 11 21-24"/></svg></div>
				<p class="h-eyebrow"><?php esc_html_e( 'Table confirmed', 'halden-core' ); ?></p>
				<h3 class="h-done__title" data-h-done-title></h3>
				<p class="h-done__code"><?php esc_html_e( 'Confirmation code', 'halden-core' ); ?> <strong data-h-done-code></strong></p>
				<div class="h-done__actions">
					<a class="h-btn h-btn--ghost" data-h-ics download="halden-reservation.ics" href="#"><span><?php esc_html_e( 'Add to calendar (.ics)', 'halden-core' ); ?></span></a>
					<a class="h-btn h-btn--ghost" data-h-gcal target="_blank" rel="noopener" href="#"><span><?php esc_html_e( 'Google Calendar', 'halden-core' ); ?></span></a>
				</div>
				<button type="button" class="h-link" data-h-again><?php esc_html_e( 'Make another reservation', 'halden-core' ); ?></button>
			</div>
		</div>
		<noscript><p class="h-book__noscript"><?php printf( esc_html__( 'Online booking needs JavaScript. Please call us on %s.', 'halden-core' ), esc_html( halden_opt( 'phone' ) ) ); ?></p></noscript>
	</div>
</section>
