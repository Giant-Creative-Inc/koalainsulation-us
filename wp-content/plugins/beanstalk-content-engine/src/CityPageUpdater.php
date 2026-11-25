<?php
/**
 * Existing Koala City Page migration service.
 *
 * @package BeanstalkContentEngine
 */

namespace GiantCreative\BeanstalkContentEngine;

use WP_Error;

/** Validates and atomically migrates an existing City Page to Beanstalk. */
final class CityPageUpdater {
	public const TEMPLATE_META  = '_beanstalk_template';
	public const TEMPLATE_VALUE = 'koala/city-page';
	private const POST_TYPE     = 'resources-landing-pa';

	public const SEO_FIELDS = array( 'meta_title' => '_yoast_wpseo_title', 'meta_description' => '_yoast_wpseo_metadesc', 'canonical_url' => '_yoast_wpseo_canonical' );

	/** Protected metadata written by this migration. */
	private const META_KEYS = array(
		'_beanstalk_ai_manifest_version',
		'_beanstalk_structured_data_profile',
		'_beanstalk_structured_data_contract_version',
		'_beanstalk_structured_data_values',
		'_beanstalk_structured_data_contract_sha256',
		self::TEMPLATE_META,
		'rl_related_location',
		'_rl_related_location',
		'_yoast_wpseo_title',
		'_yoast_wpseo_metadesc',
		'_yoast_wpseo_canonical',
	);

	/**
	 * Create the existing-page migration service.
	 *
	 * @param PatternRegistry  $patterns          Pattern registry.
	 * @param ContentValidator $content_validator Content validator.
	 * @param ContentBuilder   $content_builder   Gutenberg content builder.
	 * @param CityPageContext  $city_context      City Page context service.
	 */
	public function __construct(
		private PatternRegistry $patterns,
		private ContentValidator $content_validator,
		private ContentBuilder $content_builder,
		private CityPageContext $city_context
	) {}

	/**
	 * Validate or apply one normalized CSV row.
	 *
	 * @param array $row       Associative CSV row.
	 * @param bool  $apply     Whether to write the migration.
	 * @return array|WP_Error
	 */
	public function update( array $row, bool $apply = false ) {
		return $this->process( $row, $apply, false );
	}

	/** Validate or create a City Page, publishing only after all setup succeeds. */
	public function create( array $row, bool $apply = false ) {
		return $this->process( $row, $apply, true );
	}

