<?php
/** Run against disposable WordPress with TADL Search Exclude active. */

namespace TADL\SearchExclude;

if ( 'cli' !== PHP_SAPI || empty( $argv[1] ) || ! is_file( $argv[1] ) ) {
	exit( 1 );
}
require $argv[1];

function verify( bool $ok, string $message ): void {
	if ( ! $ok ) {
		throw new \RuntimeException( $message );
	}
}

$ids = array();
$lookups = array();
$term = 'fixture' . wp_generate_password( 12, false );
$inspect = static function ( $sql ) use ( &$lookups ) {
	if ( 0 === strpos( $sql, 'SELECT DISTINCT post_id FROM ' ) && false !== strpos( $sql, META_KEY ) ) {
		$lookups[] = $sql;
	}
	return $sql;
};
$find = static function ( array $args = array() ) use ( $term ): array {
	$query = new \WP_Query( $args + array(
		's'                   => $term,
		'fields'              => 'ids',
		'suppress_filters'    => true,
		'post_status'         => 'publish',
		'post_type'           => 'post',
		'orderby'             => 'ID',
		'order'               => 'ASC',
		'posts_per_page'      => 10,
		'ignore_sticky_posts' => true,
	) );
	return array_map( 'intval', $query->posts );
};

try {
	for ( $i = 0; $i < 4; ++$i ) {
		$id = wp_insert_post( array( 'post_title' => $term . ' ' . $i, 'post_status' => 'publish' ) );
		verify( $id > 0, 'Create synthetic posts.' );
		$ids[] = $id;
	}
	list( $first, $hidden, $last, $other ) = $ids;
	set_item_excluded( $hidden, true );
	set_item_excluded( $other, true );
	add_filter( 'query', $inspect );
	verify( array( $first ) === $find( array( 'post__in' => array( $first, $hidden ) ) ), 'Match only included, visible items.' );
	verify( false !== strpos( $lookups[0], "post_id IN ($first,$hidden)" ), 'Limit SQL to the include list.' );
	verify( array() === $find( array( 'post__in' => array( $hidden ) ) ), 'An entirely excluded list matches nothing.' );
	verify( array( $first ) === $find( array( 'post__in' => $ids, 'post__not_in' => array( $last ) ) ), 'Keep exclusions alongside includes.' );
	$before = count( $lookups );
	verify( array( $first ) === $find( array( 'posts_per_page' => 1 ) ), 'First page.' );
	verify( array( $last ) === $find( array( 'posts_per_page' => 1, 'paged' => 2 ) ), 'Apply exclusion before pagination.' );
	verify( array( $last ) === $find( array( 'post__not_in' => array( $first ) ) ), 'Keep prior exclusions.' );
	verify( $before + 1 === count( $lookups ), 'Reuse the unbounded lookup.' );
	set_item_excluded( $hidden, false );
	verify( array( $first, $hidden, $last ) === $find(), 'Restoring an item invalidates the snapshot.' );
	set_item_excluded( $first, true );
	verify( array( $hidden, $last ) === $find(), 'New exclusions invalidate the snapshot.' );
	verify( array( $hidden, $last ) === $find( array( 'suppress_filters' => false ) ), 'Keep normal search results consistent.' );
	verify( $before + 3 === count( $lookups ), 'Refresh only on changes.' );
} finally {
	remove_filter( 'query', $inspect );
	foreach ( $ids as $id ) {
		wp_delete_post( $id, true );
	}
}
echo "Search visibility checks passed.\n";
