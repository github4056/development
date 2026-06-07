=== Doctor Appointment Booking ===
Contributors: github4056
Tags: appointment, booking, doctor, widget, healthcare
Requires at least: 5.0
Tested up to: 6.5
Requires PHP: 7.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple widget that lets patients book a doctor appointment from any widget area.

== Description ==

Doctor Appointment Booking registers a widget (available under Appearance → Widgets)
that renders an appointment form on the front end. Submitted appointments are saved to
a custom database table and can be reviewed from the "Appointments" admin menu.

The form collects:

* Patient Name (required)
* Patient Age
* Patient Address
* Patient Disease
* Patient Appointment Date
* Doctor Name (free text, or a dropdown if you configure a doctor list in the widget)

== Installation ==

1. Copy the `doctor-appointment-booking` folder into `wp-content/plugins/`.
2. Activate "Doctor Appointment Booking" from the Plugins screen (this creates the
   appointments database table).
3. Go to Appearance → Widgets and add the "Doctor Appointment Booking" widget to a
   widget area (sidebar, footer, etc.).
4. (Optional) Enter a list of doctors, one per line, in the widget settings to show a
   dropdown instead of a free-text field.

== Changelog ==

= 1.0.0 =
* Initial release.