	/** Apply sheet SEO and an optional slug change without regenerating content. */
	public function update_seo( array $row, bool $apply = false ) {
		$current = CityPageCsv::normalize( $row );
		if ( is_wp_error( $current ) ) { return $current; }
		if ( empty( $row['_seo_only'] ) || (int) $current['post_id'] !== (int) ( $row['post_id'] ?? 0 ) || ! isset( $row['_current_slug'], $row['_current_url'] ) || $row['_current_slug'] !== $current['_current_slug'] || $row['_current_url'] !== $current['_current_url'] ) {
			return new WP_Error( 'csv_seo_target_changed', 'SEO target or source URL changed. Upload again to review.' );
		}
		$post = get_post( $current['post_id'] );
		if ( ! $post || 'resources-landing-pa' !== $post->post_type || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
			return new WP_Error( 'csv_seo_target_changed', 'The target is no longer an editable city page.' );
		}
		unset( $row['_seo_clear_empty'] );
		$values = self::seo_values( $row );
		if ( is_wp_error( $values ) ) { return $values; }
		$old_slug = $post->post_name;
		$rename = $old_slug !== $row['slug'];
		$detail = 'SEO update; content preserved. URL: ' . $current['_current_url'];
		$redirects = array();
		if ( $rename ) {
			if ( 'publish' !== $post->post_status ) { return new WP_Error( 'csv_slug_publication', 'URL changes require a published city page. Publication status will not be changed.' ); }
			if ( wp_unique_post_slug( $row['slug'], $post->ID, 'publish', $post->post_type, 0 ) !== $row['slug'] ) {
				return new WP_Error( 'csv_seo_collision', 'Destination slug is unavailable; no changes made.' );
			}
			$redirects_existed = false !== get_option( CityPageRedirects::OPTION, false );
			$redirects = get_option( CityPageRedirects::OPTION, array() );
			$source_path = CityPageRedirects::path( $current['_current_url'] );
			$target_path = CityPageRedirects::path( $current['_target_url'] );
			if ( ! is_array( $redirects ) || ( isset( $redirects[ $source_path ] ) && (int) $redirects[ $source_path ] !== (int) $post->ID ) || ( isset( $redirects[ $target_path ] ) && (int) $redirects[ $target_path ] !== (int) $post->ID ) ) {
				return new WP_Error( 'csv_redirect_conflict', 'An existing redirect conflicts with this URL change.' );
			}
			$detail = 'SEO + slug update; content preserved. 301: ' . $current['_current_url'] . ' -> ' . $current['_target_url'];
		}
		if ( ! $apply ) { return array( 'post_id' => $post->ID, 'action' => 'validated', 'detail' => $detail ); }
		$snapshot = array();
		foreach ( $values as $key => $value ) {
			$snapshot[ $key ] = array( 'exists' => metadata_exists( 'post', $post->ID, $key ), 'value' => get_post_meta( $post->ID, $key, true ) );
		}
		// Slug changes can make WordPress save this metadata automatically.
		$old_slugs = get_post_meta( $post->ID, '_wp_old_slug', false );
		try {
			foreach ( $values as $key => $value ) {
				if ( ! $this->write_meta( $post->ID, $key, $value ) ) { throw new \RuntimeException( 'SEO metadata could not be saved: ' . $key ); }
			}
			if ( $rename ) {
				$updated = wp_update_post( array( 'ID' => $post->ID, 'post_name' => $row['slug'] ), true );
				if ( is_wp_error( $updated ) || ! $updated || get_post( $post->ID )->post_name !== $row['slug'] || rtrim( get_permalink( $post->ID ), '/' ) !== rtrim( $current['_target_url'], '/' ) ) {
					throw new \RuntimeException( 'The exact destination URL could not be saved.' );
				}
				$map = $redirects;
				$map[ $source_path ] = (int) $post->ID;
				update_option( CityPageRedirects::OPTION, $map, false );
				if ( get_option( CityPageRedirects::OPTION, array() ) !== $map ) { throw new \RuntimeException( 'The 301 redirect could not be saved.' ); }
			}
		} catch ( \Throwable $error ) {
			$rollback_ok = true;
			if ( $rename && get_post( $post->ID )->post_name !== $old_slug ) {
				wp_update_post( array( 'ID' => $post->ID, 'post_name' => $old_slug ), true );
				$rollback_ok = get_post( $post->ID )->post_name === $old_slug;
			}
			foreach ( $snapshot as $key => $stored ) {
				if ( $stored['exists'] ) { update_post_meta( $post->ID, $key, wp_slash( $stored['value'] ) ); }
				else { delete_post_meta( $post->ID, $key ); }
				$rollback_ok = $rollback_ok && ( $stored['exists'] ? get_post_meta( $post->ID, $key, true ) === $stored['value'] : ! metadata_exists( 'post', $post->ID, $key ) );
			}
			if ( $rename ) {
				if ( $redirects_existed ) { update_option( CityPageRedirects::OPTION, $redirects, false ); }
				else { delete_option( CityPageRedirects::OPTION ); }
				$rollback_ok = $rollback_ok && get_option( CityPageRedirects::OPTION, array() ) === $redirects;
				delete_post_meta( $post->ID, '_wp_old_slug' );
				foreach ( (array) $old_slugs as $old ) { add_post_meta( $post->ID, '_wp_old_slug', wp_slash( $old ) ); }
				$rollback_ok = $rollback_ok && get_post_meta( $post->ID, '_wp_old_slug', false ) === $old_slugs;
			}
			return new WP_Error( 'csv_seo_write', $error->getMessage() . ( $rollback_ok ? ' Previous values restored.' : ' Rollback incomplete: inspect this page before retrying.' ) );
		}
		clean_post_cache( $post->ID );
		if ( function_exists( 'rocket_clean_post' ) ) { rocket_clean_post( $post->ID ); }
		if ( $rename ) { CityPageRedirects::queue_cache_refresh( $current ); }
		return array( 'post_id' => $post->ID, 'action' => 'updated', 'detail' => $detail );
	}

