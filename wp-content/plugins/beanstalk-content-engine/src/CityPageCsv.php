<?php
/** City spreadsheet adapter. @package BeanstalkContentEngine */
namespace GiantCreative\BeanstalkContentEngine;

use WP_Error;

/** Accepts the Local Cities Pages spreadsheet without requiring production IDs. */
final class CityPageCsv {
	public const REQUIRED = array( 'title', 'slug', 'related_location_id', 'state_abbreviation', 'state_name' );
	public const MAX_ROWS = 2000;
	private const SEO_REQUIRED = array( 'action', 'microsite', 'city', 'state', 'slug', 'meta_title', 'meta_description', 'canonical_url' );

	/** Parse a bounded UTF-8 CSV. No content or media writes occur. */
	public static function read( string $path ) {
		$handle = fopen( $path, 'rb' );
		if ( ! $handle ) {
			return new WP_Error( 'csv_unreadable', 'The CSV could not be opened.' );
		}
		try {
			$headers = fgetcsv( $handle, null, ',', '"', '' );
			if ( ! is_array( $headers ) ) {
				return new WP_Error( 'csv_empty', 'The CSV needs a header row.' );
			}
			$headers[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $headers[0] );
			$headers = array_map( 'trim', $headers );
			$seo_only = ! array_diff( self::SEO_REQUIRED, $headers );
			if ( count( array_unique( $headers ) ) !== count( $headers ) || in_array( '', $headers, true ) || ( ! $seo_only && array_diff( self::REQUIRED, $headers ) ) ) {
				return new WP_Error( 'csv_headers', 'Use the template headers, including title, slug, related_location_id, state_abbreviation and state_name. Headers must be unique.' );
			}
			$rows = array();
			$line = 1;
			while ( false !== ( $values = fgetcsv( $handle, null, ',', '"', '' ) ) ) {
				$line++;
				if ( ! array_filter( $values, static fn( $v ) => '' !== trim( (string) $v ) ) ) {
					continue;
				}
				if ( count( $values ) !== count( $headers ) ) {
					return new WP_Error( 'csv_columns', 'A CSV row has the wrong number of columns.' );
				}
				$row = array_combine( $headers, $values );
				if ( ! array_filter( array_intersect_key( $row, array_flip( $seo_only ? self::SEO_REQUIRED : self::REQUIRED ) ), static fn( $v ) => '' !== trim( (string) $v ) ) ) {
					continue;
				}
				$row['__csv_row'] = $line;
				$row['_seo_only'] = $seo_only;
				if ( $seo_only ) { $row['title'] = $row['city']; }
				$rows[] = $row;
				if ( count( $rows ) > self::MAX_ROWS ) {
					return new WP_Error( 'csv_limit', 'Upload at most 2,000 rows per file.' );
				}
			}
			return $rows ?: new WP_Error( 'csv_empty', 'The CSV contains no city rows.' );
		} finally {
			fclose( $handle );
		}
	}

