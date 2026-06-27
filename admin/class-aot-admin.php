<?php
defined( 'ABSPATH' ) || exit;

class AOT_Admin {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	private function init() {
		add_action( 'admin_menu', [ $this, 'add_menu_pages' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		add_action( 'admin_post_aot_save_settings', [ $this, 'handle_save_settings' ] );
		add_action( 'admin_post_aot_restore_order', [ $this, 'handle_restore_order' ] );
		add_action( 'wp_ajax_aot_get_order_detail', [ $this, 'ajax_order_detail' ] );
		add_filter( 'plugin_action_links_' . AOT_PLUGIN_BASENAME, [ $this, 'add_plugin_links' ] );
	}

	public function add_menu_pages() {
		add_menu_page(
			__( 'Advance Order Table', 'advance-order-table' ),
			__( 'Order Backup', 'advance-order-table' ),
			'manage_woocommerce',
			'aot-orders',
			[ $this, 'page_backup_orders' ],
			'dashicons-shield',
			56
		);

		add_submenu_page(
			'aot-orders',
			__( 'Backup Orders', 'advance-order-table' ),
			__( 'Backup Orders', 'advance-order-table' ),
			'manage_woocommerce',
			'aot-orders',
			[ $this, 'page_backup_orders' ]
		);

		add_submenu_page(
			'aot-orders',
			__( 'Deletion Logs', 'advance-order-table' ),
			__( 'Deletion Logs', 'advance-order-table' ),
			'manage_woocommerce',
			'aot-deletion-logs',
			[ $this, 'page_deletion_logs' ]
		);

		add_submenu_page(
			'aot-orders',
			__( 'Settings', 'advance-order-table' ),
			__( 'Settings', 'advance-order-table' ),
			'manage_options',
			'aot-settings',
			[ $this, 'page_settings' ]
		);
	}

	public function enqueue_assets( $hook ) {
		$aot_pages = [
			'toplevel_page_aot-orders',
			'order-backup_page_aot-deletion-logs',
			'order-backup_page_aot-settings',
		];

		if ( ! in_array( $hook, $aot_pages, true ) ) {
			return;
		}

		wp_enqueue_style(
			'aot-admin',
			AOT_PLUGIN_URL . 'assets/css/aot-admin.css',
			[],
			AOT_VERSION
		);

		wp_enqueue_script(
			'aot-admin',
			AOT_PLUGIN_URL . 'assets/js/aot-admin.js',
			[ 'jquery' ],
			AOT_VERSION,
			true
		);

		wp_localize_script( 'aot-admin', 'aotAdmin', [
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'aot_protection_nonce' ),
		] );
	}

	// -----------------------------------------------------------------------
	// Page renderers
	// -----------------------------------------------------------------------

	public function page_backup_orders() {
		require_once AOT_PLUGIN_DIR . 'admin/views/page-backup-orders.php';
	}

	public function page_deletion_logs() {
		require_once AOT_PLUGIN_DIR . 'admin/views/page-deletion-logs.php';
	}

	public function page_settings() {
		require_once AOT_PLUGIN_DIR . 'admin/views/page-settings.php';
	}

