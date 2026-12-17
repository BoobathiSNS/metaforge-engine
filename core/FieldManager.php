<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_FieldManager {

	public function __construct() {
		add_action( 'wp_ajax_metaforge_get_dynamic_taxonomies', array( $this, 'ajax_get_dynamic_taxonomies' ) );
		add_action( 'wp_ajax_metaforge_relationship_search', array( $this, 'ajax_relationship_search' ) );
		add_action( 'wp_ajax_metaforge_get_oembed_preview', array( $this, 'ajax_get_oembed_preview' ) );
	}

	/**
	 * AJAX: Fetch oEmbed iframe HTML for oEmbed preview fields.
	 */
	public function ajax_get_oembed_preview() {
		check_ajax_referer( 'metaforge_oembed_nonce', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error();
		}
		$allowed_oembed_input = array(
			'iframe' => array(
				'src'             => true,
				'height'          => true,
				'width'           => true,
				'frameborder'     => true,
				'allowfullscreen' => true,
				'style'           => true,
				'loading'         => true,
				'referrerpolicy'  => true,
				'title'           => true,
				'allow'           => true,
				'name'            => true,
			),
		);
		$raw_input = trim( wp_kses( wp_unslash( $_POST['url'] ?? '' ), $allowed_oembed_input ) );
		if ( empty( $raw_input ) ) {
			wp_send_json_error();
		}

		if ( stripos( $raw_input, '&lt;iframe' ) !== false ) {
			$raw_input = wp_specialchars_decode( $raw_input );
		}

		// Auto-heal previously corrupted YouTube watch URL wrapping Google Maps or iframe
		if ( preg_match( '#https?://(?:www\.)?google\.com/maps/embed\?pb=[^"\'\s<>]+#i', $raw_input, $m ) ) {
			if ( stripos( $raw_input, 'youtube.com/watch' ) !== false || stripos( $raw_input, 'width=100' ) !== false ) {
				$src       = $m[0];
				$src       = preg_replace( '#(?:%20|\s+)?(?:width=|height=|style=|allowfullscreen|loading=|referrerpolicy=|/iframe).*$#i', '', $src );
				$src       = rtrim( $src, '"\'/\\' );
				$raw_input = '<iframe src="' . esc_url( $src ) . '" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
			}
		}

		$allowed_embed = array_merge(
			wp_kses_allowed_html( 'post' ),
			array(
				'iframe' => array(
					'src'             => true,
					'height'          => true,
					'width'           => true,
					'frameborder'     => true,
					'allowfullscreen' => true,
					'style'           => true,
					'loading'         => true,
					'referrerpolicy'  => true,
					'title'           => true,
					'allow'           => true,
					'name'            => true,
					'class'           => true,
					'id'              => true,
					'sandbox'         => true,
				),
			)
		);

		// 1. Raw iframe embed snippet (e.g. Google Maps or custom iframe embed)
		if ( stripos( $raw_input, '<iframe' ) !== false ) {
			$sanitized = wp_kses( $raw_input, $allowed_embed );
			if ( ! empty( $sanitized ) && stripos( $sanitized, '<iframe' ) !== false ) {
				wp_send_json_success( $sanitized );
			}
			if ( preg_match( "~src=['\"](https?://[^'\"]+)~i", $raw_input, $matches ) ) {
				$src      = esc_url( $matches[1] );
				$w        = preg_match( "~width=['\"]([^'\"]+)~i", $raw_input, $wm ) ? esc_attr( $wm[1] ) : '100%';
				$h        = preg_match( "~height=['\"]([^'\"]+)~i", $raw_input, $hm ) ? esc_attr( $hm[1] ) : '450';
				$map_html = '<iframe src="' . $src . '" width="' . $w . '" height="' . $h . '" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>';
				wp_send_json_success( $map_html );
			}
		}

		// 2. Google Maps URL direct embed
		if ( strpos( $raw_input, 'google.com/maps' ) !== false || strpos( $raw_input, 'maps.google.com' ) !== false ) {
			$escaped_src = esc_url( $raw_input );
			$map_html    = '<iframe src="' . $escaped_src . '" width="100%" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
			wp_send_json_success( $map_html );
		}

		// 3. Standard oEmbed provider (YouTube, Vimeo, Spotify, etc.)
		$url = esc_url_raw( $raw_input );
		if ( ! empty( $url ) ) {
			$html = wp_oembed_get( $url );
			if ( $html ) {
				wp_send_json_success( wp_kses( $html, $allowed_embed ) );
			}
		}

		wp_send_json_error();
	}

	/**
	 * AJAX: Search posts/pages for relationship fields.
	 */
	public function ajax_relationship_search() {
		check_ajax_referer( 'metaforge_relationship_search_nonce', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( 'Forbidden' );
		}

		$search     = sanitize_text_field( wp_unslash( $_POST['search'] ?? '' ) );
		$post_types = isset( $_POST['post_types'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['post_types'] ) ) : array( 'post', 'page' );

		$args = array(
			'post_type'      => $post_types,
			'posts_per_page' => 20,
			's'              => $search,
			'post_status'    => 'publish',
		);

		$posts   = get_posts( $args );
		$results = array();
		foreach ( $posts as $p ) {
			$results[] = array(
				'id'        => $p->ID,
				'title'     => get_the_title( $p ),
				'post_type' => get_post_type_object( $p->post_type )->labels->singular_name,
			);
		}

		wp_send_json_success( $results );
	}

	/**
	 * AJAX: Return taxonomy terms grouped by taxonomy for a given post type slug.
	 * Used by the dynamic taxonomy field feature in field.js.
	 */
	public function ajax_get_dynamic_taxonomies() {
		check_ajax_referer( 'metaforge_dynamic_tax_nonce', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( 'Forbidden' );
		}

		$post_type = sanitize_key( $_POST['post_type'] ?? '' );
		if ( empty( $post_type ) ) {
			wp_send_json_error( array( 'message' => 'No post type provided.' ) );
		}

		// Get all taxonomies linked to this post type
		$taxonomy_slugs = get_object_taxonomies( $post_type, 'objects' );
		if ( empty( $taxonomy_slugs ) ) {
			wp_send_json_success( array( 'groups' => array() ) );
		}

		$groups = array();
		foreach ( $taxonomy_slugs as $tax_slug => $tax_obj ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $tax_slug,
					'hide_empty' => false,
				)
			);

			if ( is_wp_error( $terms ) || empty( $terms ) ) {
				continue;
			}

			$term_list = array();
			foreach ( $terms as $term ) {
				$term_list[] = array(
					'id'   => $term->term_id,
					'name' => $term->name,
				);
			}

			$groups[] = array(
				'slug'  => $tax_slug,
				'label' => $tax_obj->label,
				'terms' => $term_list,
			);
		}

		wp_send_json_success( array( 'groups' => $groups ) );
	}

	/**
	 * Get all active field groups across single-transient cache, database, and local registrations.
	 *
	 * @return array
	 */
	public static function get_active_field_groups() {
		$db_groups = get_transient( 'metaforge_all_field_groups_cache' );
		if ( false === $db_groups ) {
			$posts     = get_posts(
				array(
					'post_type'      => 'metaforge_group',
					'posts_per_page' => -1,
					'post_status'    => 'publish',
					'orderby'        => 'menu_order',
					'order'          => 'ASC',
				)
			);
			$db_groups = array();
			foreach ( $posts as $post ) {
				$config = get_post_meta( $post->ID, '_metaforge_group_config', true );
				if ( is_array( $config ) ) {
					$db_groups[] = $config;
				}
			}
			set_transient( 'metaforge_all_field_groups_cache', $db_groups, HOUR_IN_SECONDS * 24 );
		}

		global $metaforge_local_field_groups;
		$local_groups = is_array( $metaforge_local_field_groups ) ? array_values( $metaforge_local_field_groups ) : array();

		$all_groups = array_merge( is_array( $db_groups ) ? $db_groups : array(), $local_groups );
		return array_values(
			array_filter(
				$all_groups,
				function ( $group ) {
					return is_array( $group ) && ( ! isset( $group['active'] ) || (int) $group['active'] !== 0 );
				}
			)
		);
	}

	public function get_groups_by_context( array $context ) {
		$db_groups = get_transient( 'metaforge_all_field_groups_cache' );
		if ( false === $db_groups ) {
			$posts     = get_posts(
				array(
					'post_type'      => 'metaforge_group',
					'posts_per_page' => -1,
					'post_status'    => 'publish',
					'orderby'        => 'menu_order',
					'order'          => 'ASC',
				)
			);
			$db_groups = array();
			foreach ( $posts as $post ) {
				$config = get_post_meta( $post->ID, '_metaforge_group_config', true );
				if ( is_array( $config ) ) {
					$db_groups[] = $config;
				}
			}
			set_transient( 'metaforge_all_field_groups_cache', $db_groups, HOUR_IN_SECONDS * 24 );
		}

		global $metaforge_local_field_groups;
		$local_groups = is_array( $metaforge_local_field_groups ) ? array_values( $metaforge_local_field_groups ) : array();

		$groups = array_merge( $db_groups, $local_groups );

		return array_filter(
			$groups,
			function ( $group ) use ( $context ) {
				if ( ! is_array( $group ) || ( isset( $group['active'] ) && (int) $group['active'] === 0 ) ) {
					return false;
				}
				if ( ! empty( $group['location_rules'] ) && is_array( $group['location_rules'] ) ) {
					$group_match = false;

					foreach ( $group['location_rules'] as $rule_group ) {
						if ( ! is_array( $rule_group ) || empty( $rule_group ) ) {
							continue;
						}

						$rule_group_match = true;
						foreach ( $rule_group as $rule ) {
							$param    = $rule['param'] ?? '';
							$operator = $rule['operator'] ?? '==';
							$value    = $rule['value'] ?? '';

							$match = false;
							if ( $param === 'post_type' && isset( $context['post_type'] ) ) {
								$match = ( $value === $context['post_type'] );
							} elseif ( $param === 'page_template' && isset( $context['post_type'] ) ) {
								if ( $context['post_type'] !== 'page' && ! post_type_supports( $context['post_type'], 'page-attributes' ) ) {
									$match = false;
								} else {
									$current_post_id = absint( $context['post_id'] ?? 0 );
									if ( $current_post_id ) {
										// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Read-only inspection of core WordPress page_template during meta box location rule matching.
										$posted_template  = ! empty( $_POST['page_template'] ) ? sanitize_text_field( wp_unslash( $_POST['page_template'] ) ) : '';
										$current_template = $posted_template ?: get_page_template_slug( $current_post_id );
										if ( ! $current_template ) {
											$current_template = get_post_meta( $current_post_id, '_wp_page_template', true );
										}
										if ( ! $current_template ) {
											$current_template = 'default';
										}

										$val_clean = str_replace( '\\', '/', trim( (string) $value ) );
										$cur_clean = str_replace( '\\', '/', trim( (string) $current_template ) );

										if ( $val_clean === $cur_clean ) {
											$match = true;
										} elseif ( $val_clean === 'default' || $cur_clean === 'default' ) {
											$match = false;
										} else {
											// 1. Compare basenames (e.g. "page-directory-listing.php" vs "templates/page-directory-listing.php")
											if ( basename( $val_clean ) === basename( $cur_clean ) ) {
												$match = true;
											} elseif ( sanitize_title( basename( $val_clean, '.php' ) ) === sanitize_title( basename( $cur_clean, '.php' ) ) ) {
												$match = true;
											} else {
												// 2. Cross-reference with theme's registered page templates
												$theme_templates = wp_get_theme()->get_page_templates();
												foreach ( $theme_templates as $t_file => $t_name ) {
													$t_file_clean = str_replace( '\\', '/', trim( (string) $t_file ) );
													$is_val       = ( $val_clean === $t_name || $val_clean === $t_file_clean || basename( $val_clean ) === basename( $t_file_clean ) || sanitize_title( $val_clean ) === sanitize_title( $t_name ) );
													$is_cur       = ( $cur_clean === $t_name || $cur_clean === $t_file_clean || basename( $cur_clean ) === basename( $t_file_clean ) || sanitize_title( $cur_clean ) === sanitize_title( $t_name ) );
													if ( $is_val && $is_cur ) {
														$match = true;
														break;
													}
												}
											}
										}
									} else {
										$match = true;
									}
								}
							} elseif ( $param === 'post_status' ) {
								$current_post_id = absint( $context['post_id'] ?? 0 );
								if ( $current_post_id ) {
									$current_status = get_post_status( $current_post_id );
									$match          = ( $value === $current_status );
								} else {
									$match = true;
								}
							} elseif ( $param === 'page_type' ) {
								$current_post_id = absint( $context['post_id'] ?? 0 );
								$front_page_id   = absint( get_option( 'page_on_front' ) );
								$posts_page_id   = absint( get_option( 'page_for_posts' ) );
								if ( $value === 'front_page' ) {
									$match = ( $current_post_id && $current_post_id === $front_page_id );
								} elseif ( $value === 'posts_page' ) {
									$match = ( $current_post_id && $current_post_id === $posts_page_id );
								} elseif ( $value === 'top_level' ) {
									$parent_id = $current_post_id ? wp_get_post_parent_id( $current_post_id ) : 0;
									$match     = ( $parent_id === 0 );
								} elseif ( $value === 'parent' ) {
									$children = $current_post_id ? get_children(
										array(
											'post_parent' => $current_post_id,
											'post_type'   => 'page',
										)
									) : array();
									$match    = ! empty( $children );
								} elseif ( $value === 'child' ) {
									$parent_id = $current_post_id ? wp_get_post_parent_id( $current_post_id ) : 0;
									$match     = ( $parent_id > 0 );
								}
							} elseif ( $param === 'page' || $param === 'post' ) {
								$current_post_id = absint( $context['post_id'] ?? 0 );
								$match           = ( $current_post_id === absint( $value ) );
							} elseif ( $param === 'taxonomy' && isset( $context['taxonomy'] ) ) {
								$match = ( $value === $context['taxonomy'] );
							} elseif ( $param === 'user_role' && isset( $context['user_role'] ) ) {
								$match = ( $value === $context['user_role'] );
							} elseif ( $param === 'comment' && isset( $context['comment'] ) ) {
								$match = ( $value === $context['comment'] );
							} elseif ( $param === 'options_page' && isset( $context['options_page'] ) ) {
								$match = ( $value === $context['options_page'] );
							}

							if ( $operator === '!=' ) {
								$match = ! $match;
							}

							if ( ! $match ) {
								$rule_group_match = false;
								break;
							}
						}

						if ( $rule_group_match ) {
							$group_match = true;
							break;
						}
					}
					return $group_match;
				}

				if ( isset( $context['post_type'] ) ) {
					return ( $group['post_type'] ?? '' ) === $context['post_type'];
				}
				return false;
			}
		);
	}

	public function get_groups_by_post_type( $post_type, $post_id = 0 ) {
		if ( ! $post_id ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Read-only post_id context determination for field group matching.
			$post_id = absint( wp_unslash( $_GET['post'] ?? 0 ) ) ?: absint( wp_unslash( $_POST['post_ID'] ?? 0 ) );
		}
		return $this->get_groups_by_context(
			array(
				'post_type' => $post_type,
				'post_id'   => $post_id,
			)
		);
	}

	public static function render_field( $field, $value = '', $custom_name = null ) {
		$name = $custom_name ?: "metaforge[{$field['name']}]";

		$conditions = ( ! empty( $field['conditional_logic'] ) && ! empty( $field['conditions'] ) ) ? $field['conditions'] : array();
		$cond_attr  = '';
		$cond_class = '';
		if ( ! empty( $conditions ) ) {
			$cond_attr  = " data-conditions='" . esc_attr( wp_json_encode( $conditions ) ) . "'";
			$cond_class = ' mfe-condition-hidden';
		}

		$width = isset( $field['width'] ) ? intval( $field['width'] ) : 100;
		if ( ! in_array( $width, array( 25, 33, 50, 66, 75, 100 ), true ) ) {
			$width = 100;
		}
		$width_class = " mfe-width-{$width}";

		$is_tab            = ( ( $field['type'] ?? '' ) === 'tab' );
		$has_tab_subfields = ( $is_tab && ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) );
		$is_pure_tab_end   = ( $is_tab && ! empty( $field['endpoint'] ) && ! $has_tab_subfields );
		$tab_class         = $is_tab ? ( ' mfe-tab-hidden-divider' . ( $is_pure_tab_end ? ' mfe-tab-endpoint' : '' ) ) : '';

		echo '<div class="' . esc_attr( 'mfe-condition-watcher' . $width_class . $cond_class . $tab_class ) . '" data-field-name="' . esc_attr( $field['name'] ) . '"';
		if ( $is_tab ) {
			echo ' data-type="tab" data-endpoint="' . ( $is_pure_tab_end ? '1' : '0' ) . '" data-tab-label="' . esc_attr( $field['label'] ?? '' ) . '" style="' . esc_attr( 'display:none!important;border:none!important;height:0!important;min-height:0!important;padding:0!important;margin:0!important;' ) . '"';
		}
		if ( ! empty( $conditions ) ) {
			echo ' data-conditions="' . esc_attr( wp_json_encode( $conditions ) ) . '"';
		}
		echo '>';

		$type              = $field['type'] ?? 'text';
		$registry_instance = MetaForge_Field_Registry::get_field_type( $type );

		if ( $registry_instance ) {
			$registry_instance->render( $field, $value, $name );
		} else {
			$default_types = array(
				'text'               => 'MetaForge_TextField',
				'email'              => 'MetaForge_EmailField',
				'url'                => 'MetaForge_UrlField',
				'textarea'           => 'MetaForge_TextareaField',
				'number'             => 'MetaForge_NumberField',
				'select'             => 'MetaForge_SelectField',
				'image'              => 'MetaForge_ImageField',
				'file'               => 'MetaForge_FileField',
				'wysiwyg'            => 'MetaForge_WysiwygField',
				'checkbox'           => 'MetaForge_CheckboxField',
				'radio'              => 'MetaForge_RadioField',
				'true_false'         => 'MetaForge_TrueFalseField',
				'link'               => 'MetaForge_LinkField',
				'post_type_selector' => 'MetaForge_PostTypeSelectorField',
				'taxonomy'           => 'MetaForge_TaxonomyField',
				'group'              => 'MetaForge_GroupField',
				'color_picker'       => 'MetaForge_ColorPickerField',
				'date_time'          => 'MetaForge_DateTimeField',
				'user'               => 'MetaForge_UserField',
				'tab'                => 'MetaForge_TabField',
				'range'              => 'MetaForge_RangeField',
				'button'             => 'MetaForge_ButtonField',
			);

			$field_types = apply_filters( 'metaforge/registered_field_types', $default_types );

			if ( isset( $field_types[ $type ] ) && class_exists( $field_types[ $type ] ) ) {
				$renderer = new $field_types[ $type ]();
				$renderer->render( $field, $value, $name );
			} elseif ( in_array( $type, array( 'flexible_content', 'repeater', 'gallery', 'relationship', 'icon_picker', 'code_editor', 'accordion', 'oembed' ), true ) ) {
				// Graceful Pro Inactive Display: Do NOT render as TextField/Embed box, and protect existing data!
				$label     = ! empty( $field['label'] ) ? $field['label'] : ucwords( str_replace( '_', ' ', $type ) );
				$type_name = ucwords( str_replace( '_', ' ', $type ) );
				echo '<div class="mfe-pro-inactive-field-box">';
					echo '<div class="mfe-pro-inactive-header">';
						echo '<strong class="mfe-pro-inactive-title">' . esc_html( $label ) . ' <span class="mfe-pro-inactive-badge">' . esc_html( $type_name ) . ' ' . esc_html__( '(Pro)', 'metaforge-engine' ) . '</span></strong>';
						echo '<span class="dashicons dashicons-lock mfe-pro-inactive-lock"></span>';
					echo '</div>';
					echo '<p class="mfe-pro-inactive-desc">' . esc_html__( 'This field is powered by MetaForge Pro. Activate the MetaForge Pro plugin to view and edit this content. Existing layout data is safely preserved.', 'metaforge-engine' ) . '</p>';
				echo '</div>';
			} else {
				$renderer = new MetaForge_TextField();
				$renderer->render( $field, $value, $name );
			}
		}

		echo '</div>';

		// If this is a tab container with sub-fields, render each sub-field as direct siblings so tab navigation groups them!
		if ( $is_tab && $has_tab_subfields ) {
			foreach ( $field['sub_fields'] as $sub_field ) {
				if ( ! is_array( $sub_field ) || empty( $sub_field['name'] ) ) {
					continue;
				}
				$sub_key  = $sub_field['name'];
				$sub_name = "{$name}[{$sub_key}]";
				$sub_val  = '';

				if ( is_array( $value ) && array_key_exists( $sub_key, $value ) ) {
					$sub_val = $value[ $sub_key ];
				} elseif ( is_null( $custom_name ) ) {
					// Top-level postmeta fallback: check if stored under tab array or flat
					global $post;
					if ( $post && ! empty( $post->ID ) ) {
						$tab_val = get_post_meta( $post->ID, $field['name'], true );
						if ( is_array( $tab_val ) && array_key_exists( $sub_key, $tab_val ) ) {
							$sub_val = $tab_val[ $sub_key ];
						} else {
							$sub_val = get_post_meta( $post->ID, $sub_key, true );
						}
					}
				}

				if ( ( $sub_val === '' || $sub_val === null ) && isset( $sub_field['default_value'] ) ) {
					$sub_val = $sub_field['default_value'];
				}

				self::render_field( $sub_field, $sub_val, $sub_name );
			}

			// If this tab was marked with Endpoint / close tab group, output closing endpoint boundary divider!
			if ( ! empty( $field['endpoint'] ) ) {
				echo '<div class="mfe-condition-watcher mfe-tab-hidden-divider mfe-tab-endpoint" data-type="tab" data-endpoint="1" style="display:none!important;border:none!important;height:0!important;min-height:0!important;padding:0!important;margin:0!important;"><div class="mfe-field mfe-tab-field-divider mfe-tab-endpoint" data-type="tab" data-endpoint="1"></div></div>';
			}
		}
	}
}
