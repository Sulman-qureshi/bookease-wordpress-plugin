<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registers the [bookease_booking] shortcode that renders the
 * customer-facing booking form on any page or post.
 *
 * Usage:
 *   [bookease_booking]                 all active services
 *   [bookease_booking service="3"]     one specific service
 */
final class BookEase_Shortcode
{
    public function register(): void
    {
        add_shortcode('bookease_booking', [$this, 'render']);
        add_action('wp_enqueue_scripts', [$this, 'registerAssets']);
    }

    public function registerAssets(): void
    {
        wp_register_style(
            'bookease-booking',
            BOOKEASE_PLUGIN_URL . 'assets/css/bookease.css',
            [],
            BOOKEASE_VERSION
        );
        wp_register_script(
            'bookease-booking',
            BOOKEASE_PLUGIN_URL . 'assets/js/bookease.js',
            [],
            BOOKEASE_VERSION,
            true
        );
    }

    public function render(array $atts = []): string
    {
        $atts = shortcode_atts(['service' => 'all'], $atts, 'bookease_booking');
        $services = $this->getServices($atts['service']);

        wp_enqueue_style('bookease-booking');
        wp_enqueue_script('bookease-booking');
        wp_localize_script('bookease-booking', 'bookeaseData', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('bookease_booking'),
        ]);

        ob_start();
        include BOOKEASE_PLUGIN_DIR . 'templates/booking-form.php';
        return (string) ob_get_clean();
    }

    /** @return array<int, object> */
    private function getServices(string $service): array
    {
        global $wpdb;
        $table = $wpdb->prefix . 'bookease_services';

        if (is_numeric($service)) {
            return $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$table} WHERE id = %d AND is_active = 1", // phpcs:ignore WordPress.DB.PreparedSQL
                (int) $service
            ));
        }

        return $wpdb->get_results(
            "SELECT * FROM {$table} WHERE is_active = 1 ORDER BY name ASC" // phpcs:ignore WordPress.DB.PreparedSQL
        );
    }
}
