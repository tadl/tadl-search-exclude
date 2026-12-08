# TADL Search Exclude user guide

Hide individual posts, pages, and custom content from WordPress site search.

## Install

Install and activate TADL Site Versions first. TADL Search Exclude requires WordPress 6.5 or later. [TADL Site Versions](https://wordpress.tools.tadl.org/plugins/tadl-site-versions)

Download the published ZIP from this catalog page. In WordPress, choose **Plugins → Add New Plugin → Upload Plugin**, select the ZIP, and choose **Install Now**. Select **Activate Plugin**.

## Hide a post or page from site search

1. Open the post, page, media attachment, or custom content item in its editor.
2. Open **Search visibility** in the post or page settings sidebar and check **Exclude from site search**. In the classic editor, use the **Search visibility** box.
3. Save, update, or publish the item. To show it in search again, clear the checkbox and save.

This setting affects the site's built-in WordPress search. The item's direct link still works according to its publication and visibility settings.

## Manage exclusions

- In the Posts, Pages, or custom content list, use **Quick Edit → Exclude from site search** to change one item. Use **Hide from search** or **Show in search** under **Bulk actions** for multiple items. In Media, switch to list view for the bulk actions.
- Open **Settings → Search visibility** to see excluded items by title. Filter by title or content type, open an item to edit it, or choose **Restore to search**. To restore several items, check their rows and choose **Restore selected**.

## Replace QuadLayers Search Exclude

1. Install and activate **TADL Search Exclude** while the previous plugin's data is still present. The new plugin copies existing per-item exclusions the first time it activates.
2. Deactivate **Search Exclude** by QuadLayers. Open **Settings → Search visibility** to confirm your exclusions, then check a previously excluded item using your site’s search box.
3. Delete the old plugin when you are ready. Its additional catalog in **Plugins → Add New Plugin** goes away when you deactivate it.

## Updates

Open **Dashboard → Updates** and choose **Check again**. Select TADL Search Exclude when a newer release appears and choose **Update Plugins**. To receive automatic updates, use **Enable auto-updates** beside TADL Search Exclude under **Plugins → Installed Plugins**.
