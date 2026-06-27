<?php defined( 'ABSPATH' ) || exit; ?>
<div class="wrap aot-wrap">
	<h1 class="wp-heading-inline">
		<span class="dashicons dashicons-list-view"></span>
		<?php esc_html_e( 'Order Deletion Logs', 'advance-order-table' ); ?>
	</h1>
	<hr class="wp-header-end">

	<p class="description">
		<?php esc_html_e( 'Every order deletion attempt — successful or blocked — is recorded here. The log cannot be altered from the WooCommerce interface.', 'advance-order-table' ); ?>
	</p>

	<!-- Filter Bar -->
	<form method="get" class="aot-filter-form" action="">
		<input type="hidden" name="page" value="aot-deletion-logs">

		<div class="aot-filter-row">
			<div class="aot-filter-group">
				<label><?php esc_html_e( 'Action', 'advance-order-table' ); ?></label>
				<select name="action_type">
					<option value=""><?php esc_html_e( 'All Actions', 'advance-order-table' ); ?></option>
					<option value="delete" <?php selected( 'delete', $_GET['action_type'] ?? '' ); ?>><?php esc_html_e( 'Permanently Deleted', 'advance-order-table' ); ?></option>
					<option value="trash" <?php selected( 'trash', $_GET['action_type'] ?? '' ); ?>><?php esc_html_e( 'Moved to Trash', 'advance-order-table' ); ?></option>
					<option value="attempt_blocked" <?php selected( 'attempt_blocked', $_GET['action_type'] ?? '' ); ?>><?php esc_html_e( 'Blocked Attempt', 'advance-order-table' ); ?></option>
				</select>
			</div>

			<div class="aot-filter-group">
				<label><?php esc_html_e( 'From Date', 'advance-order-table' ); ?></label>
				<input type="date" name="date_from" value="<?php echo esc_attr( $_GET['date_from'] ?? '' ); ?>">
			</div>

			<div class="aot-filter-group">
				<label><?php esc_html_e( 'To Date', 'advance-order-table' ); ?></label>
				<input type="date" name="date_to" value="<?php echo esc_attr( $_GET['date_to'] ?? '' ); ?>">
			</div>

			<div class="aot-filter-group">
				<label><?php esc_html_e( 'Order ID', 'advance-order-table' ); ?></label>
				<input type="number" name="order_id" value="<?php echo esc_attr( absint( $_GET['order_id'] ?? 0 ) ?: '' ); ?>" placeholder="<?php esc_attr_e( 'e.g. 123', 'advance-order-table' ); ?>">
			</div>

			<div class="aot-filter-actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'advance-order-table' ); ?></button>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=aot-deletion-logs' ) ); ?>" class="button">
					<?php esc_html_e( 'Reset', 'advance-order-table' ); ?>
				</a>
			</div>
		</div>
	</form>

	<?php
	$args = [
		'per_page'    => 25,
		'page'        => max( 1, absint( $_GET['paged'] ?? 1 ) ),
		'action_type' => sanitize_key( $_GET['action_type'] ?? '' ),
		'order_id'    => absint( $_GET['order_id'] ?? 0 ) ?: '',
		'date_from'   => sanitize_text_field( $_GET['date_from'] ?? '' ),
		'date_to'     => sanitize_text_field( $_GET['date_to'] ?? '' ),
	];

	$result = AOT_Logger::get_logs( $args );
	$rows   = $result['rows'];
	$total  = $result['total'];
	$pages  = ceil( $total / $args['per_page'] );

	$action_labels = [
		'delete'          => [ 'label' => __( 'Permanently Deleted', 'advance-order-table' ), 'class' => 'aot-tag-deleted' ],
		'trash'           => [ 'label' => __( 'Moved to Trash', 'advance-order-table' ), 'class' => 'aot-tag-trash' ],
		'attempt_blocked' => [ 'label' => __( 'Blocked', 'advance-order-table' ), 'class' => 'aot-tag-blocked' ],
	];
	?>

	<!-- Summary Cards -->
	<?php
	global $wpdb;
	$lt = $wpdb->prefix . 'aot_deletion_logs';
	$count_delete  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$lt} WHERE action_type = 'delete'" ); // phpcs:ignore
	$count_trash   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$lt} WHERE action_type = 'trash'" ); // phpcs:ignore
	$count_blocked = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$lt} WHERE action_type = 'attempt_blocked'" ); // phpcs:ignore
	?>
	<div class="aot-stats-bar">
		<div class="aot-stat aot-stat-danger">
			<span class="aot-stat-number"><?php echo esc_html( number_format( $count_delete ) ); ?></span>
			<span class="aot-stat-label"><?php esc_html_e( 'Permanent Deletions', 'advance-order-table' ); ?></span>
		</div>
		<div class="aot-stat aot-stat-warning">
			<span class="aot-stat-number"><?php echo esc_html( number_format( $count_trash ) ); ?></span>
			<span class="aot-stat-label"><?php esc_html_e( 'Moved to Trash', 'advance-order-table' ); ?></span>
		</div>
		<div class="aot-stat aot-stat-info">
			<span class="aot-stat-number"><?php echo esc_html( number_format( $count_blocked ) ); ?></span>
			<span class="aot-stat-label"><?php esc_html_e( 'Blocked Attempts', 'advance-order-table' ); ?></span>
		</div>
	</div>

	<table class="wp-list-table widefat fixed striped aot-logs-table">
		<thead>
			<tr>
				<th class="col-id">#</th>
				<th class="col-order"><?php esc_html_e( 'Order', 'advance-order-table' ); ?></th>
				<th class="col-action"><?php esc_html_e( 'Action', 'advance-order-table' ); ?></th>
				<th class="col-user"><?php esc_html_e( 'User', 'advance-order-table' ); ?></th>
				<th class="col-role"><?php esc_html_e( 'Role', 'advance-order-table' ); ?></th>
				<th class="col-ip"><?php esc_html_e( 'IP Address', 'advance-order-table' ); ?></th>
				<th class="col-date"><?php esc_html_e( 'Date & Time', 'advance-order-table' ); ?></th>
				<th class="col-notes"><?php esc_html_e( 'Notes', 'advance-order-table' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $rows ) ) : ?>
			<tr>
				<td colspan="8" class="aot-no-results">
					<?php esc_html_e( 'No log entries found.', 'advance-order-table' ); ?>
				</td>
			</tr>
		<?php else : ?>
			<?php foreach ( $rows as $row ) :
				$at   = $action_labels[ $row->action_type ] ?? [ 'label' => ucfirst( $row->action_type ), 'class' => '' ];
				$backup_url = admin_url( 'admin.php?page=aot-orders&s=' . $row->order_id );
			?>
			<tr class="<?php echo $row->action_type === 'attempt_blocked' ? 'aot-row-blocked' : ''; ?>">
				<td class="col-id"><?php echo esc_html( $row->id ); ?></td>
				<td class="col-order">
					<a href="<?php echo esc_url( $backup_url ); ?>" title="<?php esc_attr_e( 'View in backup', 'advance-order-table' ); ?>">
						#<?php echo esc_html( $row->order_number ?: $row->order_id ); ?>
					</a>
					<br><small>ID: <?php echo esc_html( $row->order_id ); ?></small>
				</td>
				<td class="col-action">
					<span class="aot-tag <?php echo esc_attr( $at['class'] ); ?>">
						<?php echo esc_html( $at['label'] ); ?>
					</span>
				</td>
				<td class="col-user">
					<strong><?php echo esc_html( $row->user_display_name ?: $row->user_login ); ?></strong>
					<br><small><?php echo esc_html( $row->user_email ); ?></small>
					<br><small class="aot-muted">@<?php echo esc_html( $row->user_login ); ?></small>
				</td>
				<td class="col-role">
					<?php echo esc_html( $row->user_roles ?: __( 'Unknown', 'advance-order-table' ) ); ?>
				</td>
				<td class="col-ip">
					<code><?php echo esc_html( $row->user_ip ); ?></code>
				</td>
				<td class="col-date">
					<?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i:s', strtotime( $row->action_date ) ) ); ?>
				</td>
				<td class="col-notes">
					<?php echo esc_html( $row->notes ?: '—' ); ?>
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
			if ( $args['page'] > 1 ) : ?>
				<a class="prev-page button" href="<?php echo esc_url( add_query_arg( 'paged', $args['page'] - 1, $base_url ) ); ?>">&laquo;</a>
			<?php endif; ?>
			<span class="paging-input"><?php echo esc_html( $args['page'] ); ?> / <?php echo esc_html( $pages ); ?></span>
			<?php if ( $args['page'] < $pages ) : ?>
				<a class="next-page button" href="<?php echo esc_url( add_query_arg( 'paged', $args['page'] + 1, $base_url ) ); ?>">&raquo;</a>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>
</div>
