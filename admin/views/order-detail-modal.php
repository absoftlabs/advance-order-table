<?php
/**
 * Modal content for order detail view.
 * Variables available: $backup, $items, $billing, $notes
 */
defined( 'ABSPATH' ) || exit;

$statuses    = wc_get_order_statuses();
$status_key  = 'wc-' . $backup->order_status;
$status_label= $statuses[ $status_key ] ?? ucfirst( $backup->order_status );
$currency_sym = get_woocommerce_currency_symbol( $backup->order_currency );
?>

<div class="aot-detail-header">
	<div class="aot-detail-meta">
		<span><strong><?php esc_html_e( 'Order', 'advance-order-table' ); ?>:</strong> #<?php echo esc_html( $backup->order_number ); ?></span>
		<span><strong><?php esc_html_e( 'Date', 'advance-order-table' ); ?>:</strong>
			<?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i', strtotime( $backup->order_date ) ) ); ?>
		</span>
		<span class="aot-status aot-status-<?php echo esc_attr( $backup->order_status ); ?>">
			<?php echo esc_html( $status_label ); ?>
		</span>
		<?php if ( $backup->is_deleted ) : ?>
			<span class="aot-tag aot-tag-deleted"><?php esc_html_e( 'DELETED', 'advance-order-table' ); ?></span>
		<?php endif; ?>
	</div>
</div>

