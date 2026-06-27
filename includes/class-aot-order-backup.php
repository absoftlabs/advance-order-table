<?php
defined( 'ABSPATH' ) || exit;

class AOT_Order_Backup {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	private function init() {
		if ( ! get_option( 'aot_backup_enabled', 1 ) ) {
			return;
		}

		// New order created
		add_action( 'woocommerce_new_order', [ $this, 'backup_order' ], 20, 1 );

		// Order updated (status change, edit, etc.)
		add_action( 'woocommerce_update_order', [ $this, 'backup_order' ], 20, 1 );

		// Also catch checkout order creation
		add_action( 'woocommerce_checkout_order_created', [ $this, 'backup_order_object' ], 20, 1 );

		// Mark as deleted when order is permanently deleted (legacy post storage)
		add_action( 'before_delete_post', [ $this, 'mark_as_deleted_legacy' ], 999, 1 );

		// Mark as deleted for HPOS
		add_action( 'woocommerce_before_delete_order', [ $this, 'mark_as_deleted_hpos' ], 999, 1 );

		// Mark as trashed
		add_action( 'wp_trash_post', [ $this, 'mark_as_trashed_legacy' ], 999, 1 );
		add_action( 'woocommerce_before_trash_order', [ $this, 'mark_as_deleted_hpos' ], 999, 1 );
	}

	public function backup_order( $order_id ) {
		if ( ! $order_id ) {
			return;
		}
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$this->save_order_to_backup( $order );
	}

	public function backup_order_object( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$this->save_order_to_backup( $order );
	}

