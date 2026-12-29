<?php
declare(strict_types=1);
/**
 * Customer booking form rendered by the [bookease_booking] shortcode.
 *
 * @var array<int, object> $services Active services from the database.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="bookease-widget">
    <h3 class="bookease-title"><?php esc_html_e('Book an Appointment', 'bookease'); ?></h3>

    <div class="bookease-services" role="radiogroup" aria-label="<?php esc_attr_e('Choose a service', 'bookease'); ?>">
        <?php foreach ($services as $index => $service): ?>
            <button type="button"
                    class="bookease-service<?php echo $index === 0 ? ' is-selected' : ''; ?>"
                    data-service-id="<?php echo esc_attr((string) $service->id); ?>"
                    data-price="<?php echo esc_attr((string) $service->price); ?>"
                    data-name="<?php echo esc_attr($service->name); ?>"
                    aria-pressed="<?php echo $index === 0 ? 'true' : 'false'; ?>">
                <span class="bookease-service-name"><?php echo esc_html($service->name); ?></span>
                <span class="bookease-service-desc"><?php echo esc_html($service->description); ?></span>
                <span class="bookease-service-meta">
                    <span>◷ <?php echo esc_html($service->duration_minutes); ?> min</span>
                    <span class="bookease-service-price">PKR <?php echo esc_html(number_format((float) $service->price)); ?></span>
                </span>
            </button>
        <?php endforeach; ?>
    </div>

    <label class="bookease-label" for="bookease-date"><?php esc_html_e('Pick a date', 'bookease'); ?></label>
    <input type="date" id="bookease-date" class="bookease-input"
           min="<?php echo esc_attr(current_time('Y-m-d')); ?>"
           value="<?php echo esc_attr(date('Y-m-d', strtotime('+1 day'))); ?>">

    <span class="bookease-label"><?php esc_html_e('Available times', 'bookease'); ?></span>
    <div class="bookease-slots" id="bookease-slots" aria-live="polite">
        <span class="bookease-muted"><?php esc_html_e('Loading times…', 'bookease'); ?></span>
    </div>

    <form id="bookease-form" novalidate>
        <div class="bookease-row">
            <label class="bookease-field">
                <span class="bookease-label"><?php esc_html_e('Full name', 'bookease'); ?></span>
                <input type="text" name="name" class="bookease-input" required autocomplete="name">
            </label>
            <label class="bookease-field">
                <span class="bookease-label"><?php esc_html_e('Phone', 'bookease'); ?></span>
                <input type="tel" name="phone" class="bookease-input" autocomplete="tel">
            </label>
        </div>
        <label class="bookease-field">
            <span class="bookease-label"><?php esc_html_e('Email', 'bookease'); ?></span>
            <input type="email" name="email" class="bookease-input" required autocomplete="email">
        </label>

        <div class="bookease-summary">
            <div>
                <div class="bookease-summary-service" id="bookease-summary-service"></div>
                <div class="bookease-muted" id="bookease-summary-meta">
                    <?php esc_html_e('Select a date and time', 'bookease'); ?>
                </div>
            </div>
            <div class="bookease-summary-price" id="bookease-summary-price"></div>
        </div>

        <button type="submit" class="bookease-submit" id="bookease-submit" disabled>
            <?php esc_html_e('Select a time slot to continue', 'bookease'); ?>
        </button>
        <p class="bookease-message" id="bookease-message" role="status"></p>
        <p class="bookease-fineprint">
            <?php esc_html_e('Free cancellation up to 4 hours before your appointment. A confirmation email is sent instantly.', 'bookease'); ?>
        </p>
    </form>
</div>
