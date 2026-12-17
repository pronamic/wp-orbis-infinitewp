=== Orbis InfiniteWP ===
Contributors: pronamic, remcotolsma
Donate link: http://www.orbiswp.com/
Tags: orbis, infinitewp
Requires at least: 6.7
Requires PHP: 8.3
Tested up to: 3.8
Stable tag: 1.0.0
License: Copyright (c) Pronamic
License URI: http://www.pronamic.eu/copyright/

The Orbis InfiniteWP plugin can check InfiniteWP sites against Orbis subscriptions.

== Description ==

= InfiniteWP sites =

Post types opt in with the `orbis-infinitewp-site` feature, optionally with the meta key of the URL of the site:

`'supports' => [ 'orbis-infinitewp-site' => [ 'url_meta_key' => '_orbis_wp_install_url' ] ]`

Orbis WordPress Installations does this for its `orbis_wp_install` post type. For these post types the plugin adds:

*	The InfiniteWP site ID, meta `_orbis_infinitewp_site_id`, also in the REST API.
*	An InfiniteWP meta box in the admin.
*	An InfiniteWP card in the side column of the Orbis theme, with the site ID and buttons to log in to the WordPress admin and to open the site in InfiniteWP.
*	A log in button in the overview of Orbis WordPress Installations, through the `orbis_wordpress_installations_row_actions` action.
*	The `infinitewp_id` in the `websites.json` export of Orbis WordPress Installations, through the `orbis_wordpress_installations_websites_json_item` filter.

= Log in to the WordPress admin =

"Log in to WordPress admin" does what "Open admin in a new tab" of InfiniteWP does, without the InfiniteWP panel: it opens the WordPress admin of the site, logged in as the admin user of the site in InfiniteWP. It is shown to users who can edit the post.

The button links to `admin-post.php?action=orbis_infinitewp_login`, which checks a nonce and the `edit_post` capability, reads the site from the `iwp_sites` table of the InfiniteWP database and redirects to the admin URL with `auto_login`, signed with the private key of the site, like the panel does. The InfiniteWP Client plugin on the site verifies the signature and logs in. The signed URL is only created on the click, so it is never part of a page.

*	The InfiniteWP database is read with the `orbis_infinitewp_db_host`, `orbis_infinitewp_db_name`, `orbis_infinitewp_db_user` and `orbis_infinitewp_db_password` options.
*	The InfiniteWP Client only accepts a message ID higher than the last one it received, so a login URL cannot be reused. The panel uses its history IDs, Orbis the time in milliseconds. After a login from Orbis, "Open admin" in the panel itself is refused until the panel has sent the site another request, for example with "Reload data".
*	The `orbis_infinitewp_login` action fires before the redirect, with the post ID, the InfiniteWP site ID and the WordPress username, for example to log the logins.
*	The InfiniteWP panel URL defaults to `https://infinitewp.pronamic.eu/` and can be changed with the `orbis_infinitewp_panel_url` filter.

= WP-CLI =

`wp orbis-infinitewp link [--post-type=<post-type>] [--dry-run]`

Sets the InfiniteWP site ID of posts without one, when exactly one InfiniteWP site has the same URL (compared without scheme, `www.` and trailing slash). Posts that are already linked are left as they are, and a site is only linked to one post.

`wp orbis-infinitewp migrate-meta <meta-key> [--dry-run]`

Moves InfiniteWP site IDs from another meta key to `_orbis_infinitewp_site_id`, for example `wp orbis-infinitewp migrate-meta _orbis_wp_install_infinitewp_id` for the site IDs Orbis WordPress Installations used to store.

== Installation ==



== Frequently Asked Questions ==



== Screenshots ==



== Changelog ==

= Unreleased =
*	InfiniteWP site ID for post types that support `orbis-infinitewp-site`, with a meta box in the admin and a card in the side column of the Orbis theme.
*	Log in to the WordPress admin through the InfiniteWP Client, moved from Orbis WordPress Installations.
*	`wp orbis-infinitewp link` and `wp orbis-infinitewp migrate-meta` commands.

= 1.0.0 =
*	Initial release.
