<?php

namespace TADL\SearchExclude;

defined( 'ABSPATH' ) || exit;

const SETTINGS_PAGE = 'tadl-search-exclude';
const SETTINGS_PAGE_SIZE = 20;
const RESTORE_ACTION = 'wp_search_exclude_restore';

add_action( 'admin_menu', __NAMESPACE__ . '\\redirect_legacy_visibility_settings' );
add_action( 'admin_menu', __NAMESPACE__ . '\\add_search_visibility_settings' );
add_action( 'admin_post_' . RESTORE_ACTION, __NAMESPACE__ . '\\restore_excluded_content' );

function redirect_legacy_visibility_settings(): void {
	global $pagenow;

	if ( 'options-general.php' !== $pagenow || 'wp-search-exclude' !== ( $_GET['page'] ?? '' )
		|| ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) {
		return;
	}

	authorize_visibility_settings();
	$args = array();
	foreach ( array( 'content_type', 'content_search', 'paged', 'visibility_notice' ) as $key ) {
		$value = visibility_text( $_GET, $key );
		if ( '' !== $value ) {
			$args[ $key ] = $value;
		}
	}

	wp_safe_redirect( visibility_settings_url( $args ), 302 );
	exit;
}

function add_search_visibility_settings(): void {
	if ( ! can_manage_visibility() ) {
		return;
	}

	add_options_page(
		__( 'Search visibility', 'wp-search-exclude' ),
		__( 'Search visibility', 'wp-search-exclude' ),
		'manage_options',
		SETTINGS_PAGE,
		__NAMESPACE__ . '\\render_search_visibility_settings'
	);
}

function authorize_visibility_settings(): void {
	if ( ! can_manage_visibility() ) {
		wp_die( esc_html__( 'You cannot manage search visibility.', 'wp-search-exclude' ), '', array( 'response' => 403 ) );
	}
}

function visibility_text( array $request, string $key ): string {
	return isset( $request[ $key ] ) && is_string( $request[ $key ] ) ? sanitize_text_field( wp_unslash( $request[ $key ] ) ) : '';
}

function visibility_settings_url( array $args = array() ): string {
	return add_query_arg( array( 'page' => SETTINGS_PAGE ) + urlencode_deep( $args ), admin_url( 'options-general.php' ) );
}

function excluded_content_filter( array $request, array $types ): array {
	$type = sanitize_key( visibility_text( $request, 'content_type' ) );
	return array(
		'content_type'   => isset( $types[ $type ] ) ? $type : '',
		'content_search' => visibility_text( $request, 'content_search' ),
	);
}

function query_excluded_content( array $types, string $search, int $page ): \WP_Query {
	if ( ! $types ) {
		return new \WP_Query();
	}

	return new \WP_Query(
		array(
			'post_type'              => $types,
			'post_status'            => array_merge( array_values( get_post_stati( array( 'internal' => false ) ) ), array( 'inherit' ) ),
			's'                      => $search,
			'search_columns'         => array( 'post_title' ),
			'perm'                   => 'readable',
			'meta_key'               => META_KEY,
			'meta_value'             => '1',
			'orderby'                => array( 'title' => 'ASC', 'ID' => 'ASC' ),
			'posts_per_page'         => SETTINGS_PAGE_SIZE,
			'paged'                  => $page,
			'ignore_sticky_posts'    => true,
			'update_post_term_cache' => false,
		)
	);
}

