<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Creates the plugin's custom tables on activation and seeds
 * a few example services so the booking form works immediately.
 */
final class BookEase_Activator
{
    public static function activate(): void
    {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charsetCollate = $wpdb->get_charset_collate();
        $servicesTable  = $wpdb->prefix . 'bookease_services';
        $bookingsTable  = $wpdb->prefix . 'bookease_bookings';

        $sqlServices = "CREATE TABLE {$servicesTable} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(160) NOT NULL,
            description VARCHAR(255) NOT NULL DEFAULT '',
            duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
            price DECIMAL(10,2) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) {$charsetCollate};";

        $sqlBookings = "CREATE TABLE {$bookingsTable} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            service_id BIGINT UNSIGNED NOT NULL,
            customer_name VARCHAR(160) NOT NULL,
            customer_email VARCHAR(190) NOT NULL,
            customer_phone VARCHAR(40) NOT NULL DEFAULT '',
            booking_date DATE NOT NULL,
            booking_time TIME NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_date_time (booking_date, booking_time),
            KEY idx_status (status)
        ) {$charsetCollate};";

        dbDelta($sqlServices);
        dbDelta($sqlBookings);

        self::seedServices($servicesTable);
        update_option('bookease_version', BOOKEASE_VERSION);
    }

    public static function deactivate(): void
    {
        // Keep data on deactivation; tables are removed only on uninstall.
    }

    private static function seedServices(string $table): void
    {
        global $wpdb;

        $existing = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$table}"); // phpcs:ignore WordPress.DB.PreparedSQL
        if ($existing > 0) {
            return;
        }

        $services = [
            ['Haircut & Styling',   'Consultation, wash, cut and blow-dry finish', 60, 2500],
            ['Bridal Makeup',       'HD makeup with lashes and hairstyling',       120, 18000],
            ['Facial Treatment',    'Deep-cleansing hydra facial for all skin types', 75, 4500],
            ['Manicure & Pedicure', 'Soak, scrub, shaping and polish',             90, 3200],
        ];

        foreach ($services as [$name, $description, $duration, $price]) {
            $wpdb->insert($table, [
                'name'             => $name,
                'description'      => $description,
                'duration_minutes' => $duration,
                'price'            => $price,
                'is_active'        => 1,
            ]);
        }
    }
}
