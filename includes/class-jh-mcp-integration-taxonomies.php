<?php
/**
 * Permission-scoped WordPress categories, tags and custom taxonomy abilities.
 *
 * @package JHMCPIntegration
 */

defined( 'ABSPATH' ) || exit;

/**
 * Exposes safe taxonomy reads and explicitly enabled term assignment writes.
 */
final class JH_MCP_Integration_Taxonomies {
	/**
	 * Register taxonomy abilities.
	 *
	 * @return void
	 */
	public static function register() {
		$str = array( 'type' => 'string' );
		$int = array(
			'type'    => 'integer',
			'minimum' => 1,
		);
		JH_MCP_Integration::add(
			'list-taxonomies',
			__( 'List Editable Taxonomies', 'wordpress-ai-mcp-integration' ),
			__( 'List publicly visible taxonomies associated with permitted posts and custom content.', 'wordpress-ai-mcp-integration' ),
			self::schema(),
			array( __CLASS__, 'list_taxonomies' )
		);
		JH_MCP_Integration::add(
			'list-taxonomy-terms',
			__( 'List Taxonomy Terms', 'wordpress-ai-mcp-integration' ),
			__( 'Read bounded category, tag and public custom-taxonomy terms.', 'wordpress-ai-mcp-integration' ),
			self::schema(
				array(
					'taxonomy' => $str,
					'search'   => $str,
					'per_page' => array(
						'type'    => 'integer',
						'minimum' => 1,
						'maximum' => 50,
					),
					'page'     => $int,
				),
				array( 'taxonomy' )
			),
			array( __CLASS__, 'list_terms' )
		);
		JH_MCP_Integration::add(
			'get-post-terms',
			__( 'Read Assigned Post Terms', 'wordpress-ai-mcp-integration' ),
			__( 'Read taxonomy assignments and a concurrency token for one editable post.', 'wordpress-ai-mcp-integration' ),
			self::schema(
				array(
					'post_id'  => $int,
					'taxonomy' => $str,
				),
				array( 'post_id', 'taxonomy' )
			),
			array( __CLASS__, 'get_post_terms' )
		);
		JH_MCP_Integration::add(
			'create-taxonomy-term',
			__( 'Create Taxonomy Term', 'wordpress-ai-mcp-integration' ),
			__( 'Create a category, tag or eligible public custom term with taxonomy-level permissions.', 'wordpress-ai-mcp-integration' ),
			self::schema(
				array(
					'taxonomy'    => $str,
					'name'        => array(
						'type'      => 'string',
						'minLength' => 1,
						'maxLength' => 200,
					),
					'description' => array(
						'type'      => 'string',
						'maxLength' => 4000,
					),
					'slug'        => array(
						'type'      => 'string',
						'maxLength' => 200,
					),
					'parent_id'   => array(
						'type'    => 'integer',
						'minimum' => 0,
					),
				),
				array( 'taxonomy', 'name' )
			),
			array( __CLASS__, 'create_term' ),
			false
		);
		JH_MCP_Integration::add(
			'assign-post-terms',
			__( 'Assign Taxonomy Terms', 'wordpress-ai-mcp-integration' ),
			__( 'Assign categories, tags or public terms after reading the current assignment revision. Use append to keep existing terms; replace (default) replaces the entire set.', 'wordpress-ai-mcp-integration' ),
			self::schema(
				array(
					'post_id'           => $int,
					'taxonomy'          => $str,
					'term_ids'          => array(
						'type'        => 'array',
						'items'       => $int,
						'maxItems'    => 30,
						'uniqueItems' => true,
					),
					'mode'              => array( 'type' => 'string', 'enum' => array( 'append', 'replace' ) ),
					'expected_revision' => array(
						'type'    => 'string',
						'pattern' => '^[a-f0-9]{64}$',
					),
				),
				array( 'post_id', 'taxonomy', 'term_ids', 'expected_revision' )
			),
			array( __CLASS__, 'assign_post_terms' ),
			false
		);
	}

