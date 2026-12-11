<?php

namespace TADL\SearchExclude;

defined( 'ABSPATH' ) || exit;

add_filter( 'posts_search', __NAMESPACE__ . '\\exclude_from_search', 10, 2 );
add_action( 'pre_get_posts', __NAMESPACE__ . '\\exclude_from_unfiltered_search', 20 );
add_filter( 'bbp_has_replies_query', __NAMESPACE__ . '\\mark_bbpress_replies' );

function mark_bbpress_replies( array $args ): array {
	$args['___s2_is_bbp_has_replies'] = true;
	return $args;
}

function search_filter_enabled( \WP_Query $query ): bool {
	if ( ( is_admin() && ! wp_doing_ajax() ) || wp_is_serving_rest_request() ) {
		return false;
	}

	return (bool) apply_filters( 'searchexclude_filter_search', $query->is_search() && ! $query->get( '___s2_is_bbp_has_replies' ), $query );
}

function exclude_from_search( string $search, \WP_Query $query ): string {
	if ( ! search_filter_enabled( $query ) ) {
		return $search;
	}

	global $wpdb;
	// Filter before pagination while preserving the query's existing constraints.
	return $search . $wpdb->prepare(
		" AND NOT EXISTS (
			SELECT 1 FROM {$wpdb->postmeta} AS search_exclude_meta
			WHERE search_exclude_meta.post_id = {$wpdb->posts}.ID
			AND search_exclude_meta.meta_key = %s AND search_exclude_meta.meta_value = '1'
		)",
		META_KEY
	);
}

function exclude_from_unfiltered_search( \WP_Query $query ): void {
	if ( ! $query->get( 'suppress_filters' ) || ! search_filter_enabled( $query ) ) {
		return;
	}

	// get_posts() suppresses SQL filters. Keep that setting and pass the exclusions to core.
	$included = $query->get( 'post__in' );
	$excluded = wp_parse_id_list( $query->get( 'post__not_in', array() ) );
	if ( $included ) {
		$candidates = array_values( array_diff( wp_parse_id_list( $included ), $excluded ) );
		if ( $candidates ) {
			$candidates = array_values( array_diff( $candidates, excluded_ids( $candidates ) ) );
		}
		// WordPress treats an empty include list as no restriction.
		$query->set( 'post__in', $candidates ?: array( 0 ) );
	} else {
		$ids = excluded_ids();
		if ( $ids ) {
			$query->set( 'post__not_in', wp_parse_id_list( array_merge( $excluded, $ids ) ) );
		}
	}
}

function excluded_ids( array $candidates = array() ): array {
	global $wpdb;
	static $snapshot = null;
	static $ids = array();

	$sql = "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = '1'";
	if ( $candidates ) {
		$placeholders = implode( ',', array_fill( 0, count( $candidates ), '%d' ) );
		return $wpdb->get_col( $wpdb->prepare( $sql . " AND post_id IN ($placeholders)", META_KEY, ...$candidates ) );
	}

	// A metadata edit already advances the posts generation in invalidate_search_cache().
	$current = array( $wpdb->postmeta, wp_cache_get_last_changed( 'posts' ) );
	if ( $snapshot !== $current ) {
		$ids = $wpdb->get_col( $wpdb->prepare( $sql, META_KEY ) );
		$snapshot = $wpdb->last_error ? null : $current;
	}
	return $ids;
}
