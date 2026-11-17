<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_GroupField extends MetaForge_Field_Type {

	public function __construct() {
		$this->name     = 'group';
		$this->label    = 'Group';
		$this->category = 'layout';
	}

	public function render( $field, $value = array(), $name = null ) {
		$is_subfield   = ( $name !== null && substr_count( $name, '[' ) > 1 );
		$name          = $name ?: "metaforge[{$field['name']}]";
		$sub_fields    = $field['sub_fields'] ?? array();
		$sub_layout    = $field['sub_layout'] ?? 'block';
		$depth         = $name !== null ? substr_count( $name, '[' ) : 1;
		$label         = ! empty( $field['label'] ) ? $field['label'] : ucwords( str_replace( '_', ' ', $field['name'] ?? 'Group' ) );
		$instructions  = ! empty( $field['instructions'] ) ? $field['instructions'] : '';

		echo '<div class="mfe-field mfe-field-group ' . ( $is_subfield ? 'mfe-subgroup-field' : 'mfe-root-group-field' ) . '">';
		echo '<div class="mfe-group-card">';

		// Differentiate the Group via heading tags
		echo '<div class="mfe-group-header">';
		if ( $depth <= 1 ) {
			echo '<h3 class="mfe-group-heading"><span class="dashicons dashicons-category"></span> ' . esc_html( $label ) . '</h3>';
		} else {
			echo '<h4 class="mfe-group-heading mfe-subgroup-heading"><span class="dashicons dashicons-category"></span> ' . esc_html( $label ) . '</h4>';
		}
		if ( ! empty( $instructions ) ) {
			echo '<p class="mfe-group-instructions">' . esc_html( $instructions ) . '</p>';
		}
		echo '</div>';

		echo '<div class="mfe-group-body mfe-group mfe-group-wrap mfe-layout-' . esc_attr( $sub_layout ) . '" data-field="' . esc_attr( $field['name'] ) . '">';

		if ( $sub_layout === 'table' ) {
			echo '<div class="mfe-table-wrap">';
			if ( ! empty( $sub_fields ) ) {
				echo '<div class="mfe-group-table-header mfe-table-header">';
				foreach ( $sub_fields as $sub_field ) {
					$width      = ( ! empty( $sub_field['width'] ) && intval( $sub_field['width'] ) < 100 ) ? intval( $sub_field['width'] ) : 0;
					$is_nested  = in_array( $sub_field['type'] ?? '', array( 'group', 'repeater', 'flexible_content' ), true );
					$is_tab     = ( ( $sub_field['type'] ?? '' ) === 'tab' );
					$col_style  = $is_tab ? 'display:none!important;width:0!important;min-width:0!important;flex:0 0 0px!important;padding:0!important;border:none!important;margin:0!important;' : ( $width > 0 ? "width:{$width}%;flex:0 0 {$width}%;" : ( $is_nested ? 'flex:2 1 0%;' : 'flex:1 1 0%;' ) );
					$col_class  = 'mfe-table-col' . ( $is_nested ? ' mfe-table-col-nested' : '' ) . ( $is_tab ? ' mfe-tab-hidden-divider' : '' );
					$has_cond   = ( ! empty( $sub_field['conditional_logic'] ) && ! empty( $sub_field['conditions'] ) );
					$cond_class = $has_cond ? ' mfe-condition-hidden' : '';
					$cond_style = ( $has_cond && ! $is_tab ) ? 'display:none!important;' : '';
					$cond_attr  = $has_cond ? ' data-has-conditions="1"' : '';
					$full_style = trim( $col_style . ' ' . $cond_style );
					echo '<div class="' . esc_attr( $col_class . $cond_class ) . '" data-field-name="' . esc_attr( $sub_field['name'] ) . '"' . $cond_attr . ( $full_style ? ' style="' . esc_attr( $full_style ) . '"' : '' ) . '>'
						. esc_html( $sub_field['label'] ?? $sub_field['name'] )
						. '</div>';
				}
				echo '</div>';
			}
			echo '<div class="mfe-group-table-row mfe-repeater-table-row">';
			echo '<div class="mfe-repeater-row-fields">';
			foreach ( $sub_fields as $sub_field ) {
				$sub_name   = $sub_field['name'];
				$sub_value  = isset( $value[ $sub_name ] ) ? $value[ $sub_name ] : '';
				$width      = ( ! empty( $sub_field['width'] ) && intval( $sub_field['width'] ) < 100 ) ? intval( $sub_field['width'] ) : 0;
				$is_nested  = in_array( $sub_field['type'] ?? '', array( 'group', 'repeater', 'flexible_content' ), true );
				$is_tab     = ( ( $sub_field['type'] ?? '' ) === 'tab' );
				$cell_style = $is_tab ? 'display:none!important;width:0!important;min-width:0!important;flex:0 0 0px!important;padding:0!important;border:none!important;margin:0!important;' : ( $width > 0 ? "width:{$width}%;flex:0 0 {$width}%;" : ( $is_nested ? 'flex:2 1 0%;' : 'flex:1 1 0%;' ) );
				$is_tab_end = ( $is_tab && ! empty( $sub_field['endpoint'] ) && empty( $sub_field['sub_fields'] ) );
				$cell_class = 'mfe-table-cell-field' . ( $is_nested ? ' mfe-table-cell-nested' : '' ) . ( $is_tab ? ( ' mfe-tab-hidden-divider' . ( $is_tab_end ? ' mfe-tab-endpoint' : '' ) ) : '' );
				$has_cond   = ( ! empty( $sub_field['conditional_logic'] ) && ! empty( $sub_field['conditions'] ) );
				$cond_class = $has_cond ? ' mfe-condition-hidden' : '';
				$cond_style = ( $has_cond && ! $is_tab ) ? 'display:none!important;' : '';
				$cond_attr  = $has_cond ? ' data-has-conditions="1"' : '';
				$full_style = trim( $cell_style . ' ' . $cond_style );
				$tab_attrs  = $is_tab ? ' data-type="tab" data-endpoint="' . ( $is_tab_end ? '1' : '0' ) . '" data-tab-label="' . esc_attr( $sub_field['label'] ?? '' ) . '"' : '';
				echo '<div class="' . esc_attr( $cell_class . $cond_class ) . '" data-field-name="' . esc_attr( $sub_name ) . '"' . $cond_attr . $tab_attrs . ( $full_style ? ' style="' . esc_attr( $full_style ) . '"' : '' ) . '>';
				MetaForge_FieldManager::render_field( $sub_field, $sub_value, "{$name}[{$sub_name}]" );
				echo '</div>';
			}
			echo '</div>';
			echo '</div>';
			echo '</div>'; // .mfe-table-wrap

		} elseif ( $sub_layout === 'row' ) {
			echo '<div class="mfe-group-row-fields mfe-repeater-row-fields">';
			foreach ( $sub_fields as $sub_field ) {
				$sub_name   = $sub_field['name'];
				$sub_value  = isset( $value[ $sub_name ] ) ? $value[ $sub_name ] : '';
				$is_nested  = in_array( $sub_field['type'] ?? '', array( 'group', 'repeater', 'flexible_content' ), true );
				$is_tab     = ( ( $sub_field['type'] ?? '' ) === 'tab' );
				$is_tab_end = ( $is_tab && ! empty( $sub_field['endpoint'] ) && empty( $sub_field['sub_fields'] ) );
				$row_class  = 'mfe-row-cell-field' . ( $is_nested ? ' mfe-row-cell-nested' : '' ) . ( $is_tab ? ( ' mfe-tab-hidden-divider' . ( $is_tab_end ? ' mfe-tab-endpoint' : '' ) ) : '' );
				$has_cond   = ( ! empty( $sub_field['conditional_logic'] ) && ! empty( $sub_field['conditions'] ) );
				$cond_class = $has_cond ? ' mfe-condition-hidden' : '';
				$cond_style = ( $has_cond || $is_tab ) ? ' style="display:none!important;border:none!important;min-height:0!important;height:0!important;padding:0!important;margin:0!important;"' : '';
				$tab_attrs  = $is_tab ? ' data-type="tab" data-endpoint="' . ( $is_tab_end ? '1' : '0' ) . '" data-tab-label="' . esc_attr( $sub_field['label'] ?? '' ) . '"' : '';
				echo '<div class="' . esc_attr( $row_class . $cond_class ) . '" data-field-name="' . esc_attr( $sub_name ) . '"' . $tab_attrs . $cond_style . '>';
				MetaForge_FieldManager::render_field( $sub_field, $sub_value, "{$name}[{$sub_name}]" );
				echo '</div>';
			}
			echo '</div>';

		} else {
			// Block layout (ACF standard vertical stacking)
			echo '<div class="mfe-group-block-fields">';
			foreach ( $sub_fields as $sub_field ) {
				$sub_name  = $sub_field['name'];
				$sub_value = isset( $value[ $sub_name ] ) ? $value[ $sub_name ] : '';
				MetaForge_FieldManager::render_field( $sub_field, $sub_value, "{$name}[{$sub_name}]" );
			}
			echo '</div>';
		}

		echo '</div>'; // .mfe-group-body
		echo '</div>'; // .mfe-group-card
		echo '</div>'; // .mfe-field-group
	}

	public function format_value( $value, $post_id, $field ) {
		return metaforge_format_group_value( $value, $field['sub_fields'] ?? array() );
	}

	public function sanitize( $value, $field ) {
		if ( ! is_array( $value ) ) {
			return array();
		}
		$sanitized  = array();
		$sub_fields = $field['sub_fields'] ?? array();
		foreach ( $sub_fields as $sub ) {
			$sub_key = $sub['name'];
			if ( isset( $value[ $sub_key ] ) ) {
				$sub_type          = $sub['type'] ?? 'text';
				$registry_instance = MetaForge_Field_Registry::get_field_type( $sub_type );
				if ( ! $registry_instance ) {
					$pro_class = 'MetaForge_' . str_replace( ' ', '', ucwords( str_replace( '_', ' ', $sub_type ) ) ) . 'Field';
					if ( class_exists( $pro_class ) ) {
						$registry_instance = new $pro_class();
					}
				}
				if ( $registry_instance ) {
					$sanitized[ $sub_key ] = $registry_instance->sanitize( $value[ $sub_key ], $sub );
				} else {
					$sanitized[ $sub_key ] = is_array( $value[ $sub_key ] )
						? map_deep( $value[ $sub_key ], 'sanitize_text_field' )
						: sanitize_text_field( $value[ $sub_key ] );
				}
			} elseif ( ( $sub['type'] ?? '' ) === 'checkbox' ) {
				$sanitized[ $sub_key ] = array();
			} elseif ( ( $sub['type'] ?? '' ) === 'true_false' ) {
				$sanitized[ $sub_key ] = '0';
			} elseif ( ( $sub['type'] ?? '' ) === 'tab' && ! empty( $sub['sub_fields'] ) ) {
				$sanitized[ $sub_key ] = array();
			}
		}
		return $sanitized;
	}
}