	/**
	 * Build WordPress abilities object schema.
	 *
	 * @param array $properties Property schema.
	 * @param array $required   Required keys.
	 * @return array
	 */
	private static function schema( $properties = array(), $required = array() ) {
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	/**
	 * Successful response.
	 *
	 * @param array $data Returned data.
	 * @return array
	 */
	private static function ok( $data ) {
		return array(
			'success' => true,
			'data'    => $data,
		);
	}

	/**
	 * Allow only public taxonomy terms belonging to editable content types.
	 *
	 * @param string $name Taxonomy slug.
	 * @return WP_Taxonomy|WP_Error
	 */
	private static function taxonomy( $name ) {
		$name     = sanitize_key( (string) $name );
		$taxonomy = get_taxonomy( $name );
		if ( ! $taxonomy || ! $taxonomy->public || ! $taxonomy->show_ui ) {
			return new WP_Error( 'jh_mcp_taxonomy_denied', __( 'Taxonomy is unavailable.', 'wordpress-ai-mcp-integration' ) );
		}
		$eligible = array_keys( JH_MCP_Integration_Content::editable_types() );
		if ( ! array_intersect( (array) $taxonomy->object_type, $eligible ) ) {
			return new WP_Error( 'jh_mcp_taxonomy_type', __( 'Taxonomy is not attached to permitted public content.', 'wordpress-ai-mcp-integration' ) );
		}
		return $taxonomy;
	}

	/**
	 * Require object-specific edit access before viewing or changing assignments.
	 *
	 * @param int $id Post ID.
	 * @return WP_Post|WP_Error
	 */
	private static function post( $id ) {
		$post  = get_post( absint( $id ) );
		$types = JH_MCP_Integration_Content::editable_types();
		if ( ! $post || ! isset( $types[ $post->post_type ] ) || ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'jh_mcp_taxonomy_post_denied', __( 'Post is unavailable or editing is not permitted.', 'wordpress-ai-mcp-integration' ) );
		}
		return $post;
	}

	/**
	 * Term details without protected term metadata.
	 *
	 * @param WP_Term $term Term object.
	 * @return array
	 */
	private static function term_data( $term ) {
		return array(
			'term_id'     => (int) $term->term_id,
			'name'        => $term->name,
			'slug'        => $term->slug,
			'description' => $term->description,
			'parent_id'   => (int) $term->parent,
			'count'       => (int) $term->count,
		);
	}

	/**
	 * List taxonomies available for ordinary editable site content.
	 *
	 * @return array
	 */
	public static function list_taxonomies() {
		$items = array();
		foreach ( get_taxonomies(
			array(
				'public'  => true,
				'show_ui' => true,
			),
			'objects'
		) as $tax ) {
			if ( is_wp_error( self::taxonomy( $tax->name ) ) ) {
				continue;
			}
			$items[] = array(
				'slug'         => $tax->name,
				'label'        => $tax->label,
				'hierarchical' => (bool) $tax->hierarchical,
				'post_types'   => array_values( array_intersect( $tax->object_type, array_keys( JH_MCP_Integration_Content::editable_types() ) ) ),
			);
		}
		return self::ok( array( 'taxonomies' => $items ) );
	}

	/**
	 * List a bounded page of public term records.
	 *
	 * @param array $input Validated input.
	 * @return array|WP_Error
	 */
	public static function list_terms( $input ) {
		$tax = self::taxonomy( $input['taxonomy'] );
		if ( is_wp_error( $tax ) ) {
			return $tax;
		}
		$limit = min( 50, max( 1, absint( $input['per_page'] ?? 20 ) ) );
		$page  = min( 1000, max( 1, absint( $input['page'] ?? 1 ) ) );
		$terms = get_terms(
			array(
				'taxonomy'   => $tax->name,
				'hide_empty' => false,
				'number'     => $limit,
				'offset'     => ( $page - 1 ) * $limit,
				'search'     => sanitize_text_field( (string) ( $input['search'] ?? '' ) ),
			)
		);
		if ( is_wp_error( $terms ) ) {
			return $terms;
		}
		return self::ok(
			array(
				'taxonomy' => $tax->name,
				'page'     => $page,
				'terms'    => array_map( array( __CLASS__, 'term_data' ), $terms ),
			)
		);
	}

