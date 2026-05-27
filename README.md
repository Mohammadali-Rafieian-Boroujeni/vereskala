# puppyshine-booking Wordpress plugin
#### Video Demo:  <https://youtu.be/41ws4XBE05c>
#### Description:
Introducing the Puppyshine Booking WordPress Plugin

The Puppyshine Booking plugin is a dedicated WordPress-based appointment system designed to manage appointment requests simply, quickly, and reliably. This plugin was developed specifically for businesses such as beauty salons, hairdressers, care services, and any group that needs to register and manage appointments, and its user interface is implemented in German.

Puppyshine Booking works without relying on heavy third-party plugins and uses the standard WordPress structure, AJAX, and a dedicated database to store information. This makes the plugin lightweight, secure, and scalable.

General plugin structure

At the core of this plugin, a dedicated table is created in the WordPress database that stores information about each appointment in a structured manner. This table includes fields such as:

Customer Name

Contact Number

Email

Service Type

Selected Date

Time Slot

User Note

Schedule Status (Pending, etc.)

Request Registration Time

Using a dedicated table (rather than a post type) has increased speed, reduced complexity, and provided more precise control over data; especially in projects with a large number of reservations.

Reservation Form and User Interface

The plugin can be called via a dedicated shortcode on each page or popup (such as Elementor Popup or Woodmart template header). The reservation form includes required fields and performs user-side and server-side validation simultaneously.

In terms of user experience:

Selecting a date automatically loads free time slots

Booked slots are dynamically disabled

Form submission is done without refreshing the page (AJAX-based)

Success, error and booking conflict messages are displayed live

All texts can be translated and managed via wp_localize_script.

Technical Logic and AJAX

On the technical side, the plugin uses two main AJAX paths:

Submit a new appointment (psb_submit_appointment)

Data is sanitized

Checks if the time slot is not already booked

Data is stored in the database

Notification email is sent to the administrator

Confirmation email is sent to the user

Get booked slots for a specific date (psb_get_booked_slots)

The date is received

All booked time slots for that day are extracted

Sent as JSON to the frontend

In the time select, the options are hidden or disabled

This logic prevents a time slot from being rebooked, even if multiple users have the form open at the same time.

Admin Panel

The plugin creates a dedicated admin page in the WordPress dashboard through which the site administrator can:

View all appointment requests

Check complete information about each reservation

See the date, time and status of requests

Make manual decisions to approve or follow up

The information is displayed in a standard WordPress table (widefat) and is ready to be expanded for more advanced features such as filtering, changing status, deleting or connecting to WhatsApp.

Security and Standards

In terms of security, the plugin:

Uses WordPress sanitize functions for inputs

Has nonce capability for AJAX requests

Limits administrative access to manage_options

Follows the standard wp_ajax and wp_ajax_nopriv structures

These make the plugin safe for both guest and logged-in users.

Extension and Future of the Plugin

Puppyshine Booking is designed as a modular plugin and the following features can be easily added to it:

Settings page for managing email, working hours and intervals

Direct connection to WhatsApp (WhatsApp API) after registering an appointment

Change the appointment status (confirm / reject / cancel)

Send SMS or automatic notification

Support for multiple services with different schedules

Integration with WooCommerce or online payment

Summary

Puppyshine Booking plugin is a lightweight, dedicated and professional solution for scheduling appointments in WordPress, which is designed exactly according to business needs without the complexities of generic plugins. Clean technical structure, use of AJAX, independent database and high extensibility make this plugin a suitable option for real and scalable projects.
