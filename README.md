# TADL Search Exclude

Hide individual posts, pages, and custom content from WordPress site search with an editor checkbox. See the [usage guide](https://github.com/tadl/tadl-search-exclude/blob/main/USAGE.md) for installation and editing.

## Development

Edit the plugin in this repository. Keep the filenames in `tadl-wordpress.json` in sync with the runtime files. The catalog uses the file list to build an installable ZIP with the directory name `tadl-search-exclude/`.

Lint the PHP files with `php -l` and the scripts in `assets/` with `node --check`. Install the catalog ZIP in a local WordPress site and verify the editor, Quick Edit, bulk actions, excluded-items list, and public search. Use synthetic legacy selections to test first activation and upgrades. Follow the [TADL WordPress development guide](https://github.com/tadl/TADLWordpress/blob/main/AGENTS.md) for packaging and local testing.

Run `php tests/search.php /path/to/wordpress/wp-load.php` against a disposable installation with the candidate activated for include-list, pagination and cache invalidation checks.

Before publishing a runtime change, update the plugin header, script version constant, and `readme.txt` stable tag together, and add a changelog entry. Set `Tested up to` to the WordPress version you tested.

## Compatibility hooks

Existing code can continue to use `searchexclude_hide_from_search` with item IDs and a boolean, `searchexclude_filter_search` with the decision and `WP_Query`, and `searchexclude_filter_permissions` to restrict the capability required for visibility changes. WordPress's per-item edit permissions still apply to editor and admin actions.

## License

[GNU General Public License v2.0 or later](https://www.gnu.org/licenses/gpl-2.0.html)
