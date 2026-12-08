<?php

namespace TADL\SearchExclude;

defined( 'ABSPATH' ) || exit;

const MIGRATION_OPTION = 'wp_search_exclude_migrated';

// Existing installations may receive an update without running the activation hook.
add_action( 'init', __NAMESPACE__ . '\\migrate_legacy_exclusions', 0 );

function activate( bool $network_wide ): void {
	if ( ! $network_wide || ! is_multisite() ) {
		migrate_legacy_exclusions();
		return;
	}

	$site_ids = get_sites( array( 'network_id' => get_current_network_id(), 'fields' => 'ids', 'number' => 0 ) );
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		try {
			migrate_legacy_exclusions();
		} finally {
			restore_current_blog();
		}
	}
}

function legacy_exclusion_ids(): array {
	$settings = get_option( 'qlse_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();
	if ( isset( $settings['entries'] ) && is_array( $settings['entries'] ) ) {
		$ids = array();
		foreach ( $settings['entries'] as $entry ) {
			if ( is_array( $entry ) && isset( $entry['ids'] ) && is_array( $entry['ids'] ) ) {
				$ids = array_merge( $ids, $entry['ids'] );
			}
		}
		// Even an empty modern list supersedes the old options.
		return $ids;
	}

	$ids = $settings['excluded'] ?? get_option( 'sep_exclude', array() );
	return is_array( $ids ) ? $ids : array();
}

function migrate_legacy_exclusions(): void {
	if ( get_option( MIGRATION_OPTION ) ) {
		return;
	}

	foreach ( legacy_exclusion_ids() as $legacy_id ) {
		if ( ! is_int( $legacy_id ) && ! is_string( $legacy_id ) ) {
			continue;
		}

		$post_id = filter_var( $legacy_id, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
		if ( ! $post_id || ! get_post( $post_id ) || wp_is_post_revision( $post_id ) || metadata_exists( 'post', $post_id, META_KEY ) ) {
			continue;
		}

		if ( ! add_post_meta( $post_id, META_KEY, true, true ) && ! metadata_exists( 'post', $post_id, META_KEY ) ) {
			return;
		}
	}

	add_option( MIGRATION_OPTION, '1', '', true );
}
