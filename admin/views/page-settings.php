<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap aot-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-admin-settings"></span>
		<?php esc_html_e( 'Advance Order Table — Settings', 'advance-order-table' ); ?>
	</h1>
	<hr class="wp-header-end">

	<?php
	$notice = sanitize_key( $_GET['notice'] ?? '' );
	if ( $notice === 'saved' ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully.', 'advance-order-table' ) . '</p></div>';
	} elseif ( $notice === 'saved_with_password' ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved and delete password updated successfully.', 'advance-order-table' ) . '</p></div>';
	} elseif ( $notice === 'password_mismatch' ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Passwords do not match. Password was not changed.', 'advance-order-table' ) . '</p></div>';
	}

	$protection_enabled = get_option( 'aot_protection_enabled', 1 );
	$backup_enabled     = get_option( 'aot_backup_enabled', 1 );
	$logging_enabled    = get_option( 'aot_logging_enabled', 1 );
	$has_password       = ! empty( get_option( 'aot_delete_password', '' ) );
	?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aot-settings-form">
		<input type="hidden" name="action" value="aot_save_settings">
		<?php wp_nonce_field( 'aot_save_settings' ); ?>

		<!-- Feature Toggles -->
		<div class="aot-settings-section">
			<h2><?php esc_html_e( 'Feature Settings', 'advance-order-table' ); ?></h2>
			<table class="form-table aot-form-table">
				<tr>
					<th scope="row">
						<label><?php esc_html_e( 'Order Backup', 'advance-order-table' ); ?></label>
					</th>
					<td>
						<label class="aot-toggle">
							<input type="checkbox" name="aot_backup_enabled" value="1" <?php checked( 1, $backup_enabled ); ?>>
							<span class="aot-toggle-slider"></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Automatically backup all WooCommerce orders to a separate database table. Orders are preserved even if deleted from WooCommerce.', 'advance-order-table' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label><?php esc_html_e( 'Delete Protection', 'advance-order-table' ); ?></label>
					</th>
					<td>
						<label class="aot-toggle">
							<input type="checkbox" name="aot_protection_enabled" value="1" <?php checked( 1, $protection_enabled ); ?>>
							<span class="aot-toggle-slider"></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Require a password before any order can be deleted or moved to trash. Anyone who attempts to delete without the password will be blocked and logged.', 'advance-order-table' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label><?php esc_html_e( 'Audit Logging', 'advance-order-table' ); ?></label>
					</th>
					<td>
						<label class="aot-toggle">
							<input type="checkbox" name="aot_logging_enabled" value="1" <?php checked( 1, $logging_enabled ); ?>>
							<span class="aot-toggle-slider"></span>
						</label>
						<p class="description">
							<?php esc_html_e( 'Record every deletion attempt (successful and blocked) with user details, IP address, date and time.', 'advance-order-table' ); ?>
						</p>
					</td>
				</tr>
			</table>
		</div>

		<!-- Password Section -->
		<div class="aot-settings-section">
			<h2><?php esc_html_e( 'Delete Protection Password', 'advance-order-table' ); ?></h2>

			<?php if ( $has_password ) : ?>
				<div class="aot-password-status aot-password-set">
					<span class="dashicons dashicons-yes-alt"></span>
					<?php esc_html_e( 'A delete protection password is currently set.', 'advance-order-table' ); ?>
				</div>
			<?php else : ?>
				<div class="aot-password-status aot-password-not-set">
					<span class="dashicons dashicons-warning"></span>
					<?php esc_html_e( 'No delete protection password is set! Orders cannot be deleted until you set a password.', 'advance-order-table' ); ?>
				</div>
			<?php endif; ?>

			<table class="form-table aot-form-table">
				<tr>
					<th scope="row">
						<label for="aot_new_password">
							<?php echo $has_password ? esc_html__( 'Change Password', 'advance-order-table' ) : esc_html__( 'Set Password', 'advance-order-table' ); ?>
						</label>
					</th>
					<td>
						<div class="aot-password-field">
							<input type="password" id="aot_new_password" name="aot_new_password"
								class="regular-text" autocomplete="new-password"
								placeholder="<?php esc_attr_e( 'Enter new password...', 'advance-order-table' ); ?>">
							<button type="button" class="button aot-toggle-password" data-target="aot_new_password">
								<span class="dashicons dashicons-visibility"></span>
							</button>
						</div>
						<p class="description">
							<?php esc_html_e( 'Leave blank to keep the existing password unchanged.', 'advance-order-table' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row">
						<label for="aot_confirm_password"><?php esc_html_e( 'Confirm Password', 'advance-order-table' ); ?></label>
					</th>
					<td>
						<div class="aot-password-field">
							<input type="password" id="aot_confirm_password" name="aot_confirm_password"
								class="regular-text" autocomplete="new-password"
								placeholder="<?php esc_attr_e( 'Confirm new password...', 'advance-order-table' ); ?>">
							<button type="button" class="button aot-toggle-password" data-target="aot_confirm_password">
								<span class="dashicons dashicons-visibility"></span>
							</button>
						</div>
					</td>
				</tr>
			</table>
		</div>

		<!-- Info Box -->
		<div class="aot-settings-section aot-info-box">
			<h3><span class="dashicons dashicons-info"></span> <?php esc_html_e( 'How It Works', 'advance-order-table' ); ?></h3>
			<ol>
				<li><?php esc_html_e( 'When a new order is placed, it is immediately backed up to the plugin\'s own database table.', 'advance-order-table' ); ?></li>
				<li><?php esc_html_e( 'When an admin tries to delete or trash an order, a password prompt appears.', 'advance-order-table' ); ?></li>
				<li><?php esc_html_e( 'If the correct password is entered, the deletion is allowed and logged.', 'advance-order-table' ); ?></li>
				<li><?php esc_html_e( 'If someone bypasses the prompt (e.g., direct URL), the server blocks the deletion and logs the attempt.', 'advance-order-table' ); ?></li>
				<li><?php esc_html_e( 'Even if an order is deleted, it remains safely stored in the Backup Orders table and can be restored.', 'advance-order-table' ); ?></li>
			</ol>
		</div>

		<p class="submit">
			<button type="submit" class="button button-primary button-large">
				<?php esc_html_e( 'Save Settings', 'advance-order-table' ); ?>
			</button>
		</p>
	</form>

	<!-- Plugin Info -->
	<div class="aot-plugin-info">
		<p>
			<strong>Advance Order Table</strong> v<?php echo esc_html( AOT_VERSION ); ?>
			&nbsp;|&nbsp;
			<?php esc_html_e( 'By', 'advance-order-table' ); ?>
			<a href="https://absoftlab.com" target="_blank">absoftlab</a>
			&nbsp;|&nbsp;
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=aot-orders' ) ); ?>"><?php esc_html_e( 'Backup Orders', 'advance-order-table' ); ?></a>
			&nbsp;|&nbsp;
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=aot-deletion-logs' ) ); ?>"><?php esc_html_e( 'Deletion Logs', 'advance-order-table' ); ?></a>
		</p>
	</div>
</div>
