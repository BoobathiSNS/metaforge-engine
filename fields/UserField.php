<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_UserField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'user';
		$this->label    = 'User Selector';
		$this->category = 'relational';
	}

	/**
	 * Check whether the user field allows selecting multiple users.
	 *
	 * @param array $field Field configuration.
	 * @return bool
	 */
	private function is_multiple( $field ) {
		return ! empty( $field['multiple'] )
			|| in_array( $field['appearance'] ?? '', array( 'multi_select', 'checkbox' ), true );
	}

	/**
	 * Extract normalized integer user IDs from scalar, array, WP_User, or formatted values.
	 *
	 * @param mixed $value Raw or formatted field value.
	 * @return array<int>
	 */
	private function extract_user_ids( $value ) {
		if ( empty( $value ) ) {
			return array();
		}
		if ( is_string( $value ) ) {
			$value = maybe_unserialize( $value );
		}
		if ( $value instanceof WP_User ) {
			return $value->ID > 0 ? array( (int) $value->ID ) : array();
		}
		// Single formatted user array contains both 'ID' and 'id'; extract once.
		if ( is_array( $value ) && ( isset( $value['ID'] ) || isset( $value['id'] ) ) ) {
			$uid = (int) ( $value['ID'] ?? ( $value['id'] ?? 0 ) );
			return $uid > 0 ? array( $uid ) : array();
		}

		$items = is_array( $value ) ? $value : explode( ',', (string) $value );
		$ids   = array();
		foreach ( $items as $item ) {
			if ( $item instanceof WP_User ) {
				$id = (int) $item->ID;
			} elseif ( is_array( $item ) && ( ! empty( $item['ID'] ) || ! empty( $item['id'] ) ) ) {
				$id = (int) ( $item['ID'] ?? ( $item['id'] ?? 0 ) );
			} elseif ( is_numeric( $item ) ) {
				$id = (int) $item;
			} else {
				$id = 0;
			}
			if ( $id > 0 && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		return $ids;
	}

	public function render( $field, $value = '', $name = null ) {
		$name         = $name ?: "metaforge[{$field['name']}]";
		$multiple     = $this->is_multiple( $field );
		$selected_ids = $this->extract_user_ids( $value );

		$user_args = array(
			'number'  => (int) apply_filters( 'metaforge/user_field_query_limit', 500, $field ),
			'orderby' => 'display_name',
			'order'   => 'ASC',
		);
		if ( ! empty( $field['role_filter'] ) ) {
			if ( is_array( $field['role_filter'] ) ) {
				$roles = array_values( array_filter( array_map( 'sanitize_text_field', $field['role_filter'] ) ) );
				if ( ! empty( $roles ) ) {
					$user_args['role__in'] = $roles;
				}
			} else {
				$role_str = sanitize_text_field( (string) $field['role_filter'] );
				if ( $role_str !== '' ) {
					if ( strpos( $role_str, ',' ) !== false ) {
						$roles = array_values( array_filter( array_map( 'trim', explode( ',', $role_str ) ) ) );
						if ( ! empty( $roles ) ) {
							$user_args['role__in'] = $roles;
						}
					} else {
						$user_args['role'] = $role_str;
					}
				}
			}
		}
		$users = get_users( $user_args );

		// Ensure any pre-selected users outside the query limit still appear as options.
		if ( ! empty( $selected_ids ) ) {
			$loaded_ids  = wp_list_pluck( $users, 'ID' );
			$missing_ids = array_diff( $selected_ids, array_map( 'intval', $loaded_ids ) );
			if ( ! empty( $missing_ids ) ) {
				$extra_users = get_users(
					array(
						'include' => $missing_ids,
						'orderby' => 'display_name',
						'order'   => 'ASC',
					)
				);
				if ( ! empty( $extra_users ) ) {
					$users = array_merge( $users, $extra_users );
				}
			}
		}

		$select_uid = function_exists( 'wp_unique_id' ) ? wp_unique_id( 'mfe-user-' ) : uniqid( 'mfe-user-' );

		echo '<div class="mfe-user-field mfe-field" data-type="user">';
		if ( ! empty( $field['label'] ) ) {
			echo '<label class="mfe-field-label" for="' . esc_attr( $select_uid ) . '">' . esc_html( $field['label'] ) . '</label>';
		}

		$input_name  = ( $multiple && substr( (string) $name, -2 ) !== '[]' ) ? $name . '[]' : $name;
		$placeholder = '— Select ' . ( $field['label'] ?? 'User' ) . ' —';

		echo '<div class="mfe-input">';
		echo '<select name="' . esc_attr( $input_name ) . '" id="' . esc_attr( $select_uid ) . '" class="mfe-select2 mfe-user-select" data-placeholder="' . esc_attr( $placeholder ) . '"';
		if ( $multiple ) {
			echo ' multiple="multiple"';
		}
		echo '>';
		if ( ! $multiple ) {
			echo '<option value=""></option>';
		}
		foreach ( $users as $user ) {
			$is_sel       = in_array( (int) $user->ID, $selected_ids, true );
			$role_display = ! empty( $user->roles ) ? implode( ', ', $user->roles ) : 'no role';
			echo '<option value="' . esc_attr( $user->ID ) . '"' . selected( $is_sel, true, false ) . '>';
			echo esc_html( $user->display_name . ' (' . $user->user_email . ' — ' . $role_display . ')' );
			echo '</option>';
		}
		echo '</select>';
		if ( ! empty( $field['instructions'] ) ) {
			echo '<p class="mfe-field-instructions">' . esc_html( $field['instructions'] ) . '</p>';
		}
		echo '</div>';
		echo '</div>';
	}

	public function format_value( $value, $post_id, $field ) {
		$multiple = $this->is_multiple( $field );
		$ids      = $this->extract_user_ids( $value );
		if ( empty( $ids ) ) {
			return $multiple ? array() : null;
		}

		$return_format = $field['user_return_format'] ?? ( $field['return_format'] ?? 'array' );

		$users = array();
		foreach ( $ids as $uid ) {
			$u = get_userdata( $uid );
			if ( ! $u ) {
				continue;
			}

			if ( $return_format === 'id' ) {
				$users[] = $u->ID;
			} elseif ( $return_format === 'object' ) {
				$users[] = $u;
			} else {
				// Default: structured array
				$users[] = array(
					'ID'           => $u->ID,
					'id'           => $u->ID,
					'user_login'   => $u->user_login,
					'display_name' => $u->display_name,
					'user_email'   => $u->user_email,
					'user_url'     => $u->user_url ?? '',
					'roles'        => $u->roles,
					'avatar'       => get_avatar_url( $u->ID ),
				);
			}
		}

		if ( ! $multiple ) {
			return reset( $users ) ?: null;
		}

		return $users;
	}

	public function sanitize( $value, $field ) {
		$multiple = $this->is_multiple( $field );
		$ids      = $this->extract_user_ids( $value );
		if ( empty( $ids ) ) {
			return $multiple ? array() : 0;
		}
		return $multiple ? $ids : ( reset( $ids ) ?: 0 );
	}
}
