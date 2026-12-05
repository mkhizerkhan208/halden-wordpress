<?php
/**
 * Reservations → Settings: service rules, restaurant details, demo importer.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'edit.php?post_type=halden_booking', __( 'Reservation settings', 'halden-core' ), __( 'Settings', 'halden-core' ), 'manage_options', 'halden-settings', 'halden_settings_page' );
	}
);

add_action(
	'admin_post_halden_save_settings',
	static function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'halden_settings' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'halden-core' ) );
		}
		$in  = isset( $_POST['halden'] ) ? (array) wp_unslash( $_POST['halden'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$def = halden_defaults();
		$out = array();
		foreach ( array( 'capacity', 'pacing', 'seat_minutes', 'interval', 'max_party', 'window_days', 'lead_minutes' ) as $k ) {
			$out[ $k ] = max( 0, (int) ( $in[ $k ] ?? $def[ $k ] ) );
		}
		$out['interval'] = max( 15, $out['interval'] );
		foreach ( array( 'first_seating', 'last_seating' ) as $k ) {
			$out[ $k ] = preg_match( '/^\d{2}:\d{2}$/', (string) ( $in[ $k ] ?? '' ) ) ? $in[ $k ] : $def[ $k ];
		}
		$out['open_days']    = array_values( array_map( 'intval', (array) ( $in['open_days'] ?? array() ) ) );
		$out['closed_dates'] = sanitize_textarea_field( $in['closed_dates'] ?? '' );
		foreach ( array( 'phone', 'address', 'city' ) as $k ) {
			$out[ $k ] = sanitize_text_field( $in[ $k ] ?? '' );
		}
		$out['email']        = sanitize_email( $in['email'] ?? '' );
		$out['notify_email'] = sanitize_email( $in['notify_email'] ?? '' );
		$out['lat']          = (float) ( $in['lat'] ?? $def['lat'] );
		$out['lng']          = (float) ( $in['lng'] ?? $def['lng'] );
		update_option( 'halden_settings', $out );
		wp_safe_redirect( admin_url( 'edit.php?post_type=halden_booking&page=halden-settings&saved=1' ) );
		exit;
	}
);

add_action(
	'admin_post_halden_import_demo',
	static function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'halden_import' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'halden-core' ) );
		}
		halden_seed_demo();
		wp_safe_redirect( admin_url( 'edit.php?post_type=halden_booking&page=halden-settings&imported=1' ) );
		exit;
	}
);

function halden_settings_page(): void {
	$s = halden_settings();
	$n = static fn( $k, $label, $help = '', $type = 'number' ) => printf(
		'<tr><th scope="row"><label for="h-%1$s">%2$s</label></th><td><input type="%5$s" id="h-%1$s" name="halden[%1$s]" value="%3$s" class="%6$s">%4$s</td></tr>',
		esc_attr( $k ),
		esc_html( $label ),
		esc_attr( (string) $s[ $k ] ),
		$help ? '<p class="description">' . esc_html( $help ) . '</p>' : '',
		esc_attr( $type ),
		'number' === $type ? 'small-text' : 'regular-text'
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Reservation settings', 'halden-core' ); ?></h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'halden-core' ); ?></p></div>
		<?php endif; ?>
		<?php if ( isset( $_GET['imported'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Demo content imported.', 'halden-core' ); ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="halden_save_settings">
			<?php wp_nonce_field( 'halden_settings' ); ?>
			<h2 class="title"><?php esc_html_e( 'Service & capacity', 'halden-core' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$n( 'capacity', __( 'Seats in the room', 'halden-core' ), __( 'Maximum covers seated at the same moment.', 'halden-core' ) );
				$n( 'pacing', __( 'Kitchen pacing', 'halden-core' ), __( 'Maximum covers arriving in one seating slot.', 'halden-core' ) );
				$n( 'seat_minutes', __( 'Table held for (minutes)', 'halden-core' ) );
				$n( 'interval', __( 'Minutes between seatings', 'halden-core' ) );
				$n( 'first_seating', __( 'First seating', 'halden-core' ), '', 'time' );
				$n( 'last_seating', __( 'Last seating', 'halden-core' ), '', 'time' );
				$n( 'max_party', __( 'Largest party bookable online', 'halden-core' ), __( 'Larger groups are sent to the private dining enquiry.', 'halden-core' ) );
				$n( 'window_days', __( 'Booking window (days ahead)', 'halden-core' ) );
				$n( 'lead_minutes', __( 'Minimum notice (minutes)', 'halden-core' ) );
				?>
				<tr><th scope="row"><?php esc_html_e( 'Open on', 'halden-core' ); ?></th><td>
					<?php foreach ( halden_day_names() as $i => $day ) : ?>
						<label style="margin-right:14px"><input type="checkbox" name="halden[open_days][]" value="<?php echo (int) $i; ?>" <?php checked( in_array( $i, array_map( 'intval', (array) $s['open_days'] ), true ) ); ?>> <?php echo esc_html( $day ); ?></label>
					<?php endforeach; ?>
				</td></tr>
				<tr><th scope="row"><label for="h-closed"><?php esc_html_e( 'Closed dates', 'halden-core' ); ?></label></th><td><textarea id="h-closed" name="halden[closed_dates]" rows="3" class="large-text code" placeholder="2026-12-24, 2026-12-25"><?php echo esc_textarea( (string) $s['closed_dates'] ); ?></textarea><p class="description"><?php esc_html_e( 'Holidays and private buyouts, YYYY-MM-DD, separated by commas or new lines.', 'halden-core' ); ?></p></td></tr>
			</table>
			<h2 class="title"><?php esc_html_e( 'Restaurant details', 'halden-core' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				$n( 'phone', __( 'Phone', 'halden-core' ), '', 'text' );
				$n( 'email', __( 'Public email', 'halden-core' ), '', 'email' );
				$n( 'notify_email', __( 'Send booking notifications to', 'halden-core' ), __( 'Blank = the site admin email.', 'halden-core' ), 'email' );
				$n( 'address', __( 'Street address', 'halden-core' ), '', 'text' );
				$n( 'city', __( 'City, state, ZIP', 'halden-core' ), '', 'text' );
				$n( 'lat', __( 'Map latitude', 'halden-core' ), '', 'text' );
				$n( 'lng', __( 'Map longitude', 'halden-core' ), '', 'text' );
				?>
			</table>
			<?php submit_button(); ?>
		</form>
		<hr>
		<h2><?php esc_html_e( 'Demo content', 'halden-core' ); ?></h2>
		<p><?php esc_html_e( 'Imports the menu, pages, journal, photographs and two weeks of sample reservations. Safe to run more than once.', 'halden-core' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="halden_import_demo">
			<?php wp_nonce_field( 'halden_import' ); ?>
			<?php submit_button( __( 'Import demo content', 'halden-core' ), 'secondary' ); ?>
		</form>
	</div>
	<?php
}