function render_search_visibility_settings(): void {
	authorize_visibility_settings();
	$types = get_item_search_types();
	$filter = excluded_content_filter( $_GET, $types );
	$page = (int) filter_var(
		visibility_text( $_GET, 'paged' ),
		FILTER_VALIDATE_INT,
		array( 'options' => array( 'min_range' => 1, 'max_range' => intdiv( PHP_INT_MAX, SETTINGS_PAGE_SIZE ) ) )
	);
	$page = max( 1, $page );
	$type_names = $filter['content_type'] ? array( $filter['content_type'] ) : array_keys( $types );
	$query = query_excluded_content( $type_names, $filter['content_search'], $page );
	if ( $page > 1 && ! $query->posts ) {
		$page = 1;
		$query = query_excluded_content( $type_names, $filter['content_search'], $page );
	}
	$posts = (array) $query->posts;
	$editable = array();
	foreach ( $posts as $post ) {
		if ( can_edit_visibility( $post->ID ) ) {
			$editable[ $post->ID ] = true;
		}
	}

	$notice = visibility_text( $_GET, 'visibility_notice' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Search visibility', 'wp-search-exclude' ); ?></h1>

		<?php if ( 'restored' === $notice ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Selected content restored to site search.', 'wp-search-exclude' ); ?></p></div>
		<?php elseif ( 'no_change' === $notice ) : ?>
			<div class="notice notice-info"><p><?php esc_html_e( 'No exclusions changed.', 'wp-search-exclude' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'To add an exclusion, select “Exclude from site search” when editing an item.', 'wp-search-exclude' ); ?></p>

		<form method="get" action="<?php echo esc_url( admin_url( 'options-general.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( SETTINGS_PAGE ); ?>">
			<p>
				<label for="wpse-content-type" class="screen-reader-text"><?php esc_html_e( 'Content type', 'wp-search-exclude' ); ?></label>
				<select id="wpse-content-type" name="content_type">
					<option value=""><?php esc_html_e( 'All content types', 'wp-search-exclude' ); ?></option>
					<?php foreach ( $types as $type ) : ?>
						<option value="<?php echo esc_attr( $type->name ); ?>" <?php selected( $filter['content_type'], $type->name ); ?>><?php echo esc_html( $type->labels->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<label for="wpse-content-search" class="screen-reader-text"><?php esc_html_e( 'Search excluded content', 'wp-search-exclude' ); ?></label>
				<input type="search" id="wpse-content-search" name="content_search" value="<?php echo esc_attr( $filter['content_search'] ); ?>" placeholder="<?php esc_attr_e( 'Search excluded content', 'wp-search-exclude' ); ?>">
				<?php submit_button( __( 'Filter', 'wp-search-exclude' ), 'secondary', 'filter_action', false ); ?>
			</p>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="<?php echo esc_attr( RESTORE_ACTION ); ?>">
			<?php wp_nonce_field( RESTORE_ACTION, '_wpnonce', false ); ?>
			<?php foreach ( $filter as $key => $value ) : ?>
				<input type="hidden" name="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
			<?php endforeach; ?>
			<?php if ( $editable ) : ?>
				<p><?php submit_button( __( 'Restore selected', 'wp-search-exclude' ), 'secondary', 'restore_selected', false ); ?></p>
			<?php endif; ?>
			<table class="widefat striped fixed" aria-label="<?php esc_attr_e( 'Excluded content', 'wp-search-exclude' ); ?>">
				<thead>
					<tr>
						<td class="manage-column column-cb check-column">
							<?php if ( $editable ) : ?>
								<input id="wpse-select-all" type="checkbox">
								<label for="wpse-select-all" class="screen-reader-text"><?php esc_html_e( 'Select all restorable items', 'wp-search-exclude' ); ?></label>
							<?php endif; ?>
						</td>
						<th scope="col"><?php esc_html_e( 'Title', 'wp-search-exclude' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Content type', 'wp-search-exclude' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Action', 'wp-search-exclude' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( ! $posts ) : ?>
						<tr><td colspan="4"><?php esc_html_e( 'No excluded content found.', 'wp-search-exclude' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $posts as $post ) : ?>
						<?php render_excluded_content_row( $post, $types[ $post->post_type ], isset( $editable[ $post->ID ] ) ); ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</form>
		<?php render_visibility_pagination( (int) $query->max_num_pages, $page, $filter ); ?>
	</div>
	<?php
}

function render_excluded_content_row( \WP_Post $post, \WP_Post_Type $type, bool $editable ): void {
	$readable = $editable || current_user_can( 'read_post', $post->ID );
	$title = $readable ? ( get_the_title( $post ) ?: __( '(no title)', 'wp-search-exclude' ) ) : __( 'Restricted content', 'wp-search-exclude' );
	$link = $editable ? get_edit_post_link( $post->ID, 'raw' ) : '';
	?>
	<tr>
		<td class="check-column">
			<?php if ( $editable ) : ?>
				<label class="screen-reader-text" for="wpse-post-<?php echo esc_attr( (string) $post->ID ); ?>"><?php echo esc_html( $title ); ?></label>
				<input type="checkbox" id="wpse-post-<?php echo esc_attr( (string) $post->ID ); ?>" name="restore_ids[]" value="<?php echo esc_attr( (string) $post->ID ); ?>">
			<?php endif; ?>
		</td>
		<th scope="row">
			<?php if ( $link ) : ?>
				<a class="row-title" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $title ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $title ); ?>
			<?php endif; ?>
		</th>
		<td><?php echo esc_html( $type->labels->singular_name ); ?></td>
		<td>
			<?php if ( $editable ) : ?>
				<button type="submit" class="button-link" name="restore_post" value="<?php echo esc_attr( (string) $post->ID ); ?>"><?php esc_html_e( 'Restore to search', 'wp-search-exclude' ); ?></button>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

function restore_excluded_content(): void {
	authorize_visibility_settings();
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
		wp_die( esc_html__( 'This action requires a form submission.', 'wp-search-exclude' ), '', array( 'response' => 405 ) );
	}
	if ( ! wp_verify_nonce( visibility_text( $_POST, '_wpnonce' ), RESTORE_ACTION ) ) {
		wp_die( esc_html__( 'This form has expired. Reload Search visibility and try again.', 'wp-search-exclude' ), '', array( 'response' => 403 ) );
	}

	$bulk_ids = $_POST['restore_ids'] ?? null;
	$selection = isset( $_POST['restore_post'] ) ? array( $_POST['restore_post'] ) : ( is_array( $bulk_ids ) ? $bulk_ids : array() );
	$restored = false;
	foreach ( array_slice( $selection, 0, SETTINGS_PAGE_SIZE ) as $value ) {
		$post_id = is_string( $value ) ? filter_var( $value, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) ) : false;
		if ( $post_id && can_edit_visibility( $post_id ) && set_item_excluded( $post_id, false ) ) {
			$restored = true;
		}
	}

	$args = excluded_content_filter( $_POST, get_item_search_types() );
	$args['visibility_notice'] = $restored ? 'restored' : 'no_change';
	wp_safe_redirect( visibility_settings_url( $args ), 303 );
	exit;
}

function render_visibility_pagination( int $total, int $current, array $filter ): void {
	if ( $total < 2 ) {
		return;
	}
	$links = paginate_links(
		array(
			'base'      => visibility_settings_url( $filter ) . '&paged=%#%',
			'format'    => '',
			'current'   => $current,
			'total'     => $total,
			'prev_text' => __( 'Previous', 'wp-search-exclude' ),
			'next_text' => __( 'Next', 'wp-search-exclude' ),
		)
	);
	?>
	<div class="tablenav bottom">
		<nav class="tablenav-pages" aria-label="<?php esc_attr_e( 'Excluded content pages', 'wp-search-exclude' ); ?>">
			<?php echo wp_kses_post( $links ); ?>
		</nav>
	</div>
	<?php
}
