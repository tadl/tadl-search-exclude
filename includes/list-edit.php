<?php

namespace TADL\SearchExclude;

defined( 'ABSPATH' ) || exit;

const LIST_COLUMN = 'wp_search_exclude';
const BULK_HIDE   = 'wp_search_exclude_hide';
const BULK_SHOW   = 'wp_search_exclude_show';
const BULK_COUNT  = 'wp_search_exclude_changed';

add_action( 'admin_init', __NAMESPACE__ . '\\register_list_screen_controls' );
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\enqueue_quick_edit_script' );
add_action( 'quick_edit_custom_box', __NAMESPACE__ . '\\render_quick_edit_checkbox', 10, 2 );
add_action( 'save_post', __NAMESPACE__ . '\\save_quick_edit_checkbox' );
add_action( 'admin_notices', __NAMESPACE__ . '\\show_bulk_notice' );
add_filter( 'removable_query_args', __NAMESPACE__ . '\\add_bulk_notice_query_arg' );

function register_list_screen_controls(): void {
	foreach ( array_keys( get_item_search_types() ) as $post_type ) {
		$media = 'attachment' === $post_type;
		$list  = $media ? 'upload' : "edit-{$post_type}";
		add_filter( $media ? 'manage_media_columns' : "manage_{$post_type}_posts_columns", __NAMESPACE__ . '\\add_visibility_column' );
		add_action( $media ? 'manage_media_custom_column' : "manage_{$post_type}_posts_custom_column", __NAMESPACE__ . '\\render_visibility_column', 10, 2 );
		add_filter( "bulk_actions-{$list}", __NAMESPACE__ . '\\add_visibility_bulk_actions' );
		add_filter( "handle_bulk_actions-{$list}", __NAMESPACE__ . '\\handle_visibility_bulk_action', 10, 3 );
	}
}

function add_visibility_column( array $columns ): array {
	$columns[ LIST_COLUMN ] = __( 'Search exclusion', 'wp-search-exclude' );
	return $columns;
}

function render_visibility_column( string $column, int $post_id ): void {
	if ( LIST_COLUMN !== $column ) {
		return;
	}
	$excluded = item_is_excluded( $post_id );
	?>
	<span data-wp-search-exclude="<?php echo $excluded ? '1' : '0'; ?>"><?php echo esc_html( $excluded ? __( 'Excluded', 'wp-search-exclude' ) : __( 'Off', 'wp-search-exclude' ) ); ?></span>
	<?php
}

function enqueue_quick_edit_script(): void {
	$screen = get_current_screen();
	if ( $screen && 'edit' === $screen->base && isset( get_item_search_types()[ $screen->post_type ] ) ) {
		wp_enqueue_script(
			'wp-search-exclude-quick-edit',
			plugins_url( 'assets/quick-edit.js', dirname( __DIR__ ) . '/tadl-search-exclude.php' ),
			array( 'inline-edit-post' ),
			VERSION,
			true
		);
	}
}

function render_quick_edit_checkbox( string $column, string $post_type ): void {
	if ( LIST_COLUMN !== $column || ! isset( get_item_search_types()[ $post_type ] ) ) {
		return;
	}
	?>
	<fieldset class="inline-edit-col-right">
		<div class="inline-edit-col">
			<?php wp_nonce_field( 'wp_search_exclude_quick_edit', 'wp_search_exclude_quick_nonce', false ); ?>
			<input type="hidden" name="wp_search_exclude_previous" value="">
			<label class="alignleft">
				<input type="checkbox" name="wp_search_exclude_quick" value="1">
				<span class="checkbox-title"><?php esc_html_e( 'Exclude from site search', 'wp-search-exclude' ); ?></span>
			</label>
		</div>
	</fieldset>
	<?php
}

function save_quick_edit_checkbox( int $post_id ): void {
	$nonce    = $_POST['wp_search_exclude_quick_nonce'] ?? null;
	$previous = $_POST['wp_search_exclude_previous'] ?? null;
	$value    = $_POST['wp_search_exclude_quick'] ?? '0';
	if ( 'inline-save' !== ( $_POST['action'] ?? '' ) || ! wp_doing_ajax() || ! is_string( $nonce ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $nonce ) ), 'wp_search_exclude_quick_edit' ) ||
		! in_array( $previous, array( '0', '1' ), true ) || ! in_array( $value, array( '0', '1' ), true ) ||
		$value === $previous || ! can_edit_visibility( $post_id ) ) {
		return;
	}
	set_item_excluded( $post_id, '1' === $value );
}

function add_visibility_bulk_actions( array $actions ): array {
	$actions[ BULK_HIDE ] = __( 'Hide from search', 'wp-search-exclude' );
	$actions[ BULK_SHOW ] = __( 'Show in search', 'wp-search-exclude' );
	return $actions;
}

function handle_visibility_bulk_action( string $redirect, string $action, array $post_ids ): string {
	// The post and media list tables verify their bulk-action nonce before calling this filter.
	if ( ! in_array( $action, array( BULK_HIDE, BULK_SHOW ), true ) ) {
		return $redirect;
	}
	$count  = 0;
	$screen = get_current_screen();
	$type   = $screen && 'upload' === $screen->base ? 'attachment' : ( $screen->post_type ?? '' );
	$hidden = BULK_HIDE === $action;
	foreach ( wp_parse_id_list( $post_ids ) as $post_id ) {
		if ( $post_id > 0 && $type === get_post_type( $post_id ) && can_edit_visibility( $post_id ) &&
			item_is_excluded( $post_id ) !== $hidden && set_item_excluded( $post_id, $hidden ) ) {
			++$count;
		}
	}
	return add_query_arg( BULK_COUNT, $count, $redirect );
}

function show_bulk_notice(): void {
	$value = $_GET[ BULK_COUNT ] ?? null;
	if ( ! is_string( $value ) || ! ctype_digit( $value ) ) {
		return;
	}
	$count   = (int) $value;
	$message = $count ? sprintf(
		/* translators: %s: number of items updated. */
		_n( 'Search visibility updated for %s item.', 'Search visibility updated for %s items.', $count, 'wp-search-exclude' ),
		number_format_i18n( $count )
	) : __( 'No search visibility changes were needed.', 'wp-search-exclude' );
	wp_admin_notice( $message, array( 'type' => 'success', 'dismissible' => true ) );
}

function add_bulk_notice_query_arg( array $args ): array {
	$args[] = BULK_COUNT;
	return $args;
}