	/**
	 * Retrieve IDs and calculate a revision of current taxonomy associations.
	 *
	 * @param WP_Post $post Post.
	 * @param string  $taxonomy Taxonomy slug.
	 * @return array|WP_Error
	 */
	private static function state( $post, $taxonomy ) {
		$ids = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $ids ) ) {
			return $ids;
		}
		$ids = array_map( 'intval', $ids );
		sort( $ids, SORT_NUMERIC );
		return array(
			'post_id'  => (int) $post->ID,
			'taxonomy' => $taxonomy,
			'term_ids' => $ids,
			'revision' => hash( 'sha256', $post->ID . '|' . $taxonomy . '|' . implode( ',', $ids ) ),
		);
	}

	/**
	 * Read a post's taxonomy term assignments.
	 *
	 * @param array $input Validated input.
	 * @return array|WP_Error
	 */
	public static function get_post_terms( $input ) {
		$post = self::post( $input['post_id'] );
		$tax  = self::taxonomy( $input['taxonomy'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( is_wp_error( $tax ) ) {
			return $tax;
		}
		if ( ! is_object_in_taxonomy( $post->post_type, $tax->name ) ) {
			return new WP_Error( 'jh_mcp_taxonomy_not_associated', __( 'Taxonomy is not assigned to that post type.', 'wordpress-ai-mcp-integration' ) );
		}
		$state = self::state( $post, $tax->name );
		return is_wp_error( $state ) ? $state : self::ok( $state );
	}

	/**
	 * Create a public term with the taxonomy's own permissions.
	 *
	 * @param array $input Validated input.
	 * @return array|WP_Error
	 */
	public static function create_term( $input ) {
		$tax = self::taxonomy( $input['taxonomy'] );
		if ( is_wp_error( $tax ) ) {
			return $tax;
		}
		if ( ! current_user_can( $tax->cap->manage_terms ) || ! current_user_can( $tax->cap->edit_terms ) ) {
			return new WP_Error( 'jh_mcp_taxonomy_create_denied', __( 'Creating terms in this taxonomy is not permitted.', 'wordpress-ai-mcp-integration' ) );
		}
		$name = sanitize_text_field( $input['name'] );
		if ( '' === $name || strlen( $name ) > 200 ) {
			return new WP_Error( 'jh_mcp_taxonomy_term_name', __( 'Provide a valid term name.', 'wordpress-ai-mcp-integration' ) );
		}
		$args = array();
		if ( isset( $input['description'] ) ) {
			$args['description'] = sanitize_textarea_field( $input['description'] );
		}
		if ( isset( $input['slug'] ) ) {
			$args['slug'] = sanitize_title( $input['slug'] );
		}
		if ( ! empty( $input['parent_id'] ) ) {
			$parent = get_term( absint( $input['parent_id'] ), $tax->name );
			if ( ! $tax->hierarchical || ! $parent || is_wp_error( $parent ) ) {
				return new WP_Error( 'jh_mcp_taxonomy_parent', __( 'Parent term is invalid.', 'wordpress-ai-mcp-integration' ) );
			}
			$args['parent'] = (int) $parent->term_id;
		}
		$created = wp_insert_term( $name, $tax->name, $args );
		if ( is_wp_error( $created ) ) {
			return $created;
		}
		$term = get_term( $created['term_id'], $tax->name );
		return self::ok(
			array(
				'taxonomy' => $tax->name,
				'term'     => self::term_data( $term ),
			)
		);
	}

	/**
	 * Replace assigned terms using a revision token and object-specific caps.
	 *
	 * @param array $input Validated input.
	 * @return array|WP_Error
	 */
	public static function assign_post_terms( $input ) {
		$post = self::post( $input['post_id'] );
		$tax  = self::taxonomy( $input['taxonomy'] );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( is_wp_error( $tax ) ) {
			return $tax;
		}
		if ( ! is_object_in_taxonomy( $post->post_type, $tax->name ) || ! current_user_can( $tax->cap->assign_terms ) ) {
			return new WP_Error( 'jh_mcp_taxonomy_assign_denied', __( 'Term assignment is not permitted.', 'wordpress-ai-mcp-integration' ) );
		}
		$current = self::state( $post, $tax->name );
		if ( is_wp_error( $current ) ) {
			return $current;
		}
		if ( ! hash_equals( $current['revision'], (string) $input['expected_revision'] ) ) {
			return new WP_Error( 'jh_mcp_taxonomy_conflict', __( 'Assigned terms changed; read the post terms again before updating.', 'wordpress-ai-mcp-integration' ) );
		}
		$ids = $input['term_ids'];
		if ( ! is_array( $ids ) || count( $ids ) > 30 || count( array_unique( $ids ) ) !== count( $ids ) ) {
			return new WP_Error( 'jh_mcp_taxonomy_assign_input', __( 'Supply up to 30 unique term IDs.', 'wordpress-ai-mcp-integration' ) );
		}
		$term_ids = array();
		foreach ( $ids as $id ) {
			if ( ! is_int( $id ) || $id < 1 || ! term_exists( $id, $tax->name ) ) {
				return new WP_Error( 'jh_mcp_taxonomy_invalid_term', __( 'One or more terms do not exist in the chosen taxonomy.', 'wordpress-ai-mcp-integration' ) );
			}
			$term_ids[] = $id;
		}
		$mode = $input['mode'] ?? 'replace';
		if ( ! in_array( $mode, array( 'append', 'replace' ), true ) ) {
			return new WP_Error( 'jh_mcp_taxonomy_mode', __( 'Invalid assignment mode.', 'wordpress-ai-mcp-integration' ) );
		}
		$changed = wp_set_object_terms( $post->ID, $term_ids, $tax->name, 'append' === $mode );
		if ( is_wp_error( $changed ) ) {
			return $changed;
		}
		$updated = self::state( $post, $tax->name );
		return is_wp_error( $updated ) ? $updated : self::ok( $updated );
	}
}
