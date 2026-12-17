<?php
if (!defined('ABSPATH')) {
    exit;
}

class MetaForge_Loader
{


    private $field_manager;

    public function __construct()
    {
        $this->field_manager = new MetaForge_FieldManager();
        $this->init_hooks();
    }

    private function init_hooks()
    {
        MetaForge_AdminHeader::init();
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'admin_menu'));
        add_filter('parent_file', array($this, 'filter_parent_file'));
        add_action('add_meta_boxes', array($this, 'register_meta_box'), 10, 2);
        add_action('save_post', array($this, 'save_meta_box'));
        add_action('wp_ajax_metaforge_update_group_order', array($this, 'ajax_update_group_order'));
        add_action('wp_ajax_metaforge_delete_group', array($this, 'ajax_delete_group'));
        add_action('wp_ajax_metaforge_restore_group', array($this, 'ajax_restore_group'));
        add_action('wp_ajax_metaforge_duplicate_group', array($this, 'ajax_duplicate_group'));
        add_filter('set-screen-option', array($this, 'set_screen_option'), 10, 3);
        add_filter('screen_options_show_screen', array($this, 'disable_screen_options'), 10, 2);
        add_filter('upload_mimes', array($this, 'filter_upload_mimes'), 20);
        add_filter('wp_check_filetype_and_ext', array($this, 'verify_upload_filetype_and_ext'), 20, 5);

        // Taxonomy term hooks
        add_action('admin_init', array($this, 'register_taxonomy_hooks'));
        add_action('admin_init', array($this, 'handle_admin_actions'));
        add_action('admin_notices', array($this, 'render_repair_notice'));

        // User profile hooks
        add_action('show_user_profile', array($this, 'render_user_fields'));
        add_action('edit_user_profile', array($this, 'render_user_fields'));
        add_action('personal_options_update', array($this, 'save_user_fields'));
        add_action('edit_user_profile_update', array($this, 'save_user_fields'));

        // Comment hooks
        add_action('add_meta_boxes_comment', array($this, 'register_comment_meta_box'));
        add_action('edit_comment', array($this, 'save_comment_fields'));

        // Revision hooks
        add_action('wp_creating_post_revision', array($this, 'save_revision_meta'), 10, 2);
        add_action('wp_restore_post_revision', array($this, 'restore_revision_meta'), 10, 2);
        add_filter('_wp_post_revision_fields', array($this, 'add_revision_fields_to_diff'));

        // Cache invalidation hooks
        add_action('save_post_metaforge_group', array(__CLASS__, 'clear_cache'));
        add_action(
            'deleted_post',
            function ($post_id) {
                if (get_post_type($post_id) === 'metaforge_group') {
                    self::clear_cache();
                }
            }
        );
        add_action(
            'trashed_post',
            function ($post_id) {
                if (get_post_type($post_id) === 'metaforge_group') {
                    self::clear_cache();
                }
            }
        );
        add_action(
            'untrashed_post',
            function ($post_id) {
                if (get_post_type($post_id) === 'metaforge_group') {
                    self::clear_cache();
                }
            }
        );
    }

    public function init()
    {
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Register the options store post type globally so options can be queried on the front-end
        register_post_type(
            'metaforge_options',
            array(
                'public' => false,
                'show_ui' => false,
                'capability_type' => 'post',
                'capabilities' => array('create_posts' => 'do_not_allow'),
                'map_meta_cap' => true,
                'supports' => array('title'),
            )
        );

        $this->register_dynamic_post_meta();
    }

    /**
     * Dynamically registers custom fields using register_post_meta to make them
     * available to Gutenberg Block Bindings API and REST API.
     */
    private function register_dynamic_post_meta()
    {
        $all_groups = get_transient('metaforge_all_field_groups_cache');
        if (false === $all_groups) {
            $posts = get_posts(
                array(
                    'post_type' => 'metaforge_group',
                    'posts_per_page' => -1,
                    'post_status' => 'publish',
                )
            );
            $all_groups = array();
            foreach ($posts as $post) {
                $config = get_post_meta($post->ID, '_metaforge_group_config', true);
                if (is_array($config)) {
                    $all_groups[] = $config;
                }
            }
            set_transient('metaforge_all_field_groups_cache', $all_groups, HOUR_IN_SECONDS * 24);
        }

        if (empty($all_groups)) {
            return;
        }

        $meta_fields_to_register = array();

        foreach ($all_groups as $config) {
            if (!is_array($config) || empty($config['fields']) || (isset($config['active']) && (int) $config['active'] === 0)) {
                continue;
            }

            $target_post_types = array();
            foreach ($config['location_rules'] ?? array() as $rule_group) {
                foreach ($rule_group as $rule) {
                    $param = $rule['param'] ?? '';
                    $val = $rule['value'] ?? '';
                    if ($param === 'post_type') {
                        if ($val === 'all') {
                            $target_post_types = array_merge($target_post_types, get_post_types(array('public' => true)));
                        } else {
                            $target_post_types[] = $val;
                        }
                    } elseif (in_array($param, array('page_template', 'page_type', 'page_parent', 'page'), true)) {
                        $target_post_types[] = 'page';
                    } elseif (in_array($param, array('post', 'post_format', 'post_category'), true)) {
                        $target_post_types[] = 'post';
                    }
                }
            }
            $target_post_types = array_unique(array_filter($target_post_types));
            if (empty($target_post_types)) {
                $target_post_types = array('post', 'page');
            }

            $this->collect_rest_meta_fields( $config['fields'], $target_post_types, $meta_fields_to_register );
        }

        foreach ( $meta_fields_to_register as $post_type => $fields ) {
            foreach ( $fields as $name => $definition ) {
                if ( empty( $definition['show_in_rest'] ) ) {
                    continue;
                }
                register_post_meta(
                    $post_type,
                    $name,
                    array(
                        'show_in_rest' => true,
                        'single'       => true,
                        'type'         => $definition['type'],
                    )
                );
            }
        }
    }

    /**
     * Collect REST-eligible simple fields and revision filters, recursing into Tab and Accordion containers.
     *
     * @param array $fields                  Field definitions.
     * @param array $target_post_types       Post types this group applies to.
     * @param array $meta_fields_to_register Collected meta definitions keyed by post type and field name.
     * @param bool  $parents_visible         Whether ancestor containers allow REST exposure.
     */
    private function collect_rest_meta_fields( array $fields, array $target_post_types, array &$meta_fields_to_register, $parents_visible = true )
    {
        $allowed_types = array('text', 'email', 'url', 'textarea', 'number', 'color_picker', 'date_time', 'true_false', 'select', 'oembed');

        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }

            $type         = $field['type'] ?? 'text';
            $show_in_rest = $parents_visible && ( ! array_key_exists( 'show_in_rest', $field ) || ! empty( $field['show_in_rest'] ) );

            if ( in_array( $type, array( 'tab', 'accordion' ), true ) ) {
                if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
                    $this->collect_rest_meta_fields( $field['sub_fields'], $target_post_types, $meta_fields_to_register, $show_in_rest );
                }
                continue;
            }

            $name = $field['name'] ?? '';
            if (!$name) {
                continue;
            }

            // Only register simple scalar fields to prevent WordPress from intercepting and breaking complex serialized arrays
            $is_simple = in_array($type, $allowed_types, true);
            if ($type === 'select' && !empty($field['multiple'])) {
                $is_simple = false;
            }

            if ( $is_simple ) {
                $rest_type = 'string';
                if ($type === 'true_false') {
                    $rest_type = 'boolean';
                } elseif ($type === 'number') {
                    $rest_type = 'number';
                }

                foreach ($target_post_types as $post_type) {
                    if ( ! isset( $meta_fields_to_register[ $post_type ][ $name ] ) ) {
                        $meta_fields_to_register[ $post_type ][ $name ] = array(
                            'show_in_rest' => $show_in_rest,
                            'type'         => $rest_type,
                        );
                    } else {
                        // A private duplicate definition must not be re-exposed by another group.
                        $meta_fields_to_register[ $post_type ][ $name ]['show_in_rest'] = $meta_fields_to_register[ $post_type ][ $name ]['show_in_rest'] && $show_in_rest;
                        if ( $meta_fields_to_register[ $post_type ][ $name ]['type'] !== $rest_type ) {
                            $meta_fields_to_register[ $post_type ][ $name ]['show_in_rest'] = false;
                        }
                    }
                }
            }

            add_filter(
                "_wp_post_revision_field_metaforge_field_{$name}",
                function ($value, $field_key, $post, $direction) use ($name) {
                    $post_id = $post->ID;
                    $val = wp_is_post_revision($post_id)
                        ? get_post_meta($post_id, '_metaforge_rev_' . $name, true)
                        : get_post_meta($post_id, $name, true);
                    if (is_array($val)) {
                        return wp_json_encode($val, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
                    }
                    return (string) $val;
                },
                10,
                4
            );
        }
    }

    public function enqueue_admin_assets($hook)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only URL query parameter for admin page asset routing.
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
        $is_builder = (strpos($hook, 'metaforge') !== false)
            || (strpos($hook, 'metaforge_') !== false)
            || (strpos($hook, 'mfe-') !== false)
            || (strpos($page, 'metaforge') !== false)
            || (strpos($page, 'mfe') !== false)
            || in_array(
                $hook,
                array(
                    'toplevel_page_metaforge',
                    'metaforge_page_metaforge_post_types',
                    'metaforge_page_metaforge_taxonomies',
                    'metaforge_page_metaforge_tools',
                    'metaforge_page_metaforge_ai_settings',
                    'metaforge_page_metaforge_post_order',
                    'metaforge_page_metaforge_options_pages',
                    'metaforge_page_metaforge_term_order',
                    'metaforge_page_metaforge_pro_license',
                    'metaforge_page_metaforge_white_label',
                    'admin_page_metaforge_white_label',
                    'admin_page_metaforge_white_label',
                    'admin_page_metaforge_pro_license',
                ),
                true
            );
        $is_options_page = (strpos($hook, 'metaforge_opts_') !== false)
            || (strpos($hook, '_page_metaforge_opts_') !== false)
            || (strpos($page, 'metaforge_opts_') !== false);
        $is_post = in_array($hook, array('post.php', 'post-new.php'), true);
        $is_term = in_array($hook, array('term.php', 'edit-tags.php'), true);
        $is_user = in_array($hook, array('profile.php', 'user-edit.php'), true);
        $is_comment = ($hook === 'comment.php');

        $is_reorder = (strpos($hook, 'metaforge_reorder_') !== false) || (strpos($hook, 'metaforge_term_reorder_') !== false);

        if (!$is_builder && !$is_post && !$is_reorder && !$is_options_page && !$is_term && !$is_user && !$is_comment) {
            return;
        }

        $admin_js_ver = METAFORGE_VERSION . '.' . (file_exists(METAFORGE_PATH . 'assets/js/admin.js') ? filemtime(METAFORGE_PATH . 'assets/js/admin.js') : '1');
        $field_js_ver = METAFORGE_VERSION . '.' . (file_exists(METAFORGE_PATH . 'assets/js/field.js') ? filemtime(METAFORGE_PATH . 'assets/js/field.js') : '1');
        $vendor_ver = '1.15.2.14';
        $admin_css_ver = METAFORGE_VERSION . '.' . (file_exists(METAFORGE_PATH . 'assets/css/admin.css') ? filemtime(METAFORGE_PATH . 'assets/css/admin.css') : '1');
        $field_css_ver = METAFORGE_VERSION . '.' . (file_exists(METAFORGE_PATH . 'assets/css/field.css') ? filemtime(METAFORGE_PATH . 'assets/css/field.css') : '1');

        wp_enqueue_media();

        // Vendor scripts
        wp_register_script('metaforge-sortable-js', METAFORGE_URL . 'assets/js/vendor/sortable.min.js', array(), '1.15.7', true);
        wp_register_script('metaforge-select2-js', METAFORGE_URL . 'assets/js/vendor/select2.min.js', array('jquery'), '4.1.0', true);
        wp_register_style('metaforge-select2-css', METAFORGE_URL . 'assets/css/vendor/select2.min.css', array(), '4.1.0');

        // WP color picker (needed on both screens for color fields)
        wp_enqueue_style('wp-color-picker');
        wp_enqueue_script('wp-color-picker');

        // Register Manager Hooks
        // Register separated scripts
        wp_register_script('metaforge-field-js', METAFORGE_URL . 'assets/js/field.js', array('jquery', 'metaforge-sortable-js', 'metaforge-select2-js', 'wp-color-picker'), $field_js_ver, true);
        wp_localize_script(
            'metaforge-field-js',
            'metaforgeFieldConfig',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('metaforge_dynamic_tax_nonce'),
                'oembedNonce' => wp_create_nonce('metaforge_oembed_nonce'),
            )
        );
        wp_register_script('metaforge-admin-js', METAFORGE_URL . 'assets/js/admin.js', array('jquery', 'jquery-ui-sortable'), $admin_js_ver, true);

        // Enqueue correctly based on screen
        if ($is_builder) {
            wp_enqueue_script('metaforge-admin-js');
            wp_localize_script(
                'metaforge-admin-js',
                'metaforgeAiConfig',
                array(
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce' => wp_create_nonce('metaforge_ai_layout_nonce'),
                    'reorderNonce' => wp_create_nonce('metaforge_reorder_nonce'),
                    'deleteGroupNonce' => wp_create_nonce('metaforge_delete_group_nonce'),
                    'restoreGroupNonce' => wp_create_nonce('metaforge_restore_group_nonce'),
                    'duplicateGroupNonce' => wp_create_nonce('metaforge_duplicate_group_nonce'),
                    'deleteCptNonce' => wp_create_nonce('metaforge_delete_cpt_nonce'),
                    'deleteTaxNonce' => wp_create_nonce('metaforge_delete_tax_nonce'),
                    'cptNonce' => wp_create_nonce('metaforge_cpt_generation_nonce'),
                    'taxNonce' => wp_create_nonce('metaforge_taxonomy_generation_nonce'),
                    'testConnectionNonce' => wp_create_nonce('metaforge_ai_test_connection_nonce'),
                    'isPro' => metaforge_is_pro_active(),
                )
            );
        }

        if ($is_post || $is_options_page || $is_term || $is_user || $is_comment) {
            wp_enqueue_editor();
            wp_enqueue_script('metaforge-field-js');
            wp_enqueue_style('metaforge-select2-css');
            wp_enqueue_script('wplink');
            wp_enqueue_style('editor-buttons');
            add_action('admin_footer', array($this, 'output_link_dialog'));
        }

        // admin.css — builder UI only (field group list + builder form) and options pages
        if ($is_builder || $is_reorder || $is_options_page) {
            wp_enqueue_style('metaforge-admin-css', METAFORGE_URL . 'assets/css/admin.css', array(), $admin_css_ver);
        }

        // field.css — post/page edit meta box and options pages
        if ($is_post || $is_options_page || $is_term || $is_user || $is_comment) {
            wp_enqueue_style('metaforge-field-css', METAFORGE_URL . 'assets/css/field.css', array('metaforge-select2-css'), $field_css_ver);
        }
    }

    public function output_link_dialog()
    {
        if (!class_exists('_WP_Editors', false)) {
            require_once ABSPATH . 'wp-includes/class-wp-editor.php';
        }
        _WP_Editors::wp_link_dialog();
    }

    public function admin_menu()
    {
        global $admin_page_hooks;
        if (isset($admin_page_hooks['metaforge'])) {
            return;
        }

        $wl_settings = get_option('metaforge_pro_white_label_settings', array());
        $brand_name = !empty($wl_settings['brand_name']) ? $wl_settings['brand_name'] : apply_filters('metaforge_admin_plugin_name', 'MetaForge');

        $main_hook = add_menu_page(
            $brand_name,
            $brand_name,
            'manage_metaforge',
            'metaforge',
            array($this, 'admin_page'),
            'dashicons-database'
        );
        add_submenu_page(
            'metaforge',
            'Field Groups',
            'Field Groups',
            'manage_metaforge',
            'metaforge',
            null
        );

        add_action("load-{$main_hook}", array($this, 'load_field_groups_screen'));
    }

    public function set_screen_option($status, $option, $value)
    {
        if (in_array($option, array('metaforge_field_groups_per_page', 'metaforge_post_types_per_page', 'metaforge_taxonomies_per_page', 'metaforge_options_pages_per_page'), true)) {
            return (int) $value;
        }
        return $status;
    }

    public function disable_screen_options($show_screen, $screen)
    {
        if (
            $screen && (
                strpos($screen->id, 'metaforge') !== false ||
                strpos($screen->id, 'mfe') !== false
            )
        ) {
            return false;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if ($page && (strpos($page, 'metaforge') !== false || strpos($page, 'mfe') !== false)) {
            return false;
        }
        return $show_screen;
    }

    public function load_field_groups_screen()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        if ($action !== 'add' && $action !== 'edit') {
            require_once METAFORGE_PATH . 'admin/FieldGroupListTable.php';
            $this->field_group_list_table = new MetaForge_FieldGroupListTable();
            $this->field_group_list_table->process_bulk_action();

            $screen = get_current_screen();
            if ($screen) {
                register_column_headers($screen, $this->field_group_list_table->get_columns());
            }
        }
    }

    public function filter_parent_file($parent_file)
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        if (in_array($page, array('metaforge_post_order', 'metaforge_term_order'), true)) {
            return 'metaforge';
        }
        return $parent_file;
    }

    public function admin_page()
    {
        // S-1: Gate the entire page — no action should be processed without capability.
        if (!current_user_can('manage_metaforge')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI action parameter.
        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
        if ($action === 'add' || $action === 'edit') {
            $this->render_group_form();
            return;
        }
        $this->render_group_list();
    }

    private function render_group_list()
    {
        // If viewing sync status and no sync items remain, redirect back to main list
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : 'all';
        $sync_count = MetaForge_JSONSyncManager::count_pending_sync();
        if ($status === 'sync' && $sync_count === 0) {
            $redirect_args = array();
            // phpcs:disable WordPress.Security.NonceVerification.Recommended
            if (isset($_GET['synced'])) {
                $redirect_args['synced'] = intval(wp_unslash($_GET['synced']));
            }
            if (isset($_GET['sync_deleted'])) {
                $redirect_args['sync_deleted'] = 1;
            }
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
            $target_url = !empty($redirect_args) ? add_query_arg($redirect_args, admin_url('admin.php?page=metaforge')) : admin_url('admin.php?page=metaforge');
            wp_safe_redirect($target_url);
            exit;
        }

        if (isset($this->field_group_list_table)) {
            $list_table = $this->field_group_list_table;
        } else {
            require_once METAFORGE_PATH . 'admin/FieldGroupListTable.php';
            $list_table = new MetaForge_FieldGroupListTable();
        }
        $list_table->prepare_items();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $search_val = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';
        wp_cache_delete('metaforge_group', 'counts');
        $counts = wp_count_posts('metaforge_group');
        $total_groups = (int) ($counts->publish ?? 0) + (int) ($counts->draft ?? 0);
        $total_trash = (int) ($counts->trash ?? 0);
        $is_empty = ($total_groups === 0 && $total_trash === 0 && $sync_count === 0 && empty($search_val));
        ?>
        <div class="wrap mfe-wrap">
            <?php MetaForge_AdminHeader::render_top_bar('field_groups'); ?>

            <?php
            ob_start();
            ?>
            <form method="get" class="mfe-search-form">
                <input type="hidden" name="page" value="metaforge">
                <div class="mfe-search-wrap">
                    <span class="mfe-search-icon"><span class="dashicons dashicons-search"></span></span>
                    <input type="search" name="s" value="<?php echo esc_attr($search_val); ?>"
                        placeholder="Search field groups...">
                    <button type="submit">Search</button>
                </div>
            </form>
            <?php
            $search_html = ob_get_clean();

            MetaForge_AdminHeader::render_sub_header('Field groups', admin_url('admin.php?page=metaforge&action=add'), $search_html);
            ?>

            <?php
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
            if (isset($_GET['trashed'])):
                $trashed_count = intval(wp_unslash($_GET['trashed']));
                // phpcs:enable WordPress.Security.NonceVerification.Recommended
                ?>
                <div class="mfe-notice-success">
                    <span class="dashicons dashicons-trash mfe-notice-icon"></span>
                    <p>
                        <?php
                        /* translators: %d: Number of field groups moved to trash. */
                        echo esc_html(sprintf(_n('%d field group moved to trash.', '%d field groups moved to trash.', $trashed_count, 'metaforge-engine'), $trashed_count));
                        ?>
                    </p>
                    <button type="button" class="mfe-notice-close"
                        aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
                </div>
            <?php endif; ?>
            <?php
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
            if (isset($_GET['restored'])):
                $restored_count = intval(wp_unslash($_GET['restored']));
                $conflict_title = isset($_GET['conflict']) ? sanitize_text_field(wp_unslash($_GET['conflict'])) : '';
                $conflicts_num = isset($_GET['conflicts']) ? intval(wp_unslash($_GET['conflicts'])) : 0;
                // phpcs:enable WordPress.Security.NonceVerification.Recommended
                ?>
                <div class="mfe-notice-success">
                    <span class="dashicons dashicons-yes mfe-notice-icon"></span>
                    <p>
                        <?php
                        /* translators: %d: Number of field groups restored to draft. */
                        echo esc_html(sprintf(_n('%d field group restored to Draft. You can now edit and save the layout to publish and make it visible.', '%d field groups restored to Draft. You can now edit and save the layouts to publish and make them visible.', $restored_count, 'metaforge-engine'), $restored_count));
                        if ($conflict_title) {
                            /* translators: %s: Adjusted field group title. */
                            echo '<br><em>' . esc_html(sprintf(__('Note: Name was adjusted to "%s" to prevent duplicate collision with an existing active layout.', 'metaforge-engine'), $conflict_title)) . '</em>';
                        } elseif ($conflicts_num > 0) {
                            /* translators: %d: Number of field groups with adjusted titles. */
                            echo '<br><em>' . esc_html(sprintf(_n('Note: %d layout had its name adjusted to prevent duplicate collision.', 'Note: %d layouts had their names adjusted to prevent duplicate collision.', $conflicts_num, 'metaforge-engine'), $conflicts_num)) . '</em>';
                        }
                        ?>
                    </p>
                    <button type="button" class="mfe-notice-close"
                        aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
                </div>
            <?php endif; ?>
            <?php
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
            if (isset($_GET['deleted_permanently'])):
                $deleted_perm_count = intval(wp_unslash($_GET['deleted_permanently']));
                // phpcs:enable WordPress.Security.NonceVerification.Recommended
                ?>
                <div class="mfe-notice-success">
                    <span class="dashicons dashicons-yes mfe-notice-icon"></span>
                    <p>
                        <?php
                        /* translators: %d: Number of field groups permanently deleted. */
                        echo esc_html(sprintf(_n('%d field group permanently deleted.', '%d field groups permanently deleted.', $deleted_perm_count, 'metaforge-engine'), $deleted_perm_count));
                        ?>
                    </p>
                    <button type="button" class="mfe-notice-close"
                        aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
                </div>
            <?php endif; ?>
            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
            if (isset($_GET['trash_emptied'])):
                ?>
                <div class="mfe-notice-success">
                    <span class="dashicons dashicons-yes mfe-notice-icon"></span>
                    <p><?php esc_html_e('Trash emptied.', 'metaforge-engine'); ?></p>
                    <button type="button" class="mfe-notice-close"
                        aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
                </div>
            <?php endif; ?>
            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
            if (isset($_GET['deleted']) && sanitize_text_field(wp_unslash($_GET['deleted'])) === 'true'):
                ?>
                <div class="mfe-notice-success">
                    <span class="dashicons dashicons-yes mfe-notice-icon"></span>
                    <p><?php esc_html_e('Field group deleted.', 'metaforge-engine'); ?></p>
                    <button type="button" class="mfe-notice-close"
                        aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
                </div>
            <?php endif; ?>
            <?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
            if (isset($_GET['duplicated']) && sanitize_text_field(wp_unslash($_GET['duplicated'])) === 'true'):
                ?>
                <div class="mfe-notice-success">
                    <span class="dashicons dashicons-yes mfe-notice-icon"></span>
                    <p><?php esc_html_e('Field group duplicated.', 'metaforge-engine'); ?></p>
                    <button type="button" class="mfe-notice-close"
                        aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
                </div>
                <?php
            endif;
            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
            if (isset($_GET['synced']) && intval(wp_unslash($_GET['synced'])) > 0):
                $synced_num = intval(wp_unslash($_GET['synced']));
                ?>
                <div class="mfe-notice-success">
                    <span class="dashicons dashicons-yes mfe-notice-icon"></span>
                    <p>
                        <?php
                        /* translators: %d: Number of field groups synchronized. */
                        echo esc_html(sprintf(_n('%d field group synchronized.', '%d field groups synchronized.', $synced_num, 'metaforge-engine'), $synced_num));
                        ?>
                    </p>
                    <button type="button" class="mfe-notice-close"
                        aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['sync_deleted'])): ?>
                <div class="mfe-notice-success">
                    <span class="dashicons dashicons-yes mfe-notice-icon"></span>
                    <p><?php esc_html_e('JSON sync file deleted.', 'metaforge-engine'); ?></p>
                    <button type="button" class="mfe-notice-close"
                        aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
                </div>
                <?php
            endif;
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
            ?>

            <?php if ($is_empty): ?>
                <?php MetaForge_AdminHeader::render_empty_state('field_groups', admin_url('admin.php?page=metaforge&action=add')); ?>
            <?php else: ?>
                <form method="get" class="mfe-list-form">
                    <input type="hidden" name="page" value="metaforge">
                    <?php wp_nonce_field('metaforge_bulk_field_groups', 'metaforge_bulk_field_groups_nonce'); ?>
                    <?php $list_table->views(); ?>
                    <?php $list_table->display(); ?>
                </form>
            <?php endif; ?>

            <?php MetaForge_AdminHeader::render_footer(); ?>
        </div>
        <?php
    }


    // ── Allowed field types whitelist ─────────────────────────────────────────
    private static $allowed_field_types = array(
        'text',
        'email',
        'url',
        'textarea',
        'number',
        'image',
        'file',
        'wysiwyg',
        'select',
        'checkbox',
        'radio',
        'true_false',
        'link',
        'post_type_selector',
        'taxonomy',
        'group',
        'repeater',
        'color_picker',
        'date_time',
        'oembed',
        'relationship',
        'gallery',
        'user',
        'flexible_content',
        'tab',
        'accordion',
        'icon_picker',
        'code_editor',
        'range',
        'button',
    );

    // ── Sanitise incoming field builder data ──────────────────────────────────
    // $depth tracks nesting level — max 8 to prevent infinite recursion attacks.

    public static function sanitize_builder_field($raw_field, $depth = 0)
    {
        // ── Phase 3: Depth Guard ─────────────────────────────────────────────────
        if ($depth > 8) {
            // Return null (not false) so upstream array_filter can cleanly remove it
            // without corrupting the parent structure
            return null;
        }

        if (!is_array($raw_field) || empty($raw_field['name'])) {
            return null;
        }

        // ── Phase 2: Schema-Level Type Whitelisting ───────────────────────────
        $raw_type = sanitize_text_field($raw_field['type'] ?? 'text');
        // Prevent accidental downgrade to 'text' if field contains sub-fields or layouts
        if ($raw_type === 'text') {
            if (!empty($raw_field['sub_fields'])) {
                $raw_type = 'repeater';
            } elseif (!empty($raw_field['layouts'])) {
                $raw_type = 'flexible_content';
            }
        }
        $allowed = apply_filters('metaforge/allowed_field_types', self::$allowed_field_types);
        if (!in_array($raw_type, $allowed, true)) {
            // Log the invalid attempt for forensic visibility
            MetaForge_Logger::log(
                'invalid_field_type',
                array(
                    'rejected_type' => $raw_type,
                    'field_name' => $raw_field['name'] ?? 'unknown',
                )
            );
            $raw_type = 'text'; // Gracefully fall back — never crash on bad type
        }

        $options = array();
        $raw_options_string = '';
        if (!empty($raw_field['options'])) {
            if (is_array($raw_field['options'])) {
                $opt_lines = array();
                foreach ($raw_field['options'] as $k => $v) {
                    if (is_array($v)) {
                        $key = isset($v['key']) ? trim((string) $v['key']) : (isset($v['value']) ? trim((string) $v['value']) : trim((string) $k));
                        $val = isset($v['value']) ? trim((string) $v['value']) : (isset($v['label']) ? trim((string) $v['label']) : (string) $key);
                    } else {
                        $key = is_int($k) ? strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim((string) $v))) : trim((string) $k);
                        $key = trim($key, '_');
                        $val = trim((string) $v);
                    }
                    if ($key === $val || (strpos($val, '_') !== false && strpos($val, ' ') === false)) {
                        $val = ucwords(str_replace('_', ' ', $val));
                    }
                    $options[$key] = $val;
                    $opt_lines[] = $key . ' : ' . $val;
                }
                $raw_options_string = implode("\n", $opt_lines);
            } else {
                $raw_options_string = is_string($raw_field['options']) ? sanitize_textarea_field(wp_unslash($raw_field['options'])) : '';
                foreach (explode("\n", $raw_options_string) as $line) {
                    $line = trim($line);
                    if (empty($line)) {
                        continue;
                    }
                    $parts = explode(':', $line, 2);
                    if (count($parts) === 2) {
                        $key = trim($parts[0]);
                        $val = trim($parts[1]);
                        if ($key === $val || (strpos($val, '_') !== false && strpos($val, ' ') === false)) {
                            $val = ucwords(str_replace('_', ' ', $val));
                        }
                        $options[$key] = $val;
                    } else {
                        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', trim($line)));
                        $slug = trim($slug, '_');
                        $label = trim($line);
                        if ($label === $slug || (strpos($label, '_') !== false && strpos($label, ' ') === false)) {
                            $label = ucwords(str_replace('_', ' ', $label));
                        }
                        $options[$slug] = $label;
                    }
                }
            }
        }

        $sub_fields = array();
        if (!empty($raw_field['sub_fields']) && is_array($raw_field['sub_fields'])) {
            // Cap sub_fields per level to 200 — prevents horizontal memory bombs
            $raw_sub = array_slice($raw_field['sub_fields'], 0, 200);
            foreach ($raw_sub as $sub) {
                // Pass incremented depth to sub-fields
                $s = self::sanitize_builder_field($sub, $depth + 1);
                if ($s !== null) { // Use null-check instead of truthy
                    $sub_fields[] = $s;
                }
            }
        }

        // ── Flexible Content Layouts ──────────────────────────────────────────────
        $layouts = array();
        if (!empty($raw_field['layouts']) && is_array($raw_field['layouts'])) {
            $raw_layouts = array_slice($raw_field['layouts'], 0, 50);
            foreach ($raw_layouts as $li => $layout) {
                if (!is_array($layout)) {
                    continue;
                }
                $raw_label = sanitize_text_field(wp_unslash($layout['label'] ?? ''));
                $raw_name = !empty($layout['name']) ? sanitize_key($layout['name']) : sanitize_key($raw_label);

                if (empty($raw_name)) {
                    $raw_name = 'layout_' . ($li + 1);
                    $raw_label = !empty($raw_label) ? $raw_label : 'Layout ' . ($li + 1);
                } elseif (empty($raw_label)) {
                    $raw_label = ucwords(str_replace('_', ' ', $raw_name));
                }

                $layout_sub_fields = array();
                if (!empty($layout['sub_fields']) && is_array($layout['sub_fields'])) {
                    $raw_layout_sub = array_slice($layout['sub_fields'], 0, 100);
                    foreach ($raw_layout_sub as $lsf) {
                        $ls = self::sanitize_builder_field($lsf, $depth + 1);
                        if ($ls !== null) {
                            $layout_sub_fields[] = $ls;
                        }
                    }
                }
                $layouts[] = array(
                    'name' => $raw_name,
                    'label' => $raw_label,
                    'sub_fields' => $layout_sub_fields,
                );
            }
        }

        $conditional_logic = isset($raw_field['conditional_logic']) ? intval($raw_field['conditional_logic']) : 0;
        $conditions = array();
        if ($conditional_logic && !empty($raw_field['conditions']) && is_array($raw_field['conditions'])) {
            foreach ($raw_field['conditions'] as $rule) {
                if (!is_array($rule) || empty($rule['field'])) {
                    continue;
                }
                $conditions[] = array(
                    'field' => sanitize_key($rule['field']),
                    'operator' => sanitize_text_field($rule['operator'] ?? '=='),
                    'value' => sanitize_text_field(wp_unslash($rule['value'] ?? '')),
                );
            }
        }

        $user_return_format = sanitize_key($raw_field['user_return_format'] ?? 'array');
        if (!in_array($user_return_format, array('array', 'object', 'id'), true)) {
            $user_return_format = 'array';
        }

        return array(
            'name' => sanitize_key($raw_field['name']),
            'label' => sanitize_text_field(wp_unslash($raw_field['label'] ?? '')),
            'type' => $raw_type, // already validated above
            'options' => $options,
            'options_raw' => sanitize_textarea_field($raw_options_string),
            'sub_fields' => $sub_fields,
            'layouts' => $layouts,
            'conditional_logic' => $conditional_logic,
            'conditions' => $conditions,
            'layout' => sanitize_text_field($raw_field['layout'] ?? 'vertical'),
            'width' => sanitize_text_field($raw_field['width'] ?? '100'),
            'rows' => isset($raw_field['rows']) ? sanitize_text_field($raw_field['rows']) : '4',
            'new_lines' => isset($raw_field['new_lines']) ? sanitize_text_field($raw_field['new_lines']) : 'br',
            'required' => !empty($raw_field['required']) ? 1 : 0,
            'sub_layout' => sanitize_text_field($raw_field['sub_layout'] ?? 'block'),
            'image_return_format' => sanitize_text_field($raw_field['image_return_format'] ?? 'array'),
            'user_return_format' => $user_return_format,
            'role_filter' => sanitize_text_field($raw_field['role_filter'] ?? ''),
            'multiple' => !empty($raw_field['multiple']) ? 1 : 0,
            'dynamic_source' => sanitize_key($raw_field['dynamic_source'] ?? ''),
            'taxonomy_slug' => sanitize_key($raw_field['taxonomy_slug'] ?? ''),
            'appearance' => sanitize_key($raw_field['appearance'] ?? 'select'),
            'allow_empty' => (!empty($raw_field['allow_empty']) || !empty($raw_field['sub_allow_empty'])) ? 1 : 0,
            'endpoint' => !empty($raw_field['endpoint']) ? 1 : 0,
            'unit' => isset($raw_field['unit']) ? sanitize_text_field($raw_field['unit']) : 'px',
            'min' => isset($raw_field['min']) ? sanitize_text_field($raw_field['min']) : '',
            'max' => isset($raw_field['max']) ? sanitize_text_field($raw_field['max']) : '',
            'step' => isset($raw_field['step']) ? sanitize_text_field($raw_field['step']) : '',
            'placeholder' => isset($raw_field['placeholder']) ? sanitize_text_field(wp_unslash($raw_field['placeholder'])) : '',
            'default_value' => isset($raw_field['default_value']) ? sanitize_text_field(wp_unslash($raw_field['default_value'])) : '',
            // Missing means a legacy schema and preserves its previous REST behavior.
            // New builder fields submit an explicit 0 until an administrator opts in.
            'show_in_rest' => array_key_exists( 'show_in_rest', $raw_field ) ? ( ! empty( $raw_field['show_in_rest'] ) ? 1 : 0 ) : 1,
        );
    }

    public static function sanitize_group_config($group)
    {
        if (!is_array($group)) {
            return null;
        }

        $sanitized_fields = array();
        if (!empty($group['fields']) && is_array($group['fields'])) {
            foreach ($group['fields'] as $field) {
                $sf = self::sanitize_builder_field($field, 0);
                if ($sf !== null) {
                    $sanitized_fields[] = $sf;
                }
            }
        }

        $sanitized_rules = array();
        if (!empty($group['location_rules']) && is_array($group['location_rules'])) {
            foreach ($group['location_rules'] as $rule_group) {
                if (!is_array($rule_group)) {
                    continue;
                }
                $sanitized_rule_group = array();
                foreach ($rule_group as $rule) {
                    if (!is_array($rule)) {
                        continue;
                    }
                    $sanitized_rule_group[] = array(
                        'param' => sanitize_key($rule['param'] ?? ''),
                        'operator' => sanitize_text_field($rule['operator'] ?? '=='),
                        'value' => sanitize_text_field(wp_unslash($rule['value'] ?? '')),
                    );
                }
                if (!empty($sanitized_rule_group)) {
                    $sanitized_rules[] = $sanitized_rule_group;
                }
            }
        }

        return array(
            'group_name' => sanitize_text_field($group['group_name'] ?? ''),
            'post_type' => sanitize_text_field($group['post_type'] ?? 'post'),
            'location_rules' => $sanitized_rules,
            'fields' => $sanitized_fields,
            'style' => self::normalize_group_style($group['style'] ?? 'default'),
            'position' => self::normalize_group_position($group['position'] ?? 'normal'),
            'active' => isset($group['active']) ? (!empty($group['active']) ? 1 : 0) : 1,
            'schema_version' => isset($group['schema_version']) ? intval($group['schema_version']) : 1,
            'register_as_block' => !empty($group['register_as_block']) ? 1 : 0,
            'block_title' => !empty($group['block_title']) ? sanitize_text_field($group['block_title']) : sanitize_text_field($group['group_name'] ?? 'Block'),
            'block_slug' => !empty($group['block_slug']) ? sanitize_title($group['block_slug']) : sanitize_title($group['group_name'] ?? 'block'),
            'block_category' => sanitize_text_field($group['block_category'] ?? 'common'),
            'block_icon' => sanitize_text_field($group['block_icon'] ?? 'admin-generic'),
            'group_key' => sanitize_key($group['group_key'] ?? ''),
        );
    }

    public static function sanitize_post_type_config($cpt)
    {
        if (!is_array($cpt)) {
            return null;
        }
        return array(
            'plural_label' => sanitize_text_field($cpt['plural_label'] ?? ''),
            'singular_label' => sanitize_text_field($cpt['singular_label'] ?? ''),
            'slug' => sanitize_key($cpt['slug'] ?? ''),
            'menu_icon' => sanitize_text_field($cpt['menu_icon'] ?? 'dashicons-admin-post'),
            'public' => !empty($cpt['public']) ? 1 : 0,
            'has_archive' => !empty($cpt['has_archive']) ? 1 : 0,
            'show_in_rest' => !empty($cpt['show_in_rest']) ? 1 : 0,
            'supports' => isset($cpt['supports']) && is_array($cpt['supports']) ? array_map('sanitize_text_field', $cpt['supports']) : array(),
        );
    }

    public static function sanitize_taxonomy_config($tax)
    {
        if (!is_array($tax)) {
            return null;
        }
        return array(
            'plural_label' => sanitize_text_field($tax['plural_label'] ?? ''),
            'singular_label' => sanitize_text_field($tax['singular_label'] ?? ''),
            'slug' => sanitize_key($tax['slug'] ?? ''),
            'hierarchical' => !empty($tax['hierarchical']) ? 1 : 0,
            'public' => !empty($tax['public']) ? 1 : 0,
            'show_in_rest' => !empty($tax['show_in_rest']) ? 1 : 0,
            'show_admin_column' => !empty($tax['show_admin_column']) ? 1 : 0,
            'post_types' => isset($tax['post_types']) && is_array($tax['post_types']) ? array_map('sanitize_text_field', $tax['post_types']) : array(),
        );
    }

    public static function sanitize_options_page_config($opt)
    {
        if (!is_array($opt)) {
            return null;
        }
        $parent = sanitize_text_field($opt['parent'] ?? 'metaforge_options_pages');
        if ($parent === 'mfe_options_pages' || empty($parent)) {
            $parent = 'metaforge_options_pages';
        }
        return array(
            'title' => sanitize_text_field($opt['title'] ?? ''),
            'slug' => sanitize_key($opt['slug'] ?? ''),
            'parent' => $parent,
        );
    }

    public static function clear_cache()
    {
        delete_transient('metaforge_all_field_groups_cache');
        delete_transient('metaforge_field_flat_map');
        wp_cache_delete('metaforge_group', 'counts');
        do_action('metaforge/clear_cache');
    }

    // ── Field group form (Add / Edit) ─────────────────────────────────────────

    public function handle_admin_actions()
    {
        // Only run for users with management capability
        if (!is_admin() || !current_user_can('manage_metaforge')) {
            return;
        }

        // Handle Repairing Broken Images
        if (isset($_GET['metaforge_repair_images']) && sanitize_text_field(wp_unslash($_GET['metaforge_repair_images'])) === '1') {
            check_admin_referer('metaforge_repair_images');
            $repaired = $this->repair_broken_images();
            wp_safe_redirect(admin_url('admin.php?page=metaforge&metaforge_repaired=' . $repaired));
            exit;
        }

        // Handle Single Group Sync
        if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'metaforge' && isset($_GET['action']) && sanitize_key(wp_unslash($_GET['action'])) === 'sync_one') {
            check_admin_referer('metaforge_sync_one', '_wpnonce');
            $key = isset($_GET['key']) ? sanitize_key(wp_unslash($_GET['key'])) : '';
            if ($key) {
                $count = MetaForge_JSONSyncManager::sync_groups(array($key));
                $remaining = MetaForge_JSONSyncManager::count_pending_sync();
                $redirect_url = ($remaining > 0)
                    ? admin_url('admin.php?page=metaforge&status=sync&synced=' . $count)
                    : admin_url('admin.php?page=metaforge&synced=' . $count);
                wp_safe_redirect($redirect_url);
                exit;
            }
        }

        // Handle Single Group Sync File Deletion
        if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'metaforge' && isset($_GET['action']) && sanitize_key(wp_unslash($_GET['action'])) === 'delete_sync_file') {
            check_admin_referer('metaforge_delete_sync_file', '_wpnonce');
            if (!current_user_can('manage_metaforge')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
            }
            $key = isset($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';
            if ($key) {
                MetaForge_JSONSyncManager::delete_sync_file_by_key($key);
            }
            $remaining = MetaForge_JSONSyncManager::count_pending_sync();
            $redirect_url = ($remaining > 0)
                ? admin_url('admin.php?page=metaforge&status=sync&sync_deleted=1')
                : admin_url('admin.php?page=metaforge&sync_deleted=1');
            wp_safe_redirect($redirect_url);
            exit;
        }

        // 1. Handle Field Group Moving to Trash
        if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'metaforge' && isset($_GET['action']) && sanitize_key(wp_unslash($_GET['action'])) === 'trash') {
            $index = isset($_GET['index']) ? absint(wp_unslash($_GET['index'])) : 0;
            check_admin_referer('metaforge_trash_group_' . $index);
            if (!current_user_can('manage_metaforge')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
            }
            if ($index > 0 && get_post_type($index) === 'metaforge_group') {
                MetaForge_JSONSyncManager::delete_group($index);
                wp_trash_post($index);
                self::clear_cache();
            }
            wp_safe_redirect(admin_url('admin.php?page=metaforge&trashed=1'));
            exit;
        }

        // 1b. Handle Field Group Restore
        if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'metaforge' && isset($_GET['action']) && sanitize_key(wp_unslash($_GET['action'])) === 'restore') {
            $index = isset($_GET['index']) ? absint(wp_unslash($_GET['index'])) : 0;
            check_admin_referer('metaforge_restore_group_' . $index);
            if (!current_user_can('manage_metaforge')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
            }
            if ($index > 0 && get_post_type($index) === 'metaforge_group') {
                $res = self::restore_group($index);
                $redirect_url = admin_url('admin.php?page=metaforge&status=trash&restored=1');
                if (!empty($res['title_changed'])) {
                    $redirect_url = add_query_arg('conflict', rawurlencode($res['new_title']), $redirect_url);
                }
                wp_safe_redirect($redirect_url);
                exit;
            }
            wp_safe_redirect(admin_url('admin.php?page=metaforge&status=trash'));
            exit;
        }

        // 1c. Handle Field Group Permanent Deletion
        if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'metaforge' && isset($_GET['action']) && sanitize_key(wp_unslash($_GET['action'])) === 'delete_permanently') {
            $index = isset($_GET['index']) ? absint(wp_unslash($_GET['index'])) : 0;
            check_admin_referer('metaforge_delete_permanently_group_' . $index);
            if (!current_user_can('manage_metaforge')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
            }
            if ($index > 0 && get_post_type($index) === 'metaforge_group') {
                MetaForge_JSONSyncManager::delete_group($index);
                wp_delete_post($index, true);
                self::clear_cache();
            }
            wp_safe_redirect(admin_url('admin.php?page=metaforge&status=trash&deleted_permanently=1'));
            exit;
        }

        // 1d. Handle Empty Trash for Field Groups
        if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'metaforge' && isset($_GET['action']) && sanitize_key(wp_unslash($_GET['action'])) === 'empty_trash') {
            check_admin_referer('metaforge_empty_trash_groups');
            if (!current_user_can('manage_metaforge')) {
                wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
            }
            $trashed_posts = get_posts(
                array(
                    'post_type' => 'metaforge_group',
                    'post_status' => 'trash',
                    'posts_per_page' => -1,
                    'fields' => 'ids',
                )
            );
            if (!empty($trashed_posts)) {
                foreach ($trashed_posts as $tid) {
                    MetaForge_JSONSyncManager::delete_group(intval($tid));
                    wp_delete_post(intval($tid), true);
                }
                self::clear_cache();
            }
            wp_safe_redirect(admin_url('admin.php?page=metaforge&trash_emptied=1'));
            exit;
        }

        // 1e. Handle Field Group Deletion (Legacy / Fallback)
        if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'metaforge' && isset($_GET['action']) && sanitize_key(wp_unslash($_GET['action'])) === 'delete') {
            check_admin_referer('metaforge_delete_group_get', '_wpnonce');
            $index = isset($_GET['index']) ? absint(wp_unslash($_GET['index'])) : 0;
            if ($index > 0) {
                $post = get_post($index);
                if ($post && $post->post_type === 'metaforge_group' && $post->post_status === 'trash') {
                    MetaForge_JSONSyncManager::delete_group($index);
                    wp_delete_post($index, true);
                    self::clear_cache();
                    wp_safe_redirect(admin_url('admin.php?page=metaforge&status=trash&deleted_permanently=1'));
                    exit;
                } elseif ($post && $post->post_type === 'metaforge_group') {
                    MetaForge_JSONSyncManager::delete_group($index);
                    wp_trash_post($index);
                    self::clear_cache();
                    wp_safe_redirect(admin_url('admin.php?page=metaforge&trashed=1'));
                    exit;
                }
            }
            wp_safe_redirect(admin_url('admin.php?page=metaforge'));
            exit;
        }

        // 1b. Handle Field Group Duplication
        if (isset($_GET['page']) && sanitize_key(wp_unslash($_GET['page'])) === 'metaforge' && isset($_GET['action']) && sanitize_key(wp_unslash($_GET['action'])) === 'duplicate') {
            check_admin_referer('metaforge_duplicate_group', '_wpnonce');
            $index = isset($_GET['index']) ? absint(wp_unslash($_GET['index'])) : 0;
            if ($index > 0) {
                $post = get_post($index);
                if ($post && $post->post_type === 'metaforge_group') {
                    $config = get_post_meta($index, '_metaforge_group_config', true);
                    if (is_array($config)) {
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified above via check_admin_referer.
                        $requested_name = isset($_GET['new_name']) ? sanitize_text_field(wp_unslash($_GET['new_name'])) : '';
                        $new_name = !empty($requested_name) ? $requested_name : (($config['group_name'] ?? $post->post_title) . ' (Copy)');
                        $config['group_name'] = $new_name;
                        $config['group_key'] = 'group_' . substr(md5($new_name . time()), 0, 12);

                        $new_post_id = wp_insert_post(
                            array(
                                'post_title' => $new_name,
                                'post_type' => 'metaforge_group',
                                'post_status' => 'publish',
                                'menu_order' => $post->menu_order + 1,
                            )
                        );

                        if ($new_post_id && !is_wp_error($new_post_id)) {
                            MetaForge_JSONSyncManager::save_group($new_post_id, $config);
                            self::clear_cache();
                            wp_safe_redirect(admin_url('admin.php?page=metaforge&duplicated=true'));
                            exit;
                        }
                    }
                }
            }
            wp_safe_redirect(admin_url('admin.php?page=metaforge'));
            exit;
        }

        // 2. Handle Field Group Saving
        if (isset($_POST['metaforge_save_fields'])) {
            check_admin_referer('metaforge_save_group', 'metaforge_save_group_nonce');

            $post_id = isset($_GET['index']) ? absint(wp_unslash($_GET['index'])) : null;

            $from_group_json = false;
            // Check for JSON-based payload first (to bypass max_input_vars limits)
            if (!empty($_POST['metaforge_group_json'])) {
                $raw_json = sanitize_textarea_field(wp_unslash($_POST['metaforge_group_json']));
                $json_data = json_decode($raw_json, true, 64);
                if (is_array($json_data)) {
                    $_POST = array_merge($_POST, map_deep($json_data, 'sanitize_textarea_field'));
                    $from_group_json = true;
                }
            }

            $validation_error = null;

            $group_name = sanitize_text_field(wp_unslash($_POST['group_name'] ?? ''));
            if (empty($group_name)) {
                $validation_error = '⚠️ Field group name cannot be empty.';
            } else {
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Duplicate field group title lookup query.
                $duplicate_id = $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'metaforge_group' AND post_title = %s AND post_status = 'publish' AND ID != %d",
                        $group_name,
                        $post_id ?: 0
                    )
                );
                if ($duplicate_id) {
                    $validation_error = '⚠️ A field group with this name already exists. Please use a unique name to prevent conflicts.';
                }
            }

            // phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Field and location rule arrays unslashed and sanitized item-by-item below.
            $raw_fields_input = (!empty($_POST['fields']) && is_array($_POST['fields']))
                ? ($from_group_json ? $_POST['fields'] : wp_unslash($_POST['fields'])) : array();

            if (count($raw_fields_input) > 500) {
                $validation_error = '⚠️ Too many fields: maximum 500 top-level fields are allowed per group.';
            }

            $fields = array();
            if (!$validation_error && !empty($raw_fields_input)) {
                foreach ($raw_fields_input as $field) {
                    $sf = $this->sanitize_builder_field($field);
                    if ($sf !== null) {
                        $fields[] = $sf;
                    }
                }
            }
            $location_rules = array();
            if (!empty($_POST['location_rules']) && is_array($_POST['location_rules'])) {
                $raw_rules = $from_group_json ? $_POST['location_rules'] : wp_unslash($_POST['location_rules']);
                foreach ($raw_rules as $rule_group) {
                    if (is_array($rule_group)) {
                        $sanitized_group = array();
                        foreach ($rule_group as $rule) {
                            $sanitized_group[] = array(
                                'param' => sanitize_text_field($rule['param'] ?? ''),
                                'operator' => sanitize_text_field($rule['operator'] ?? ''),
                                'value' => sanitize_text_field($rule['value'] ?? ''),
                            );
                        }
                        if (!empty($sanitized_group)) {
                            $location_rules[] = $sanitized_group;
                        }
                    }
                }
            }
            // phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

            $primary_post_type = 'post';
            if (!empty($location_rules)) {
                foreach ($location_rules as $rg) {
                    foreach ($rg as $r) {
                        $param = $r['param'] ?? '';
                        $val = $r['value'] ?? '';
                        if ($param === 'post_type' && !empty($val)) {
                            $primary_post_type = $val;
                            break 2;
                        } elseif (in_array($param, array('page_template', 'page_type', 'page_parent', 'page'), true)) {
                            $primary_post_type = 'page';
                        }
                    }
                }
            } elseif (!empty($_POST['post_type'])) {
                $primary_post_type = sanitize_text_field(wp_unslash($_POST['post_type']));
                $location_rules = array(
                    array(
                        array(
                            'param' => 'post_type',
                            'operator' => '==',
                            'value' => $primary_post_type,
                        ),
                    ),
                );
            } else {
                $location_rules = array(
                    array(
                        array(
                            'param' => 'post_type',
                            'operator' => '==',
                            'value' => 'post',
                        ),
                    ),
                );
            }

            $allowed_stabs = array('location', 'presentation', 'group-settings', 'block-settings');
            $submitted_stab = !empty($_POST['active_settings_tab']) ? sanitize_key(wp_unslash($_POST['active_settings_tab'])) : '';
            $is_register_block = !empty($_POST['register_as_block']) ? 1 : 0;
            $active_stab = in_array($submitted_stab, $allowed_stabs, true)
                ? $submitted_stab
                : ($is_register_block ? 'block-settings' : 'location');

            $new_group = array(
                'group_name' => sanitize_text_field(wp_unslash($_POST['group_name'] ?? '')),
                'post_type' => $primary_post_type,
                'location_rules' => $location_rules,
                'fields' => $fields,
                'style' => self::normalize_group_style(sanitize_key(wp_unslash($_POST['style'] ?? 'default'))),
                'position' => self::normalize_group_position(sanitize_key(wp_unslash($_POST['position'] ?? 'normal'))),
                'active' => !empty($_POST['active']) ? 1 : 0,
                'active_settings_tab' => $active_stab,
                'schema_version' => 1,
                // Block Bridge settings
                'register_as_block' => $is_register_block,
                'block_title' => !empty($_POST['block_title']) ? sanitize_text_field(wp_unslash($_POST['block_title'])) : $group_name,
                'block_slug' => !empty($_POST['block_slug']) ? sanitize_title(wp_unslash($_POST['block_slug'])) : sanitize_title($group_name ?: 'block-' . ($post_id ?: time())),
                'block_category' => sanitize_text_field(wp_unslash($_POST['block_category'] ?? 'common')),
                'block_icon' => sanitize_text_field(wp_unslash($_POST['block_icon'] ?? 'admin-generic')),
            );

            if ($validation_error) {
                set_transient('metaforge_validation_error_' . get_current_user_id(), $validation_error, 30);
                set_transient('metaforge_temp_group_config_' . get_current_user_id(), $new_group, 30);

                $redirect_url = admin_url('admin.php?page=metaforge&action=edit');
                if ($post_id) {
                    $redirect_url = add_query_arg('index', $post_id, $redirect_url);
                }
                $redirect_url = add_query_arg('stab', $active_stab, $redirect_url);
                wp_safe_redirect($redirect_url);
                exit;
            }

            $post_args = array(
                'post_title' => $new_group['group_name'] ?: 'New Field Group',
                'post_type' => 'metaforge_group',
                'post_status' => 'publish',
            );

            if ($post_id) {
                $post_args['ID'] = $post_id;
                wp_update_post($post_args);
            } else {
                $post_id = wp_insert_post($post_args);
            }

            if ($post_id && !is_wp_error($post_id)) {
                MetaForge_JSONSyncManager::save_group($post_id, $new_group);
                update_post_meta($post_id, '_metaforge_is_gutenberg_block', $is_register_block ? '1' : '0');
                update_post_meta($post_id, '_mfe_is_gutenberg_block', $is_register_block ? '1' : '0');
            }

            self::clear_cache();

            MetaForge_Logger::log(
                'field_group_saved',
                array(
                    'group' => $new_group['group_name'],
                    'index' => $post_id,
                    'field_count' => count($fields),
                )
            );

            wp_safe_redirect(admin_url('admin.php?page=metaforge&action=edit&index=' . $post_id . '&saved=1&stab=' . rawurlencode($active_stab)));
            exit;
        }
    }

    public function render_repair_notice()
    {
        if (!current_user_can('manage_metaforge')) {
            return;
        }

        // Only show notices on MetaForge settings/builder page to avoid clutter
        $screen = get_current_screen();
        if (!$screen || strpos($screen->id, 'metaforge') === false) {
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter.
        if (isset($_GET['metaforge_repaired'])) {
            $count = intval(wp_unslash($_GET['metaforge_repaired']));
            echo '<div class="notice notice-success is-dismissible">';
            // translators: %d: Number of repaired images.
            echo '<p>' . esc_html(
                sprintf(
                    // translators: %d: Number of repaired images.
                    __('Successfully repaired %d AI placeholder image(s).', 'metaforge-engine'),
                    $count
                )
            ) . '</p>';
            echo '</div>';
            return;
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Attachment count query for AI placeholder repair notice.
        $count = $wpdb->get_var(
            "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND (post_title LIKE '%AI Placeholder%' OR post_content LIKE '%AI Placeholder%')"
        );

        if ($count > 0) {
            $repair_url = wp_nonce_url(admin_url('admin.php?page=metaforge&metaforge_repair_images=1'), 'metaforge_repair_images');
            echo '<div class="notice notice-warning is-dismissible">';
            echo '<p>' . wp_kses_post(
                sprintf(
                    // translators: %d: Number of placeholder images.
                    esc_html__('MetaForge detected %d AI placeholder attachments. If some images are showing as broken, you can repair them automatically.', 'metaforge-engine'),
                    intval($count)
                )
            ) . ' <a href="' . esc_url($repair_url) . '" class="button button-secondary mfe-btn-repair">' . esc_html__('Repair Images Now', 'metaforge-engine') . '</a></p>';
            echo '</div>';
        }
    }

    private function repair_broken_images()
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Attachment list query for AI placeholder repair.
        $attachments = $wpdb->get_results(
            "SELECT ID, post_title, post_content FROM {$wpdb->posts} WHERE post_type = 'attachment' AND (post_title LIKE '%AI Placeholder%' OR post_content LIKE '%AI Placeholder%')"
        );

        if (empty($attachments)) {
            return 0;
        }

        $repaired_count = 0;

        foreach ($attachments as $attachment) {
            $file_path = get_attached_file($attachment->ID);
            if (empty($file_path)) {
                continue;
            }

            $is_broken = false;
            if (!file_exists($file_path)) {
                $is_broken = true;
            } else {
                // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file, already confirmed to exist above; only the first 100 bytes are needed to sniff for corruption, which WP_Filesystem::get_contents() cannot do without reading the whole file.
                $bytes = is_readable($file_path) ? file_get_contents($file_path, false, null, 0, 100) : false;
                if ($bytes !== false) {
                    if (strpos($bytes, '<!DOCTYPE') !== false || strpos($bytes, '<html') !== false || strpos($bytes, '<?xml') !== false || strpos($bytes, '{') === 0) {
                        $is_broken = true;
                    }
                } else {
                    $is_broken = true;
                }
            }

            if ($is_broken) {
                // Parse keyword
                $keyword = 'placeholder';
                if (preg_match('/AI Placeholder:\s*(.+)/i', $attachment->post_content, $matches)) {
                    $keyword = sanitize_text_field(trim($matches[1]));
                } elseif (preg_match('/AI Placeholder:\s*(.+)/i', $attachment->post_title, $matches)) {
                    $keyword = sanitize_text_field(trim($matches[1]));
                }

                $title = !empty($keyword) ? ucwords(str_replace(array('-', '_'), ' ', $keyword)) : 'Placeholder Image';
                $svg_data = '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="800" viewBox="0 0 1200 800">' .
                    '<rect width="100%" height="100%" fill="#4f46e5"/>' .
                    '<circle cx="600" cy="360" r="70" fill="rgba(255,255,255,0.18)"/>' .
                    '<path d="M570 360 L590 380 L630 340" stroke="#ffffff" stroke-width="6" fill="none" stroke-linecap="round" stroke-linejoin="round"/>' .
                    '<text x="600" y="480" dominant-baseline="middle" text-anchor="middle" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif" font-size="38" font-weight="600" fill="#ffffff">' . esc_html($title) . '</text>' .
                    '<text x="600" y="525" dominant-baseline="middle" text-anchor="middle" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif" font-size="18" fill="rgba(255,255,255,0.75)">1200 &times; 800 &bull; MetaForge Placeholder</text>' .
                    '</svg>';

                $dir = dirname($file_path);
                if (!file_exists($dir)) {
                    wp_mkdir_p($dir);
                }
                global $wp_filesystem;
                if (empty($wp_filesystem)) {
                    require_once ABSPATH . 'wp-admin/includes/file.php';
                    WP_Filesystem();
                }
                if ($wp_filesystem) {
                    $wp_filesystem->put_contents($file_path, $svg_data, FS_CHMOD_FILE);
                }
                ++$repaired_count;
            }
        }

        return $repaired_count;
    }

    private function render_group_form()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI edit index parameter.
        $post_id = isset($_GET['index']) ? intval(wp_unslash($_GET['index'])) : null;
        $group = null;
        $validation_error = get_transient('metaforge_validation_error_' . get_current_user_id());
        if ($validation_error !== false) {
            delete_transient('metaforge_validation_error_' . get_current_user_id());
            $group = get_transient('metaforge_temp_group_config_' . get_current_user_id());
            delete_transient('metaforge_temp_group_config_' . get_current_user_id());
        } elseif ($post_id) {
            $post = get_post($post_id);
            if ($post && $post->post_type === 'metaforge_group') {
                $group = get_post_meta($post_id, '_metaforge_group_config', true);
            }
        }
        $index = $post_id;

        $group_name = $group['group_name'] ?? '';
        $post_type = $group['post_type'] ?? 'post';
        $fields = $group['fields'] ?? array();
        $all_post_types = get_post_types(array('public' => true), 'objects');
        if (isset($all_post_types['attachment'])) {
            unset($all_post_types['attachment']);
        }
        $is_edit = $index !== null;
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query flag.
        $saved = isset($_GET['saved']);
        require METAFORGE_PATH . 'admin/views/builder.php';
    }

    // ── Render one builder field row ─────────────────────────────────────────

    public function render_builder_field($field, $name_prefix, $index, $depth = 0, $is_template = false)
    {
        if (!is_array($field)) {
            return;
        }

        $type = $field['type'] ?? 'text';
        $label = $field['label'] ?? '';
        $name = $field['name'] ?? '';
        $options = $field['options'] ?? array();
        $sub_fields = $field['sub_fields'] ?? array();

        // Auto-heal fields that were accidentally saved as 'text' when Pro was inactive
        if ($type === 'text') {
            if (!empty($sub_fields)) {
                $type = 'repeater';
            } elseif (!empty($field['layouts'])) {
                $type = 'flexible_content';
            }
        }
        $conditional_logic = $field['conditional_logic'] ?? 0;
        $conditions = $field['conditions'] ?? array();
        $img_return = $field['image_return_format'] ?? 'array';

        $is_sub = $depth > 0;
        $row_class = $is_sub ? 'mfe-sub-field-row mfe-field-wrap' : 'mfe-field-row mfe-field-wrap';
        if ($is_template) {
            $row_class .= ' is-open';
        }
        $header_class = $is_sub ? 'mfe-sf-row-header mfe-field-header mfe-toggle' : 'mfe-field-header mfe-toggle';
        /* FIX: index is always shown as ($index+1) — for template we use placeholder */
        $print_idx = $is_template ? 'MetaForge_INDEX' : ($index + 1);

        $type_icons = array(
            'text' => 'dashicons-editor-textcolor',
            'email' => 'dashicons-email',
            'url' => 'dashicons-admin-links',
            'textarea' => 'dashicons-editor-paragraph',
            'number' => 'dashicons-editor-ol',
            'image' => 'dashicons-format-image',
            'file' => 'dashicons-paperclip',
            'wysiwyg' => 'dashicons-editor-kitchensink',
            'select' => 'dashicons-list-view',
            'checkbox' => 'dashicons-yes-alt',
            'radio' => 'dashicons-marker',
            'true_false' => 'dashicons-controls-repeat',
            'link' => 'dashicons-admin-links',
            'post_type_selector' => 'dashicons-admin-post',
            'taxonomy' => 'dashicons-category',
            'group' => 'dashicons-networking',
            'repeater' => 'dashicons-controls-repeat',
            'color_picker' => 'dashicons-art',
            'gallery' => 'dashicons-format-gallery',
            'user' => 'dashicons-admin-users',
            'flexible_content' => 'dashicons-layout',
            'date_time' => 'dashicons-calendar-alt',
            'oembed' => 'dashicons-video-alt3',
            'relationship' => 'dashicons-randomize',
            'icon_picker' => 'dashicons-star-filled',
            'code_editor' => 'dashicons-editor-code',
            'range' => 'dashicons-leftright',
            'button' => 'dashicons-button',
            'tab' => 'dashicons-table-row-before',
            'accordion' => 'dashicons-arrow-down-alt2',
        );
        $icon = $type_icons[$type] ?? 'dashicons-admin-generic';
        $field_json = esc_attr(wp_json_encode($field));
        require METAFORGE_PATH . 'admin/views/builder-field.php';
    }

    // ── Meta box ──────────────────────────────────────────────────────────────

    /**
     * Normalize group presentation style to 'default' or 'seamless'.
     *
     * @param mixed $style Raw style value.
     * @return string
     */
    private static function normalize_group_style($style)
    {
        $clean = strtolower(sanitize_text_field((string) $style));
        return (strpos($clean, 'seamless') !== false) ? 'seamless' : 'default';
    }

    /**
     * Normalize group meta box position to 'normal' or 'side'.
     *
     * @param mixed $position Raw position value.
     * @return string
     */
    private static function normalize_group_position($position)
    {
        $clean = strtolower(sanitize_text_field((string) $position));
        return ($clean === 'side') ? 'side' : 'normal';
    }

    /**
     * Build a stable sanitized identifier for a field group config.
     *
     * @param array  $group    Field group config.
     * @param string $fallback Fallback string if no key or name is present.
     * @return string
     */
    private static function get_group_identifier(array $group, $fallback = '')
    {
        $raw = !empty($group['group_key'])
            ? $group['group_key']
            : (!empty($group['key'])
                ? $group['key']
                : (!empty($group['group_name']) ? $group['group_name'] : $fallback));
        return sanitize_key((string) $raw);
    }

    public function register_meta_box($post_type = '', $post = null)
    {
        $current_post = ($post instanceof WP_Post) ? $post : (($GLOBALS['post'] ?? null) instanceof WP_Post ? $GLOBALS['post'] : null);
        $current_post_id = $current_post ? (int) $current_post->ID : 0;
        $resolved_post_type = $post_type ?: ($current_post ? $current_post->post_type : '');

        if (!$resolved_post_type || in_array($resolved_post_type, array('metaforge_group', 'metaforge_options'), true)) {
            return;
        }

        $groups = $this->field_manager->get_groups_by_post_type($resolved_post_type, $current_post_id);
        $groups = array_values(
            array_filter(
                $groups,
                function ($g) {
                    return empty($g['register_as_block']);
                }
            )
        );

        if (empty($groups)) {
            return;
        }

        $used_box_ids = array();
        foreach ($groups as $idx => $group) {
            $raw_id = self::get_group_identifier($group, 'group_' . $idx);
            $box_id = 'metaforge_box_' . ($raw_id ?: ('group_' . $idx));
            if (isset($used_box_ids[$box_id])) {
                $box_id .= '_' . $idx;
            }
            $used_box_ids[$box_id] = true;

            $box_title = esc_html(!empty($group['group_name']) ? $group['group_name'] : __('MetaForge Fields', 'metaforge-engine'));
            $box_context = self::normalize_group_position($group['position'] ?? 'normal');
            $is_seamless = (self::normalize_group_style($group['style'] ?? 'default') === 'seamless');

            add_filter(
                "postbox_classes_{$resolved_post_type}_{$box_id}",
                function ($classes) use ($is_seamless) {
                    if (!is_array($classes)) {
                        $classes = array();
                    }
                    $classes[] = 'mfe-postbox';
                    if ($is_seamless) {
                        $classes[] = 'mfe-postbox-seamless';
                    }
                    return array_values(array_unique($classes));
                }
            );

            add_meta_box(
                $box_id,
                $box_title,
                array($this, 'render_meta_box'),
                $resolved_post_type,
                $box_context,
                'default',
                array('group' => $group)
            );
        }
    }

    public function render_meta_box($post, $metabox = array())
    {
        static $nonce_rendered = false;
        if (!$nonce_rendered) {
            wp_nonce_field('metaforge_meta_box_nonce', 'metaforge_meta_box_nonce_field');
            $nonce_rendered = true;
        } else {
            echo '<input type="hidden" name="metaforge_meta_box_nonce_field" value="' . esc_attr(wp_create_nonce('metaforge_meta_box_nonce')) . '">';
        }

        if (!empty($metabox['args']['group']) && is_array($metabox['args']['group'])) {
            $groups = array($metabox['args']['group']);
        } else {
            $groups = $this->field_manager->get_groups_by_post_type(get_post_type($post), $post->ID);
            $groups = array_filter(
                $groups,
                function ($g) {
                    return empty($g['register_as_block']);
                }
            );
        }

        if (empty($groups)) {
            return;
        }

        foreach ($groups as $group) {
            if (empty($group['fields']) || !is_array($group['fields'])) {
                continue;
            }
            echo '<div class="mfe-post-edit-group">';
            $group_id_token = self::get_group_identifier($group);
            if ($group_id_token !== '') {
                echo '<input type="hidden" name="metaforge_rendered_groups[]" value="' . esc_attr($group_id_token) . '">';
            }
            foreach ($group['fields'] as $field) {
                if (!is_array($field) || empty($field['name'])) {
                    continue;
                }
                $value = get_post_meta($post->ID, $field['name'], true);
                if (in_array($field['type'] ?? '', array('repeater', 'group', 'flexible_content', 'accordion'), true)) {
                    if (!is_array($value)) {
                        $value = array();
                    } else {
                        // Strip ghost template rows (key=999) written by older
                        // plugin versions, then re-index to 0-based sequential.
                        $value = $this->strip_template_rows($value);
                        if (in_array($field['type'], array('repeater', 'flexible_content'), true)) {
                            $value = array_values($value);
                        }
                    }
                }
                MetaForge_FieldManager::render_field($field, $value);
            }
            echo '</div>';
        }
    }

    public function save_meta_box($post_id)
    {
        if (
            !isset($_POST['metaforge_meta_box_nonce_field']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['metaforge_meta_box_nonce_field'])), 'metaforge_meta_box_nonce')
        ) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }
        $post_type = get_post_type($post_id);
        if ('page' === $post_type) {
            if (!current_user_can('edit_page', $post_id)) {
                return;
            }
        } else {
            if (!current_user_can('edit_post', $post_id)) {
                return;
            }
        }

        $groups = $this->field_manager->get_groups_by_post_type(get_post_type($post_id), $post_id);
        $groups = array_filter(
            $groups,
            function ($g) {
                return empty($g['register_as_block']);
            }
        );

        // When metaboxes render per-group, only save/delete groups present in this submission
        // so separate location forms (e.g. normal vs side) cannot overwrite each other.
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at top of save_meta_box().
        if (isset($_POST['metaforge_rendered_groups']) && is_array($_POST['metaforge_rendered_groups'])) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified at top of save_meta_box().
            $rendered_keys = array_filter(array_map('sanitize_key', wp_unslash($_POST['metaforge_rendered_groups'])));
            if (!empty($rendered_keys)) {
                $groups = array_filter(
                    $groups,
                    function ($g) use ($rendered_keys) {
                        $token = self::get_group_identifier($g);
                        return $token === '' || in_array($token, $rendered_keys, true);
                    }
                );
            }
        }
        $this->save_fields($post_id, 'post', $groups);
    }

    public function save_fields($object_id, $object_type, $groups)
    {
        $from_post_json = false;
        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce verified in caller save_post hook handler; raw JSON decoded and meta values sanitized per field type below.
        if (!empty($_POST['metaforge_post_json'])) {
            $raw_json = wp_unslash($_POST['metaforge_post_json']);
            if (is_string($raw_json) && $raw_json !== '' && $raw_json !== '{}' && $raw_json !== '[]') {
                $json_data = json_decode($raw_json, true);
                if (is_array($json_data) && !empty($json_data)) {
                    $_POST['metaforge'] = $json_data;
                    $from_post_json = true;
                }
            }
        }
        $groups_json_data = array();
        if (!empty($_POST['metaforge_post_groups_json'])) {
            $raw_groups_json = wp_unslash($_POST['metaforge_post_groups_json']);
            if (is_string($raw_groups_json) && $raw_groups_json !== '' && $raw_groups_json !== '{}' && $raw_groups_json !== '[]') {
                $decoded_groups = json_decode($raw_groups_json, true);
                if (is_array($decoded_groups)) {
                    $groups_json_data = $decoded_groups;
                }
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

        $entries_by_key = array();
        if (is_array($groups)) {
            foreach ($groups as $g_idx => $group) {
                if (!empty($group['fields']) && is_array($group['fields'])) {
                    $group_token = self::get_group_identifier($group, 'group_' . $g_idx);
                    foreach ($group['fields'] as $field) {
                        if (!empty($field['name'])) {
                            $clean_name = sanitize_key($field['name']);
                            if ('' === $clean_name) {
                                continue;
                            }
                            $entries_by_key[$clean_name][] = array(
                                'field' => $field,
                                'group_token' => $group_token,
                            );
                        }
                    }
                }
            }
        }

        // phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Meta values sanitized per field type below.
        $submitted_post_fields = isset($_POST['metaforge']) && is_array($_POST['metaforge'])
            ? ($from_post_json ? $_POST['metaforge'] : wp_unslash($_POST['metaforge']))
            : (isset($_POST['mfe']) && is_array($_POST['mfe']) ? wp_unslash($_POST['mfe']) : array());
        // phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

        foreach ($entries_by_key as $clean_key => $entries) {
            if (count($entries) === 1) {
                $field = $entries[0]['field'];
                $field_key = $field['name'];
                $value = array_key_exists($field_key, $submitted_post_fields)
                    ? $submitted_post_fields[$field_key]
                    : ($submitted_post_fields[$clean_key] ?? null);

                $this->save_single_field_entry($object_id, $object_type, $clean_key, $field, $value);
                continue;
            }

            $this->save_colliding_field_entries(
                $object_id,
                $object_type,
                $clean_key,
                $entries,
                $groups_json_data,
                $submitted_post_fields
            );
        }
    }

    /**
     * Normalize missing checkboxes/toggles and save a single field definition.
     *
     * @param int    $object_id   Target post/term/user/comment ID.
     * @param string $object_type Target meta object type.
     * @param string $clean_key   Sanitized meta key.
     * @param array  $field       Field schema config.
     * @param mixed  $value       Unslashed raw value or null.
     */
    private function save_single_field_entry($object_id, $object_type, $clean_key, array $field, $value)
    {
        $field_type = $field['type'] ?? 'text';

        // Protect existing Pro field data in database if MetaForge Pro extension is inactive
        if ($this->is_pro_field_type_inactive($field_type)) {
            return;
        }

        $value = $this->normalize_submitted_field_value($field, $value);

        if ($value === null) {
            if ($field_type === 'repeater' || $field_type === 'flexible_content') {
                $value = array();
            } else {
                $this->delete_object_meta_value($object_id, $object_type, $clean_key);
                return;
            }
        }

        $clean = $this->sanitize_single_field_value($field, $value);
        $this->persist_sanitized_field_meta($object_id, $object_type, $clean_key, $field, $clean);
    }

    /**
     * Resolve multiple active groups on the same screen that share one top-level meta key
     * so empty or non-matching colliding groups do not overwrite saved sub-fields.
     *
     * @param int    $object_id             Target object ID.
     * @param string $object_type           Target object type.
     * @param string $clean_key             Shared sanitized meta key.
     * @param array  $entries               List of ['field' => array, 'group_token' => string].
     * @param array  $groups_json_data      Per-group serialized form inputs.
     * @param array  $submitted_post_fields Flat submitted inputs map.
     */
    private function save_colliding_field_entries($object_id, $object_type, $clean_key, array $entries, array $groups_json_data, array $submitted_post_fields)
    {
        $populated = array();
        $present = array();

        foreach ($entries as $entry) {
            $field = $entry['field'];
            $field_key = $field['name'];
            $token = $entry['group_token'];

            if ($token !== '' && isset($groups_json_data[$token]) && is_array($groups_json_data[$token])) {
                $group_slice = $groups_json_data[$token];
                $has_key = array_key_exists($field_key, $group_slice) || array_key_exists($clean_key, $group_slice);
                $raw_val = array_key_exists($field_key, $group_slice)
                    ? $group_slice[$field_key]
                    : ($group_slice[$clean_key] ?? null);
            } else {
                $has_key = array_key_exists($field_key, $submitted_post_fields) || array_key_exists($clean_key, $submitted_post_fields);
                $raw_val = array_key_exists($field_key, $submitted_post_fields)
                    ? $submitted_post_fields[$field_key]
                    : ($submitted_post_fields[$clean_key] ?? null);
            }

            if ($has_key) {
                $score = $this->score_field_schema_match($field, $raw_val);
                $item = array('field' => $field, 'raw' => $raw_val, 'score' => $score);
                $present[] = $item;
                if ($this->has_submitted_non_empty_value($raw_val, $field)) {
                    $populated[] = $item;
                }
            }
        }

        // If no colliding group submitted this key at all, clear or keep protected cleanly.
        if (empty($present)) {
            $this->save_single_field_entry($object_id, $object_type, $clean_key, $entries[0]['field'], null);
            return;
        }

        $candidates = !empty($populated) ? $populated : $present;
        usort(
            $candidates,
            function ($a, $b) {
                return $b['score'] <=> $a['score'];
            }
        );

        $winner = $candidates[0];
        $winner_type = $winner['field']['type'] ?? 'text';

        if ($this->is_pro_field_type_inactive($winner_type)) {
            return;
        }

        // If per-group JSON isolated multiple populated groups sharing a container key,
        // sanitize each with its own schema and merge without losing sibling sub-fields.
        if (!empty($groups_json_data) && count($populated) > 1 && in_array($winner_type, array('group', 'accordion'), true)) {
            $winner_sub_map = array();
            foreach ($winner['field']['sub_fields'] ?? array() as $w_sub) {
                if (!empty($w_sub['name'])) {
                    $winner_sub_map[$w_sub['name']] = $w_sub;
                }
            }
            $winner_clean = $this->sanitize_single_field_value(
                $winner['field'],
                $this->normalize_submitted_field_value($winner['field'], $winner['raw'])
            );
            $merged_clean = array();
            $reversed = array_reverse($candidates);
            foreach ($reversed as $item) {
                $item_type = $item['field']['type'] ?? 'text';
                if (!in_array($item_type, array('group', 'accordion'), true) || $this->is_pro_field_type_inactive($item_type)) {
                    continue;
                }
                $is_winner_item = ($item['field'] === $winner['field']);
                $norm = $this->normalize_submitted_field_value($item['field'], $item['raw']);
                $san = $this->sanitize_single_field_value($item['field'], $norm);
                if (is_array($san)) {
                    if (!$is_winner_item && !empty($winner_sub_map)) {
                        $san = $this->filter_compatible_colliding_subfields($san, $winner_sub_map, is_array($winner_clean) ? $winner_clean : array());
                    }
                    $merged_clean = $this->merge_colliding_group_values($merged_clean, $san, $item['field']);
                }
            }
            $this->persist_sanitized_field_meta($object_id, $object_type, $clean_key, $winner['field'], $merged_clean);
            return;
        }

        $this->save_single_field_entry($object_id, $object_type, $clean_key, $winner['field'], $winner['raw']);
    }

    /**
     * Check whether a Pro field type currently lacks a loaded handler class.
     *
     * @param string $field_type Field type slug.
     * @return bool
     */
    private function is_pro_field_type_inactive($field_type)
    {
        $is_pro_type = in_array($field_type, array('flexible_content', 'repeater', 'gallery', 'relationship', 'icon_picker', 'code_editor', 'accordion', 'oembed'), true);
        if (!$is_pro_type) {
            return false;
        }
        $pro_class = 'MetaForge_' . str_replace(' ', '', ucwords(str_replace('_', ' ', $field_type))) . 'Field';
        return !MetaForge_Field_Registry::get_field_type($field_type) && !class_exists($pro_class);
    }

    /**
     * Normalize missing checkboxes/true_false toggles inside submitted field values.
     *
     * @param array $field Field schema config.
     * @param mixed $value Raw unslashed input value.
     * @return mixed
     */
    private function normalize_submitted_field_value(array $field, $value)
    {
        $field_type = $field['type'] ?? 'text';

        if ($value === null && $field_type === 'checkbox') {
            return array();
        }
        if ($value === null && $field_type === 'true_false') {
            return '0';
        }

        if (in_array($field_type, array('group', 'accordion'), true) && !empty($field['sub_fields'])) {
            $raw_group = is_array($value) ? $value : array();
            foreach ($field['sub_fields'] as $sub_field) {
                $sub_key = $sub_field['name'] ?? '';
                $sub_type = $sub_field['type'] ?? 'text';
                if (!$sub_key) {
                    continue;
                }
                if ($sub_type === 'checkbox' && !array_key_exists($sub_key, $raw_group)) {
                    $raw_group[$sub_key] = array();
                } elseif ($sub_type === 'true_false' && !array_key_exists($sub_key, $raw_group)) {
                    $raw_group[$sub_key] = '0';
                }
            }
            return $raw_group;
        }

        if ($field_type === 'repeater' && !empty($field['sub_fields']) && is_array($value)) {
            foreach ($value as $row_index => $row_data) {
                if (!is_array($row_data)) {
                    continue;
                }
                foreach ($field['sub_fields'] as $sub_field) {
                    $sub_key = $sub_field['name'] ?? '';
                    $sub_type = $sub_field['type'] ?? 'text';
                    if (!$sub_key) {
                        continue;
                    }
                    if ($sub_type === 'checkbox' && !array_key_exists($sub_key, $row_data)) {
                        $value[$row_index][$sub_key] = array();
                    } elseif ($sub_type === 'true_false' && !array_key_exists($sub_key, $row_data)) {
                        $value[$row_index][$sub_key] = '0';
                    }
                }
            }
        }

        return $value;
    }

    /**
     * Sanitize a normalized field value using its registered field type or recursive fallback.
     *
     * @param array $field Field schema config.
     * @param mixed $value Normalized value.
     * @return mixed
     */
    private function sanitize_single_field_value(array $field, $value)
    {
        $field_type = $field['type'] ?? 'text';
        $registry_instance = MetaForge_Field_Registry::get_field_type($field_type);
        if (!$registry_instance) {
            $class_name = 'MetaForge_' . str_replace(' ', '', ucwords(str_replace('_', ' ', $field_type))) . 'Field';
            if (class_exists($class_name)) {
                $registry_instance = new $class_name();
            }
        }
        if ($registry_instance) {
            $clean = $registry_instance->sanitize($value, $field);
            if (is_array($clean) && in_array($field_type, array('repeater', 'group', 'flexible_content', 'accordion'), true)) {
                $clean = $this->strip_template_rows($clean);
                if (in_array($field_type, array('repeater', 'flexible_content'), true)) {
                    $clean = array_values($clean);
                }
            }
            return $clean;
        }

        $clean = $this->sanitize_recursive($value);
        if (is_array($clean)) {
            $clean = $this->strip_template_rows($clean);
            if (in_array($field_type, array('repeater', 'flexible_content'), true)) {
                $clean = array_values($clean);
            }
        }
        return $clean;
    }

    /**
     * Delete metadata across post, term, user, or comment stores.
     *
     * @param int    $object_id   Object ID.
     * @param string $object_type Object type.
     * @param string $clean_key   Sanitized meta key.
     */
    private function delete_object_meta_value($object_id, $object_type, $clean_key)
    {
        if ($object_type === 'post') {
            delete_post_meta($object_id, $clean_key);
        } elseif ($object_type === 'term') {
            delete_term_meta($object_id, $clean_key);
        } elseif ($object_type === 'user') {
            delete_user_meta($object_id, $clean_key);
        } elseif ($object_type === 'comment') {
            delete_comment_meta($object_id, $clean_key);
        }
    }

    /**
     * Persist sanitized metadata value (and flat tab sub-fields) to target store.
     *
     * @param int    $object_id   Object ID.
     * @param string $object_type Object type.
     * @param string $clean_key   Sanitized meta key.
     * @param array  $field       Field schema config.
     * @param mixed  $clean       Sanitized value.
     */
    private function persist_sanitized_field_meta($object_id, $object_type, $clean_key, array $field, $clean)
    {
        $field_type = $field['type'] ?? 'text';
        $save_meta = function ($meta_key, $meta_val) use ($object_id, $object_type) {
            if ($object_type === 'post') {
                update_post_meta($object_id, $meta_key, $meta_val);
            } elseif ($object_type === 'term') {
                update_term_meta($object_id, $meta_key, $meta_val);
            } elseif ($object_type === 'user') {
                update_user_meta($object_id, $meta_key, $meta_val);
            } elseif ($object_type === 'comment') {
                update_comment_meta($object_id, $meta_key, $meta_val);
            }
        };

        $save_meta($clean_key, $clean);

        if ($field_type === 'tab' && !empty($field['sub_fields']) && is_array($clean)) {
            foreach ($clean as $sub_k => $sub_v) {
                $save_meta(sanitize_key($sub_k), $sub_v);
            }
        }
    }

    /**
     * Determine whether a submitted field payload contains any meaningful user-entered value.
     *
     * @param mixed      $value Raw submitted value.
     * @param array|null $field Optional field schema to ignore default off/zero sentinels.
     * @return bool
     */
    private function has_submitted_non_empty_value($value, ?array $field = null)
    {
        $field_type = $field['type'] ?? '';
        if ($field_type === 'button' && is_array($value)) {
            $btn_url = trim((string) ($value['url'] ?? ''));
            $btn_text = trim((string) ($value['text'] ?? ''));
            return ($btn_url !== '' || $btn_text !== '');
        }
        if (is_array($value)) {
            $sub_map = array();
            if ($field && !empty($field['sub_fields']) && is_array($field['sub_fields'])) {
                foreach ($field['sub_fields'] as $sub) {
                    if (!empty($sub['name'])) {
                        $sub_map[$sub['name']] = $sub;
                    }
                }
            }
            foreach ($value as $k => $v) {
                if (in_array((string) $k, array('metaforge_collapsed', 'metaforge_layout', '_mfe_open'), true)) {
                    continue;
                }
                $sub_field = $sub_map[$k] ?? null;
                if ($this->has_submitted_non_empty_value($v, $sub_field)) {
                    return true;
                }
            }
            return false;
        }
        $str = null === $value ? '' : trim((string) $value);
        if ('' === $str) {
            return false;
        }
        if ($field_type === 'true_false' && $str === '0') {
            return false;
        }
        if ($field_type === 'icon_picker' && $str === 'dashicons-admin-generic') {
            return false;
        }
        if ($field_type === 'range') {
            $default_min = (isset($field['min']) && $field['min'] !== '') ? (string) floatval($field['min']) : '0';
            if ($str === $default_min || $str === '0') {
                return false;
            }
        }
        return true;
    }

    /**
     * Score how well a field schema matches a submitted value shape.
     *
     * @param array $field Field schema config.
     * @param mixed $value Submitted raw value.
     * @return int
     */
    private function score_field_schema_match(array $field, $value)
    {
        $type = $field['type'] ?? 'text';
        $score = 0;

        if (in_array($type, array('group', 'accordion'), true)) {
            if (!is_array($value)) {
                return -10;
            }
            $sub_map = array();
            foreach ($field['sub_fields'] ?? array() as $sub) {
                if (!empty($sub['name'])) {
                    $sub_map[$sub['name']] = $sub;
                }
            }
            foreach ($value as $k => $v) {
                if (!isset($sub_map[$k])) {
                    $score -= 8;
                    continue;
                }
                $sub = $sub_map[$k];
                $sub_type = $sub['type'] ?? 'text';
                $is_populated = $this->has_submitted_non_empty_value($v, $sub);
                if ($is_populated) {
                    $score += 8;
                } else {
                    $score += 1;
                }
                $is_multi_choice = in_array($sub_type, array('select', 'user', 'taxonomy', 'post_type_selector'), true)
                    && (in_array($sub['appearance'] ?? 'select', array('checkbox', 'multi_select'), true) || !empty($sub['multiple']));
                if ($sub_type === 'checkbox' || $is_multi_choice) {
                    $score += is_array($v) ? 6 : -12;
                } elseif (in_array($sub_type, array('group', 'accordion', 'repeater', 'flexible_content'), true)) {
                    $score += is_array($v) ? (6 + $this->score_field_schema_match($sub, $v)) : -12;
                } elseif ($is_populated) {
                    if (is_scalar($v)) {
                        $score += 6;
                        if (!empty($sub['options']) && is_array($sub['options'])) {
                            $score += array_key_exists((string) $v, $sub['options']) ? 8 : -4;
                        }
                    } else {
                        $score -= 12;
                    }
                }
            }
            return $score;
        }

        if ($type === 'repeater') {
            if (!is_array($value)) {
                return -10;
            }
            $sub_map = array();
            foreach ($field['sub_fields'] ?? array() as $sub) {
                if (!empty($sub['name'])) {
                    $sub_map[$sub['name']] = $sub;
                }
            }
            foreach ($value as $row) {
                if (!is_array($row)) {
                    continue;
                }
                foreach ($row as $rk => $rv) {
                    $score += isset($sub_map[$rk]) ? 5 : -5;
                }
            }
            return $score;
        }

        if ($type === 'flexible_content') {
            if (!is_array($value)) {
                return -10;
            }
            $layout_names = array();
            foreach ($field['layouts'] ?? array() as $layout) {
                if (!empty($layout['name'])) {
                    $layout_names[$layout['name']] = true;
                }
            }
            foreach ($value as $row) {
                if (is_array($row) && !empty($row['metaforge_layout'])) {
                    $score += isset($layout_names[$row['metaforge_layout']]) ? 10 : -5;
                }
            }
            return $score;
        }

        $is_multi = in_array($type, array('checkbox'), true)
            || (in_array($type, array('select', 'user', 'taxonomy', 'post_type_selector'), true)
                && (in_array($field['appearance'] ?? 'select', array('checkbox', 'multi_select'), true) || !empty($field['multiple'])));
        if ($is_multi) {
            return is_array($value) ? 6 : -10;
        }
        if (!is_scalar($value)) {
            return -10;
        }
        $s = 4;
        if ('' !== trim((string) $value) && !empty($field['options']) && is_array($field['options'])) {
            $s += array_key_exists((string) $value, $field['options']) ? 8 : -4;
        }
        return $s;
    }

    /**
     * Filter out secondary colliding group values whose types conflict with a populated
     * sub-field on the primary winning group (e.g. checkbox array into a single select field).
     *
     * @param array $sanitized      Sanitized array from a secondary group.
     * @param array $winner_sub_map Winning group's sub-field configs keyed by name.
     * @param array $winner_clean   Sanitized values from the winning group.
     * @return array
     */
    private function filter_compatible_colliding_subfields(array $sanitized, array $winner_sub_map, array $winner_clean = array())
    {
        $filtered = array();
        foreach ($sanitized as $sub_key => $sub_val) {
            if (!isset($winner_sub_map[$sub_key])) {
                $filtered[$sub_key] = $sub_val;
                continue;
            }
            $w_sub = $winner_sub_map[$sub_key];
            if (!array_key_exists($sub_key, $winner_clean) || !$this->has_submitted_non_empty_value($winner_clean[$sub_key], $w_sub)) {
                $filtered[$sub_key] = $sub_val;
                continue;
            }
            $w_type = $w_sub['type'] ?? 'text';
            $is_multi_choice = in_array($w_type, array('select', 'user', 'taxonomy', 'post_type_selector'), true)
                && (in_array($w_sub['appearance'] ?? 'select', array('checkbox', 'multi_select'), true) || !empty($w_sub['multiple']));
            $expects_array = in_array($w_type, array('checkbox', 'group', 'accordion', 'repeater', 'flexible_content', 'link', 'button'), true)
                || $is_multi_choice;

            if (!$expects_array && is_array($sub_val)) {
                continue;
            }
            if ($expects_array && is_scalar($sub_val) && '' !== (string) $sub_val) {
                continue;
            }
            $filtered[$sub_key] = $sub_val;
        }
        return $filtered;
    }

    /**
     * Merge sanitized arrays from colliding groups, preserving non-empty sub-fields.
     *
     * @param array      $base           Base group array.
     * @param array      $incoming       Higher-priority group array.
     * @param array|null $incoming_field Optional field schema for sentinel-aware emptiness checks.
     * @return array
     */
    private function merge_colliding_group_values(array $base, array $incoming, ?array $incoming_field = null)
    {
        $sub_map = array();
        if ($incoming_field && !empty($incoming_field['sub_fields']) && is_array($incoming_field['sub_fields'])) {
            foreach ($incoming_field['sub_fields'] as $sub) {
                if (!empty($sub['name'])) {
                    $sub_map[$sub['name']] = $sub;
                }
            }
        }
        foreach ($incoming as $key => $val) {
            $sub_field = $sub_map[$key] ?? null;
            if (!array_key_exists($key, $base)) {
                $base[$key] = $val;
                continue;
            }
            if (is_array($base[$key]) && is_array($val) && $this->has_submitted_non_empty_value($val, $sub_field)) {
                $is_assoc = array_keys($val) !== range(0, count($val) - 1);
                if ($is_assoc) {
                    $base[$key] = $this->merge_colliding_group_values($base[$key], $val, $sub_field);
                    continue;
                }
            }
            if ($this->has_submitted_non_empty_value($val, $sub_field) || !$this->has_submitted_non_empty_value($base[$key], $sub_field)) {
                $base[$key] = $val;
            }
        }
        return $base;
    }

    public function register_taxonomy_hooks()
    {
        $taxonomies = get_taxonomies();
        foreach ($taxonomies as $taxonomy) {
            add_action("{$taxonomy}_add_form_fields", array($this, 'render_taxonomy_add_fields'));
            add_action("{$taxonomy}_edit_form_fields", array($this, 'render_taxonomy_edit_fields'));
            add_action("created_{$taxonomy}", array($this, 'save_taxonomy_fields'));
            add_action("edited_{$taxonomy}", array($this, 'save_taxonomy_fields'));
        }
    }

    public function render_taxonomy_add_fields($taxonomy)
    {
        $groups = $this->field_manager->get_groups_by_context(
            array(
                'taxonomy' => $taxonomy,
            )
        );
        if (empty($groups)) {
            return;
        }

        wp_nonce_field('metaforge_meta_box_nonce', 'metaforge_meta_box_nonce_field');
        foreach ($groups as $group) {
            echo '<h2>' . esc_html($group['group_name']) . '</h2>';
            foreach ($group['fields'] as $field) {
                if (!is_array($field) || empty($field['name'])) {
                    continue;
                }
                echo '<div class="form-field">';
                echo '<label for="' . esc_attr($field['name']) . '">' . esc_html($field['label']) . '</label>';
                MetaForge_FieldManager::render_field($field, '');
                echo '</div>';
            }
        }
    }

    public function render_taxonomy_edit_fields($term)
    {
        $groups = $this->field_manager->get_groups_by_context(
            array(
                'taxonomy' => $term->taxonomy,
            )
        );
        if (empty($groups)) {
            return;
        }

        wp_nonce_field('metaforge_meta_box_nonce', 'metaforge_meta_box_nonce_field');
        foreach ($groups as $group) {
            echo '<tr class="form-field">';
            echo '<td colspan="2"><h2>' . esc_html($group['group_name']) . '</h2></td>';
            echo '</tr>';
            foreach ($group['fields'] as $field) {
                if (!is_array($field) || empty($field['name'])) {
                    continue;
                }
                $value = get_term_meta($term->term_id, $field['name'], true);
                if (in_array($field['type'], array('repeater', 'group', 'flexible_content', 'accordion'), true)) {
                    if (!is_array($value)) {
                        $value = array();
                    } else {
                        $value = $this->strip_template_rows($value);
                        if (in_array($field['type'], array('repeater', 'flexible_content'), true)) {
                            $value = array_values($value);
                        }
                    }
                }
                echo '<tr class="form-field">';
                echo '<th scope="row"><label for="' . esc_attr($field['name']) . '">' . esc_html($field['label']) . '</label></th>';
                echo '<td>';
                MetaForge_FieldManager::render_field($field, $value);
                echo '</td>';
                echo '</tr>';
            }
        }
    }

    public function save_taxonomy_fields($term_id)
    {
        if (
            !isset($_POST['metaforge_meta_box_nonce_field']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['metaforge_meta_box_nonce_field'])), 'metaforge_meta_box_nonce')
        ) {
            return;
        }

        $term = get_term($term_id);
        if (!$term || is_wp_error($term)) {
            return;
        }

        $taxonomy_obj = get_taxonomy($term->taxonomy);
        if (!$taxonomy_obj || !current_user_can($taxonomy_obj->cap->edit_terms) || !current_user_can('edit_term', $term_id)) {
            return;
        }

        $groups = $this->field_manager->get_groups_by_context(
            array(
                'taxonomy' => $term->taxonomy,
            )
        );
        $this->save_fields($term_id, 'term', $groups);
    }

    public function render_user_fields($user)
    {
        $user_role = !empty($user->roles) ? reset($user->roles) : '';
        $groups = $this->field_manager->get_groups_by_context(
            array(
                'user_role' => $user_role,
            )
        );
        if (empty($groups)) {
            return;
        }

        wp_nonce_field('metaforge_meta_box_nonce', 'metaforge_meta_box_nonce_field');
        foreach ($groups as $group) {
            echo '<h3>' . esc_html($group['group_name']) . '</h3>';
            echo '<table class="form-table">';
            foreach ($group['fields'] as $field) {
                if (!is_array($field) || empty($field['name'])) {
                    continue;
                }
                $value = get_user_meta($user->ID, $field['name'], true);
                if (in_array($field['type'], array('repeater', 'group', 'flexible_content', 'accordion'), true)) {
                    if (!is_array($value)) {
                        $value = array();
                    } else {
                        $value = $this->strip_template_rows($value);
                        if (in_array($field['type'], array('repeater', 'flexible_content'), true)) {
                            $value = array_values($value);
                        }
                    }
                }
                echo '<tr>';
                echo '<th><label for="' . esc_attr($field['name']) . '">' . esc_html($field['label']) . '</label></th>';
                echo '<td>';
                MetaForge_FieldManager::render_field($field, $value);
                echo '</td>';
                echo '</tr>';
            }
            echo '</table>';
        }
    }

    public function save_user_fields($user_id)
    {
        if (
            !isset($_POST['metaforge_meta_box_nonce_field']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['metaforge_meta_box_nonce_field'])), 'metaforge_meta_box_nonce')
        ) {
            return;
        }

        if (!current_user_can('edit_user', $user_id)) {
            return;
        }

        $user = get_userdata($user_id);
        $user_role = !empty($user->roles) ? reset($user->roles) : '';

        $groups = $this->field_manager->get_groups_by_context(
            array(
                'user_role' => $user_role,
            )
        );
        $this->save_fields($user_id, 'user', $groups);
    }

    public function register_comment_meta_box()
    {
        $groups = $this->field_manager->get_groups_by_context(
            array(
                'comment' => 'all',
            )
        );
        if (!empty($groups)) {
            add_meta_box(
                'metaforge_comment_meta_box',
                'MetaForge Fields',
                array($this, 'render_comment_meta_box'),
                'comment',
                'normal',
                'default'
            );
        }
    }

    public function render_comment_meta_box($comment)
    {
        wp_nonce_field('metaforge_meta_box_nonce', 'metaforge_meta_box_nonce_field');
        $groups = $this->field_manager->get_groups_by_context(
            array(
                'comment' => 'all',
            )
        );
        foreach ($groups as $group) {
            echo '<div class="mfe-comment-edit-group">';
            echo '<h3>' . esc_html($group['group_name']) . '</h3>';
            foreach ($group['fields'] as $field) {
                if (!is_array($field) || empty($field['name'])) {
                    continue;
                }
                $value = get_comment_meta($comment->comment_ID, $field['name'], true);
                if (in_array($field['type'], array('repeater', 'group', 'flexible_content', 'accordion'), true)) {
                    if (!is_array($value)) {
                        $value = array();
                    } else {
                        $value = $this->strip_template_rows($value);
                        if (in_array($field['type'], array('repeater', 'flexible_content'), true)) {
                            $value = array_values($value);
                        }
                    }
                }
                MetaForge_FieldManager::render_field($field, $value);
            }
            echo '</div>';
        }
    }

    public function save_comment_fields($comment_id)
    {
        if (
            !isset($_POST['metaforge_meta_box_nonce_field']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['metaforge_meta_box_nonce_field'])), 'metaforge_meta_box_nonce')
        ) {
            return;
        }

        if (!current_user_can('edit_comment', $comment_id)) {
            return;
        }

        $groups = $this->field_manager->get_groups_by_context(
            array(
                'comment' => 'all',
            )
        );
        $this->save_fields($comment_id, 'comment', $groups);
    }


    public function save_revision_meta($revision_id, $post_id)
    {
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $post_type = get_post_type($post_id);
        $groups = $this->field_manager->get_groups_by_context(array('post_type' => $post_type));
        if (empty($groups)) {
            return;
        }

        foreach ($groups as $group) {
            foreach ($group['fields'] ?? array() as $field) {
                $name = $field['name'] ?? '';
                if (!$name) {
                    continue;
                }

                $value = get_post_meta($post_id, $name, true);
                if ($value !== '') {
                    update_post_meta($revision_id, '_metaforge_rev_' . $name, $value);
                }
            }
        }
    }

    public function restore_revision_meta($post_id, $revision_id)
    {
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $post_type = get_post_type($post_id);
        $groups = $this->field_manager->get_groups_by_context(array('post_type' => $post_type));
        if (empty($groups)) {
            return;
        }

        foreach ($groups as $group) {
            foreach ($group['fields'] ?? array() as $field) {
                $name = $field['name'] ?? '';
                if (!$name) {
                    continue;
                }

                $value = get_post_meta($revision_id, '_metaforge_rev_' . $name, true);
                if ($value !== '') {
                    update_post_meta($post_id, $name, $value);
                } else {
                    delete_post_meta($post_id, $name);
                }
            }
        }
    }

    public function add_revision_fields_to_diff($fields)
    {
        $all_groups = get_transient('metaforge_all_field_groups_cache');
        if (is_array($all_groups)) {
            foreach ($all_groups as $group) {
                foreach ($group['fields'] ?? array() as $field) {
                    $name = $field['name'] ?? '';
                    if ($name) {
                        $fields['metaforge_field_' . $name] = $field['label'] ?? $name;
                    }
                }
            }
        }
        return $fields;
    }


    private function strip_template_rows($data)
    {
        if (!is_array($data)) {
            return $data;
        }
        $out = array();
        foreach ($data as $k => $v) {
            if ((string) $k === '999') {
                continue;
            }
            $out[$k] = is_array($v) ? $this->strip_template_rows($v) : $v;
        }
        return $out;
    }

    /**
     * Recursively sanitize field values using standard post HTML sanitization.
     *
     * @param mixed $value The raw value to sanitize.
     * @return mixed
     */
    private function sanitize_recursive($value)
    {
        if (is_array($value)) {
            $out = array();
            foreach ($value as $k => $v) {
                $out[$k] = $this->sanitize_recursive($v);
            }
            return $out;
        }

        return wp_kses_post(wp_unslash((string) $value));
    }

    public function ajax_update_group_order()
    {
        check_ajax_referer('metaforge_reorder_nonce', 'nonce');
        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error('Forbidden');
        }

        $order = isset($_POST['order']) ? array_map('absint', wp_unslash((array) $_POST['order'])) : array();
        if (empty($order)) {
            wp_send_json_error('Empty order');
        }

        // Update menu_order on each metaforge_group CPT post.
        // This matches the storage model used everywhere else in the plugin.
        foreach ($order as $position => $post_id) {
            if ($post_id <= 0) {
                continue;
            }
            wp_update_post(
                array(
                    'ID' => $post_id,
                    'menu_order' => $position,
                )
            );
        }

        self::clear_cache();

        wp_send_json_success('Order updated');
    }

    public function ajax_delete_group()
    {
        check_ajax_referer('metaforge_delete_group_nonce', 'nonce');
        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $index = isset($_POST['index']) ? absint(wp_unslash($_POST['index'])) : null;
        if ($index === null || $index <= 0) {
            wp_send_json_error(array('message' => 'Invalid group specified.'));
        }

        $post = get_post($index);
        if (!$post || $post->post_type !== 'metaforge_group') {
            wp_send_json_error(array('message' => 'Field group not found.'));
        }

        $is_permanent = isset($_POST['permanent']) && ($_POST['permanent'] === '1' || $_POST['permanent'] === 'true');
        if ($post->post_status === 'trash' || $is_permanent) {
            MetaForge_JSONSyncManager::delete_group($index);
            wp_delete_post($index, true);
            self::clear_cache();
            wp_send_json_success(array('action' => 'deleted_permanently'));
        } else {
            MetaForge_JSONSyncManager::delete_group($index);
            wp_trash_post($index);
            self::clear_cache();
            wp_send_json_success(array('action' => 'trashed'));
        }
    }

    public function ajax_restore_group()
    {
        if (!check_ajax_referer('metaforge_restore_group_nonce', 'nonce', false) && !check_ajax_referer('metaforge_delete_group_nonce', 'nonce', false)) {
            wp_send_json_error(array('message' => 'Security check failed.'));
        }
        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $index = isset($_POST['index']) ? absint(wp_unslash($_POST['index'])) : 0;
        if ($index <= 0) {
            wp_send_json_error(array('message' => 'Invalid group specified.'));
        }

        $res = self::restore_group($index);
        if ($res && !empty($res['success'])) {
            wp_send_json_success($res);
        }

        wp_send_json_error(array('message' => 'Failed to restore field group.'));
    }

    /**
     * Restore a field group to Draft with duplicate slug & name conflict handling.
     *
     * @param int $post_id Post ID to restore.
     * @return array Result info.
     */
    public static function restore_group($post_id)
    {
        $post_id = absint($post_id);
        if (!$post_id) {
            return array('success' => false);
        }

        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'metaforge_group') {
            return array('success' => false);
        }

        wp_untrash_post($post_id);

        global $wpdb;
        $current_title = $post->post_title;

        // Duplicate check among active/draft groups
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Conflict check for restoring groups.
        $duplicate = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'metaforge_group' AND post_title = %s AND post_status IN ('publish', 'draft') AND ID != %d LIMIT 1",
                $current_title,
                $post_id
            )
        );

        $title_changed = false;
        $new_title = $current_title;
        if ($duplicate) {
            $counter = 1;
            do {
                $counter_str = ($counter === 1) ? ' (Restored)' : ' (Restored ' . $counter . ')';
                $test_title = $current_title . $counter_str;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
                $dup_test = $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'metaforge_group' AND post_title = %s AND post_status IN ('publish', 'draft') AND ID != %d LIMIT 1",
                        $test_title,
                        $post_id
                    )
                );
                $counter++;
            } while ($dup_test && $counter < 50);

            $new_title = $test_title;
            $title_changed = true;
        }

        $config = get_post_meta($post_id, '_metaforge_group_config', true);
        if (is_array($config)) {
            $config['group_name'] = $new_title;
            if ($title_changed || empty($config['group_key'])) {
                $config['group_key'] = 'group_' . substr(md5($new_title . time() . wp_rand()), 0, 12);
            }
            update_post_meta($post_id, '_metaforge_group_config', $config);
        }

        wp_update_post(
            array(
                'ID' => $post_id,
                'post_title' => $new_title,
                'post_name' => wp_unique_post_slug(sanitize_title($new_title), $post_id, 'draft', 'metaforge_group', 0),
                'post_status' => 'draft',
            )
        );

        self::clear_cache();

        return array(
            'success' => true,
            'title_changed' => $title_changed,
            'new_title' => $new_title,
            'status' => 'draft',
        );
    }

    public function ajax_duplicate_group()
    {
        check_ajax_referer('metaforge_duplicate_group_nonce', 'nonce');
        if (!current_user_can('manage_metaforge')) {
            wp_send_json_error(array('message' => 'Unauthorized'));
        }

        $index = isset($_POST['index']) ? absint(wp_unslash($_POST['index'])) : 0;
        $new_name = isset($_POST['new_name']) ? sanitize_text_field(wp_unslash($_POST['new_name'])) : '';

        if ($index <= 0) {
            wp_send_json_error(array('message' => 'Invalid group specified.'));
        }

        if (empty(trim($new_name))) {
            wp_send_json_error(array('message' => 'Field group title cannot be empty.'));
        }

        $post = get_post($index);
        if (!$post || $post->post_type !== 'metaforge_group') {
            wp_send_json_error(array('message' => 'Field group not found.'));
        }

        $config = get_post_meta($index, '_metaforge_group_config', true);
        if (!is_array($config)) {
            wp_send_json_error(array('message' => 'Group configuration data is missing.'));
        }

        $display_title = (strpos($new_name, '_') !== false && strpos($new_name, ' ') === false)
            ? ucwords(str_replace('_', ' ', $new_name))
            : $new_name;

        // Prevent creating field groups with duplicate names
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Title duplication lookup for group duplication.
        $existing_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE (post_title = %s OR post_title = %s) AND post_type = 'metaforge_group' AND post_status != 'trash' LIMIT 1",
                $new_name,
                $display_title
            )
        );

        if ($existing_id) {
            wp_send_json_error(array('message' => sprintf('A field group named "%s" already exists. Please choose a unique name.', $display_title)));
        }

        $unique_key = 'group_' . substr(md5($new_name . microtime() . wp_rand()), 0, 12);
        $config['group_name'] = $display_title;
        $config['group_key'] = $unique_key;

        $new_post_id = wp_insert_post(
            array(
                'post_title' => $display_title,
                'post_type' => 'metaforge_group',
                'post_status' => 'publish',
                'menu_order' => $post->menu_order + 1,
            )
        );

        if (!$new_post_id || is_wp_error($new_post_id)) {
            wp_send_json_error(array('message' => 'Failed to create duplicated field group.'));
        }

        MetaForge_JSONSyncManager::save_group($new_post_id, $config);
        self::clear_cache();

        wp_send_json_success(
            array(
                'message' => 'Group duplicated successfully.',
                'new_id' => $new_post_id,
            )
        );
    }

    /**
     * Return extended safe MIME mappings for spreadsheets, documents, archives,
     * data files, modern images, fonts, and media uploads.
     *
     * @return array<string, string>
     */
    private function get_supported_upload_mimes()
    {
        $mimes = array(
            // Spreadsheets & tabular data
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xltx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.template',
            'xls' => 'application/vnd.ms-excel',
            'xlt' => 'application/vnd.ms-excel',
            'xla' => 'application/vnd.ms-excel',
            'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
            'csv' => 'text/csv',
            'tsv' => 'text/tab-separated-values',
            // Documents & e-books
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'dotx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.template',
            'doc' => 'application/msword',
            'odt' => 'application/vnd.oasis.opendocument.text',
            'rtf' => 'application/rtf',
            'pdf' => 'application/pdf',
            'epub' => 'application/epub+zip',
            'mobi' => 'application/x-mobipocket-ebook',
            // Presentations
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'ppsx' => 'application/vnd.openxmlformats-officedocument.presentationml.slideshow',
            'potx' => 'application/vnd.openxmlformats-officedocument.presentationml.template',
            'ppt|pps' => 'application/vnd.ms-powerpoint',
            'odp' => 'application/vnd.oasis.opendocument.presentation',
            // Structured data & plain text
            'json' => 'application/json',
            'xml' => 'application/xml',
            'yaml|yml' => 'application/x-yaml',
            'md' => 'text/markdown',
            'txt|log' => 'text/plain',
            'vcf' => 'text/vcard',
            'ics' => 'text/calendar',
            // Archives
            'zip' => 'application/zip',
            'rar' => 'application/vnd.rar',
            '7z' => 'application/x-7z-compressed',
            'tar' => 'application/x-tar',
            'gz|gzip' => 'application/gzip',
            // Images & design assets
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'heic' => 'image/heic',
            'heif' => 'image/heif',
            'ico' => 'image/x-icon',
            'bmp' => 'image/bmp',
            'tif|tiff' => 'image/tiff',
            'psd' => 'image/vnd.adobe.photoshop',
            'ai|eps' => 'application/postscript',
            // Web fonts
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'otf' => 'font/otf',
            'eot' => 'application/vnd.ms-fontobject',
            // Audio & video
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            'ogg|oga' => 'audio/ogg',
            'flac' => 'audio/flac',
            'm4a|aac' => 'audio/mp4',
            'mp4|m4v' => 'video/mp4',
            'webm' => 'video/webm',
            'mov|qt' => 'video/quicktime',
            'avi' => 'video/x-msvideo',
            'mkv' => 'video/x-matroska',
        );

        if (current_user_can('unfiltered_html')) {
            $mimes['svg'] = 'image/svg+xml';
            $mimes['svgz'] = 'image/svg+xml';
        }

        return apply_filters('metaforge/upload_mimes', $mimes);
    }

    /**
     * Expand WordPress allowed upload MIME types so common business, spreadsheet,
     * document, archive, font, data, and media formats upload cleanly.
     *
     * @param array $mimes Existing allowed MIME types.
     * @return array
     */
    public function filter_upload_mimes($mimes)
    {
        if (!is_array($mimes)) {
            $mimes = array();
        }

        if (!current_user_can('upload_files')) {
            return $mimes;
        }

        return array_merge($mimes, $this->get_supported_upload_mimes());
    }

    /**
     * Allow valid non-executable uploads whose PHP finfo MIME detection reports a generic
     * container type (e.g., .xlsx/.docx/.pptx detected as application/zip or application/octet-stream).
     *
     * @param array       $data      Values for the extension, mime type, and corrected filename.
     * @param string      $file      Full path to the file.
     * @param string      $filename  The name of the file.
     * @param array|null  $mimes     Allowed MIME types keyed by file extension regex.
     * @param string|null $real_mime Real MIME type detected from file contents.
     * @return array
     */
    public function verify_upload_filetype_and_ext($data, $file, $filename, $mimes, $real_mime = null)
    {
        if (!empty($data['ext']) && !empty($data['type'])) {
            return $data;
        }

        if (!current_user_can('upload_files')) {
            return $data;
        }

        $ext = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));
        if (!$ext) {
            return $data;
        }

        $blocked_extensions = array('php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar', 'exe', 'sh', 'bat', 'cmd', 'com', 'msi', 'js', 'mjs', 'vbs', 'pl', 'py', 'rb', 'cgi', 'htaccess', 'html', 'htm', 'xlsm', 'xltm', 'xlsb', 'docm', 'dotm', 'pptm');
        if (in_array($ext, $blocked_extensions, true)) {
            return $data;
        }

        $merged_mimes = is_array($mimes) ? array_merge($mimes, $this->get_supported_upload_mimes()) : $this->get_supported_upload_mimes();
        $checked = wp_check_filetype($filename, $merged_mimes);
        if (empty($checked['ext']) || empty($checked['type'])) {
            return $data;
        }

        if (empty($real_mime) && !empty($file) && is_readable($file) && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $detected = finfo_file($finfo, $file);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    $real_mime = $detected;
                }
            }
        }

        $blocked_real_mimes = array('text/x-php', 'application/x-php', 'application/x-httpd-php', 'application/x-executable', 'application/x-msdownload', 'application/x-sh', 'text/html');
        if ($real_mime && in_array(strtolower((string) $real_mime), $blocked_real_mimes, true)) {
            return $data;
        }

        $data['ext'] = $checked['ext'];
        $data['type'] = $checked['type'];
        $data['proper_filename'] = $filename;

        return $data;
    }
}
