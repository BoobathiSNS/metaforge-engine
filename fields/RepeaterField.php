<?php

if (!defined('ABSPATH'))
    exit;

class MetaForge_RepeaterField extends MetaForge_Field_Type
{
    public function __construct() {
        $this->name     = 'repeater';
        $this->label    = 'Repeater';
        $this->category = 'layout';
    }

    public function render($field, $value = [], $name = null)
    {
        $is_subfield = ($name !== null && substr_count($name, '[') > 1);
        $name = $name ?: "metaforge[{$field['name']}]";
        $sub_fields = $field['sub_fields'] ?? [];
        $repeater_name = $field['name'];
        $sub_layout = $field['sub_layout'] ?? 'block';

        if (!is_array($value))
            $value = [];
        $value = array_values($value);

        if (!$is_subfield) {
            echo '<div class="mfe-field mfe-field-repeater">';
            if (!empty($field['label'])) {
                echo '<label class="mfe-field-label">' . esc_html($field['label']) . '</label>';
            }
            echo '<div class="mfe-input">';
        }

        $allow_empty = !empty($field['allow_empty']) ? '1' : '0';
        $extra_class = ($sub_layout === 'row') ? ' mfe-repeater-row-layout' : '';
        if (!empty($field['allow_empty'])) {
            $extra_class .= ' mfe-allow-empty';
        }
        echo '<div class="' . esc_attr('mfe-repeater mfe-layout-' . $sub_layout . $extra_class) . '"'
            . ' data-field="' . esc_attr($repeater_name) . '"'
            . ' data-repeater-name="' . esc_attr($repeater_name) . '"'
            . ' data-repeater-label="' . esc_attr($field['label'] ?? 'Row') . '"'
            . ' data-allow-empty="' . esc_attr($allow_empty) . '"'
            . '>';

        if ($sub_layout === 'table') {
            self::render_table_layout($field, $value, $name, $repeater_name);
        } else if ($sub_layout === 'row') {
            self::render_row_layout($field, $value, $name, $repeater_name);
        } else {
            self::render_block_layout($field, $value, $name, $repeater_name);
        }

        echo '</div>';

        if (!$is_subfield) {
            echo '</div>';
            echo '</div>';
        }
    }

    public static function render_block_layout($field, $value, $name_prefix, $repeater_name)
    {
        $sub_fields = $field['sub_fields'] ?? [];
        $field_label = !empty($field['label']) ? $field['label'] : 'Fields';

        if (!empty($sub_fields)) {
            echo '<div class="mfe-repeater-header">';
            echo '<div class="mfe-row-index-col"></div>';
            echo '<div class="mfe-row-fields-col">' . esc_html(strtoupper($field_label)) . '</div>';
            echo '<div class="mfe-repeater-actions">';
            echo '<button type="button" class="mfe-action-btn mfe-expand-all" title="Expand All"><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
            echo '<button type="button" class="mfe-action-btn mfe-collapse-all" title="Collapse All"><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
            echo '</div>';
            echo '</div>';
        }

        echo '<div class="mfe-repeater-rows">';
        if (!empty($value)) {
            foreach ($value as $index => $row) {
                self::render_block_row($field, $row, (int) $index, $name_prefix, $repeater_name);
            }
        } elseif (empty($field['allow_empty'])) {
            self::render_block_row($field, [], 0, $name_prefix, $repeater_name);
        }
        echo '</div>';

        ob_start();
        self::render_block_row($field, [], 999, $name_prefix, $repeater_name);
        $template_html = ob_get_clean();
        $template_html = preg_replace('/\sname="([^"]*)"/', ' data-tpl-name="$1"', $template_html);
        echo '<div class="mfe-repeater-template mfe-hidden" hidden aria-hidden="true">' . $template_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        $add_label = !empty($field['label']) ? 'Add ' . $field['label'] : 'Add Row';
        echo '<div class="mfe-add-row-wrap">';
        echo '<button type="button" class="mfe-add-row-btn mfe-add-row"><span class="dashicons dashicons-plus"></span> ' . esc_html($add_label) . '</button>';
        echo '</div>';
    }

