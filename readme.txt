=== Network Site Stats ===
Contributors: phamdinhluan
Tags: multisite, network admin, dashboard, statistics
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Network Site Stats adds a Network Admin page for monitoring content activity across every site in a WordPress multisite network.

== Description ==

This plugin is built for WordPress Multisite and is intended to be network-activated.

Features:

* Adds a "Site Stats" menu item in Network Admin.
* Lists every site in the network, including the main site.
* Shows each site's ID, blog name, URL, published post count, storage used, and latest published post date.
* Uses get_sites(), switch_to_blog(), and restore_current_blog() to read site-specific data correctly.

== Installation ==

1. Upload the `network-site-stats` folder to `/wp-content/plugins/`.
2. Open `Network Admin > Plugins`.
3. Click `Network Activate` for Network Site Stats.
4. Open `Network Admin > Site Stats`.

== Frequently Asked Questions ==

= Does it work on a single-site WordPress install? =

No. The plugin is designed for WordPress Multisite.

= Does it require extra database tables? =

No. It reads data from the existing site-specific WordPress tables in the multisite network.
