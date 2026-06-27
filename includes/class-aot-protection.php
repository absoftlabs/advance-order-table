<?php
defined( 'ABSPATH' ) || exit;

class AOT_Protection {

	private static $instance = null;

	/** Flag to skip double-fire on HPOS when legacy hook also fires. */
	private $processed_orders = [];

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init();
		}
		return self::$instance;
	}

	private function init() {
		// AJAX handlers (always register)
		add_action( 'wp_ajax_aot_verify_password', [ $this, 'ajax_verify_password' ] );
		add_action( 'wp_ajax_aot_check_password_set', [ $this, 'ajax_check_password_set' ] );

		if ( ! get_option( 'aot_protection_enabled', 1 ) ) {
			return;
		}

		// Enqueue the protection JS on admin order pages
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );

		// Early catch-all: intercepts HPOS trash/delete URL before WooCommerce handles it.
		// Also covers legacy bulk actions as an extra safety layer.
		add_action( 'admin_init', [ $this, 'admin_init_protection' ] );

		// Server-side protection — legacy CPT-based orders
		add_action( 'before_delete_post', [ $this, 'protect_delete_legacy' ], 1, 1 );
		add_action( 'wp_trash_post',      [ $this, 'protect_trash_legacy' ],  1, 1 );

		// Server-side protection — WooCommerce HPOS (7.0+)
		add_action( 'woocommerce_before_delete_order', [ $this, 'protect_delete_hpos' ], 1, 1 );
		add_action( 'woocommerce_before_trash_order',  [ $this, 'protect_trash_hpos' ],  1, 1 );
	}

	// -----------------------------------------------------------------------
	// Script enqueue
	// -----------------------------------------------------------------------

	public function enqueue_scripts( $hook ) {
		$order_screens = [ 'edit.php', 'post.php', 'post-new.php', 'woocommerce_page_wc-orders' ];
		if ( ! in_array( $hook, $order_screens, true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen ) {
			return;
		}

		// Legacy CPT orders list
		$is_order_list = ( $hook === 'edit.php' && isset( $_GET['post_type'] ) && $_GET['post_type'] === 'shop_order' );

		// Legacy CPT single order detail
		$is_order_detail = ( $hook === 'post.php' && isset( $_GET['post'] ) && get_post_type( absint( $_GET['post'] ) ) === 'shop_order' );

		// HPOS orders list  (wc-orders page without action=edit)
		if ( $hook === 'woocommerce_page_wc-orders' ) {
			$wc_action = sanitize_key( $_GET['action'] ?? '' );
			if ( $wc_action === 'edit' ) {
				$is_order_detail = true;
			} else {
				$is_order_list = true;
			}
		}

		if ( ! $is_order_list && ! $is_order_detail ) {
			return;
		}

		wp_enqueue_style(
			'aot-admin',
			AOT_PLUGIN_URL . 'assets/css/aot-admin.css',
			[],
			AOT_VERSION
		);

		wp_enqueue_script(
			'aot-protection',
			AOT_PLUGIN_URL . 'assets/js/aot-protection.js',
			[ 'jquery' ],
			AOT_VERSION,
			true
		);

		wp_localize_script( 'aot-protection', 'aotProtection', [
			'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'aot_protection_nonce' ),
			'isOrderList'    => $is_order_list ? 1 : 0,
			'isOrderDetail'  => $is_order_detail ? 1 : 0,
			'i18n'           => [
				'modalTitle'     => __( 'Password Required', 'advance-order-table' ),
				'modalDesc'      => __( 'Enter the delete protection password to proceed.', 'advance-order-table' ),
				'placeholder'    => __( 'Enter password...', 'advance-order-table' ),
				'btnConfirm'     => __( 'Confirm Delete', 'advance-order-table' ),
				'btnCancel'      => __( 'Cancel', 'advance-order-table' ),
				'wrongPassword'  => __( 'Incorrect password. Please try again.', 'advance-order-table' ),
				'noPassword'     => __( 'No delete password has been set. Please set one in Advance Order Table settings.', 'advance-order-table' ),
				'verifying'      => __( 'Verifying...', 'advance-order-table' ),
				'protectedMsg'   => __( 'Orders are protected. Password required to delete.', 'advance-order-table' ),
			],
		] );
	}

	// -----------------------------------------------------------------------
	// AJAX handlers
	// -----------------------------------------------------------------------

	public function ajax_verify_password() {
		check_ajax_referer( 'aot_protection_nonce', 'nonce' );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error( [ 'message' => __( 'Unauthorized.', 'advance-order-table' ) ] );
		}

		$stored = get_option( 'aot_delete_password', '' );
		if ( empty( $stored ) ) {
			wp_send_json_error( [
				'message' => __( 'No delete password is set. Please configure it in Advance Order Table → Settings.', 'advance-order-table' ),
				'no_password' => true,
			] );
		}

		$entered = sanitize_text_field( wp_unslash( $_POST['password'] ?? '' ) );
		if ( wp_check_password( $entered, $stored ) ) {
			// Store a short-lived authorization token for this user
			$user_id = get_current_user_id();
			set_transient( 'aot_delete_auth_' . $user_id, '1', 90 ); // 90 seconds
			wp_send_json_success( [ 'message' => __( 'Authorized.', 'advance-order-table' ) ] );
		} else {
			AOT_Logger::log( 0, 'attempt_blocked', __( 'Wrong password entered for delete protection.', 'advance-order-table' ) );
			wp_send_json_error( [ 'message' => __( 'Incorrect password.', 'advance-order-table' ) ] );
		}
	}

	public function ajax_check_password_set() {
		check_ajax_referer( 'aot_protection_nonce', 'nonce' );
		$stored = get_option( 'aot_delete_password', '' );
		wp_send_json_success( [ 'is_set' => ! empty( $stored ) ] );
	}

	// -----------------------------------------------------------------------
	// Early admin_init catch — covers HPOS and any missed cases
	// -----------------------------------------------------------------------

	public function admin_init_protection() {
		// Don't run on AJAX requests (including our own password-verify AJAX)
		if ( wp_doing_ajax() ) {
			return;
		}

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification
		$page   = sanitize_key( $_REQUEST['page'] ?? '' );
		$action = sanitize_key( $_REQUEST['action'] ?? '' );
		// phpcs:enable

		// ---- HPOS single order action (admin.php?page=wc-orders&action=trash&id=123) ----
		if ( $page === 'wc-orders' && in_array( $action, [ 'trash', 'delete' ], true ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification
			$order_id = absint( $_REQUEST['id'] ?? 0 );
			if ( $order_id ) {
				// Mark processed so the later WC hook doesn't double-check
				$this->processed_orders[] = $order_id . '_' . $action;
				$this->verify_auth( $order_id, $action );
			}
			return;
		}

		// ---- HPOS bulk action (admin.php?page=wc-orders with bulk action=trash/delete) ----
		if ( $page === 'wc-orders' ) {
			// phpcs:disable WordPress.Security.NonceVerification
			$bulk = sanitize_key( $_REQUEST['action'] ?? '' );
			if ( $bulk === '-1' || empty( $bulk ) ) {
				$bulk = sanitize_key( $_REQUEST['action2'] ?? '' );
			}
			// phpcs:enable

			if ( in_array( $bulk, [ 'trash', 'delete' ], true ) ) {
				// phpcs:ignore WordPress.Security.NonceVerification
				$ids = array_map( 'absint', (array) ( $_REQUEST['id'] ?? $_REQUEST['post'] ?? [] ) );
				if ( ! empty( $ids ) ) {
					foreach ( $ids as $id ) {
						$this->processed_orders[] = $id . '_' . $bulk;
					}
					// Verify once — covers the whole bulk operation
					$this->verify_auth( (int) reset( $ids ), $bulk );
				}
			}
		}

		// ---- Legacy CPT bulk action (edit.php?post_type=shop_order&action=trash) ----
		// These are already handled by wp_trash_post / before_delete_post hooks.
		// No extra action needed here.
	}

	// -----------------------------------------------------------------------
	// Server-side protection hooks
	// -----------------------------------------------------------------------

	public function protect_delete_legacy( $post_id ) {
		if ( get_post_type( $post_id ) !== 'shop_order' ) {
			return;
		}
		$this->verify_auth( $post_id, 'delete' );
	}

	public function protect_trash_legacy( $post_id ) {
		if ( get_post_type( $post_id ) !== 'shop_order' ) {
			return;
		}
		$this->verify_auth( $post_id, 'trash' );
	}

	public function protect_delete_hpos( $order_id ) {
		if ( in_array( $order_id . '_delete', $this->processed_orders, true ) ) {
			return;
		}
		$this->processed_orders[] = $order_id . '_delete';
		$this->verify_auth( $order_id, 'delete' );
	}

	public function protect_trash_hpos( $order_id ) {
		if ( in_array( $order_id . '_trash', $this->processed_orders, true ) ) {
			return;
		}
		$this->processed_orders[] = $order_id . '_trash';
		$this->verify_auth( $order_id, 'trash' );
	}

	private function verify_auth( $order_id, $action_type ) {
		$user_id = get_current_user_id();
		$auth    = get_transient( 'aot_delete_auth_' . $user_id );

		if ( $auth ) {
			// Authorized — log the action and allow
			$action_label = ( $action_type === 'trash' ) ? 'trash' : 'delete';
			AOT_Logger::log( $order_id, $action_label );
			return;
		}

		// Blocked
		AOT_Logger::log(
			$order_id,
			'attempt_blocked',
			sprintf(
				/* translators: 1: action type */
				__( 'Attempted to %s order without password verification.', 'advance-order-table' ),
				$action_type
			)
		);

		wp_die(
			'<h1>' . esc_html__( 'Order Deletion Blocked', 'advance-order-table' ) . '</h1>'
			. '<p>' . esc_html__( 'Password verification is required to delete orders. Please use the order list page and enter the protection password when prompted.', 'advance-order-table' ) . '</p>'
			. '<p><a href="' . esc_url( admin_url( 'edit.php?post_type=shop_order' ) ) . '">'
			. esc_html__( '← Back to Orders', 'advance-order-table' )
			. '</a></p>',
			esc_html__( 'Action Blocked — Advance Order Table', 'advance-order-table' ),
			[ 'response' => 403 ]
		);
	}
}
