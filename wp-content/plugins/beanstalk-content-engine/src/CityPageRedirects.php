<?php
/** Exact-path redirects created by explicit City Page imports. @package BeanstalkContentEngine */
namespace GiantCreative\BeanstalkContentEngine;

final class CityPageRedirects {
	public const OPTION = 'beanstalk_city_slug_redirects';

	/** Paths are local, query-independent and insensitive to a final slash. */
	public static function path( string $url ): string {
		return '/' . trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	}

	/** Resolve to the page's current permalink, avoiding chains after later moves. */
	public static function destination( string $request ): ?string {
		$path = self::path( $request );
		$map = get_option( self::OPTION, array() );
		$id = is_array( $map ) ? (int) ( $map[ $path ] ?? 0 ) : 0;
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || 'resources-landing-pa' !== $post->post_type || 'publish' !== $post->post_status ) { return null; }
		$url = get_permalink( $id );
		return $url && self::path( $url ) !== $path ? $url : null;
	}

	/** Aggregate cache invalidation once per franchise after the selected batch. */
	public static function queue_cache_refresh( array $row ): void {
		static $pending = array();
		static $registered = false;
		$franchise = $row['microsite'];
		$paths = array( self::path( $row['_current_url'] ), self::path( $row['_target_url'] ), '/' . $franchise, '/' . $franchise . '/areas-served' );
		if ( function_exists( 'delete_transient' ) ) { delete_transient( 'koala_location_data_' . $franchise ); }
		if ( function_exists( 'rocket_clean_files' ) ) { rocket_clean_files( array_map( 'home_url', $paths ) ); }
		$pending[ $franchise ] = array_unique( array_merge( $pending[ $franchise ] ?? array(), $paths ) );
		if ( $registered || ! function_exists( 'add_action' ) ) { return; }
		$registered = true;
		add_action( 'shutdown', static function () use ( &$pending ) {
			foreach ( $pending as $franchise => $paths ) {
				if ( function_exists( 'koala_purge_areas_served_cache' ) ) { koala_purge_areas_served_cache( $paths, $franchise ); }
			}
		} );
	}

	public function register(): void {
		add_action( 'template_redirect', static function () {
			if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? '', array( 'GET', 'HEAD' ), true ) ) { return; }
			$url = self::destination( (string) ( $_SERVER['REQUEST_URI'] ?? '' ) );
			if ( $url && wp_safe_redirect( $url, 301, 'Koala City Page import' ) ) { exit; }
		}, 1 );
	}
}
