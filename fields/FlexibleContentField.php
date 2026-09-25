<?php
if (!defined('ABSPATH'))
    exit;

class MetaForge_FlexibleContentField extends MetaForge_Field_Type
{

    public function __construct()
    {
        $this->name = 'flexible_content';
        $this->label = 'Flexible Content';
        $this->category = 'layout';
    }

    public function render($field, $value = '', $name = null)
    {
        $name = $name ?: "metaforge[{$field['name']}]";
        $layouts = $field['layouts'] ?? [];
        $rows = is_array($value) ? array_values($value) : [];

        // Build a layouts map for JS (slug => {label, sub_fields simplified})
        $layouts_for_js = [];
        foreach ($layouts as $layout) {
            $lslug = $layout['name'] ?? '';
            if (!$lslug)
                continue;
            $layouts_for_js[$lslug] = [
                'name' => $lslug,
                'label' => $layout['label'] ?? ucwords(str_replace('_', ' ', $lslug)),
            ];
        }

        echo '<div class="mfe-flexible-content-field mfe-field" data-type="flexible_content"'
            . ' data-field-name="' . esc_attr($field['name']) . '"'
            . ' data-layouts=\'' . esc_attr(wp_json_encode($layouts_for_js)) . '\'>';

        if (!empty($field['label'])) {
            echo '<label class="mfe-field-label">' . esc_html($field['label']) . '</label>';
        }

        echo '<div class="mfe-fc-rows">';

        if (!empty($rows)) {
            // Build a lookup map: layout_slug => layout definition
            $layout_map = [];
            foreach ($layouts as $layout) {
                $lslug = $layout['name'] ?? '';
                if ($lslug)
                    $layout_map[$lslug] = $layout;
            }

            foreach ($rows as $index => $row_data) {
                if (!is_array($row_data))
                    continue;
                $layout_slug = $row_data['metaforge_layout'] ?? ($row_data['layout_type'] ?? '');
                $layout_def = $layout_map[$layout_slug] ?? null;
                $this->render_flexible_row($field, $layout_def, $layout_slug, $row_data, $name . '[' . $index . ']', $index);
            }
        }

        echo '</div>'; // close rows

        // --- Add Layout Buttons Bar ---
        echo '<div class="mfe-fc-controls">';

        if (!empty($layouts)) {
            echo '<span class="mfe-fc-controls-label">' . esc_html__('Add Layout:', 'metaforge-engine') . '</span>';
            foreach ($layouts as $layout) {
                $l_slug = $layout['name'] ?? '';
                $l_label = $layout['label'] ?? ucwords(str_replace('_', ' ', $l_slug));
                if (!$l_slug)
                    continue;
                echo '<button type="button" class="button mfe-fc-add-layout-btn"'
                    . ' data-layout="' . esc_attr($l_slug) . '">'
                    . '<span class="dashicons dashicons-plus-alt2"></span>'
                    . esc_html($l_label)
                    . '</button>';
            }
        } else {
            echo '<span class="mfe-fc-controls-empty">' . esc_html__('No layouts defined. Edit the field group to add layout types.', 'metaforge-engine') . '</span>';
        }

        echo '</div>'; // close controls

        // --- Output Row Templates for JS ---
        if (!empty($layouts)) {
            foreach ($layouts as $layout) {
                $l_slug = $layout['name'] ?? '';
                if (!$l_slug)
                    continue;

                echo '<template class="mfe-fc-template" data-layout="' . esc_attr($l_slug) . '">';
                $template_prefix = $name . '[__INDEX__]';
                $this->render_flexible_row($field, $layout, $l_slug, [], $template_prefix, '__INDEX__');
                echo '</template>';
            }
        }

        echo '</div>'; // close field
    }

    private function render_flexible_row($field, $layout_def, $layout_slug, $row_data, $row_name_prefix, $index)
    {
        $layout_label = $layout_def['label'] ?? ucwords(str_replace('_', ' ', $layout_slug));
        $sub_fields = $layout_def['sub_fields'] ?? [];

        echo '<div class="mfe-fc-row" data-layout="' . esc_attr($layout_slug) . '">';
        echo '<div class="mfe-fc-row-header">';
        echo '<div class="mfe-fc-row-title-wrap">';
        echo '<span class="dashicons dashicons-menu"></span>';
        echo '<strong>' . esc_html($layout_label) . '</strong>';
        echo '<span class="mfe-fc-layout-slug">' . esc_html($layout_slug) . '</span>';
        echo '</div>';
        echo '<a href="#" class="mfe-fc-remove-row" title="Remove"><span class="dashicons dashicons-trash"></span></a>';
        echo '</div>';

        echo '<div class="mfe-fc-row-body">';
        echo '<input type="hidden" name="' . esc_attr($row_name_prefix) . '[metaforge_layout]" value="' . esc_attr($layout_slug) . '">';

        if (!empty($sub_fields)) {
            foreach ($sub_fields as $sf) {
                if (!is_array($sf) || empty($sf['name']))
                    continue;
                $sf_val = $row_data[$sf['name']] ?? '';
                $sf_name = $row_name_prefix . '[' . $sf['name'] . ']';
                MetaForge_FieldManager::render_field($sf, $sf_val, $sf_name);
            }
        } else {
            echo '<p class="mfe-fc-empty-notice">' . esc_html__('No sub-fields defined for this layout.', 'metaforge-engine') . '</p>';
        }

        echo '</div>'; // close body
        echo '</div>'; // close row
    }

    public function format_value($value, $post_id, $field)
    {
        if (!is_array($value) || empty($value))
            return [];

        $layouts = $field['layouts'] ?? [];
        $layout_sub_maps = [];
        foreach ($layouts as $layout) {
            $lslug = $layout['name'] ?? '';
            if (!$lslug)
                continue;
            $map = [];
            foreach ($layout['sub_fields'] ?? [] as $sf) {
                if (!empty($sf['name']))
                    $map[$sf['name']] = $sf;
            }
            $layout_sub_maps[$lslug] = $map;
        }

        $formatted = [];
        foreach ($value as $row) {
            if (!is_array($row))
                continue;
            $layout_slug = $row['metaforge_layout'] ?? ($row['layout_type'] ?? 'default');
            $sub_map = $layout_sub_maps[$layout_slug] ?? [];

            $formatted_row = [
                'acf_fc_layout' => $layout_slug,
                'metaforge_layout' => $layout_slug,
            ];

            foreach ($row as $k => $v) {
                if ($k === 'metaforge_layout' || $k === 'acf_fc_layout')
                    continue;
                $formatted_row[$k] = isset($sub_map[$k]) ? metaforge_format_value($v, $sub_map[$k]) : $v;
            }
            $formatted[] = $formatted_row;
        }
        return $formatted;
    }

    public function sanitize($value, $field)
    {
        if (!is_array($value))
            return [];
        return $value;
    }
}
