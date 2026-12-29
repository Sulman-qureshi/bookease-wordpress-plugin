# BookEase — WordPress Appointment Booking Plugin

A WordPress plugin that lets customers book appointments from any page with a shortcode, while the business manages services and bookings from wp-admin. Built for salons, clinics, consultants, and any service business that takes appointments.

> **Portfolio demo project.** Built as a demonstration of WordPress plugin development skills. The salon, customers, and bookings in the preview are sample demo data; this was not built for a client.

![BookEase booking form and admin overview](docs/screenshot.png)

## Features

- **Shortcode booking form** — `[bookease_booking]` on any page; `[bookease_booking service="3"]` for one service
- **Service picker** — cards with description, duration, and price
- **Live availability** — time slots load via AJAX; already-booked slots are disabled
- **Double-booking protection** — the server re-checks the slot before saving
- **Confirmation email** — sent automatically with `wp_mail()`
- **Admin dashboard** — today's bookings, expected revenue, pending approvals, confirm/cancel actions
- **Services manager** — add services with duration and price from wp-admin
- **Clean uninstall** — tables and options removed when the plugin is deleted
- **No jQuery** — vanilla JavaScript with `fetch()`, responsive CSS

## Tech Stack

| Layer | Technology |
|---|---|
| Platform | WordPress 6.0+, PHP 7.4+ |
| Database | Custom tables via `$wpdb` + `dbDelta()` |
| Frontend | Shortcode template, vanilla JS, AJAX (`admin-ajax.php`) |
| Security | Nonces, capability checks, sanitization, prepared queries |

## Project Structure

```
03-wordpress-bookease/
├── preview/                              # Zero-install interactive demo
│   ├── index.html                        # Booking form + admin overview
│   ├── styles.css
│   └── app.js
└── bookease-appointment-booking/         # The installable plugin
    ├── bookease.php                      # Plugin header + bootstrap
    ├── uninstall.php                     # Table/option cleanup
    ├── readme.txt                        # WordPress.org-style readme
    ├── includes/
    │   ├── class-bookease-activator.php  # Table creation + demo services
    │   ├── class-bookease-shortcode.php  # [bookease_booking] + assets
    │   ├── class-bookease-ajax.php       # Slot availability + booking endpoint
    │   └── class-bookease-admin.php      # wp-admin menu, dashboard, services
    ├── templates/booking-form.php        # Customer-facing form markup
    └── assets/
        ├── css/bookease.css
        └── js/bookease.js
```

## How to Run

### Quick preview (no install)

Open `preview/index.html` in any browser. Pick a service, date, and time slot, fill in your details, and confirm — the booking appears in the admin overview panel and the slot becomes unavailable, just like the real plugin.

### Install in WordPress

1. Zip the `bookease-appointment-booking` folder (or copy it into `wp-content/plugins/`).
2. In wp-admin go to **Plugins → Add New → Upload Plugin**, install, and activate. Tables and example services are created automatically.
3. Add `[bookease_booking]` to any page and publish.
4. Manage everything under the **BookEase** menu in wp-admin.

Business hours and slot length are constants (`OPEN_TIME`, `CLOSE_TIME`, `SLOT_MINUTES`) in `includes/class-bookease-ajax.php`.

## LinkedIn Project Entry

**Name:** BookEase Appointment Booking Plugin — WordPress (Demo Project)

**Description:** A WordPress appointment booking plugin demo with a shortcode booking form, AJAX-powered time-slot availability, double-booking protection, automatic confirmation emails, and a wp-admin dashboard for managing services and bookings. Built as a portfolio project to demonstrate custom database tables, WordPress hooks and nonces, and clean plugin architecture.

**Skills:** WordPress · PHP · MySQL · JavaScript · AJAX · Plugin Development
