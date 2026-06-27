<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap aot-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-shield"></span>
		<?php esc_html_e( 'Advance Order Table — Backup Orders', 'advance-order-table' ); ?>
	</h1>
	<hr class="wp-header-end">

	<?php
	// Notices
	$notice = sanitize_key( $_GET['notice'] ?? '' );
	if ( $notice === 'restored' ) {
		$new_id = absint( $_GET['new_order_id'] ?? 0 );
		echo '<div class="notice notice-success is-dismissible"><p>'
			. sprintf(
				/* translators: %s: order ID */
				esc_html__( 'Order restored successfully! New Order ID: #%s', 'advance-order-table' ),
				esc_html( $new_id )
			)
			. '</p></div>';
	}
	if ( $notice === 'already_exists' ) {
		echo '<div class="notice notice-warning is-dismissible"><p>'
			. esc_html__( 'This order already exists and is not deleted. No action taken.', 'advance-order-table' )
			. '</p></div>';
	}
	?>

	<!-- Filter Bar -->
	<form method="get" class="aot-filter-form" action="">
		<input type="hidden" name="page" value="aot-orders">

		<div class="aot-filter-row">
			<div class="aot-filter-group">
				<label><?php esc_html_e( 'Show', 'advance-order-table' ); ?></label>
				<select name="is_deleted">
					<option value="" <?php selected( '', $_GET['is_deleted'] ?? '' ); ?>><?php esc_html_e( 'All Orders', 'advance-order-table' ); ?></option>
					<option value="0" <?php selected( '0', $_GET['is_deleted'] ?? '' ); ?>><?php esc_html_e( 'Active Orders', 'advance-order-table' ); ?></option>
					<option value="1" <?php selected( '1', $_GET['is_deleted'] ?? '' ); ?>><?php esc_html_e( 'Deleted Orders', 'advance-order-table' ); ?></option>
				</select>
			</div>

			<div class="aot-filter-group">
				<label><?php esc_html_e( 'Status', 'advance-order-table' ); ?></label>
				<select name="status">
					<option value=""><?php esc_html_e( 'All Statuses', 'advance-order-table' ); ?></option>
					<?php
					$statuses = wc_get_order_statuses();
					$sel_status = sanitize_text_field( $_GET['status'] ?? '' );
					foreach ( $statuses as $key => $label ) :
						$key_clean = str_replace( 'wc-', '', $key );
					?>
						<option value="<?php echo esc_attr( $key_clean ); ?>" <?php selected( $key_clean, $sel_status ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="aot-filter-group">
				<label><?php esc_html_e( 'From', 'advance-order-table' ); ?></label>
				<input type="date" name="date_from" value="<?php echo esc_attr( $_GET['date_from'] ?? '' ); ?>">
			</div>

			<div class="aot-filter-group">
				<label><?php esc_html_e( 'To', 'advance-order-table' ); ?></label>
				<input type="date" name="date_to" value="<?php echo esc_attr( $_GET['date_to'] ?? '' ); ?>">
			</div>

			<div class="aot-filter-group aot-filter-search">
				<label><?php esc_html_e( 'Search', 'advance-order-table' ); ?></label>
				<input type="text" name="s" value="<?php echo esc_attr( $_GET['s'] ?? '' ); ?>"
					placeholder="<?php esc_attr_e( 'Order #, customer name, email, phone...', 'advance-order-table' ); ?>">
			</div>

			<div class="aot-filter-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'advance-order-table' ); ?></button>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=aot-orders' ) ); ?>" class="button">
					<?php esc_html_e( 'Reset', 'advance-order-table' ); ?>
				</a>
			</div>
		</div>
	</form>

	<?php
	$args = [
		'per_page'   => 20,
		'page'       => max( 1, absint( $_GET['paged'] ?? 1 ) ),
		'is_deleted' => isset( $_GET['is_deleted'] ) && $_GET['is_deleted'] !== '' ? absint( $_GET['is_deleted'] ) : '',
		'status'     => sanitize_text_field( $_GET['status'] ?? '' ),
		'search'     => sanitize_text_field( $_GET['s'] ?? '' ),
		'date_from'  => sanitize_text_field( $_GET['date_from'] ?? '' ),
		'date_to'    => sanitize_text_field( $_GET['date_to'] ?? '' ),
	];

	$result = AOT_Order_Backup::get_backups( $args );
	$rows   = $result['rows'];
	$total  = $result['total'];
	$pages  = ceil( $total / $args['per_page'] );

	$currency_symbol = get_woocommerce_currency_symbol();
	?>

	<!-- Stats Bar -->
	<div class="aot-stats-bar">
		<?php
		global $wpdb;
		$bt = $wpdb->prefix . 'aot_order_backups';
		$total_all     = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$bt}" ); // phpcs:ignore
		$total_deleted = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$bt} WHERE is_deleted = 1" ); // phpcs:ignore
		$total_active  = $total_all - $total_deleted;
		?>
		<div class="aot-stat">
			<span class="aot-stat-number"><?php echo esc_html( number_format( $total_all ) ); ?></span>
			<span class="aot-stat-label"><?php esc_html_e( 'Total Backed Up', 'advance-order-table' ); ?></span>
		</div>
		<div class="aot-stat aot-stat-success">
			<span class="aot-stat-number"><?php echo esc_html( number_format( $total_active ) ); ?></span>
			<span class="aot-stat-label"><?php esc_html_e( 'Active Orders', 'advance-order-table' ); ?></span>
		</div>
		<div class="aot-stat aot-stat-danger">
			<span class="aot-stat-number"><?php echo esc_html( number_format( $total_deleted ) ); ?></span>
			<span class="aot-stat-label"><?php esc_html_e( 'Deleted (Backed Up)', 'advance-order-table' ); ?></span>
		</div>
	</div>

	<!-- Table -->
	<table class="wp-list-table widefat fixed striped aot-orders-table">
		<thead>
			<tr>
				<th class="col-order"><?php esc_html_e( 'Order', 'advance-order-table' ); ?></th>
				<th class="col-date"><?php esc_html_e( 'Date', 'advance-order-table' ); ?></th>
				<th class="col-status"><?php esc_html_e( 'Status', 'advance-order-table' ); ?></th>
				<th class="col-customer"><?php esc_html_e( 'Customer', 'advance-order-table' ); ?></th>
				<th class="col-total"><?php esc_html_e( 'Total', 'advance-order-table' ); ?></th>
				<th class="col-payment"><?php esc_html_e( 'Payment', 'advance-order-table' ); ?></th>
				<th class="col-backup"><?php esc_html_e( 'Backup Status', 'advance-order-table' ); ?></th>
				<th class="col-actions"><?php esc_html_e( 'Actions', 'advance-order-table' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $rows ) ) : ?>
			<tr>
				<td colspan="8" class="aot-no-results">
					<?php esc_html_e( 'No orders found in backup.', 'advance-order-table' ); ?>
				</td>
			</tr>
		<?php else : ?>
			<?php foreach ( $rows as $row ) :
				$statuses    = wc_get_order_statuses();
				$status_key  = 'wc-' . $row->order_status;
				$status_label= $statuses[ $status_key ] ?? ucfirst( $row->order_status );
				$currency_sym = get_woocommerce_currency_symbol( $row->order_currency );
				$order_url   = admin_url( 'post.php?post=' . $row->order_id . '&action=edit' );
			?>
			<tr class="<?php echo $row->is_deleted ? 'aot-row-deleted' : ''; ?>">
				<td class="col-order">
					<strong>
						<?php if ( ! $row->is_deleted ) : ?>
							<a href="<?php echo esc_url( $order_url ); ?>">#<?php echo esc_html( $row->order_number ); ?></a>
						<?php else : ?>
							<span class="aot-deleted-badge"><?php esc_html_e( 'DELETED', 'advance-order-table' ); ?></span>
							#<?php echo esc_html( $row->order_number ); ?>
						<?php endif; ?>
					</strong>
					<br><small class="aot-order-id">ID: <?php echo esc_html( $row->order_id ); ?></small>
				</td>
				<td class="col-date">
					<?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row->order_date ) ) ); ?>
				</td>
				<td class="col-status">
					<span class="aot-status aot-status-<?php echo esc_attr( $row->order_status ); ?>">
						<?php echo esc_html( $status_label ); ?>
					</span>
				</td>
				<td class="col-customer">
					<strong><?php echo esc_html( $row->customer_name ); ?></strong><br>
					<a href="mailto:<?php echo esc_attr( $row->customer_email ); ?>" class="aot-email">
						<?php echo esc_html( $row->customer_email ); ?>
					</a><br>
					<?php if ( $row->customer_phone ) : ?>
						<small><?php echo esc_html( $row->customer_phone ); ?></small>
					<?php endif; ?>
				</td>
				<td class="col-total">
					<strong><?php echo esc_html( $currency_sym . number_format( (float) $row->order_total, 2 ) ); ?></strong>
				</td>
				<td class="col-payment">
					<?php echo esc_html( $row->payment_method_title ?: $row->payment_method ); ?>
				</td>
				<td class="col-backup">
					<?php if ( $row->is_deleted ) : ?>
						<span class="aot-tag aot-tag-deleted">
							<?php esc_html_e( 'Deleted', 'advance-order-table' ); ?>
						</span>
						<br><small class="aot-deleted-by">
							<?php
							echo esc_html(
								sprintf(
									/* translators: 1: date, 2: user */
									__( '%1$s by %2$s', 'advance-order-table' ),
									wp_date( get_option( 'date_format' ), strtotime( $row->deleted_at ) ),
									$row->deleted_by_name ?: __( 'Unknown', 'advance-order-table' )
								)
							);
							?>
						</small>
					<?php else : ?>
						<span class="aot-tag aot-tag-active">
							<?php esc_html_e( 'Active', 'advance-order-table' ); ?>
						</span>
						<br><small><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $row->backup_date ) ) ); ?></small>
					<?php endif; ?>
				</td>
				<td class="col-actions">
					<button class="button button-small aot-view-detail"
						data-order-id="<?php echo esc_attr( $row->order_id ); ?>">
						<?php esc_html_e( 'View', 'advance-order-table' ); ?>
					</button>
					<?php if ( $row->is_deleted ) : ?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
							<input type="hidden" name="action" value="aot_restore_order">
							<input type="hidden" name="order_id" value="<?php echo esc_attr( $row->order_id ); ?>">
							<?php wp_nonce_field( 'aot_restore_order' ); ?>
							<button type="submit" class="button button-small button-primary"
								onclick="return confirm('<?php esc_attr_e( 'Restore this order?', 'advance-order-table' ); ?>')">
								<?php esc_html_e( 'Restore', 'advance-order-table' ); ?>
							</button>
						</form>
					<?php endif; ?>
				</td>
			</tr>
			<?php endforeach; ?>
		<?php endif; ?>
		</tbody>
	</table>

	<!-- Pagination -->
	<?php if ( $pages > 1 ) : ?>
	<div class="aot-pagination tablenav">
		<div class="tablenav-pages">
			<span class="displaying-num">
				<?php printf( esc_html( _n( '%s item', '%s items', $total, 'advance-order-table' ) ), number_format_i18n( $total ) ); ?>
			</span>
			<?php
			$base_url = remove_query_arg( 'paged' );
			if ( $args['page'] > 1 ) :
			?>
				<a class="prev-page button" href="<?php echo esc_url( add_query_arg( 'paged', $args['page'] - 1, $base_url ) ); ?>">
					&laquo;
				</a>
			<?php endif; ?>
			<span class="paging-input">
				<?php echo esc_html( $args['page'] ); ?> / <?php echo esc_html( $pages ); ?>
			</span>
			<?php if ( $args['page'] < $pages ) : ?>
				<a class="next-page button" href="<?php echo esc_url( add_query_arg( 'paged', $args['page'] + 1, $base_url ) ); ?>">
					&raquo;
				</a>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>
</div>

<!-- Order Detail Modal -->
<div id="aot-order-modal" class="aot-modal" style="display:none;">
	<div class="aot-modal-overlay"></div>
	<div class="aot-modal-content">
		<div class="aot-modal-header">
			<h2><?php esc_html_e( 'Order Details', 'advance-order-table' ); ?></h2>
			<button class="aot-modal-close">&times;</button>
		</div>
		<div class="aot-modal-body" id="aot-modal-body">
			<div class="aot-loading"><?php esc_html_e( 'Loading...', 'advance-order-table' ); ?></div>
		</div>
	</div>
</div>