    public static function render_block_row($field, $row, $index, $name_prefix, $repeater_name)
    {
        $sub_fields = $field['sub_fields'] ?? [];
        $display_num = ($index === 999) ? '?' : ($index + 1);
        echo '<div class="mfe-repeater-row"'
            . ' data-repeater-owner="' . esc_attr($repeater_name) . '"'
            . ' data-row-index="' . esc_attr($index) . '"'
            . '>';

        echo '<div class="mfe-repeater-row-handle">';
        echo '<span class="mfe-row-drag-handle"></span>';
        echo '<span class="mfe-row-index">' . esc_html($display_num) . '</span>';
        $row_title = !empty($field['label']) ? $field['label'] : 'Row';
        echo '<span class="mfe-row-title"><span class="mfe-row-title-text">' . esc_html($row_title) . '</span></span>';
        echo '<div class="mfe-row-actions">';
        echo '<button type="button" class="mfe-action-btn mfe-remove-row" title="Remove Row"><span class="dashicons dashicons-trash"></span></button>';
        echo '<button type="button" class="mfe-row-toggle" title="Toggle Row"><span class="mfe-row-toggle-icon dashicons dashicons-arrow-down-alt2"></span></button>';
        echo '</div>';
        echo '</div>';

        echo '<div class="mfe-repeater-row-fields-wrapper">';
        echo '<div class="mfe-repeater-row-fields">';
        foreach ($sub_fields as $sub_field) {
            MetaForge_FieldManager::render_field($sub_field, $row[$sub_field['name']] ?? '', "{$name_prefix}[{$index}][{$sub_field['name']}]");
        }
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }


    public static function render_table_layout($field, $value, $name_prefix, $repeater_name)
    {
        $sub_fields = $field['sub_fields'] ?? [];
        if (!empty($sub_fields)) {
            echo '<div class="mfe-repeater-header mfe-table-header">';
            echo '<div class="mfe-table-col-drag" title="Order">#</div>';
            foreach ($sub_fields as $sub_field) {
                $width = !empty($sub_field['width']) ? intval($sub_field['width']) : 0;
                $col_style = $width > 0 ? 'width:' . $width . '%;flex:0 0 ' . $width . '%;' : '';
                echo '<div class="mfe-table-col"' . ($col_style ? ' style="' . esc_attr($col_style) . '"' : '') . '>' . esc_html($sub_field['label'] ?? $sub_field['name']) . '</div>';
            }
            echo '<div class="mfe-table-col-actions">';
            echo '<button type="button" class="mfe-action-btn mfe-expand-all" title="Expand All"><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
            echo '<button type="button" class="mfe-action-btn mfe-collapse-all" title="Collapse All"><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
            echo '</div>';
            echo '</div>';
        }

        echo '<div class="mfe-repeater-rows">';
        if (!empty($value)) {
            foreach ($value as $index => $row) {
                self::render_table_row($field, $row, (int) $index, $name_prefix, $repeater_name);
            }
        } elseif (empty($field['allow_empty'])) {
            self::render_table_row($field, [], 0, $name_prefix, $repeater_name);
        }
        echo '</div>';

        $has_rows = !empty($value) || empty($field['allow_empty']);
        $empty_class = $has_rows ? ' mfe-hidden' : '';
        $empty_style = $has_rows ? 'display:none;' : '';
        $add_label = !empty($field['label']) ? 'Add ' . $field['label'] : 'Add Row';
        echo '<div class="mfe-repeater-empty-message' . esc_attr($empty_class) . '"' . ($empty_style ? ' style="' . esc_attr($empty_style) . '"' : '') . '>';
        echo '<span class="dashicons dashicons-info-outline"></span> ';
        /* translators: %s: Add row button label */
        echo '<span>' . esc_html(sprintf(__('No rows added yet. Click "+ %s" below to add a row.', 'metaforge-engine'), $add_label)) . '</span>';
        echo '</div>';

        ob_start();
        self::render_table_row($field, [], 999, $name_prefix, $repeater_name);
        $template_html = ob_get_clean();
        $template_html = preg_replace('/\sname="([^"]*)"/', ' data-tpl-name="$1"', $template_html);
        echo '<div class="mfe-repeater-template mfe-hidden" hidden aria-hidden="true">' . $template_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        echo '<div class="mfe-add-row-wrap mfe-table-add-row-wrap">';
        echo '<button type="button" class="mfe-add-row-btn mfe-add-row"><span class="dashicons dashicons-plus"></span> ' . esc_html($add_label) . '</button>';
        echo '</div>';
    }