	// -----------------------------------------------------------------------
	// Form handlers
	// -----------------------------------------------------------------------

	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'advance-order-table' ) );
		}
		check_admin_referer( 'aot_save_settings' );

		update_option( 'aot_protection_enabled', isset( $_POST['aot_protection_enabled'] ) ? 1 : 0 );
		update_option( 'aot_backup_enabled', isset( $_POST['aot_backup_enabled'] ) ? 1 : 0 );
		update_option( 'aot_logging_enabled', isset( $_POST['aot_logging_enabled'] ) ? 1 : 0 );

		if ( ! empty( $_POST['aot_new_password'] ) ) {
			$new_pass = sanitize_text_field( wp_unslash( $_POST['aot_new_password'] ) );
			$confirm  = sanitize_text_field( wp_unslash( $_POST['aot_confirm_password'] ?? '' ) );
			if ( $new_pass === $confirm ) {
				update_option( 'aot_delete_password', wp_hash_password( $new_pass ) );
				$notice = 'saved_with_password';
			} else {
				wp_safe_redirect( add_query_arg( [ 'page' => 'aot-settings', 'notice' => 'password_mismatch' ], admin_url( 'admin.php' ) ) );
				exit;
			}
		} else {
			$notice = 'saved';
		}

		wp_safe_redirect( add_query_arg( [ 'page' => 'aot-settings', 'notice' => $notice ], admin_url( 'admin.php' ) ) );
		exit;
	}

	public function handle_restore_order() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'advance-order-table' ) );
		}
		check_admin_referer( 'aot_restore_order' );

		$order_id = absint( $_POST['order_id'] ?? 0 );
		if ( ! $order_id ) {
			wp_die( esc_html__( 'Invalid order ID.', 'advance-order-table' ) );
		}

		$backup = AOT_Order_Backup::get_single_backup( $order_id );
		if ( ! $backup ) {
			wp_die( esc_html__( 'Backup not found.', 'advance-order-table' ) );
		}

		// Only restore if the original order no longer exists or was deleted
		$existing_order = wc_get_order( $order_id );
		if ( $existing_order && $existing_order->get_status() !== 'trash' ) {
			wp_safe_redirect( add_query_arg( [ 'page' => 'aot-orders', 'notice' => 'already_exists' ], admin_url( 'admin.php' ) ) );
			exit;
		}

		// Create a new WC order with backup data
		$billing  = json_decode( $backup->billing_address, true ) ?: [];
		$shipping = json_decode( $backup->shipping_address, true ) ?: [];
		$items    = json_decode( $backup->order_items, true ) ?: [];

		$new_order = wc_create_order( [
			'status'      => $backup->order_status,
			'customer_id' => $backup->customer_id,
		] );

		if ( is_wp_error( $new_order ) ) {
			wp_die( esc_html__( 'Failed to create order.', 'advance-order-table' ) );
		}

		// Set addresses
		$new_order->set_address( $billing, 'billing' );
		$new_order->set_address( $shipping, 'shipping' );
		$new_order->set_payment_method( $backup->payment_method );
		$new_order->set_payment_method_title( $backup->payment_method_title );
		$new_order->set_currency( $backup->order_currency );

		foreach ( $items as $item_data ) {
			if ( isset( $item_data['type'] ) && $item_data['type'] === 'fee' ) {
				$fee = new WC_Order_Item_Fee();
				$fee->set_name( $item_data['name'] );
				$fee->set_total( $item_data['total'] );
				$new_order->add_item( $fee );
			} elseif ( ! isset( $item_data['type'] ) && isset( $item_data['product_id'] ) ) {
				$product = wc_get_product( $item_data['product_id'] );
				if ( $product ) {
					$new_order->add_product( $product, $item_data['quantity'] );
				}
			}
		}

		$new_order->calculate_totals();
		$new_order->add_order_note(
			sprintf(
				/* translators: 1: original order ID */
				__( 'Order restored from Advance Order Table backup (original order ID: %d).', 'advance-order-table' ),
				$order_id
			),
			false,
			true
		);
		$new_order->save();

		wp_safe_redirect( add_query_arg( [ 'page' => 'aot-orders', 'notice' => 'restored', 'new_order_id' => $new_order->get_id() ], admin_url( 'admin.php' ) ) );
		exit;
	}

	// -----------------------------------------------------------------------
	// AJAX
	// -----------------------------------------------------------------------

	public function ajax_order_detail() {
		check_ajax_referer( 'aot_protection_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'advance-order-table' ) ] );
		}

		$order_id = absint( $_POST['order_id'] ?? 0 );
		$backup   = AOT_Order_Backup::get_single_backup( $order_id );

		if ( ! $backup ) {
			wp_send_json_error( [ 'message' => __( 'Backup not found.', 'advance-order-table' ) ] );
		}

		$items   = json_decode( $backup->order_items, true ) ?: [];
		$billing = json_decode( $backup->billing_address, true ) ?: [];
		$notes   = json_decode( $backup->order_notes, true ) ?: [];

		ob_start();
		include AOT_PLUGIN_DIR . 'admin/views/order-detail-modal.php';
		$html = ob_get_clean();

		wp_send_json_success( [ 'html' => $html ] );
	}

	public function add_plugin_links( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=aot-settings' ) ) . '">' . esc_html__( 'Settings', 'advance-order-table' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}
}
