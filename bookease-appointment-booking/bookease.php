<?php
/**
 * Plugin Name:       BookEase Appointment Booking
 * Plugin URI:        https://example.com/bookease
 * Description:       Let customers book appointments from any page with a shortcode. Manage services, availability, and bookings from wp-admin.
 * Version:           1.0.0
 * Author:            M Sulman Qureshi
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       bookease
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package BookEase
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}

define('BOOKEASE_VERSION', '1.0.0');
define('BOOKEASE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BOOKEASE_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once BOOKEASE_PLUGIN_DIR . 'includes/class-bookease-activator.php';
require_once BOOKEASE_PLUGIN_DIR . 'includes/class-bookease-shortcode.php';
require_once BOOKEASE_PLUGIN_DIR . 'includes/class-bookease-ajax.php';
require_once BOOKEASE_PLUGIN_DIR . 'includes/class-bookease-admin.php';

register_activation_hook(__FILE__, ['BookEase_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['BookEase_Activator', 'deactivate']);

/**
 * Boot the plugin once WordPress has loaded.
 */
function bookease_init(): void
{
    (new BookEase_Shortcode())->register();
    (new BookEase_Ajax())->register();

    if (is_admin()) {
        (new BookEase_Admin())->register();
    }
}
add_action('plugins_loaded', 'bookease_init');
