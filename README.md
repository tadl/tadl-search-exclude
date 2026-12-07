# WP Search Exclude

Hide individual posts, pages, and custom content from WordPress site search with an editor checkbox. See the [usage guide](https://github.com/tadl/wp-search-exclude/blob/main/USAGE.md) for installation, editing, and switching from QuadLayers Search Exclude.

## Development

Edit the plugin in this repository. Keep the filenames in `tadl-wordpress.json` in sync with the runtime files. The catalog uses the file list to build an installable ZIP with the directory name `wp-search-exclude/`.

Run `php -l wp-search-exclude.php`, `php -l includes/migration.php`, and `node --check assets/editor.js`. Install the catalog ZIP in a local WordPress site, check and clear the setting in the editor, and verify site search and the direct permalink after each change. Follow the [TADL WordPress development guide](https://github.com/tadl/TADLWordpress/blob/main/AGENTS.md) for packaging and local testing.

Before publishing a runtime change, update the plugin header, script version constant, and `readme.txt` stable tag together, and add a changelog entry. Set `Tested up to` to the WordPress version you tested.

## License

[GNU General Public License v2.0 or later](https://www.gnu.org/licenses/gpl-2.0.html)
