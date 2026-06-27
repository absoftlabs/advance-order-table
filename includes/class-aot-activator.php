<?php
defined( 'ABSPATH' ) || exit;

class AOT_Activator {

	public static function activate() {
		self::create_tables();
		self::set_default_options();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public static function create_tables() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();

		$backup_table = $wpdb->prefix . 'aot_order_backups';
		$logs_table   = $wpdb->prefix . 'aot_deletion_logs';

		$sql_backup = "CREATE TABLE {$backup_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT(20) UNSIGNED NOT NULL,
			order_number VARCHAR(100) NOT NULL DEFAULT '',
			order_status VARCHAR(50) NOT NULL DEFAULT '',
			order_date DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			modified_date DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			customer_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			customer_email VARCHAR(200) NOT NULL DEFAULT '',
			customer_name VARCHAR(200) NOT NULL DEFAULT '',
			customer_phone VARCHAR(100) NOT NULL DEFAULT '',
			billing_address TEXT NOT NULL,
			shipping_address TEXT NOT NULL,
			payment_method VARCHAR(100) NOT NULL DEFAULT '',
			payment_method_title VARCHAR(200) NOT NULL DEFAULT '',
			order_total DECIMAL(26,8) NOT NULL DEFAULT 0,
			order_currency VARCHAR(10) NOT NULL DEFAULT '',
			order_items LONGTEXT NOT NULL,
			order_notes LONGTEXT NOT NULL,
			order_meta LONGTEXT NOT NULL,
			is_deleted TINYINT(1) NOT NULL DEFAULT 0,
			deleted_at DATETIME DEFAULT NULL,
			deleted_by BIGINT(20) UNSIGNED DEFAULT NULL,
			deleted_by_name VARCHAR(200) DEFAULT NULL,
			backup_date DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			last_updated DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY (id),
			UNIQUE KEY order_id (order_id),
			KEY order_status (order_status),
			KEY is_deleted (is_deleted),
			KEY order_date (order_date),
			KEY customer_email (customer_email(100))
		) {$charset_collate};";

		$sql_logs = "CREATE TABLE {$logs_table} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			order_id BIGINT(20) UNSIGNED NOT NULL,
			order_number VARCHAR(100) NOT NULL DEFAULT '',
			action_type VARCHAR(50) NOT NULL DEFAULT '',
			user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			user_login VARCHAR(200) NOT NULL DEFAULT '',
			user_display_name VARCHAR(200) NOT NULL DEFAULT '',
			user_email VARCHAR(200) NOT NULL DEFAULT '',
			user_roles VARCHAR(500) NOT NULL DEFAULT '',
			user_ip VARCHAR(100) NOT NULL DEFAULT '',
			user_agent TEXT NOT NULL,
			action_date DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00',
			notes TEXT NOT NULL,
			PRIMARY KEY (id),
			KEY order_id (order_id),
			KEY user_id (user_id),
			KEY action_date (action_date),
			KEY action_type (action_type)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql_backup );
		dbDelta( $sql_logs );

		update_option( 'aot_db_version', AOT_VERSION );
	}

	private static function set_default_options() {
		add_option( 'aot_protection_enabled', 1 );
		add_option( 'aot_backup_enabled', 1 );
		add_option( 'aot_logging_enabled', 1 );
		add_option( 'aot_delete_password', '' );
	}
}
