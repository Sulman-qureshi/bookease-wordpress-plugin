<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * wp-admin screens: BookEase menu with a bookings dashboard
 * and a services manager.
 */
final class BookEase_Admin
{
    public function register(): void
    {
        add_action('admin_menu', [$this, 'addMenu']);
        add_action('admin_post_bookease_update_status', [$this, 'updateStatus']);
        add_action('admin_post_bookease_save_service', [$this, 'saveService']);
    }

    public function addMenu(): void
    {
        add_menu_page(
            __('BookEase', 'bookease'),
            __('BookEase', 'bookease'),
            'manage_options',
            'bookease',
            [$this, 'renderDashboard'],
            'dashicons-calendar-alt',
            26
        );
        add_submenu_page(
            'bookease',
            __('Bookings', 'bookease'),
            __('Bookings', 'bookease'),
            'manage_options',
            'bookease',
            [$this, 'renderDashboard']
        );
        add_submenu_page(
            'bookease',
            __('Services', 'bookease'),
            __('Services', 'bookease'),
            'manage_options',
            'bookease-services',
            [$this, 'renderServices']
        );
    }

    public function renderDashboard(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        global $wpdb;
        $bookingsTable = $wpdb->prefix . 'bookease_bookings';
        $servicesTable = $wpdb->prefix . 'bookease_services';
        $today = current_time('Y-m-d');

        $todaysBookings = $wpdb->get_results($wpdb->prepare(
            "SELECT b.*, s.name AS service_name, s.price
               FROM {$bookingsTable} b
               JOIN {$servicesTable} s ON s.id = b.service_id
              WHERE b.booking_date = %s AND b.status != 'cancelled'
              ORDER BY b.booking_time ASC", // phpcs:ignore WordPress.DB.PreparedSQL
            $today
        ));
        $pendingCount = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$bookingsTable} WHERE status = 'pending'" // phpcs:ignore WordPress.DB.PreparedSQL
        );
        $expectedRevenue = array_sum(array_map(
            static fn ($b) => (float) $b->price,
            $todaysBookings
        ));
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('BookEase Dashboard', 'bookease'); ?></h1>
            <p>
                <strong><?php echo esc_html((string) count($todaysBookings)); ?></strong>
                <?php esc_html_e('bookings today', 'bookease'); ?> ·
                <strong>PKR <?php echo esc_html(number_format($expectedRevenue)); ?></strong>
                <?php esc_html_e('expected revenue', 'bookease'); ?> ·
                <strong><?php echo esc_html((string) $pendingCount); ?></strong>
                <?php esc_html_e('pending approval', 'bookease'); ?>
            </p>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Time', 'bookease'); ?></th>
                        <th><?php esc_html_e('Customer', 'bookease'); ?></th>
                        <th><?php esc_html_e('Service', 'bookease'); ?></th>
                        <th><?php esc_html_e('Contact', 'bookease'); ?></th>
                        <th><?php esc_html_e('Status', 'bookease'); ?></th>
                        <th><?php esc_html_e('Actions', 'bookease'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$todaysBookings): ?>
                    <tr><td colspan="6"><?php esc_html_e('No bookings for today yet.', 'bookease'); ?></td></tr>
                <?php endif; ?>
                <?php foreach ($todaysBookings as $booking): ?>
                    <tr>
                        <td><?php echo esc_html(date('g:i A', strtotime($booking->booking_time))); ?></td>
                        <td><strong><?php echo esc_html($booking->customer_name); ?></strong></td>
                        <td><?php echo esc_html($booking->service_name); ?></td>
                        <td>
                            <?php echo esc_html($booking->customer_email); ?><br>
                            <?php echo esc_html($booking->customer_phone); ?>
                        </td>
                        <td><?php echo esc_html(ucfirst($booking->status)); ?></td>
                        <td>
                            <?php foreach (['confirmed', 'cancelled'] as $status): ?>
                                <?php if ($booking->status !== $status): ?>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline">
                                        <?php wp_nonce_field('bookease_update_status'); ?>
                                        <input type="hidden" name="action" value="bookease_update_status">
                                        <input type="hidden" name="booking_id" value="<?php echo esc_attr((string) $booking->id); ?>">
                                        <input type="hidden" name="status" value="<?php echo esc_attr($status); ?>">
                                        <button type="submit" class="button button-small">
                                            <?php echo esc_html(ucfirst($status)); ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function renderServices(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        global $wpdb;
        $table = $wpdb->prefix . 'bookease_services';
        $services = $wpdb->get_results(
            "SELECT * FROM {$table} ORDER BY name ASC" // phpcs:ignore WordPress.DB.PreparedSQL
        );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('BookEase Services', 'bookease'); ?></h1>
            <p><?php esc_html_e('Add the form to any page with the shortcode:', 'bookease'); ?>
                <code>[bookease_booking]</code></p>

            <h2><?php esc_html_e('Add a service', 'bookease'); ?></h2>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('bookease_save_service'); ?>
                <input type="hidden" name="action" value="bookease_save_service">
                <table class="form-table">
                    <tr>
                        <th><label for="be-name"><?php esc_html_e('Name', 'bookease'); ?></label></th>
                        <td><input id="be-name" name="name" type="text" class="regular-text" required></td>
                    </tr>
                    <tr>
                        <th><label for="be-desc"><?php esc_html_e('Description', 'bookease'); ?></label></th>
                        <td><input id="be-desc" name="description" type="text" class="regular-text"></td>
                    </tr>
                    <tr>
                        <th><label for="be-duration"><?php esc_html_e('Duration (minutes)', 'bookease'); ?></label></th>
                        <td><input id="be-duration" name="duration_minutes" type="number" min="5" step="5" value="60" required></td>
                    </tr>
                    <tr>
                        <th><label for="be-price"><?php esc_html_e('Price (PKR)', 'bookease'); ?></label></th>
                        <td><input id="be-price" name="price" type="number" min="0" step="50" value="0" required></td>
                    </tr>
                </table>
                <?php submit_button(__('Add Service', 'bookease')); ?>
            </form>

            <h2><?php esc_html_e('Current services', 'bookease'); ?></h2>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Name', 'bookease'); ?></th>
                        <th><?php esc_html_e('Description', 'bookease'); ?></th>
                        <th><?php esc_html_e('Duration', 'bookease'); ?></th>
                        <th><?php esc_html_e('Price', 'bookease'); ?></th>
                        <th><?php esc_html_e('Shortcode', 'bookease'); ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($services as $service): ?>
                    <tr>
                        <td><strong><?php echo esc_html($service->name); ?></strong></td>
                        <td><?php echo esc_html($service->description); ?></td>
                        <td><?php echo esc_html($service->duration_minutes); ?> min</td>
                        <td>PKR <?php echo esc_html(number_format((float) $service->price)); ?></td>
                        <td><code>[bookease_booking service="<?php echo esc_attr((string) $service->id); ?>"]</code></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function updateStatus(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized.', 'bookease'));
        }
        check_admin_referer('bookease_update_status');

        $bookingId = isset($_POST['booking_id']) ? absint($_POST['booking_id']) : 0;
        $status    = isset($_POST['status']) ? sanitize_text_field(wp_unslash($_POST['status'])) : '';
        if ($bookingId > 0 && in_array($status, ['pending', 'confirmed', 'cancelled'], true)) {
            global $wpdb;
            $wpdb->update(
                $wpdb->prefix . 'bookease_bookings',
                ['status' => $status],
                ['id' => $bookingId]
            );
        }
        wp_safe_redirect(admin_url('admin.php?page=bookease'));
        exit;
    }

    public function saveService(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Unauthorized.', 'bookease'));
        }
        check_admin_referer('bookease_save_service');

        global $wpdb;
        $wpdb->insert($wpdb->prefix . 'bookease_services', [
            'name'             => isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '',
            'description'      => isset($_POST['description']) ? sanitize_text_field(wp_unslash($_POST['description'])) : '',
            'duration_minutes' => isset($_POST['duration_minutes']) ? absint($_POST['duration_minutes']) : 60,
            'price'            => isset($_POST['price']) ? (float) $_POST['price'] : 0,
            'is_active'        => 1,
        ]);
        wp_safe_redirect(admin_url('admin.php?page=bookease-services'));
        exit;
    }
}
