<?php

if (!defined('ABSPATH')) exit;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class MetaForge_PostTypeListTable extends WP_List_Table {

    protected function get_views() {
        $cpts = get_option('metaforge_post_types', []);
        $count = is_array($cpts) ? count($cpts) : 0;
        return [
            'all' => sprintf(
                '<a href="%s" class="current">%s <span class="count">(%d)</span></a>',
                admin_url('admin.php?page=metaforge_post_types'),
                __('All', 'metaforge-engine'),
                $count
            )
        ];
    }

    public function get_columns() {
        return [
            'cb'       => '<input type="checkbox" />',
            'title'    => 'Name',
            'slug'     => 'Slug',
            'supports' => 'Supports',
            'rest_api' => 'REST API'
        ];
    }

    public function get_bulk_actions() {
        return [
            'bulk-delete' => 'Delete'
        ];
    }

    public function process_bulk_action() {
        if ('bulk-delete' === $this->current_action()) {
            check_admin_referer('metaforge_bulk_post_types', 'metaforge_bulk_post_types_nonce');
            if (!current_user_can('manage_metaforge')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
            }
            $delete_slugs = isset($_GET['bulk-delete']) ? array_map('sanitize_key', wp_unslash((array)$_GET['bulk-delete'])) : [];
            if (!empty($delete_slugs)) {
                require_once METAFORGE_PATH . 'admin/PostTypeManager.php';
                $manager = new MetaForge_PostTypeManager();
                foreach ($delete_slugs as $slug) {
                    $manager->delete_post_type_completely($slug);
                }
                echo '<div class="mfe-notice-success"><p>Post types deleted.</p></div>';
            }
        }
    }

    public function get_sortable_columns() {
        return [
            'title' => ['plural_label', false],
            'slug'  => ['slug', false]
        ];
    }

    public function column_default($item, $column_name) {
        return isset($item[$column_name]) ? $item[$column_name] : '';
    }

    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="bulk-delete[]" value="%s" />',
            esc_attr($item['slug'] ?? '')
        );
    }

    public function column_title($item) {
        $slug = esc_attr($item['slug'] ?? '');
        $edit_url = '?page=metaforge_post_types&action=edit&slug=' . urlencode($slug);
        $icon = isset($item['menu_icon']) ? esc_attr($item['menu_icon']) : 'dashicons-admin-post';
        
        $actions = [
            'edit'   => '<a href="' . $edit_url . '">Edit</a>',
            'delete' => '<a href="#" class="mfe-action-delete" onclick="mfeDeleteCpt(event, \'' . esc_js($slug) . '\', \'' . wp_create_nonce('metaforge_delete_cpt_nonce') . '\')">Delete</a>',
        ];
    
        return '<strong><a href="' . $edit_url . '"><span class="dashicons ' . $icon . ' mfe-row-icon"></span> ' . esc_html($item['plural_label']) . '</a></strong>'
            . $this->row_actions($actions);
    }
    
    public function column_slug($item) {
        return esc_html($item['slug'] ?? '');
    }

    public function column_supports($item) {
        $supports = $item['supports'] ?? [];
        if (empty($supports)) return '<span class="mfe-dash-empty">—</span>';
        $html = '';
        foreach ($supports as $s) {
            $html .= '<span class="mfe-location-tag mfe-tag-green">' . esc_html($s) . '</span>';
        }
        return $html;
    }

    public function column_rest_api($item) {
        $yes = !empty($item['show_in_rest']);
        $label = $yes ? 'Yes' : 'No';
        $tag_class = $yes ? 'mfe-tag-green' : 'mfe-tag-gray';
        return '<span class="mfe-location-tag ' . $tag_class . '">' . $label . '</span>';
    }

    public function prepare_items() {
        $this->process_bulk_action();

        $cpts = get_option('metaforge_post_types', []);
        $data = [];

        foreach ($cpts as $index => $cpt) {
            $cpt['index'] = $index;
            $data[] = $cpt;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table search parameter.
        $search = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';
        if ($search) {
            $data = array_filter($data, function($cpt) use ($search) {
                return stripos($cpt['plural_label'], $search) !== false || stripos($cpt['slug'], $search) !== false;
            });
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- WP List Table sorting parameters.
        if (isset($_GET['orderby'])) {
            $orderby = sanitize_key(wp_unslash($_GET['orderby']));
            $order = isset($_GET['order']) ? sanitize_key(wp_unslash($_GET['order'])) : 'asc';

            usort($data, function($a, $b) use ($orderby, $order) {
                $valA = isset($a[$orderby]) ? $a[$orderby] : '';
                $valB = isset($b[$orderby]) ? $b[$orderby] : '';
                
                $result = strnatcasecmp(strval($valA), strval($valB));
                return ($order === 'asc') ? $result : -$result;
            });
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $per_page = $this->get_items_per_page('metaforge_post_types_per_page', 20);
        $current_page = $this->get_pagenum();
        $total_items = count($data);

        $data = array_slice($data, (($current_page - 1) * $per_page), $per_page);

        $this->items = $data;

        $this->_column_headers = [
            $this->get_columns(),
            get_hidden_columns($this->screen),
            $this->get_sortable_columns(),
            'title'
        ];

        $this->set_pagination_args([
            'total_items' => $total_items,
            'per_page'    => $per_page,
            'total_pages' => ceil($total_items / $per_page)
        ]);
    }

    // Assigning ID to rows for AJAX deletion
    public function single_row($item) {
        echo '<tr id="mfe-cpt-row-' . esc_attr($item['slug'] ?? '') . '">';
        $this->single_row_columns($item);
        echo '</tr>';
    }
}
