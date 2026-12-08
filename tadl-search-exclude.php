<?php
/**
 * Plugin Name:       TADL Search Exclude
 * Description:       Hide individual posts, pages, and custom content from WordPress site search.
 * Version:           0.2.1
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  tadl-site-versions
 * Author:            Traverse Area District Library
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-search-exclude
 * Update URI:        https://wordpress.tools.tadl.org/plugins/tadl-search-exclude
 */

namespace TADL\SearchExclude;

defined( 'ABSPATH' ) || exit;

( require __DIR__ . '/includes/tadl-plugin-updates.php' )( __FILE__ );

const VERSION = '0.2.1';
const META_KEY = '_wp_search_exclude';

require_once __DIR__ . '/includes/migration.php';
require_once __DIR__ . '/includes/search.php';
if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin.php';
	require_once __DIR__ . '/includes/list-edit.php';
}

register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_visibility_meta' );
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\enqueue_editor_script' );
add_action( 'add_meta_boxes', __NAMESPACE__ . '\\add_visibility_box', 10, 2 );
add_action( 'save_post', __NAMESPACE__ . '\\save_visibility_box' );
add_action( 'edit_attachment', __NAMESPACE__ . '\\save_visibility_box' );
add_action( 'searchexclude_hide_from_search', __NAMESPACE__ . '\\set_legacy_item_visibility', 10, 2 );

foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
	add_action( $hook, __NAMESPACE__ . '\\invalidate_search_cache', 10, 3 );
}

function is_searchable_type( \WP_Post_Type $type ): bool {
	return $type->show_ui && ( $type->public || ! $type->exclude_from_search );
}

/** @return \WP_Post_Type[] */
function get_item_search_types(): array {
	return array_filter( get_post_types( array(), 'objects' ), __NAMESPACE__ . '\\is_searchable_type' );
}

function can_edit_visibility( int $post_id, ?int $user_id = null ): bool {
	$user_id = $user_id ?? get_current_user_id();
	$cap     = apply_filters( 'searchexclude_filter_permissions', 'edit_post' );
	return user_can( $user_id, 'edit_post', $post_id ) && is_string( $cap ) &&
		( 'edit_post' === $cap || user_can( $user_id, $cap, $post_id ) );
}

function can_manage_visibility(): bool {
	$cap = apply_filters( 'searchexclude_filter_permissions', 'edit_others_pages' );
	return current_user_can( 'manage_options' ) && is_string( $cap ) && current_user_can( $cap );
}

function item_is_excluded( int $post_id ): bool {
	return '1' === get_post_meta( $post_id, META_KEY, true );
}

function set_item_excluded( int $post_id, bool $exclude ): bool {
	if ( $post_id <= 0 ) {
		return false;
	}
	$post = get_post( $post_id );
	$type = $post ? get_post_type_object( $post->post_type ) : null;
	if ( ! $type || ! is_searchable_type( $type ) ) {
		return false;
	}

	return $exclude ? (bool) update_post_meta( $post_id, META_KEY, true ) : delete_post_meta( $post_id, META_KEY );
}

function set_legacy_item_visibility( $post_ids, $exclude ): void {
	$exclude = wp_validate_boolean( $exclude );
	foreach ( wp_parse_id_list( $post_ids ) as $post_id ) {
		set_item_excluded( $post_id, $exclude );
	}
}

function uses_rest_meta( \WP_Post_Type $type ): bool {
	return $type->show_in_rest && post_type_supports( $type->name, 'custom-fields' );
}

function register_visibility_meta(): void {
	foreach ( get_item_search_types() as $type ) {
		if ( uses_rest_meta( $type ) ) {
			register_post_meta(
				$type->name,
				META_KEY,
				array(
					'type'          => 'boolean',
					'default'       => false,
					'single'        => true,
					'show_in_rest'  => array( 'schema' => array( 'context' => array( 'edit' ) ) ),
					'auth_callback' => static function ( $allowed, $meta_key, $post_id, $user_id ) {
						return can_edit_visibility( $post_id, (int) $user_id );
					},
				)
			);
		}
	}
}

function enqueue_editor_script(): void {
	global $post;
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->base || ! $post instanceof \WP_Post ) {
		return;
	}
	$type = get_post_type_object( $post->post_type );
	if ( ! $type || ! is_searchable_type( $type ) || ! uses_rest_meta( $type ) || ! can_edit_visibility( $post->ID ) ) {
		return;
	}

	wp_enqueue_script(
		'wp-search-exclude-editor',
		plugins_url( 'assets/editor.js', __FILE__ ),
		array( 'wp-components', 'wp-core-data', 'wp-data', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-plugins' ),
		VERSION,
		true
	);
	wp_set_script_translations( 'wp-search-exclude-editor', 'wp-search-exclude' );
}

function add_visibility_box( string $post_type, $post ): void {
	$type = get_post_type_object( $post_type );
	if ( ! $post instanceof \WP_Post || ! $type || ! is_searchable_type( $type ) || ! can_edit_visibility( $post->ID ) ) {
		return;
	}

	$screen = get_current_screen();
	if ( $screen && $screen->is_block_editor() && uses_rest_meta( $type ) ) {
		return;
	}

	add_meta_box( 'wp-search-exclude', __( 'Search visibility', 'wp-search-exclude' ), __NAMESPACE__ . '\\render_visibility_box', $post_type, 'side' );
}

function render_visibility_box( \WP_Post $post ): void {
	wp_nonce_field( 'wp_search_exclude_' . $post->ID, 'wp_search_exclude_nonce', false );
	?>
	<p>
		<label for="wp-search-exclude-checkbox">
			<input type="checkbox" id="wp-search-exclude-checkbox" name="wp_search_exclude" value="1" <?php checked( item_is_excluded( $post->ID ) ); ?>>
			<?php esc_html_e( 'Exclude from site search', 'wp-search-exclude' ); ?>
		</label>
	</p>
	<?php
}

function save_visibility_box( int $post_id ): void {
	$nonce = $_POST['wp_search_exclude_nonce'] ?? null;
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'wp_search_exclude_' . $post_id ) ) {
		return;
	}

	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! can_edit_visibility( $post_id ) ) {
		return;
	}

	$value = $_POST['wp_search_exclude'] ?? null;
	if ( '1' === $value || null === $value ) {
		set_item_excluded( $post_id, '1' === $value );
	}
}

function invalidate_search_cache( $meta_ids, $post_id, string $meta_key ): void {
	if ( META_KEY === $meta_key ) {
		wp_cache_set_posts_last_changed();
	}
}
