<?php
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * AJAX endpoints used by the booking form:
 *  - bookease_get_slots   available times for a date
 *  - bookease_book        create a booking (with double-booking guard)
 */
final class BookEase_Ajax
{
    /** Business hours: first slot, last slot, slot length in minutes. */
    private const OPEN_TIME  = '10:00';
    private const CLOSE_TIME = '19:00';
    private const SLOT_MINUTES = 60;

    public function register(): void
    {
        add_action('wp_ajax_bookease_get_slots', [$this, 'getSlots']);
        add_action('wp_ajax_nopriv_bookease_get_slots', [$this, 'getSlots']);
        add_action('wp_ajax_bookease_book', [$this, 'createBooking']);
        add_action('wp_ajax_nopriv_bookease_book', [$this, 'createBooking']);
    }

    public function getSlots(): void
    {
        check_ajax_referer('bookease_booking', 'nonce');

        $date = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            wp_send_json_error(['message' => 'Invalid date.'], 400);
        }

        wp_send_json_success([
            'date'  => $date,
            'slots' => $this->availableSlots($date),
        ]);
    }

    public function createBooking(): void
    {
        check_ajax_referer('bookease_booking', 'nonce');

        $serviceId = isset($_POST['service_id']) ? absint($_POST['service_id']) : 0;
        $name      = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        $email     = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $phone     = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
        $date      = isset($_POST['date']) ? sanitize_text_field(wp_unslash($_POST['date'])) : '';
        $time      = isset($_POST['time']) ? sanitize_text_field(wp_unslash($_POST['time'])) : '';

        if ($serviceId <= 0 || $name === '' || !is_email($email)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || !preg_match('/^\d{2}:\d{2}$/', $time)) {
            wp_send_json_error(['message' => 'Please complete all fields correctly.'], 400);
        }
        if ($date < current_time('Y-m-d')) {
            wp_send_json_error(['message' => 'Please choose a future date.'], 400);
        }

        global $wpdb;
        $bookingsTable = $wpdb->prefix . 'bookease_bookings';
        $servicesTable = $wpdb->prefix . 'bookease_services';

        $service = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$servicesTable} WHERE id = %d AND is_active = 1", // phpcs:ignore WordPress.DB.PreparedSQL
            $serviceId
        ));
        if (!$service) {
            wp_send_json_error(['message' => 'Selected service is not available.'], 400);
        }

        // Double-booking guard: one confirmed/pending booking per slot.
        $taken = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$bookingsTable}
              WHERE booking_date = %s AND booking_time = %s AND status != 'cancelled'", // phpcs:ignore WordPress.DB.PreparedSQL
            $date,
            $time . ':00'
        ));
        if ($taken > 0) {
            wp_send_json_error(['message' => 'That time slot was just taken. Please pick another.'], 409);
        }

        $inserted = $wpdb->insert($bookingsTable, [
            'service_id'     => $serviceId,
            'customer_name'  => $name,
            'customer_email' => $email,
            'customer_phone' => $phone,
            'booking_date'   => $date,
            'booking_time'   => $time . ':00',
            'status'         => 'pending',
        ]);
        if (!$inserted) {
            wp_send_json_error(['message' => 'Could not save your booking. Please try again.'], 500);
        }

        $this->sendConfirmationEmail($email, $name, $service, $date, $time);

        wp_send_json_success([
            'message'    => 'Booking received. A confirmation email is on its way.',
            'booking_id' => (int) $wpdb->insert_id,
        ]);
    }

    /** @return array<int, array{time:string, label:string, available:bool}> */
    private function availableSlots(string $date): array
    {
        global $wpdb;
        $table = $wpdb->prefix . 'bookease_bookings';

        $booked = $wpdb->get_col($wpdb->prepare(
            "SELECT TIME_FORMAT(booking_time, '%%H:%%i') FROM {$table}
              WHERE booking_date = %s AND status != 'cancelled'", // phpcs:ignore WordPress.DB.PreparedSQL
            $date
        ));

        $slots = [];
        $cursor = strtotime(self::OPEN_TIME);
        $close  = strtotime(self::CLOSE_TIME);
        while ($cursor <= $close) {
            $value = date('H:i', $cursor);
            $slots[] = [
                'time'      => $value,
                'label'     => date('g:i A', $cursor),
                'available' => !in_array($value, $booked, true),
            ];
            $cursor += self::SLOT_MINUTES * 60;
        }
        return $slots;
    }

    private function sendConfirmationEmail(string $email, string $name, object $service, string $date, string $time): void
    {
        $subject = sprintf('Your %s appointment is booked', get_bloginfo('name'));
        $body = sprintf(
            "Hi %s,\n\nYour appointment is confirmed:\n\nService: %s\nDate: %s\nTime: %s\n\nFree cancellation up to 4 hours before your appointment.\n\nThank you,\n%s",
            $name,
            $service->name,
            date('l, j F Y', strtotime($date)),
            date('g:i A', strtotime($time)),
            get_bloginfo('name')
        );
        wp_mail($email, $subject, $body);
    }
}