	private function save_order_to_backup( WC_Order $order ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aot_order_backups';

		$billing  = $this->get_address( $order, 'billing' );
		$shipping = $this->get_address( $order, 'shipping' );
		$items    = $this->get_order_items( $order );
		$notes    = $this->get_order_notes( $order );
		$meta     = $this->get_order_meta( $order );

		$customer_name = trim(
			$order->get_billing_first_name() . ' ' . $order->get_billing_last_name()
		);

		$data = [
			'order_id'            => $order->get_id(),
			'order_number'        => $order->get_order_number(),
			'order_status'        => $order->get_status(),
			'order_date'          => $order->get_date_created() ? $order->get_date_created()->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' ),
			'modified_date'       => $order->get_date_modified() ? $order->get_date_modified()->date( 'Y-m-d H:i:s' ) : current_time( 'mysql' ),
			'customer_id'         => $order->get_customer_id(),
			'customer_email'      => $order->get_billing_email(),
			'customer_name'       => $customer_name,
			'customer_phone'      => $order->get_billing_phone(),
			'billing_address'     => wp_json_encode( $billing ),
			'shipping_address'    => wp_json_encode( $shipping ),
			'payment_method'      => $order->get_payment_method(),
			'payment_method_title'=> $order->get_payment_method_title(),
			'order_total'         => $order->get_total(),
			'order_currency'      => $order->get_currency(),
			'order_items'         => wp_json_encode( $items ),
			'order_notes'         => wp_json_encode( $notes ),
			'order_meta'          => wp_json_encode( $meta ),
			'last_updated'        => current_time( 'mysql' ),
		];

		$existing = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$table} WHERE order_id = %d",
			$order->get_id()
		) );

		if ( $existing ) {
			$wpdb->update(
				$table,
				$data,
				[ 'order_id' => $order->get_id() ],
				array_fill( 0, count( $data ), '%s' ),
				[ '%d' ]
			);
		} else {
			$data['backup_date'] = current_time( 'mysql' );
			$data['is_deleted']  = 0;
			$wpdb->insert(
				$table,
				$data,
				array_fill( 0, count( $data ), '%s' )
			);
		}
	}

	public function mark_as_deleted_legacy( $post_id ) {
		if ( get_post_type( $post_id ) !== 'shop_order' ) {
			return;
		}
		$this->mark_deleted_in_db( $post_id );
	}

	public function mark_as_trashed_legacy( $post_id ) {
		if ( get_post_type( $post_id ) !== 'shop_order' ) {
			return;
		}
		$this->mark_deleted_in_db( $post_id, 'trashed' );
	}

	public function mark_as_deleted_hpos( $order_id ) {
		$this->mark_deleted_in_db( $order_id );
	}

	private function mark_deleted_in_db( $order_id, $type = 'deleted' ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aot_order_backups';

		$user = wp_get_current_user();

		// Ensure there's a backup before marking deleted
		$existing = $wpdb->get_var( $wpdb->prepare(
			"SELECT id FROM {$table} WHERE order_id = %d",
			$order_id
		) );

		if ( ! $existing ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				$this->save_order_to_backup( $order );
			}
		}

		$wpdb->update(
			$table,
			[
				'is_deleted'      => 1,
				'deleted_at'      => current_time( 'mysql' ),
				'deleted_by'      => $user->ID,
				'deleted_by_name' => $user->display_name ?: $user->user_login,
				'last_updated'    => current_time( 'mysql' ),
			],
			[ 'order_id' => absint( $order_id ) ],
			[ '%d', '%s', '%d', '%s', '%s' ],
			[ '%d' ]
		);
	}

	private function get_address( WC_Order $order, $type ) {
		$fields = [
			'first_name', 'last_name', 'company', 'address_1',
			'address_2', 'city', 'state', 'postcode', 'country', 'email', 'phone',
		];
		$address = [];
		foreach ( $fields as $field ) {
			$method = "get_{$type}_{$field}";
			if ( method_exists( $order, $method ) ) {
				$address[ $field ] = $order->$method();
			}
		}
		return $address;
	}

	private function get_order_items( WC_Order $order ) {
		$items = [];
		foreach ( $order->get_items() as $item_id => $item ) {
			$product   = $item->get_product();
			$items[]   = [
				'item_id'     => $item_id,
				'name'        => $item->get_name(),
				'product_id'  => $item->get_product_id(),
				'variation_id'=> $item->get_variation_id(),
				'quantity'    => $item->get_quantity(),
				'subtotal'    => $item->get_subtotal(),
				'total'       => $item->get_total(),
				'tax'         => $item->get_total_tax(),
				'sku'         => $product ? $product->get_sku() : '',
			];
		}
		// Include fees
		foreach ( $order->get_items( 'fee' ) as $item_id => $item ) {
			$items[] = [
				'item_id'  => $item_id,
				'type'     => 'fee',
				'name'     => $item->get_name(),
				'total'    => $item->get_total(),
				'tax'      => $item->get_total_tax(),
			];
		}
		// Include shipping
		foreach ( $order->get_items( 'shipping' ) as $item_id => $item ) {
			$items[] = [
				'item_id'  => $item_id,
				'type'     => 'shipping',
				'name'     => $item->get_name(),
				'total'    => $item->get_total(),
				'tax'      => $item->get_total_tax(),
			];
		}
		return $items;
	}

	private function get_order_notes( WC_Order $order ) {
		$notes  = [];
		$raw_notes = wc_get_order_notes( [ 'order_id' => $order->get_id() ] );
		foreach ( $raw_notes as $note ) {
			$notes[] = [
				'content'    => $note->content,
				'date'       => $note->date_created->date( 'Y-m-d H:i:s' ),
				'added_by'   => $note->added_by,
				'customer_note' => $note->customer_note,
			];
		}
		return $notes;
	}

	private function get_order_meta( WC_Order $order ) {
		$meta = [];
		foreach ( $order->get_meta_data() as $meta_item ) {
			$data = $meta_item->get_data();
			if ( substr( $data['key'], 0, 1 ) !== '_' ) {
				$meta[ $data['key'] ] = $data['value'];
			}
		}
		return $meta;
	}

	/**
	 * Get backup orders from DB.
	 */
	public static function get_backups( $args = [] ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aot_order_backups';

		$defaults = [
			'per_page'   => 20,
			'page'       => 1,
			'is_deleted' => '',
			'search'     => '',
			'status'     => '',
			'date_from'  => '',
			'date_to'    => '',
			'orderby'    => 'order_date',
			'order'      => 'DESC',
		];
		$args = wp_parse_args( $args, $defaults );

		$where   = [];
		$prepare = [];

		if ( $args['is_deleted'] !== '' ) {
			$where[]   = 'is_deleted = %d';
			$prepare[] = absint( $args['is_deleted'] );
		}
		if ( ! empty( $args['status'] ) ) {
			$where[]   = 'order_status = %s';
			$prepare[] = $args['status'];
		}
		if ( ! empty( $args['search'] ) ) {
			$where[]   = '(order_number LIKE %s OR customer_email LIKE %s OR customer_name LIKE %s OR customer_phone LIKE %s)';
			$s         = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$prepare[] = $s;
			$prepare[] = $s;
			$prepare[] = $s;
			$prepare[] = $s;
		}
		if ( ! empty( $args['date_from'] ) ) {
			$where[]   = 'order_date >= %s';
			$prepare[] = $args['date_from'] . ' 00:00:00';
		}
		if ( ! empty( $args['date_to'] ) ) {
			$where[]   = 'order_date <= %s';
			$prepare[] = $args['date_to'] . ' 23:59:59';
		}

		$where_sql = $where ? 'WHERE ' . implode( ' AND ', $where ) : '';

		$allowed_orderby = [ 'id', 'order_id', 'order_number', 'order_date', 'order_total', 'customer_name', 'order_status', 'deleted_at' ];
		$allowed_order   = [ 'ASC', 'DESC' ];
		$orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'order_date';
		$order   = in_array( strtoupper( $args['order'] ), $allowed_order, true ) ? strtoupper( $args['order'] ) : 'DESC';

		$offset = ( absint( $args['page'] ) - 1 ) * absint( $args['per_page'] );

		$count_sql = "SELECT COUNT(*) FROM {$table} {$where_sql}";
		$data_sql  = "SELECT * FROM {$table} {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";

		if ( $prepare ) {
			$total = $wpdb->get_var( $wpdb->prepare( $count_sql, $prepare ) ); // phpcs:ignore
			$rows  = $wpdb->get_results( $wpdb->prepare( $data_sql, array_merge( $prepare, [ absint( $args['per_page'] ), $offset ] ) ) ); // phpcs:ignore
		} else {
			$total = $wpdb->get_var( $count_sql ); // phpcs:ignore
			$rows  = $wpdb->get_results( $wpdb->prepare( $data_sql, absint( $args['per_page'] ), $offset ) ); // phpcs:ignore
		}

		return [ 'total' => (int) $total, 'rows' => $rows ];
	}

	public static function get_single_backup( $order_id ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aot_order_backups';
		return $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table} WHERE order_id = %d",
			absint( $order_id )
		) );
	}
}
