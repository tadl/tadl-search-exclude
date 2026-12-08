# TADL Search Exclude user guide

Hide individual posts, pages, and custom content from WordPress site search.

## Install

Install and activate TADL Site Versions first. TADL Search Exclude requires WordPress 6.5 or later. [TADL Site Versions](https://wordpress.tools.tadl.org/plugins/tadl-site-versions)

Download the ZIP from the [TADL Search Exclude catalog page](https://wordpress.tools.tadl.org/plugins/tadl-search-exclude). In WordPress, choose **Plugins → Add New Plugin → Upload Plugin**, select the ZIP, and choose **Install Now**. Select **Activate Plugin**.

## Hide a post or page from site search

1. Open the post, page, media attachment, or custom content item in its editor.
2. Open **Search visibility** in the post or page settings sidebar and check **Exclude from site search**. In the classic editor, use the **Search visibility** box.
3. Save, update, or publish the item. To show it in search again, clear the checkbox and save.

This setting affects the site's built-in WordPress search. The item's direct link still works according to its publication and visibility settings.

## Manage exclusions

- In the Posts, Pages, or custom content list, use **Quick Edit → Exclude from site search** to change one item. Use **Hide from search** or **Show in search** under **Bulk actions** for multiple items. In Media, switch to list view for the bulk actions.
- Open **Settings → Search visibility** to see excluded items by title. Filter by title or content type, open an item to edit it, or choose **Restore to search**. To restore several items, check their rows and choose **Restore selected**.

## Replace QuadLayers Search Exclude

Activate **TADL Search Exclude** while the QuadLayers plugin’s data is still available so it can copy existing exclusions. Deactivate the QuadLayers plugin, then confirm the copied items under **Settings → Search visibility**.

## Updates

Open **Dashboard → Updates** and choose **Check again**. Select TADL Search Exclude when a newer release appears and choose **Update Plugins**. To receive automatic updates, use **Enable auto-updates** beside TADL Search Exclude under **Plugins → Installed Plugins**.
