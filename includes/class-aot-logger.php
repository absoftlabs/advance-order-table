<?php
defined( 'ABSPATH' ) || exit;

class AOT_Logger {

	/**
	 * Log an order action (delete, trash, attempt_blocked).
	 *
	 * @param int    $order_id
	 * @param string $action_type  'delete' | 'trash' | 'attempt_blocked'
	 * @param string $notes
	 */
	public static function log( $order_id, $action_type, $notes = '' ) {
		if ( ! get_option( 'aot_logging_enabled', 1 ) ) {
			return;
		}

		global $wpdb;

		$user    = wp_get_current_user();
		$order   = wc_get_order( $order_id );
		$order_number = $order ? $order->get_order_number() : (string) $order_id;

		$roles = [];
		if ( $user->ID ) {
			$roles = (array) $user->roles;
		}

		$wpdb->insert(
			$wpdb->prefix . 'aot_deletion_logs',
			[
				'order_id'           => absint( $order_id ),
				'order_number'       => sanitize_text_field( $order_number ),
				'action_type'        => sanitize_key( $action_type ),
				'user_id'            => absint( $user->ID ),
				'user_login'         => sanitize_text_field( $user->user_login ),
				'user_display_name'  => sanitize_text_field( $user->display_name ),
				'user_email'         => sanitize_email( $user->user_email ),
				'user_roles'         => implode( ', ', $roles ),
				'user_ip'            => sanitize_text_field( self::get_user_ip() ),
				'user_agent'         => sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' ),
				'action_date'        => current_time( 'mysql' ),
				'notes'              => sanitize_textarea_field( $notes ),
			],
			[ '%d', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ]
		);
	}

	private static function get_user_ip() {
		$ip_keys = [
			'HTTP_CLIENT_IP',
			'HTTP_X_FORWARDED_FOR',
			'HTTP_X_FORWARDED',
			'HTTP_X_CLUSTER_CLIENT_IP',
			'HTTP_FORWARDED_FOR',
			'HTTP_FORWARDED',
			'REMOTE_ADDR',
		];
		foreach ( $ip_keys as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$ip = trim( explode( ',', $_SERVER[ $key ] )[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
		return '0.0.0.0';
	}

	public static function get_logs( $args = [] ) {
		global $wpdb;
		$table = $wpdb->prefix . 'aot_deletion_logs';

		$defaults = [
			'per_page'    => 20,
			'page'        => 1,
			'order_id'    => '',
			'action_type' => '',
			'user_id'     => '',
			'date_from'   => '',
			'date_to'     => '',
			'orderby'     => 'action_date',
			'order'       => 'DESC',
		];
		$args = wp_parse_args( $args, $defaults );

		$where   = [];
		$prepare = [];

		if ( ! empty( $args['order_id'] ) ) {
			$where[]   = 'order_id = %d';
			$prepare[] = absint( $args['order_id'] );
		}
		if ( ! empty( $args['action_type'] ) ) {
			$where[]   = 'action_type = %s';
			$prepare[] = $args['action_type'];
		}
		if ( ! empty( $args['user_id'] ) ) {
			$where[]   = 'user_id = %d';
			$prepare[] = absint( $args['user_id'] );
		}
		if ( ! empty( $args['date_from'] ) ) {
			$where[]   = 'action_date >= %s';
			$prepare[] = $args['date_from'] . ' 00:00:00';
		}
		if ( ! empty( $args['date_to'] ) ) {
			$where[]   = 'action_date <= %s';
			$prepare[] = $args['date_to'] . ' 23:59:59';
		}

		$where_sql = $where ? 'WHERE ' . implode( ' AND ', $where ) : '';

		$allowed_order  = [ 'ASC', 'DESC' ];
		$allowed_orderby = [ 'id', 'order_id', 'action_date', 'user_login', 'action_type' ];
		$orderby = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'action_date';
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
}
