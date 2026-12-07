<?php
/**
 * Plugin Name:       WP Search Exclude
 * Description:       Hide individual posts, pages, and custom content from WordPress site search.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  wp-site-versions
 * Author:            Traverse Area District Library
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wp-search-exclude
 * Update URI:        https://wordpress.tools.tadl.org/plugins/wp-search-exclude
 */

namespace TADL\SearchExclude;

defined( 'ABSPATH' ) || exit;

( require __DIR__ . '/includes/tadl-plugin-updates.php' )( __FILE__ );

const VERSION = '0.1.0';
const META_KEY = '_wp_search_exclude';

require_once __DIR__ . '/includes/migration.php';

register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_visibility_meta' );
add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\enqueue_editor_script' );
add_action( 'add_meta_boxes', __NAMESPACE__ . '\\add_visibility_box', 10, 2 );
add_action( 'save_post', __NAMESPACE__ . '\\save_visibility_box', 10, 2 );
add_filter( 'posts_search', __NAMESPACE__ . '\\exclude_from_search', 10, 2 );

foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $hook ) {
	add_action( $hook, __NAMESPACE__ . '\\invalidate_search_cache', 10, 3 );
}

function is_searchable_type( \WP_Post_Type $type ): bool {
	return $type->show_ui && ! $type->exclude_from_search;
}

function uses_rest_meta( \WP_Post_Type $type ): bool {
	return $type->show_in_rest && post_type_supports( $type->name, 'custom-fields' );
}

function register_visibility_meta(): void {
	foreach ( get_post_types( array(), 'objects' ) as $type ) {
		if ( is_searchable_type( $type ) && uses_rest_meta( $type ) ) {
			register_post_meta(
				$type->name,
				META_KEY,
				array(
					'type'          => 'boolean',
					'default'       => false,
					'single'        => true,
					'show_in_rest'  => array( 'schema' => array( 'context' => array( 'edit' ) ) ),
					'auth_callback' => static function ( $allowed, $meta_key, $post_id, $user_id ) {
						return user_can( $user_id, 'edit_post', $post_id );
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
	if ( ! $type || ! is_searchable_type( $type ) || ! uses_rest_meta( $type ) ) {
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
	if ( ! $post instanceof \WP_Post || ! $type || ! is_searchable_type( $type ) || ! current_user_can( 'edit_post', $post->ID ) ) {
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
			<input type="checkbox" id="wp-search-exclude-checkbox" name="wp_search_exclude" value="1" <?php checked( '1', get_post_meta( $post->ID, META_KEY, true ) ); ?>>
			<?php esc_html_e( 'Exclude from site search', 'wp-search-exclude' ); ?>
		</label>
	</p>
	<?php
}

function save_visibility_box( int $post_id, \WP_Post $post ): void {
	$nonce = $_POST['wp_search_exclude_nonce'] ?? null;
	if ( ! is_string( $nonce ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'wp_search_exclude_' . $post_id ) ) {
		return;
	}

	$type = get_post_type_object( $post->post_type );
	if ( ! $type || ! is_searchable_type( $type ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
		wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$value = $_POST['wp_search_exclude'] ?? null;
	if ( '1' === $value ) {
		update_post_meta( $post_id, META_KEY, true );
	} elseif ( null === $value ) {
		delete_post_meta( $post_id, META_KEY );
	}
}

function exclude_from_search( string $search, \WP_Query $query ): string {
	if ( ! $query->is_search() || ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return $search;
	}

	global $wpdb;
	// Filter before pagination and keep any existing inclusion or metadata constraints.
	return $search . $wpdb->prepare(
		" AND NOT EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} AS search_exclude_meta
			WHERE search_exclude_meta.post_id = {$wpdb->posts}.ID
			AND search_exclude_meta.meta_key = %s AND search_exclude_meta.meta_value = '1'
		)",
		META_KEY
	);
}

function invalidate_search_cache( $meta_ids, $post_id, string $meta_key ): void {
	if ( META_KEY === $meta_key ) {
		wp_cache_set_posts_last_changed();
	}
}
