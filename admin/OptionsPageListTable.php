<?php

if (!defined('ABSPATH')) exit;

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class MFE_OptionsPageListTable extends WP_List_Table {

    protected function get_views() {
        $pages = get_option('mfe_options_pages', []);
        $count = is_array($pages) ? count($pages) : 0;
        return [
            'all' => sprintf(
                '<a href="%s" class="current">%s <span class="count">(%d)</span></a>',
                admin_url('admin.php?page=mfe_options_pages'),
                __('All', 'metaforge-engine'),
                $count
            )
        ];
    }

    public function get_columns() {
        return [
            'cb'     => '<input type="checkbox" />',
            'title'  => 'Title',
            'slug'   => 'Slug / Menu Slug',
            'parent' => 'Parent Menu',
            'fields' => 'Fields',
        ];
    }

    protected function get_primary_column_name() {
        return 'title';
    }

    public function get_bulk_actions() {
        return [
            'bulk-delete' => 'Delete'
        ];
    }

    public function process_bulk_action() {
        if ('bulk-delete' === $this->current_action()) {
            check_admin_referer('mfe_bulk_options_pages', 'mfe_bulk_options_pages_nonce');
            if (!current_user_can('manage_metaforge')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
            }
            $delete_ids = isset($_GET['bulk-delete']) ? array_map('intval', wp_unslash((array)$_GET['bulk-delete'])) : [];
            if (!empty($delete_ids)) {
                $pages = get_option('mfe_options_pages', []);
                foreach ($delete_ids as $id) {
                    unset($pages[$id]);
                }
                update_option('mfe_options_pages', array_values($pages));
                echo '<div class="mfe-notice-success"><p>Options pages deleted.</p></div>';
            }
        }
    }

    public function get_sortable_columns() {
        return [
            'title'  => ['title', false],
            'slug'   => ['slug', false],
            'parent' => ['parent', false],
            'fields' => ['fields_count', false],
        ];
    }

    public function column_default($item, $column_name) {
        return isset($item[$column_name]) ? esc_html($item[$column_name]) : '';
    }

    public function column_cb($item) {
        return sprintf(
            '<input type="checkbox" name="bulk-delete[]" value="%s" />',
            $item['index']
        );
    }

    public function column_title($item) {
        $view_url = admin_url('admin.php?page=mfe_opts_' . $item['slug']);
        $edit_url = admin_url('admin.php?page=mfe_options_pages&action=edit&index=' . $item['index']);
        $delete_url = wp_nonce_url(admin_url('admin.php?page=mfe_options_pages&action=delete&index=' . $item['index']), 'mfe_delete_opts_page');
        
        $actions = [
            'view'   => '<a href="' . esc_url($view_url) . '">View</a>',
            'edit'   => '<a href="' . esc_url($edit_url) . '">Edit</a>',
            'delete' => '<a href="' . esc_url($delete_url) . '" style="color:#ef4444;" onclick="event.preventDefault(); var u = this.href; if (typeof mfeSafeConfirm === \'function\') { mfeSafeConfirm(\'Delete Options Page\', \'Are you sure you want to delete this options page?\', \'Delete\', function() { window.location.href = u; }); } else if (confirm(\'Are you sure you want to delete this options page?\')) { window.location.href = u; }">Delete</a>',
        ];
    
        return sprintf(
            '<div class="mfe-title-row"><div class="mfe-title-content"><strong><a class="row-title" href="%s">%s</a></strong> %s</div></div>',
            esc_url($view_url),
            esc_html($item['title']),
            $this->row_actions($actions)
        );
    }
    
    public function column_slug($item) {
        return '<code style="font-size:11.5px;color:#64748b;">mfe_opts_' . esc_html($item['slug'] ?? '') . '</code>';
    }

    public function column_parent($item) {
        $parent = $item['parent'] ?? 'mfe_options_pages';
        
        $labels = [
            'mfe_options_pages'       => 'Options Pages (Default)',
            'metaforge'               => 'MetaForge',
            'options-general.php'     => 'Settings',
            'themes.php'              => 'Appearance',
            'tools.php'               => 'Tools',
            'plugins.php'             => 'Plugins',
            'edit.php'                => 'Posts',
            'edit.php?post_type=page' => 'Pages',
            'none'                    => 'Top Level Menu',
        ];
        
        $label = $labels[$parent] ?? $parent;
        
        if (strpos($parent, 'mfe_opts_') === 0) {
            $parent_slug = substr($parent, 9);
            $pages = get_option('mfe_options_pages', []);
            foreach ($pages as $p) {
                if (($p['slug'] ?? '') === $parent_slug) {
                    $label = 'Child of ' . ($p['title'] ?? '');
                    break;
                }
            }
        }
        
        return '<span class="mfe-location-tag">' . esc_html($label) . '</span>';
    }

    public function column_fields($item) {
        $count = $item['fields_count'] ?? 0;
        $color = $count > 0 ? '#1d4ed8' : '#94a3b8';
        $bg    = $count > 0 ? 'linear-gradient(135deg,#eff6ff,#dbeafe)' : '#f1f5f9';
        $bdr   = $count > 0 ? '#bfdbfe' : '#e2e8f0';
        return '<span class="mfe-location-tag" style="background:' . $bg . ';color:' . $color . ';border-color:' . $bdr . ';font-size:12px;">'
            . $count . ' field' . ($count !== 1 ? 's' : '') . '</span>';
    }

    public function prepare_items() {
        $this->process_bulk_action();

        $pages = get_option('mfe_options_pages', []);
        $data = [];

        $mgr = null;
        if (class_exists('MFE_OptionsPageManager')) {
            $mgr = new MFE_OptionsPageManager();
        }

        foreach ($pages as $index => $page) {
            $page['index'] = $index;
            $slug = $page['slug'] ?? '';
            $field_count = 0;
            if ($mgr && !empty($slug)) {
                $groups = $mgr->get_groups_for_options_page($slug);
                foreach ($groups as $g) {
                    $field_count += count($g['fields'] ?? []);
                }
            }
            $page['fields_count'] = $field_count;
            $data[] = $page;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table search parameter.
        $search = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';
        if ($search) {
            $data = array_filter($data, function($page) use ($search) {
                return stripos($page['title'], $search) !== false || stripos($page['slug'], $search) !== false;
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

    public function single_row($item) {
        echo '<tr id="mfe-opts-row-' . esc_attr($item['index']) . '">';
        $this->single_row_columns($item);
        echo '</tr>';
    }
}
