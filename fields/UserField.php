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

	public function render( $field, $value = '', $name = null ) {
		$name     = $name ?: "metaforge[{$field['name']}]";
		$multiple = ! empty( $field['multiple'] );

		$selected_ids = array();
		if ( ! empty( $value ) ) {
			if ( is_string( $value ) ) {
				$value = maybe_unserialize( $value );
			}
			$items = is_array( $value ) ? $value : explode( ',', (string) $value );
			foreach ( $items as $item ) {
				if ( $item instanceof WP_User ) {
					$selected_ids[] = (int) $item->ID;
				} elseif ( is_array( $item ) && ( ! empty( $item['ID'] ) || ! empty( $item['id'] ) ) ) {
					$selected_ids[] = (int) ( $item['ID'] ?? ( $item['id'] ?? 0 ) );
				} elseif ( is_numeric( $item ) ) {
					$id = (int) $item;
					if ( $id > 0 ) {
						$selected_ids[] = $id;
					}
				}
			}
		}

		$user_args = array(
			'number'  => 100,
			'orderby' => 'display_name',
			'order'   => 'ASC',
		);
		if ( ! empty( $field['role_filter'] ) ) {
			$user_args['role'] = sanitize_text_field( $field['role_filter'] );
		}
		$users = get_users( $user_args );

		echo '<div class="mfe-user-field mfe-field" data-type="user">';
		if ( ! empty( $field['label'] ) ) {
			echo '<label class="mfe-field-label" for="' . esc_attr( $name ) . '">' . esc_html( $field['label'] ) . '</label>';
		}

		$input_name  = $multiple ? $name . '[]' : $name;
		$placeholder = '— Select ' . ( $field['label'] ?? 'User' ) . ' —';

		echo '<select name="' . esc_attr( $input_name ) . '" class="mfe-select2 mfe-user-select" data-placeholder="' . esc_attr( $placeholder ) . '"';
		if ( $multiple ) {
			echo ' multiple="multiple"';
		}
		echo '>';
		if ( ! $multiple ) {
			echo '<option value=""></option>';
		}
		foreach ( $users as $user ) {
			$is_sel       = in_array( $user->ID, $selected_ids, true );
			$role_display = ! empty( $user->roles ) ? implode( ', ', $user->roles ) : 'no role';
			echo '<option value="' . esc_attr( $user->ID ) . '"' . selected( $is_sel, true, false ) . '>';
			echo esc_html( $user->display_name . ' (' . $user->user_email . ' — ' . $role_display . ')' );
			echo '</option>';
		}
		echo '</select>';
		echo '</div>';
	}

	public function format_value( $value, $post_id, $field ) {
		if ( empty( $value ) ) {
			return ! empty( $field['multiple'] ) ? array() : null;
		}
		if ( is_string( $value ) ) {
			$value = maybe_unserialize( $value );
		}
		$items = is_array( $value ) ? $value : explode( ',', (string) $value );
		$ids   = array();
		foreach ( $items as $item ) {
			if ( $item instanceof WP_User ) {
				$ids[] = (int) $item->ID;
			} elseif ( is_array( $item ) && ( ! empty( $item['ID'] ) || ! empty( $item['id'] ) ) ) {
				$ids[] = (int) ( $item['ID'] ?? ( $item['id'] ?? 0 ) );
			} elseif ( is_numeric( $item ) ) {
				$id = (int) $item;
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}
		if ( empty( $ids ) ) {
			return ! empty( $field['multiple'] ) ? array() : null;
		}

		$return_format = $field['user_return_format'] ?? 'array';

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
					'user_url'     => $u->user_url,
					'roles'        => $u->roles,
					'avatar'       => get_avatar_url( $u->ID ),
				);
			}
		}

		if ( empty( $field['multiple'] ) ) {
			return reset( $users ) ?: null;
		}

		return $users;
	}

	public function sanitize( $value, $field ) {
		if ( empty( $value ) ) {
			return ! empty( $field['multiple'] ) ? array() : 0;
		}
		if ( is_string( $value ) ) {
			$value = maybe_unserialize( $value );
		}
		$items = is_array( $value ) ? $value : explode( ',', (string) $value );
		$ids   = array();
		foreach ( $items as $item ) {
			if ( $item instanceof WP_User ) {
				$ids[] = (int) $item->ID;
			} elseif ( is_array( $item ) && ( ! empty( $item['ID'] ) || ! empty( $item['id'] ) ) ) {
				$ids[] = (int) ( $item['ID'] ?? ( $item['id'] ?? 0 ) );
			} elseif ( is_numeric( $item ) ) {
				$id = (int) $item;
				if ( $id > 0 ) {
					$ids[] = $id;
				}
			}
		}
		return ! empty( $field['multiple'] ) ? $ids : ( reset( $ids ) ?: 0 );
	}
}
