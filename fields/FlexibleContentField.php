<?php
if (!defined('ABSPATH'))
    exit;

class MFE_FlexibleContentField extends MFE_Field_Type
{

    public function __construct()
    {
        $this->name = 'flexible_content';
        $this->label = 'Flexible Content';
        $this->category = 'layout';
    }

    public function render($field, $value = '', $name = null)
    {
        $name = $name ?: "mfe[{$field['name']}]";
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

        echo '<div class="mfe-fc-rows" style="display:flex; flex-direction:column; gap:12px; margin-bottom:12px;">';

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
                $layout_slug = $row_data['mfe_layout'] ?? ($row_data['layout_type'] ?? '');
                $layout_def = $layout_map[$layout_slug] ?? null;
                $this->render_flexible_row($field, $layout_def, $layout_slug, $row_data, $name . '[' . $index . ']', $index);
            }
        }

        echo '</div>'; // close rows

        // --- Add Layout Buttons Bar ---
        echo '<div class="mfe-fc-controls" style="background:#f8fafc; border:1px dashed #cbd5e1; border-radius:6px; padding:12px; display:flex; align-items:center; flex-wrap:wrap; gap:8px;">';

        if (!empty($layouts)) {
            echo '<span style="font-weight:600; font-size:12px; color:#475569;">Add Layout:</span>';
            foreach ($layouts as $layout) {
                $l_slug = $layout['name'] ?? '';
                $l_label = $layout['label'] ?? ucwords(str_replace('_', ' ', $l_slug));
                if (!$l_slug)
                    continue;
                echo '<button type="button" class="button mfe-fc-add-layout-btn"'
                    . ' data-layout="' . esc_attr($l_slug) . '"'
                    . ' style="display:inline-flex; align-items:center; gap:4px;">'
                    . '<span class="dashicons dashicons-plus-alt2" style="font-size:14px; line-height: normal;width:14px; height:14px;"></span>'
                    . esc_html($l_label)
                    . '</button>';
            }
        } else {
            echo '<span style="font-size:12px; color:#94a3b8; font-style:italic;">No layouts defined. Edit the field group to add layout types.</span>';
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

        echo '<div class="mfe-fc-row" data-layout="' . esc_attr($layout_slug) . '" style="border:1px solid #cbd5e1; border-radius:6px; background:#fff; overflow:hidden;">';
        echo '<div class="mfe-fc-row-header" style="background:#f1f5f9; padding:8px 12px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; cursor:grab;">';
        echo '<div style="display:flex; align-items:center; gap:8px;">';
        echo '<span class="dashicons dashicons-menu" style="font-size:16px; width:16px; height:16px; color:#94a3b8; flex-shrink:0;"></span>';
        echo '<strong style="font-size:13px; color:#334155;">' . esc_html($layout_label) . '</strong>';
        echo '<span style="font-size:11px; color:#94a3b8; font-family:monospace;">' . esc_html($layout_slug) . '</span>';
        echo '</div>';
        echo '<a href="#" class="mfe-fc-remove-row" style="color:#ef4444; text-decoration:none; display:inline-flex; align-items:center;" title="Remove"><span class="dashicons dashicons-trash" style="font-size:16px; width:16px; height:16px;"></span></a>';
        echo '</div>';

        echo '<div class="mfe-fc-row-body" style="padding:12px;">';
        echo '<input type="hidden" name="' . esc_attr($row_name_prefix) . '[mfe_layout]" value="' . esc_attr($layout_slug) . '">';

        if (!empty($sub_fields)) {
            foreach ($sub_fields as $sf) {
                if (!is_array($sf) || empty($sf['name']))
                    continue;
                $sf_val = $row_data[$sf['name']] ?? '';
                $sf_name = $row_name_prefix . '[' . $sf['name'] . ']';
                MFE_FieldManager::render_field($sf, $sf_val, $sf_name);
            }
        } else {
            echo '<p style="color:#94a3b8; font-size:12px; margin:0; font-style:italic;">No sub-fields defined for this layout.</p>';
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
            $layout_slug = $row['mfe_layout'] ?? ($row['layout_type'] ?? 'default');
            $sub_map = $layout_sub_maps[$layout_slug] ?? [];

            $formatted_row = [
                'acf_fc_layout' => $layout_slug,
                'mfe_layout' => $layout_slug,
            ];

            foreach ($row as $k => $v) {
                if ($k === 'mfe_layout' || $k === 'acf_fc_layout')
                    continue;
                $formatted_row[$k] = isset($sub_map[$k]) ? _mfe_format_value($v, $sub_map[$k]) : $v;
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
