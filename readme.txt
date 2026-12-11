=== TADL Search Exclude ===
Requires at least: 6.5
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 0.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Hide individual posts, pages, and custom content from WordPress site search.

== Description ==

For setup and instructions, visit https://wordpress.tools.tadl.org/plugins/tadl-search-exclude.

== Changelog ==

= 0.2.3 =
* Limit searches with an include list to those IDs and reuse fallback exclusions until content changes within a request.
* Share catalog update checks and verify downloaded ZIPs against the published SHA-256 checksum.

= 0.2.2 =
* Use the tadl-search-exclude settings URL in WordPress and redirect old bookmarks with their filters.

= 0.2.1 =
* Rename the plugin to TADL Search Exclude and package it as `tadl-search-exclude`.

= 0.2.0 =
* Manage excluded content by title under Settings → Search visibility.
* Add exclusion status, Quick Edit, and bulk hide and show actions to content lists.
* Support legacy exclusion hooks and run any pending per-item import after an update.

= 0.1.0 =
* Add per-item search visibility to the block and classic editors.
* Import existing per-item exclusions from Search Exclude by QuadLayers.
* Confirm compatibility with WordPress 7.2.