<div class="aot-detail-grid">
	<!-- Customer Info -->
	<div class="aot-detail-box">
		<h3><?php esc_html_e( 'Customer', 'advance-order-table' ); ?></h3>
		<table>
			<tr><th><?php esc_html_e( 'Name', 'advance-order-table' ); ?></th><td><?php echo esc_html( $backup->customer_name ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Email', 'advance-order-table' ); ?></th><td><?php echo esc_html( $backup->customer_email ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Phone', 'advance-order-table' ); ?></th><td><?php echo esc_html( $backup->customer_phone ?: '—' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Customer ID', 'advance-order-table' ); ?></th><td><?php echo esc_html( $backup->customer_id ?: __( 'Guest', 'advance-order-table' ) ); ?></td></tr>
		</table>
	</div>

	<!-- Billing Address -->
	<div class="aot-detail-box">
		<h3><?php esc_html_e( 'Billing Address', 'advance-order-table' ); ?></h3>
		<?php if ( ! empty( $billing ) ) : ?>
			<address>
				<?php echo esc_html( trim( ( $billing['first_name'] ?? '' ) . ' ' . ( $billing['last_name'] ?? '' ) ) ); ?><br>
				<?php if ( ! empty( $billing['company'] ) ) echo esc_html( $billing['company'] ) . '<br>'; ?>
				<?php echo esc_html( $billing['address_1'] ?? '' ); ?><br>
				<?php if ( ! empty( $billing['address_2'] ) ) echo esc_html( $billing['address_2'] ) . '<br>'; ?>
				<?php echo esc_html( trim( ( $billing['city'] ?? '' ) . ', ' . ( $billing['state'] ?? '' ) . ' ' . ( $billing['postcode'] ?? '' ) ) ); ?><br>
				<?php echo esc_html( $billing['country'] ?? '' ); ?>
			</address>
		<?php else : ?>
			<p class="aot-muted"><?php esc_html_e( 'No billing address', 'advance-order-table' ); ?></p>
		<?php endif; ?>
	</div>

	<!-- Payment -->
	<div class="aot-detail-box">
		<h3><?php esc_html_e( 'Payment', 'advance-order-table' ); ?></h3>
		<table>
			<tr><th><?php esc_html_e( 'Method', 'advance-order-table' ); ?></th>
				<td><?php echo esc_html( $backup->payment_method_title ?: $backup->payment_method ?: '—' ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Total', 'advance-order-table' ); ?></th>
				<td><strong><?php echo esc_html( $currency_sym . number_format( (float) $backup->order_total, 2 ) ); ?></strong></td></tr>
			<tr><th><?php esc_html_e( 'Currency', 'advance-order-table' ); ?></th>
				<td><?php echo esc_html( $backup->order_currency ); ?></td></tr>
		</table>
	</div>

	<!-- Deletion Info -->
	<?php if ( $backup->is_deleted ) : ?>
	<div class="aot-detail-box aot-detail-box-danger">
		<h3><?php esc_html_e( 'Deletion Info', 'advance-order-table' ); ?></h3>
		<table>
			<tr><th><?php esc_html_e( 'Deleted At', 'advance-order-table' ); ?></th>
				<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i:s', strtotime( $backup->deleted_at ) ) ); ?></td></tr>
			<tr><th><?php esc_html_e( 'Deleted By', 'advance-order-table' ); ?></th>
				<td><?php echo esc_html( $backup->deleted_by_name ?: __( 'Unknown', 'advance-order-table' ) ); ?></td></tr>
		</table>
	</div>
	<?php endif; ?>
</div>

<!-- Order Items -->
<?php if ( ! empty( $items ) ) : ?>
<div class="aot-detail-items">
	<h3><?php esc_html_e( 'Order Items', 'advance-order-table' ); ?></h3>
	<table class="aot-items-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Product', 'advance-order-table' ); ?></th>
				<th><?php esc_html_e( 'SKU', 'advance-order-table' ); ?></th>
				<th><?php esc_html_e( 'Qty', 'advance-order-table' ); ?></th>
				<th><?php esc_html_e( 'Subtotal', 'advance-order-table' ); ?></th>
				<th><?php esc_html_e( 'Total', 'advance-order-table' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php foreach ( $items as $item ) :
			if ( isset( $item['type'] ) && in_array( $item['type'], [ 'fee', 'shipping' ], true ) ) continue;
		?>
			<tr>
				<td>
					<?php echo esc_html( $item['name'] ); ?>
					<?php if ( ! empty( $item['variation_id'] ) ) : ?>
						<small class="aot-muted">(#<?php echo esc_html( $item['variation_id'] ); ?>)</small>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( $item['sku'] ?? '—' ); ?></td>
				<td><?php echo esc_html( $item['quantity'] ?? 1 ); ?></td>
				<td><?php echo esc_html( $currency_sym . number_format( (float) ( $item['subtotal'] ?? 0 ), 2 ) ); ?></td>
				<td><?php echo esc_html( $currency_sym . number_format( (float) ( $item['total'] ?? 0 ), 2 ) ); ?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<tfoot>
			<?php foreach ( $items as $item ) :
				if ( ! isset( $item['type'] ) || ! in_array( $item['type'], [ 'fee', 'shipping' ], true ) ) continue;
			?>
			<tr class="aot-row-subtotal">
				<td colspan="4"><em><?php echo esc_html( ucfirst( $item['type'] ) . ': ' . $item['name'] ); ?></em></td>
				<td><?php echo esc_html( $currency_sym . number_format( (float) ( $item['total'] ?? 0 ), 2 ) ); ?></td>
			</tr>
			<?php endforeach; ?>
			<tr class="aot-row-total">
				<td colspan="4"><strong><?php esc_html_e( 'Order Total', 'advance-order-table' ); ?></strong></td>
				<td><strong><?php echo esc_html( $currency_sym . number_format( (float) $backup->order_total, 2 ) ); ?></strong></td>
			</tr>
		</tfoot>
	</table>
</div>
<?php endif; ?>

<!-- Order Notes -->
<?php if ( ! empty( $notes ) ) : ?>
<div class="aot-detail-notes">
	<h3><?php esc_html_e( 'Order Notes', 'advance-order-table' ); ?></h3>
	<ul class="aot-notes-list">
		<?php foreach ( $notes as $note ) : ?>
			<li class="<?php echo $note['customer_note'] ? 'aot-customer-note' : ''; ?>">
				<div class="aot-note-meta">
					<span class="aot-note-by"><?php echo esc_html( $note['added_by'] ); ?></span>
					<span class="aot-note-date"><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' H:i', strtotime( $note['date'] ) ) ); ?></span>
					<?php if ( $note['customer_note'] ) : ?>
						<span class="aot-tag aot-tag-info"><?php esc_html_e( 'Customer Note', 'advance-order-table' ); ?></span>
					<?php endif; ?>
				</div>
				<div class="aot-note-content"><?php echo wp_kses_post( $note['content'] ); ?></div>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
<?php endif; ?>
