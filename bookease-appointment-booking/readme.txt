=== BookEase Appointment Booking ===
Contributors: msulmanqureshi
Tags: appointment, booking, calendar, salon, scheduling
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let customers book appointments from any page with a shortcode. Manage services, availability, and bookings from wp-admin.

== Description ==

BookEase adds a polished appointment booking form to any WordPress page or post. Customers pick a service, choose a date, see only the time slots that are still free, and book in under a minute. A confirmation email is sent automatically, and double-booking is prevented on the server.

**Features**

* Shortcode booking form: `[bookease_booking]`
* Book a specific service: `[bookease_booking service="3"]`
* Real-time slot availability loaded with AJAX — taken slots are disabled
* Double-booking protection and input validation on the server
* Automatic confirmation email to the customer
* wp-admin dashboard: today's bookings, expected revenue, pending approvals
* Confirm or cancel bookings from wp-admin
* Services manager: name, description, duration, and price
* Works with Gutenberg, Elementor, and the Classic Editor
* Responsive design, no jQuery dependency

== Installation ==

1. Upload the `bookease-appointment-booking` folder to `/wp-content/plugins/`, or install the zip from Plugins → Add New → Upload Plugin.
2. Activate the plugin. Example services are created automatically.
3. Add `[bookease_booking]` to any page.
4. Manage services and bookings under the **BookEase** menu in wp-admin.

== Frequently Asked Questions ==

= How do I change business hours? =

Edit the `OPEN_TIME`, `CLOSE_TIME`, and `SLOT_MINUTES` constants in `includes/class-bookease-ajax.php`.

= What happens when I delete the plugin? =

The BookEase tables and options are removed by `uninstall.php`. Deactivating the plugin keeps your data.

== Changelog ==

= 1.0.0 =
* Initial release: booking shortcode, AJAX slot availability, admin dashboard, services manager, confirmation emails.
