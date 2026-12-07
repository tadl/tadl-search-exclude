# WP Search Exclude user guide

Hide individual posts, pages, and custom content from WordPress site search.

## Install

Install and activate WP Site Versions first. WP Search Exclude requires WordPress 6.5 or later. [WP Site Versions](https://wordpress.tools.tadl.org/plugins/wp-site-versions)

Download the published ZIP from this catalog page. In WordPress, choose **Plugins → Add New Plugin → Upload Plugin**, select the ZIP, and choose **Install Now**. Select **Activate Plugin**.

## Hide a post or page from site search

1. Open the post, page, or searchable custom content item in the editor.
2. Open **Search visibility** in the post or page settings sidebar and check **Exclude from site search**. In the classic editor, use the **Search visibility** box.
3. Save, update, or publish the item. To show it in search again, clear the checkbox and save.

This setting affects the site's built-in WordPress search. The item's direct link still works according to its publication and visibility settings.

## Replace QuadLayers Search Exclude

1. Install and activate **WP Search Exclude** while the previous plugin's data is still present. The new plugin copies existing per-item exclusions the first time it activates.
2. Deactivate **Search Exclude** by QuadLayers. Search for a previously excluded item using your site’s search box and confirm it is still hidden.
3. Delete the old plugin when you are ready. Its additional catalog in **Plugins → Add New Plugin** goes away when you deactivate it.

The import covers individual content items. Review any rules you used to hide entire content types, authors, categories, or terms before switching.

## Updates

Open **Dashboard → Updates** and choose **Check again**. Select WP Search Exclude when a newer release appears and choose **Update Plugins**. To receive automatic updates, use **Enable auto-updates** beside WP Search Exclude under **Plugins → Installed Plugins**.