    public static function render_table_row($field, $row, $index, $name_prefix, $repeater_name)
    {
        $sub_fields = $field['sub_fields'] ?? [];
        $display_num = ($index === 999) ? '?' : ($index + 1);
        echo '<div class="mfe-repeater-row mfe-repeater-table-row"'
            . ' data-repeater-owner="' . esc_attr($repeater_name) . '"'
            . ' data-row-index="' . esc_attr($index) . '"'
            . '>';

        /* Left drag cell */
        echo '<div class="mfe-repeater-row-handle mfe-table-cell-drag">';
        echo '<span class="mfe-row-drag-handle" title="Drag to reorder"></span>';
        echo '<span class="mfe-row-index">' . esc_html($display_num) . '</span>';
        echo '</div>';

        /* Middle: field inputs (shown when expanded) */
        echo '<div class="mfe-repeater-row-fields-wrapper">';
        echo '<div class="mfe-repeater-row-fields">';
        foreach ($sub_fields as $sub_field) {
            $width = !empty($sub_field['width']) ? intval($sub_field['width']) : 0;
            $cell_style = $width > 0 ? 'width:' . $width . '%;flex:0 0 ' . $width . '%;' : '';
            echo '<div class="mfe-table-cell-field"' . ($cell_style ? ' style="' . esc_attr($cell_style) . '"' : '') . '>';
            MetaForge_FieldManager::render_field($sub_field, $row[$sub_field['name']] ?? '', "{$name_prefix}[{$index}][{$sub_field['name']}]");
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';

        /* Collapsed summary: title text + image — hidden until row is collapsed */
        echo '<div class="mfe-row-table-summary">';
        echo '<span class="mfe-summary-title"></span>';
        echo '<span class="mfe-summary-image"><span class="mfe-summary-img-placeholder">Click ∨ to expand</span></span>';
        echo '</div>';

        /* Right action column: trash + toggle on same line */
        echo '<div class="mfe-table-cell-remove">';
        echo '<div class="mfe-row-actions">';
        echo '<button type="button" class="mfe-action-btn mfe-remove-row" title="Remove Row"><span class="dashicons dashicons-trash"></span></button>';
        echo '<button type="button" class="mfe-action-btn mfe-row-toggle" title="Toggle Row"><span class="mfe-row-toggle-icon dashicons dashicons-arrow-down-alt2"></span></button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    public static function render_row_layout($field, $value, $name_prefix, $repeater_name)
    {
        $sub_fields = $field['sub_fields'] ?? [];
        if (!empty($sub_fields)) {
            echo '<div class="mfe-repeater-header mfe-row-layout-header">';
            echo '<div class="mfe-row-fields-col">Fields (Row Layout)</div>';
            echo '<div class="mfe-repeater-actions">';
            echo '<button type="button" class="mfe-action-btn mfe-expand-all" title="Expand All"><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
            echo '<button type="button" class="mfe-action-btn mfe-collapse-all" title="Collapse All"><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
            echo '</div>';
            echo '</div>';
        }
        echo '<div class="mfe-repeater-rows">';
        if (!empty($value)) {
            foreach ($value as $index => $row) {
                self::render_row_row($field, $row, (int) $index, $name_prefix, $repeater_name);
            }
        } elseif (empty($field['allow_empty'])) {
            self::render_row_row($field, [], 0, $name_prefix, $repeater_name);
        }
        echo '</div>';

        ob_start();
        self::render_row_row($field, [], 999, $name_prefix, $repeater_name);
        $template_html = ob_get_clean();
        $template_html = preg_replace('/\sname="([^"]*)"/', ' data-tpl-name="$1"', $template_html);
        echo '<div class="mfe-repeater-template mfe-hidden" hidden aria-hidden="true">' . $template_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        echo '<div class="mfe-add-row-wrap">';
        $add_label = !empty($field['label']) ? 'Add ' . $field['label'] : 'Add Row';
        echo '<button type="button" class="mfe-add-row-btn mfe-add-row"><span class="dashicons dashicons-plus"></span> ' . esc_html($add_label) . '</button>';
        echo '</div>';
    }

    public static function render_row_row($field, $row, $index, $name_prefix, $repeater_name)
    {
        $sub_fields = $field['sub_fields'] ?? [];
        $display_num = ($index === 999) ? '?' : ($index + 1);
        echo '<div class="mfe-repeater-row mfe-repeater-table-row"'
            . ' data-repeater-owner="' . esc_attr($repeater_name) . '"'
            . ' data-row-index="' . esc_attr($index) . '"'
            . '>';

        /* ── Left cell: drag handle + row number ── */
        echo '<div class="mfe-repeater-row-handle mfe-table-cell-drag">';
        echo '<span class="mfe-row-drag-handle"></span>';
        echo '<span class="mfe-row-index">' . esc_html($display_num) . '</span>';
        echo '</div>';

        /* ── Middle: actual field inputs (hidden when collapsed) ── */
        echo '<div class="mfe-repeater-row-fields-wrapper">';
        echo '<div class="mfe-repeater-row-fields">';
        foreach ($sub_fields as $sub_field) {
            echo '<div class="mfe-table-cell-field">';
            MetaForge_FieldManager::render_field($sub_field, $row[$sub_field['name']] ?? '', "{$name_prefix}[{$index}][{$sub_field['name']}]");
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';

        /* ── Collapsed summary bar (visible only when row is collapsed) ── */
        echo '<div class="mfe-row-table-summary">';
        echo '<span class="mfe-summary-title"></span>';
        echo '<span class="mfe-summary-image"><span class="mfe-summary-img-placeholder">Click ∨ to expand</span></span>';
        echo '</div>';

        /* ── Right cell: remove + toggle only ── */
        echo '<div class="mfe-table-cell-remove">';
        echo '<div class="mfe-row-actions mfe-stacked-actions">';
        echo '<button type="button" class="mfe-action-btn mfe-remove-row" title="Remove Row"><span class="dashicons dashicons-minus"></span></button>';
        echo '<button type="button" class="mfe-action-btn mfe-row-toggle" title="Toggle Row"><span class="mfe-row-toggle-icon dashicons dashicons-arrow-down-alt2"></span></button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        return metaforge_format_repeater_rows($value, $field['sub_fields'] ?? []);
    }

    public function sanitize($value, $field) {
        if (!is_array($value)) return [];
        $sanitized = [];
        $sub_fields = $field['sub_fields'] ?? [];
        $allow_empty = !empty($field['allow_empty']);

        foreach ($value as $index => $row) {
            if (!is_array($row)) continue;
            $sanitized_row = [];
            foreach ($sub_fields as $sub) {
                $sub_key = $sub['name'];
                if (isset($row[$sub_key])) {
                    $sub_type = $sub['type'] ?? 'text';
                    $registry_instance = MetaForge_Field_Registry::get_field_type($sub_type);
                    if ($registry_instance) {
                        $sanitized_row[$sub_key] = $registry_instance->sanitize($row[$sub_key], $sub);
                    } else {
                        $sanitized_row[$sub_key] = sanitize_text_field($row[$sub_key]);
                    }
                }
            }
            $sanitized[$index] = $sanitized_row;
        }

        // If allow_empty is false (unchecked), require minimum 1 row
        if (empty($sanitized) && !$allow_empty && !empty($sub_fields)) {
            $default_row = [];
            foreach ($sub_fields as $sub) {
                $default_row[$sub['name']] = $sub['default_value'] ?? '';
            }
            $sanitized[] = $default_row;
        }

        return array_values($sanitized);
    }
}