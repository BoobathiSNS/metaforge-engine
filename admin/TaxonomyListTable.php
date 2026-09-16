<?php

if (!defined('ABSPATH')) exit;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class MFE_TaxonomyListTable extends WP_List_Table {

    protected function get_views() {
        $taxs = get_option('mfe_taxonomies', []);
        $count = is_array($taxs) ? count($taxs) : 0;
        return [
            'all' => sprintf(
                '<a href="%s" class="current">%s <span class="count">(%d)</span></a>',
                admin_url('admin.php?page=mfe_taxonomies'),
                __('All', 'metaforge-engine'),
                $count
            )
        ];
    }

    public function get_columns() {
        return [
            'cb'           => '<input type="checkbox" />',
            'title'        => 'Name',
            'slug'         => 'Slug',
            'post_types'   => 'Post Types',
            'hierarchical' => 'Hierarchical',
            'rest_api'     => 'REST API'
        ];
    }

    public function get_bulk_actions() {
        return [
            'bulk-delete' => 'Delete'
        ];
    }

    public function process_bulk_action() {
        if ('bulk-delete' === $this->current_action()) {
            check_admin_referer('mfe_bulk_taxonomies', 'mfe_bulk_taxonomies_nonce');
            if (!current_user_can('manage_metaforge')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
            }
            $delete_slugs = isset($_GET['bulk-delete']) ? array_map('sanitize_key', wp_unslash((array)$_GET['bulk-delete'])) : [];
            if (!empty($delete_slugs)) {
                require_once MFE_PATH . 'admin/TaxonomyManager.php';
                $manager = new MFE_TaxonomyManager();
                foreach ($delete_slugs as $slug) {
                    $manager->delete_taxonomy_completely($slug);
                }
                echo '<div class="mfe-notice-success"><p>Taxonomies deleted.</p></div>';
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
        $edit_url = '?page=mfe_taxonomies&action=edit&slug=' . urlencode($slug);
        
        $actions = [
            'edit'   => '<a href="' . $edit_url . '">Edit</a>',
            'delete' => '<a href="#" style="color:#ef4444;" onclick="mfeDeleteTax(event, \'' . esc_js($slug) . '\')">Delete</a>',
        ];
    
        return '<strong><a href="' . $edit_url . '"><span class="dashicons dashicons-category" style="vertical-align:text-bottom;"></span> ' . esc_html($item['plural_label']) . '</a></strong>'
            . $this->row_actions($actions);
    }
    
    public function column_slug($item) {
        return esc_html($item['slug'] ?? '');
    }

    public function column_post_types($item) {
        $pts = $item['post_types'] ?? [];
        if (empty($pts)) return '<span style="color:#94a3b8;">—</span>';
        $html = '';
        foreach ($pts as $pt) {
            $html .= '<span class="mfe-location-tag">' . esc_html(ucfirst($pt)) . '</span>';
        }
        return $html;
    }

    public function column_hierarchical($item) {
        $yes = !empty($item['hierarchical']);
        $label = $yes ? 'Yes' : 'No';
        $style = $yes
            ? 'background:linear-gradient(135deg,#f0fdf4,#dcfce7);color:#16a34a;border-color:#bbf7d0;'
            : 'background:#f1f5f9;color:#94a3b8;border-color:#e2e8f0;';
        return '<span class="mfe-location-tag" style="' . $style . '">' . $label . '</span>';
    }

    public function column_rest_api($item) {
        $yes = !empty($item['show_in_rest']);
        $label = $yes ? 'Yes' : 'No';
        $style = $yes
            ? 'background:linear-gradient(135deg,#f0fdf4,#dcfce7);color:#16a34a;border-color:#bbf7d0;'
            : 'background:#f1f5f9;color:#94a3b8;border-color:#e2e8f0;';
        return '<span class="mfe-location-tag" style="' . $style . '">' . $label . '</span>';
    }

    public function prepare_items() {
        $this->process_bulk_action();

        $taxs = get_option('mfe_taxonomies', []);
        $data = [];

        foreach ($taxs as $index => $tax) {
            $tax['index'] = $index;
            $data[] = $tax;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table search parameter.
        $search = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';
        if ($search) {
            $data = array_filter($data, function($tax) use ($search) {
                return stripos($tax['plural_label'], $search) !== false || stripos($tax['slug'], $search) !== false;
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

        $per_page = 20;
        $current_page = $this->get_pagenum();
        $total_items = count($data);

        $data = array_slice($data, (($current_page - 1) * $per_page), $per_page);

        $this->items = $data;

        $this->_column_headers = [
            $this->get_columns(),
            [],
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
        echo '<tr id="mfe-tax-row-' . esc_attr($item['slug'] ?? '') . '">';
        $this->single_row_columns($item);
        echo '</tr>';
    }
}
