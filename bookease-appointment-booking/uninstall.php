<?php
declare(strict_types=1);

/**
 * Runs when the plugin is deleted from wp-admin.
 * Removes BookEase tables and options.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . 'bookease_bookings'); // phpcs:ignore WordPress.DB.PreparedSQL
$wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . 'bookease_services'); // phpcs:ignore WordPress.DB.PreparedSQL

delete_option('bookease_version');
