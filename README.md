karton-plus-pro-ui

Selected modules from a WordPress plugin I built to manage apartment waste collection: a bin registry, automatic driver scheduling, shift tracking and SMS notifications.

The full plugin is used in production by a waste-management company in Iran and is not published here. This repository contains only a few modules, to show how they are written. It is not installable on its own: the main plugin file and the other modules are missing.

The plugin interface is in Persian (RTL) and uses the Jalali calendar.

What is in this repository
File	What it does
core.php	Database schema (created with dbDelta), the bin registry (add, edit, delete, search), building photos, and QR code printing (one at a time or 8 per A4 sheet).
plan.php	The automatic weekly plan: assigns polygons and bins to drivers per weekday, supports locked assignments, and keeps a history so past days can be looked up.
security.php	A password lock for destructive actions: the password is stored hashed with wp_hash_password, and a warning is shown while the default password is still in use.
About the full plugin

Not included here, but part of the whole project:

A driver page opened by scanning a bin's QR code, where the driver records one of four actions (emptied, returned, complaint, replacement), once per bin per day.
Polygon drawing on a map (Leaflet).
Driver and worker shift tracking.
A report builder with Excel, Word, PDF and CSV export.
SMS to building contacts through the Panelchi API, sent when a bin is emptied and when a scheduled bin was missed.
Tech

PHP, WordPress APIs ($wpdb, dbDelta, admin menus, AJAX, options, WP-Cron), vanilla JavaScript, Leaflet.

Notes
This is my first project. It has been used on one real deployment and has not been tested widely, so expect rough edges.
No keys or passwords are stored in the code. Secrets live in the WordPress database.