	private function process( array $row, bool $apply, bool $create ) {
		if ( $create ) {
			$slug = trim( (string) ( $row['slug'] ?? '' ) );
			$type = get_post_type_object( self::POST_TYPE );
			if ( ! $type || ( ! current_user_can( $type->cap->create_posts ) || ! current_user_can( $type->cap->publish_posts ) ) ) {
				return new WP_Error( 'beanstalk_create_forbidden', 'You cannot create and publish City Pages.' );
			}
			if ( '' === trim( sanitize_text_field( $row['title'] ?? '' ) ) || '' === $slug || sanitize_title( $slug ) !== $slug ) {
				return new WP_Error( 'beanstalk_create_identity', 'New City Pages require a title and exact valid slug.' );
			}
			if ( get_posts( array( 'post_type' => self::POST_TYPE, 'name' => $slug, 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash', 'auto-draft' ), 'posts_per_page' => 1, 'suppress_filters' => true ) ) ) {
				return new WP_Error( 'beanstalk_create_collision', 'A page now uses this slug. Upload again to review the existing page.' );
			}
			$post = (object) array( 'ID' => 0, 'post_name' => $slug, 'post_status' => 'draft' );
		} else {
			$post_id = filter_var( $row['post_id'] ?? null, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
			if ( ! $post_id ) {
				return new WP_Error( 'beanstalk_invalid_city_page_id', __( 'Each row requires a positive integer post_id.', 'beanstalk-content-engine' ) );
			}

			$post = get_post( (int) $post_id );
			if ( ! $post || self::POST_TYPE !== $post->post_type || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
				return new WP_Error( 'beanstalk_invalid_city_page_target', __( 'The target must be an existing City Page.', 'beanstalk-content-engine' ) );
			}
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				return new WP_Error( 'beanstalk_city_page_update_forbidden', __( 'The current user cannot edit the target City Page.', 'beanstalk-content-engine' ) );
			}
			$expected_slug = sanitize_title( (string) ( $row['slug'] ?? '' ) );
			if ( '' === $expected_slug || $expected_slug !== $post->post_name ) {
				return new WP_Error( 'beanstalk_city_page_slug_mismatch', __( 'The CSV slug does not match the existing page.', 'beanstalk-content-engine' ) );
			}

		}
		$seo = self::seo_values( $row );
		if ( is_wp_error( $seo ) ) { return $seo; }
		$manifest = $this->patterns->manifest( self::TEMPLATE_VALUE );
		if ( is_wp_error( $manifest ) ) {
			return $manifest;
		}
		$content = array();
		foreach ( $manifest['fields'] as $field_id => $definition ) {
			if ( ! array_key_exists( $field_id, $row ) ) {
				if ( ! empty( $definition['required'] ) ) {
					/* translators: %s is a manifest field ID. */
					return new WP_Error( 'beanstalk_missing_import_column', sprintf( __( 'The import is missing required column %s.', 'beanstalk-content-engine' ), $field_id ) );
				}
				$content[ $field_id ] = null;
				continue;
			}
			$content[ $field_id ] = $this->normalize_field( $row[ $field_id ], $definition );
			if ( is_wp_error( $content[ $field_id ] ) ) {
				return $content[ $field_id ];
			}
		}
		$content = $this->content_validator->validate( $content, $manifest );
		if ( is_wp_error( $content ) ) {
			return $content;
		}
		$post_content = $this->content_builder->build( $manifest, $content );
		if ( is_wp_error( $post_content ) ) {
			return $post_content;
		}

		$context = $this->city_context->prepare(
			self::TEMPLATE_VALUE,
			self::POST_TYPE,
			array( 'related_location_id' => (int) ( $row['related_location_id'] ?? 0 ) ),
			true
		);
		if ( is_wp_error( $context ) ) {
			return $context;
		}
		$structured = $this->structured_values( $row, $manifest );
		if ( is_wp_error( $structured ) ) {
			return $structured;
		}

		$result = array(
			'post_id'          => $post->ID,
			'slug'             => $post->post_name,
			'status'           => $post->post_status,
			'manifest_version' => $manifest['version'],
			'action'           => $apply ? 'updated' : 'validated',
		);
		if ( ! $apply ) {
			return $result;
		}

		if ( $create ) {
			$id = wp_insert_post( array( 'post_type' => self::POST_TYPE, 'post_status' => 'draft', 'post_title' => wp_slash( sanitize_text_field( $row['title'] ) ), 'post_name' => $post->post_name ), true );
			if ( is_wp_error( $id ) || ! $id ) {
				return is_wp_error( $id ) ? $id : new WP_Error( 'beanstalk_create_failed', 'The draft could not be created.' );
			}
			try {
				$row['post_id'] = (int) $id;
				$result = $this->update( $row, true );
				if ( is_wp_error( $result ) ) {
					wp_delete_post( $id, true );
					return $result;
				}
				// Keep incomplete setup unpublished; publish only the fully verified page.
				$published = wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ), true );
				if ( is_wp_error( $published ) || ! $published || 'publish' !== get_post( $id )->post_status ) {
					wp_delete_post( $id, true );
					return new WP_Error( 'beanstalk_publish_failed', 'The completed City Page could not be published.' );
				}
				$result['status'] = 'publish';
				$result['action'] = 'created';
				return $result;
			} catch ( \Throwable $error ) {
				wp_delete_post( $id, true );
				throw $error;
			}
		}

		$snapshot = $this->snapshot( $post );
		$revision = function_exists( 'wp_save_post_revision' ) ? wp_save_post_revision( $post->ID ) : 0;
		$updated  = wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => wp_slash( $post_content ),
			),
			true
		);
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}

		$context_result = $this->city_context->apply_existing( $post->ID, $context );
		if ( is_wp_error( $context_result ) ) {
			$this->restore( $post->ID, $snapshot );
			return $context_result;
		}

		$metadata = array(
			'_beanstalk_ai_manifest_version'              => $manifest['version'],
			'_beanstalk_structured_data_profile'          => $manifest['structuredData']['profile'],
			'_beanstalk_structured_data_contract_version' => 1,
			'_beanstalk_structured_data_values'           => wp_json_encode( $structured ),
			'_beanstalk_structured_data_contract_sha256'  => hash( 'sha256', wp_json_encode( $manifest['structuredData'] ) ),
		);
		$metadata = array_merge( $metadata, $seo );
		foreach ( $metadata as $key => $value ) {
			if ( ! $this->write_meta( $post->ID, $key, $value ) ) {
				$this->restore( $post->ID, $snapshot );
				return new WP_Error( 'beanstalk_city_page_metadata_write_failed', sprintf( __( 'Protected City Page metadata could not be written: %s.', 'beanstalk-content-engine' ), $key ) );
			}
		}

		// Activation is deliberately last so partial migrations retain legacy rendering.
		if ( ! $this->write_meta( $post->ID, self::TEMPLATE_META, self::TEMPLATE_VALUE ) ) {
			$this->restore( $post->ID, $snapshot );
			return new WP_Error( 'beanstalk_city_page_activation_failed', __( 'The Beanstalk template could not be activated.', 'beanstalk-content-engine' ) );
		}

		$result['revision_id'] = is_int( $revision ) ? $revision : 0;
		return $result;
	}

	/** Optional SEO overrides. Empty cells retain Yoast's existing values and defaults. */
	public static function seo_values( array $row ) {
		$values = array();
		foreach ( self::SEO_FIELDS as $column => $key ) {
			if ( ! array_key_exists( $column, $row ) ) { continue; }
			if ( ! is_scalar( $row[ $column ] ) ) { return new WP_Error( 'city_seo_value', 'SEO values must be plain text: ' . $column ); }
			$value = trim( (string) $row[ $column ] );
			if ( '' === $value ) {
				if ( ! empty( $row['_seo_clear_empty'] ) ) { $values[ $key ] = ''; }
				continue;
			}
			if ( 'canonical_url' === $column ) {
				$url = parse_url( $value );
				if ( ! filter_var( $value, FILTER_VALIDATE_URL ) || ! is_array( $url ) || ! in_array( strtolower( $url['scheme'] ?? '' ), array( 'http', 'https' ), true ) || empty( $url['host'] ) || isset( $url['fragment'] ) || isset( $url['user'] ) || isset( $url['pass'] ) ) {
					return new WP_Error( 'city_seo_canonical', 'Canonical URL must be a complete HTTP or HTTPS URL without credentials or a fragment.' );
				}
			} else { $value = sanitize_text_field( $value ); }
			$values[ $key ] = $value;
		}
		return $values;
	}

	/**
	 * Normalize a CSV cell for the manifest field type.
	 *
	 * @param mixed $value      Raw CSV cell.
	 * @param array $definition Manifest field definition.
	 */
	private function normalize_field( $value, array $definition ) {
		if ( 'image' !== $definition['type'] ) {
			return is_string( $value ) ? $value : '';
		}
		if ( null === $value || '' === trim( (string) $value ) ) {
			return null;
		}
		$decoded = json_decode( (string) $value, true );
		if ( ! is_array( $decoded ) ) {
			return new WP_Error( 'beanstalk_invalid_import_image', __( 'Image cells must contain JSON with id and alt values.', 'beanstalk-content-engine' ) );
		}
		return $decoded;
	}

	/**
	 * Validate importer-owned structured-data values against the manifest contract.
	 *
	 * @param array $row      Associative CSV row.
	 * @param array $manifest Resolved pattern manifest.
	 */
	private function structured_values( array $row, array $manifest ) {
		$values = array();
		foreach ( $manifest['structuredData']['fields'] as $id => $field ) {
			if ( 'content-center' !== $field['source'] ) {
				continue;
			}
			$value = trim( (string) ( $row[ $id ] ?? '' ) );
			if ( '' === $value || strlen( $value ) > 500 ) {
				/* translators: %s is a structured-data field ID. */
				return new WP_Error( 'beanstalk_invalid_structured_data_value', sprintf( __( 'Structured-data column %s is missing or invalid.', 'beanstalk-content-engine' ), $id ) );
			}
			$values[ $id ] = sanitize_text_field( $value );
		}
		return $values;
	}

	/**
	 * Capture every value that an existing-page migration can replace.
	 *
	 * @param object $post Existing WordPress post.
	 */
	private function snapshot( $post ): array {
		$metadata = array();
		foreach ( self::META_KEYS as $key ) {
			$metadata[ $key ] = array(
				'exists' => metadata_exists( 'post', $post->ID, $key ),
				'value'  => get_post_meta( $post->ID, $key, true ),
			);
		}
		return array(
			'post_content' => $post->post_content,
			'terms'        => wp_get_object_terms( $post->ID, 'resources-page-type', array( 'fields' => 'ids' ) ),
			'metadata'     => $metadata,
		);
	}

	/**
	 * Restore the pre-migration page when any write or verification fails.
	 *
	 * @param int   $post_id  WordPress post ID.
	 * @param array $snapshot Pre-migration values.
	 */
	private function restore( int $post_id, array $snapshot ): void {
		wp_update_post(
			array(
				'ID'           => $post_id,
				'post_content' => wp_slash( $snapshot['post_content'] ),
			)
		);
		if ( is_array( $snapshot['terms'] ) ) {
			wp_set_object_terms( $post_id, array_map( 'intval', $snapshot['terms'] ), 'resources-page-type', false );
		}
		foreach ( $snapshot['metadata'] as $key => $stored ) {
			if ( $stored['exists'] ) {
				update_post_meta( $post_id, $key, wp_slash( $stored['value'] ) );
			} else {
				delete_post_meta( $post_id, $key );
			}
		}
	}

	/**
	 * Write metadata and distinguish an unchanged value from a failed write.
	 *
	 * @param int    $post_id WordPress post ID.
	 * @param string $key     Metadata key.
	 * @param mixed  $value   Metadata value.
	 */
	private function write_meta( int $post_id, string $key, $value ): bool {
		// WordPress unslashes metadata before storing it, including JSON escapes.
		update_post_meta( $post_id, $key, wp_slash( $value ) );
		return (string) get_post_meta( $post_id, $key, true ) === (string) $value;
	}
}
