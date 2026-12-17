<?php
/**
 * MetaForge Engine — REST API Controller
 *
 * Automatically exposes all MetaForge custom field values via the WP REST API.
 * Fields appear under a `meta_fields` key on any post/page response.
 *
 * Example: GET /wp-json/wp/v2/posts/123
 * {
 *   "id": 123,
 *   "title": {...},
 *   "meta_fields": {
 *     "hero_title": "Welcome",
 *     "hero_image": { "url": "...", "alt": "..." },
 *     "slides": [{ "slide_title": "Slide 1", ... }]
 *   }
 * }
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_RestController {

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_fields' ) );
	}

	/**
	 * For every public post type that has at least one MetaForge field group
	 * assigned to it, register a `meta_fields` REST field.
	 */
	public function register_fields() {
		$public_post_types = get_post_types( array( 'public' => true ), 'names' );

		foreach ( $public_post_types as $post_type ) {
			if ( $post_type === 'attachment' ) {
				continue;
			}

			register_rest_field(
				$post_type,
				'meta_fields',
				array(
					'get_callback'    => array( $this, 'get_meta_fields' ),
					'update_callback' => array( $this, 'update_meta_fields' ),
					'schema'          => array(
						'description' => __( 'MetaForge Engine custom field values, auto-formatted by field type.', 'metaforge-engine' ),
						'type'        => 'object',
						'context'     => array( 'view', 'edit', 'embed' ),
					),
				)
			);
		}
	}

	/**
	 * Callback: reads all MetaForge field groups assigned to this post's type,
	 * formats each value through the existing API pipeline, and returns the result.
	 *
	 * @param  array            $post     Post data array from REST response.
	 * @param  string           $field_name  'meta_fields'
	 * @param  WP_REST_Request  $request  The request object.
	 * @return array            Keyed array of formatted field values.
	 */
	public function get_meta_fields( array $post, $field_name, WP_REST_Request $request ) {
		$post_id   = $post['id'];
		$post_type = get_post_type( $post_id );
		if ( ! $post_type ) {
			return array();
		}

		// Use a static singleton to avoid re-instantiating (and re-registering AJAX hooks)
		// on every REST response — the transient cache inside FieldManager is shared.
		static $field_manager = null;
		if ( $field_manager === null ) {
			$field_manager = new MetaForge_FieldManager();
		}
		$groups = $field_manager->get_groups_by_post_type( $post_type, $post_id );

		if ( empty( $groups ) ) {
			return array();
		}

		$all_meta = get_post_meta( $post_id );
		$result   = array();
		$rest_visibility = array();

		foreach ( $groups as $group ) {
			if ( ! empty( $group['fields'] ) && is_array( $group['fields'] ) ) {
				$this->collect_rest_visibility( $group['fields'], $rest_visibility );
			}
		}

		foreach ( $groups as $group ) {
			if ( empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}

			// Skip inactive groups
			if ( isset( $group['active'] ) && $group['active'] == 0 ) {
				continue;
			}

			$this->collect_fields_recursive( $group['fields'], $all_meta, $result, $rest_visibility );
		}

		return $result;
	}

	/**
	 * Recursively collect formatted field values.
	 * Handles top-level fields, group sub-fields, and repeater rows.
	 *
	 * @param  array  $fields    Array of field config arrays.
	 * @param  array  $all_meta  Prefetched array of all post meta keys/values.
	 * @param  array  &$output   Output array to populate.
	 */
	private function collect_fields_recursive( array $fields, array $all_meta, array &$output, array $rest_visibility ) {
		foreach ( $fields as $field ) {
			if ( empty( $field['name'] ) ) {
				continue;
			}

			$field_name = $field['name'];
			if ( empty( $rest_visibility[ sanitize_key( $field_name ) ] ) ) {
				continue;
			}

			// Tabs and accordions are structural containers; expose their child
			// values using the same per-field visibility rules.
			if ( in_array( $field['type'] ?? '', array( 'tab', 'accordion' ), true ) ) {
				if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
					$this->collect_fields_recursive( $field['sub_fields'], $all_meta, $output, $rest_visibility );
				}
				continue;
			}

			$raw_value  = isset( $all_meta[ $field_name ][0] ) ? maybe_unserialize( $all_meta[ $field_name ][0] ) : '';

			// Use the existing metaforge_format_value pipeline (images, repeaters, groups, etc.)
			$formatted = metaforge_format_value( $raw_value, $field );

			$output[ $field_name ] = $formatted;

		}
	}

	/**
	 * Build a field-name visibility map. If duplicate field names disagree,
	 * the field stays private so another group cannot re-expose it accidentally.
	 *
	 * @param array $fields Field definitions.
	 * @param array $visibility Visibility map to populate.
	 */
	private function collect_rest_visibility( array $fields, array &$visibility, $parents_visible = true ) {
		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) || empty( $field['name'] ) ) {
				continue;
			}

			$name    = sanitize_key( $field['name'] );
			$enabled = $parents_visible && ( ! array_key_exists( 'show_in_rest', $field ) || ! empty( $field['show_in_rest'] ) );
			$visibility[ $name ] = isset( $visibility[ $name ] ) ? ( $visibility[ $name ] && $enabled ) : $enabled;

			if ( in_array( $field['type'] ?? '', array( 'tab', 'accordion' ), true ) && ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
				$this->collect_rest_visibility( $field['sub_fields'], $visibility, $enabled );
			}
		}
	}

	/**
	 * Update callback: accepts an associative array of meta fields and saves them using MetaForge_Loader.
	 */
	public function update_meta_fields( $value, $post, $field_name ) {
		if ( ! is_array( $value ) ) {
			return false;
		}
		$post_id = is_object( $post ) ? $post->ID : intval( $post['id'] ?? 0 );
		if ( ! $post_id ) {
			return false;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return new WP_Error( 'rest_cannot_edit', __( 'Permission denied.', 'metaforge-engine' ), array( 'status' => 403 ) );
		}

		static $field_manager = null;
		if ( $field_manager === null ) {
			$field_manager = new MetaForge_FieldManager();
		}
		$groups = $field_manager->get_groups_by_post_type( get_post_type( $post_id ), $post_id );
		if ( empty( $groups ) ) {
			return true;
		}

		$rest_visibility = array();
		foreach ( $groups as $group ) {
			if ( is_array( $group ) && ! empty( $group['fields'] ) && is_array( $group['fields'] ) ) {
				$this->collect_rest_visibility( $group['fields'], $rest_visibility );
			}
		}

		$accepted_value = array();
		foreach ( $value as $key => $field_value ) {
			$clean_key = sanitize_key( $key );
			if ( ! empty( $rest_visibility[ $clean_key ] ) ) {
				$accepted_value[ $clean_key ] = $field_value;
			}
		}
		if ( empty( $accepted_value ) ) {
			return true;
		}

		$groups_to_save = array();
		foreach ( $groups as $group ) {
			if ( ! is_array( $group ) || empty( $group['fields'] ) || ! is_array( $group['fields'] ) ) {
				continue;
			}
			$matching_fields = $this->get_rest_fields_to_save( $group['fields'], $accepted_value, $rest_visibility );
			if ( ! empty( $matching_fields ) ) {
				$group['fields'] = $matching_fields;
				$groups_to_save[] = $group;
			}
		}
		if ( empty( $groups_to_save ) ) {
			return true;
		}

		global $metaforge_loader;
		if ( empty( $metaforge_loader ) ) {
			$metaforge_loader = new MetaForge_Loader();
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- REST API endpoint authenticated via permissions_callback; temporarily preserves and restores $_POST['metaforge'] to reuse the established field sanitization pipeline.
		$had_previous_value = array_key_exists( 'metaforge', $_POST );
		$previous_value     = $had_previous_value ? $_POST['metaforge'] : null;
		// save_fields() unslashes normal form submissions, so preserve REST input
		// by slashing it before reusing the established field sanitization pipeline.
		$_POST['metaforge'] = wp_slash( $accepted_value );
		try {
			$metaforge_loader->save_fields( $post_id, 'post', $groups_to_save );
		} finally {
			if ( $had_previous_value ) {
				$_POST['metaforge'] = $previous_value;
			} else {
				unset( $_POST['metaforge'] );
			}
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return true;
	}

	/**
	 * Flatten structural containers and retain only the exposed fields included in this request.
	 *
	 * @param array $fields Field definitions.
	 * @param array $submitted Submitted field values keyed by field name.
	 * @param array $visibility Combined REST visibility map.
	 * @return array
	 */
	private function get_rest_fields_to_save( array $fields, array $submitted, array $visibility ) {
		$matching_fields = array();
		foreach ( $fields as $field ) {
			if ( ! is_array( $field ) || empty( $field['name'] ) ) {
				continue;
			}

			$type       = $field['type'] ?? '';
			$field_name = sanitize_key( $field['name'] );
			if ( in_array( $type, array( 'tab', 'accordion' ), true ) ) {
				if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
					$matching_fields = array_merge(
						$matching_fields,
						$this->get_rest_fields_to_save( $field['sub_fields'], $submitted, $visibility )
					);
				}
				continue;
			}

			if ( ! empty( $visibility[ $field_name ] ) && array_key_exists( $field_name, $submitted ) ) {
				$matching_fields[] = $field;
			}
		}

		return $matching_fields;
	}
}
