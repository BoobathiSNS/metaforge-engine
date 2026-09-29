<?php
if (!defined('ABSPATH')) exit;

class MetaForge_UserField extends MetaForge_Field_Type {

    public function __construct() {
        $this->name     = 'user';
        $this->label    = 'User Selector';
        $this->category = 'relational';
    }

    public function render($field, $value = '', $name = null) {
        $name     = $name ?: "metaforge[{$field['name']}]";
        $multiple = !empty($field['multiple']);
        
        $selected_ids = [];
        if (!empty($value)) {
            $selected_ids = is_array($value) ? $value : explode(',', (string) $value);
            $selected_ids = array_filter(array_map('intval', $selected_ids));
        }

        $user_args = ['number' => 100, 'orderby' => 'display_name', 'order' => 'ASC'];
        if (!empty($field['role_filter'])) {
            $user_args['role'] = sanitize_text_field($field['role_filter']);
        }
        $users = get_users($user_args);

        echo '<div class="mfe-user-field mfe-field" data-type="user">';
        if (!empty($field['label'])) {
            echo '<label class="mfe-field-label" for="' . esc_attr($name) . '">' . esc_html($field['label']) . '</label>';
        }

        $input_name = $multiple ? esc_attr($name) . '[]' : esc_attr($name);
        $multi_attr = $multiple ? ' multiple="multiple"' : '';

        $placeholder = '— Select ' . esc_attr($field['label']) . ' —';
        echo '<select name="' . esc_attr($input_name) . '" class="mfe-select2 mfe-user-select" data-placeholder="' . esc_attr($placeholder) . '"' . $multi_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if (!$multiple) {
            echo '<option value=""></option>';
        }
        foreach ($users as $user) {
            $is_sel = in_array($user->ID, $selected_ids, true);
            $role_display = !empty($user->roles) ? implode(', ', $user->roles) : 'no role';
            echo '<option value="' . esc_attr($user->ID) . '"' . selected($is_sel, true, false) . '>';
            echo esc_html($user->display_name . ' (' . $user->user_email . ' — ' . $role_display . ')');
            echo '</option>';
        }
        echo '</select>';
        echo '</div>';
    }

    public function format_value($value, $post_id, $field) {
        if (empty($value)) return !empty($field['multiple']) ? [] : null;

        $ids = is_array($value) ? $value : explode(',', (string) $value);
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) return !empty($field['multiple']) ? [] : null;

        $return_format = $field['user_return_format'] ?? 'array';

        $users = [];
        foreach ($ids as $uid) {
            $u = get_userdata($uid);
            if (!$u) continue;

            if ($return_format === 'id') {
                $users[] = $u->ID;
            } elseif ($return_format === 'object') {
                $users[] = $u;
            } else {
                // Default: structured array
                $users[] = [
                    'ID'           => $u->ID,
                    'id'           => $u->ID,
                    'user_login'   => $u->user_login,
                    'display_name' => $u->display_name,
                    'user_email'   => $u->user_email,
                    'user_url'     => $u->user_url,
                    'roles'        => $u->roles,
                    'avatar'       => get_avatar_url($u->ID),
                ];
            }
        }

        if (empty($field['multiple'])) {
            return reset($users) ?: null;
        }

        return $users;
    }

    public function sanitize($value, $field) {
        if (is_array($value)) {
            $ids = array_filter(array_map('intval', $value));
            return !empty($field['multiple']) ? $ids : (reset($ids) ?: 0);
        }
        $val = intval($value);
        return !empty($field['multiple']) ? [$val] : $val;
    }
}