	/** Resolve an exact existing city and map spreadsheet values for the updater. */
	public static function normalize( array $row ) {
		if ( ! empty( $row['_seo_only'] ) ) { return self::normalize_seo( $row ); }
		foreach ( self::REQUIRED as $key ) {
			if ( '' === trim( (string) ( $row[ $key ] ?? '' ) ) ) {
				return new WP_Error( 'csv_required', 'Missing required value: ' . $key );
			}
		}
		$slug = sanitize_title( trim( $row['slug'] ) );
		$row['slug'] = $slug;
		if ( '' === $slug ) {
			return new WP_Error( 'csv_slug', 'The city slug is empty after sanitization.' );
		}
		$location = trim( $row['related_location_id'] );
		if ( ! filter_var( $location, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) ) ) {
			$location_slug = trim( $location, '/' );
			if ( '' === $location_slug || sanitize_title( $location_slug ) !== $location_slug || preg_match( '/^[0-9]/', $location_slug ) ) {
				return new WP_Error( 'csv_location', 'related_location_id must be a positive ID or an exact franchise slug.' );
			}
			$locations = get_posts( array( 'post_type' => 'location', 'name' => $location_slug, 'post_status' => 'publish', 'posts_per_page' => 2, 'suppress_filters' => true ) );
			if ( 1 !== count( $locations ) || $locations[0]->post_name !== $location_slug ) {
				return new WP_Error( 'csv_location', 'The franchise slug must match exactly one published location on this site.' );
			}
			$row['related_location_id'] = (int) $locations[0]->ID;
		}
		$matches = get_posts( array(
			'post_type' => 'resources-landing-pa', 'name' => $slug,
			'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 2, 'suppress_filters' => true,
		) );
		// Existing cities may predate the CSV's state-suffix naming convention.
		$suffix = '-' . strtolower( trim( $row['state_abbreviation'] ) );
		if ( strlen( $suffix ) === 3 && str_ends_with( $slug, $suffix ) ) {
			$base = substr( $slug, 0, -3 );
			$legacy = get_posts( array( 'post_type' => 'resources-landing-pa', 'name' => $base, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => 2, 'suppress_filters' => true ) );
			$legacy = array_values( array_filter( $legacy, static function ( $post ) use ( $row, $base ) {
				$location = get_post_meta( $post->ID, 'rl_related_location', true );
				$ids = array_map( 'intval', is_array( $location ) ? $location : array( $location ) );
				return $post->post_name === $base && has_term( 'areas-served', 'resources-page-type', $post->ID ) && array( (int) $row['related_location_id'] ) === $ids;
			} ) );
			if ( count( $legacy ) > 1 || ( $legacy && $matches ) ) {
				return new WP_Error( 'csv_city_conflict', 'Both state-suffixed and original city URLs exist, or city matching is ambiguous. Resolve the duplicate before importing.' );
			}
			if ( $legacy ) {
				$matches = $legacy;
				$slug = $base;
				$row['slug'] = $base;
			}
		}
		if ( count( $matches ) > 1 || ( $matches && ( $matches[0]->post_name !== $slug || ! has_term( 'areas-served', 'resources-page-type', $matches[0]->ID ) ) ) ) {
			return new WP_Error( 'csv_target', 'The slug must match exactly one existing areas-served City Page.' );
		}
		if ( $matches && ! current_user_can( 'edit_post', $matches[0]->ID ) ) {
			return new WP_Error( 'csv_forbidden', 'You cannot edit this City Page.' );
		}
		$row['post_id'] = $matches ? (int) $matches[0]->ID : 0;
		$row['_import_action'] = $matches ? 'update' : 'create';
		$row['service_area_name'] = sanitize_text_field( $row['title'] );
		$row['service_type'] = 'Insulation services';
		$row['testimonials_fallback_link_label'] = $row['testimonials_fallback_link_label'] ?? 'Read more reviews';
		foreach ( array( 'commercial_services_image_1', 'commercial_services_image_2', 'why_koala_image', 'final_cta_decorative_image' ) as $key ) {
			$value = trim( (string) ( $row[ $key ] ?? '' ) );
			if ( '' === $value || '{' === substr( $value, 0, 1 ) ) {
				continue;
			}
			$id = attachment_url_to_postid( $value );
			// A Local/staging copy may store its uploads under a different host.
			if ( ! $id && preg_match( '#^https?://[^/]+/wp-content/uploads/(.+)$#', $value, $match ) ) {
				$uploads = wp_get_upload_dir();
				$id = attachment_url_to_postid( $uploads['baseurl'] . '/' . $match[1] );
			}
			if ( ! $id || ! wp_attachment_is_image( $id ) ) {
				return new WP_Error( 'csv_image', $key . ': URL must match an existing Media Library image on this site.' );
			}
			$row[ $key ] = wp_json_encode( array( 'id' => $id, 'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) );
		}
		return $row;
	}
	/** SEO sheets only target existing cities belonging to the supplied franchise. */
	private static function normalize_seo( array $row ) {
		if ( 'UPDATE' !== strtoupper( trim( $row['action'] ?? '' ) ) ) {
			return new WP_Error( 'csv_seo_action', 'SEO-only imports accept UPDATE rows only. CREATE rows require the full city-content template.' );
		}
		$slug = trim( $row['slug'] ?? '' );
		$franchise = trim( $row['microsite'] ?? '', " /\t\r\n" );
		if ( ! $slug || sanitize_title( $slug ) !== $slug || ! $franchise || sanitize_title( $franchise ) !== $franchise ) {
			return new WP_Error( 'csv_seo_identity', 'An exact city slug and franchise slug are required.' );
		}
		$locations = get_posts( array( 'post_type' => 'location', 'name' => $franchise, 'post_status' => 'publish', 'posts_per_page' => 2, 'suppress_filters' => true ) );
		if ( count( $locations ) !== 1 || $locations[0]->post_name !== $franchise ) {
			return new WP_Error( 'csv_seo_target', 'The franchise must match exactly one published location.' );
		}
		$target_url = home_url( '/' . $franchise . '/' . $slug );
		$reference = trim( $row['page_url (reference)'] ?? '' );
		if ( $reference && rtrim( $reference, '/' ) !== rtrim( $target_url, '/' ) ) {
			return new WP_Error( 'csv_seo_url', 'The sheet URL must match this site, franchise and destination slug exactly.' );
		}
		$source = trim( $row['current_slug'] ?? '' );
		if ( $source && sanitize_title( $source ) !== $source ) {
			return new WP_Error( 'csv_seo_source', 'current_slug must be an exact valid existing slug.' );
		}
		$query = array( 'post_type' => 'resources-landing-pa', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ), 'posts_per_page' => 2, 'suppress_filters' => true );
		$find = static function ( $name ) use ( $query ) { return get_posts( array_merge( $query, array( 'name' => $name ) ) ); };
		$belongs = static function ( $post ) use ( $locations ) {
			$related = get_post_meta( $post->ID, 'rl_related_location', true );
			return ! in_array( $post->post_status ?? 'publish', array( 'trash', 'auto-draft' ), true ) && has_term( 'areas-served', 'resources-page-type', $post->ID ) && array( (int) $locations[0]->ID ) === array_map( 'intval', is_array( $related ) ? $related : array( $related ) );
		};
		$destination_pages = $find( $slug );
		$pages = $source ? $find( $source ) : $destination_pages;
		if ( ! $pages && ! $source ) {
			// Only exact slug variants are considered, never fuzzy title matches.
			$base = preg_replace( '/-[a-z]{2}$/', '', $slug );
			foreach ( array_unique( array( $base, $base . '-mo', $base . '-il', $base . '-ga', $base . '-la' ) ) as $candidate ) {
				foreach ( $find( $candidate ) as $post ) { if ( $belongs( $post ) ) { $pages[ $post->ID ] = $post; } }
			}
			$pages = array_values( $pages );
		}
		if ( count( $pages ) !== 1 || ! $belongs( $pages[0] ) || ! current_user_can( 'edit_post', $pages[0]->ID ) ) {
			return new WP_Error( 'csv_seo_target', 'Match exactly one existing city in this franchise. If ambiguous, supply current_slug. No page will be created.' );
		}
		foreach ( $destination_pages as $occupied ) {
			if ( (int) $occupied->ID !== (int) $pages[0]->ID ) { return new WP_Error( 'csv_seo_collision', 'The destination slug is already occupied. No changes made.' ); }
		}
		$row['post_id'] = (int) $pages[0]->ID;
		$row['_current_slug'] = $pages[0]->post_name;
		$row['_current_url'] = get_permalink( $pages[0]->ID );
		$row['_target_url'] = $target_url;
		$row['_import_action'] = 'seo';
		return $row;
	}

}
