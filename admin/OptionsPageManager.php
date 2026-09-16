<?php
/**
 * MetaForge Engine — Options Page Manager
 *
 * Allows admins to create custom WordPress admin pages and assign
 * MetaForge field groups to them (e.g., "Theme Settings", "Footer Config").
 *
 * Values are stored as individual post meta keys under a dedicated options post.
 * Use `mfe_get_option($field_name)` to retrieve values in templates.
 */

if (!defined('ABSPATH'))
    exit;

class MFE_OptionsPageManager
{
    /** The option key storing user-defined options pages config. */
    const OPTION_KEY = 'mfe_options_pages';

    /** Hidden WP post type used to store options values. */
    const STORAGE_POST_TYPE = 'mfe_options_store';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'register_options_manager_page'], 35);
        add_action('admin_menu', [$this, 'register_options_pages'], 40);
        add_action('admin_init', [$this, 'handle_options_page_config_save']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_sidebar_menu_assets']);
    }

    /**
     * Add the "Options Pages" management page under MetaForge menu.
     */
    public function register_options_manager_page()
    {
        add_submenu_page(
            'metaforge',
            'Options Pages',
            'Options Pages',
            'manage_metaforge',
            'mfe_options_pages',
            [$this, 'render_manager_page']
        );

        add_submenu_page(
            null,
            'Add Options',
            'Add Options',
            'manage_metaforge',
            'mfe_options_pages_add',
            '__return_null'
        );
    }

    /**
     * Dynamically register each user-configured options page in the WP sidebar.
     */
    public function register_options_pages()
    {
        $pages = get_option(self::OPTION_KEY, []);
        if (empty($pages))
            return;

        foreach ($pages as $page) {
            $slug = sanitize_key($page['slug'] ?? '');
            $title = sanitize_text_field($page['title'] ?? 'Options');
            $parent = $page['parent'] ?? 'mfe_options_pages';
            if (!$slug)
                continue;

            $wp_parent = ($parent === 'mfe_options_pages') ? 'metaforge' : $parent;

            if ($wp_parent === 'none') {
                // Register as a new top-level menu page
                add_menu_page(
                    $title,
                    $title,
                    'manage_metaforge',
                    'mfe_opts_' . $slug,
                    function () use ($page) {
                        $this->render_options_page($page);
                    },
                    'dashicons-admin-generic'
                );
                // Also add a submenu item pointing to itself so the parent name is inherited properly
                add_submenu_page(
                    'mfe_opts_' . $slug,
                    $title,
                    $title,
                    'manage_metaforge',
                    'mfe_opts_' . $slug,
                    null
                );
            } else {
                add_submenu_page(
                    $wp_parent,
                    $title,
                    $title,
                    'manage_metaforge',
                    'mfe_opts_' . $slug,
                    function () use ($page) {
                        $this->render_options_page($page);
                    }
                );
            }
        }
    }

    /**
     * Render the Options Pages management screen (where you add/edit option pages).
     */
    public function render_manager_page()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI action parameter.
        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';

        if ($action === 'add' || $action === 'edit') {
            $this->render_form();
            return;
        }

        $this->render_list();
    }

    private function render_list()
    {
        require_once MFE_PATH . 'admin/OptionsPageListTable.php';
        $list_table = new MFE_OptionsPageListTable();
        $list_table->prepare_items();

        $add_url = admin_url('admin.php?page=mfe_options_pages&action=add');
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only search query string parameter.
        $s_val = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';
        $is_empty = empty($list_table->items) && empty($s_val);
        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('options_pages'); ?>
            <?php
            ob_start();
            ?>
            <form method="get" class="mfe-search-form" style="width:260px;">
                <input type="hidden" name="page" value="mfe_options_pages">
                <div class="mfe-search-wrap">
                    <span class="mfe-search-icon"><span class="dashicons dashicons-search"></span></span>
                    <input type="search" name="s" value="<?php echo esc_attr($s_val); ?>" placeholder="Search options pages...">
                    <button type="submit">Search</button>
                </div>
            </form>
            <?php
            $search_html = ob_get_clean();
            MFE_AdminHeader::render_sub_header('Options Pages', $add_url, $search_html);

            // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only error notice flag.
            if (isset($_GET['mfe_error']) && sanitize_text_field(wp_unslash($_GET['mfe_error'])) === 'duplicate'):
                ?>
                <div class="mfe-notice-error">
                    <p>Error: An options page with that slug already exists.</p>
                </div>
                <?php
            endif;
            // phpcs:enable WordPress.Security.NonceVerification.Recommended
            ?>

            <?php if ($is_empty): ?>
                <?php MFE_AdminHeader::render_empty_state('options_pages', $add_url); ?>
            <?php else: ?>
                <form method="get" class="mfe-list-form">
                    <input type="hidden" name="page" value="mfe_options_pages">
                    <?php wp_nonce_field('mfe_bulk_options_pages', 'mfe_bulk_options_pages_nonce'); ?>
                    <?php $list_table->views(); ?>
                    <?php $list_table->display(); ?>
                </form>
            <?php endif; ?>
            <?php MFE_AdminHeader::render_footer(); ?>
        </div>
        <?php
    }

    private function render_form()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only UI parameters.
        $action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : 'add';
        $edit_index = ($action === 'edit' && isset($_GET['index'])) ? intval(wp_unslash($_GET['index'])) : null;
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        $title = '';
        $slug = '';
        $parent = 'mfe_options_pages';
        $is_edit = $edit_index !== null;

        if ($is_edit) {
            $pages = get_option(self::OPTION_KEY, []);
            if (isset($pages[$edit_index])) {
                $title = $pages[$edit_index]['title'] ?? '';
                $slug = $pages[$edit_index]['slug'] ?? '';
                $parent = $pages[$edit_index]['parent'] ?? 'mfe_options_pages';
            }
        }

        $all_pages = get_option(self::OPTION_KEY, []);
        $existing_slugs = [];
        foreach ($all_pages as $idx => $p) {
            if ($is_edit && intval($edit_index) === $idx) {
                continue;
            }
            if (!empty($p['slug'])) {
                $existing_slugs[] = $p['slug'];
            }
        }
        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('options_pages'); ?>
            <form method="post" action="" data-existing-slugs="<?php echo esc_attr(wp_json_encode($existing_slugs)); ?>">
                <?php wp_nonce_field('mfe_save_opts_page', 'mfe_opts_page_nonce'); ?>
                <input type="hidden" name="mfe_action" value="save_options_page">
                <?php if ($is_edit): ?>
                    <input type="hidden" name="mfe_edit_index" value="<?php echo intval($edit_index); ?>">
                    <input type="hidden" name="mfe_old_slug" value="<?php echo esc_attr($slug); ?>">
                <?php endif; ?>

                <div class="mfe-top-bar">
                    <div class="mfe-top-bar-left">
                        <h1><?php echo $is_edit ? 'Edit Options Page' : 'Add Options Page'; ?></h1>
                        <?php if (isset($_GET['mfe_error']) && sanitize_text_field(wp_unslash($_GET['mfe_error'])) === 'duplicate'): ?>
                            <span style="display:inline-flex;align-items:center;gap:5px;background:#fef3c7;color:#92400e;border:1px solid #f59e0b;border-radius:5px;padding:4px 10px;font-size:12px;font-weight:600;margin-left:15px;">
                                <span class="dashicons dashicons-warning" style="font-size:14px;width:14px;height:14px;"></span>
                                An options page with that slug already exists.
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="mfe-top-bar-right">
                        <a href="admin.php?page=mfe_options_pages" class="mfe-btn-secondary">← Back</a>
                        <button type="submit" class="mfe-btn-primary">
                            <span class="dashicons dashicons-saved"></span> <?php echo $is_edit ? 'Save Changes' : 'Save Options Page'; ?>
                        </button>
                    </div>
                </div>

                <div class="mfe-builder-wrap" style="margin-top:20px;">
                    <div class="mfe-card">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left" style="display:flex; align-items:center; gap:8px;">
                                <span class="dashicons dashicons-admin-generic" style="color:#2563eb;"></span>
                                <strong>Options Page Settings</strong>
                            </div>
                        </div>
                        <div class="mfe-card-body">
                            <div class="mfe-setting-row">
                                <div class="mfe-setting-label">Page Title <small>e.g. Theme Settings</small></div>
                                <div class="mfe-setting-input">
                                    <input id="mfe_opts_title" type="text" name="mfe_opts_title" value="<?php echo esc_attr($title); ?>"
                                        placeholder="e.g. Theme Settings" required>
                                </div>
                            </div>
                            <div class="mfe-setting-row">
                                <div class="mfe-setting-label">Page Slug <small>e.g. theme_settings</small></div>
                                <div class="mfe-setting-input">
                                    <input id="mfe_opts_slug" type="text" name="mfe_opts_slug" value="<?php echo esc_attr($slug); ?>"
                                        placeholder="e.g. theme_settings" required>
                                    <p class="description" style="margin-top:5px; color:#9ca3af; font-size:12px;">Lowercase, underscores only. Used as the menu slug.</p>
                                </div>
                            </div>
                            <div class="mfe-setting-row" style="border-bottom:none;">
                                <div class="mfe-setting-label">Parent Menu <small>Where this page appears in the WordPress sidebar</small></div>
                                <div class="mfe-setting-input">
                                    <select name="mfe_opts_parent" id="mfe_opts_parent">
                                        <option value="mfe_options_pages" <?php selected($parent, 'mfe_options_pages'); ?>>MetaForge Menu</option>
                                        <option value="none" <?php selected($parent, 'none'); ?>>Top-level Menu Page (Standalone)</option>
                                        <option value="options-general.php" <?php selected($parent, 'options-general.php'); ?>>Settings Menu</option>
                                        <option value="tools.php" <?php selected($parent, 'tools.php'); ?>>Tools Menu</option>
                                        <option value="edit.php" <?php selected($parent, 'edit.php'); ?>>Posts Menu</option>
                                        <option value="edit.php?post_type=page" <?php selected($parent, 'edit.php?post_type=page'); ?>>Pages Menu</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <?php MFE_AdminHeader::render_footer(); ?>
        </div>
        <?php
    }

    /**
     * Handle adding/editing/deleting an options page from the manager.
     */
    public function handle_options_page_config_save()
    {
        if (!is_admin() || !current_user_can('manage_metaforge'))
            return;

        if (isset($_POST['mfe_action']) && $_POST['mfe_action'] === 'save_options_page') {
            check_admin_referer('mfe_save_opts_page', 'mfe_opts_page_nonce');

            $title = sanitize_text_field(wp_unslash($_POST['mfe_opts_title'] ?? ''));
            $slug = sanitize_key(wp_unslash($_POST['mfe_opts_slug'] ?? ''));
            $parent = sanitize_text_field(wp_unslash($_POST['mfe_opts_parent'] ?? 'mfe_options_pages'));

            $edit_index = isset($_POST['mfe_edit_index']) ? intval($_POST['mfe_edit_index']) : null;
            $old_slug = isset($_POST['mfe_old_slug']) ? sanitize_key($_POST['mfe_old_slug']) : '';

            if ($title && $slug) {
                $pages = get_option(self::OPTION_KEY, []);

                foreach ($pages as $idx => $existing) {
                    if ($edit_index !== null && $edit_index === $idx) {
                        continue;
                    }
                    if (($existing['slug'] ?? '') === $slug) {
                        wp_safe_redirect(admin_url('admin.php?page=mfe_options_pages&mfe_error=duplicate'));
                        exit;
                    }
                }

                $page_data = [
                    'title' => $title,
                    'slug' => $slug,
                    'parent' => $parent
                ];

                if ($edit_index !== null && isset($pages[$edit_index])) {
                    $pages[$edit_index] = $page_data;
                } else {
                    $pages[] = $page_data;
                }

                update_option(self::OPTION_KEY, $pages);
                $this->get_or_create_store_post($slug, $title);

                if ($old_slug && $old_slug !== $slug) {
                    $this->update_field_groups_options_page_slug($old_slug, $slug);
                }
            }
            wp_safe_redirect(admin_url('admin.php?page=mfe_options_pages'));
            exit;
        }

        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['index'])) {
            check_admin_referer('mfe_delete_opts_page');

            $pages = get_option(self::OPTION_KEY, []);
            $index = intval($_GET['index']);
            if (isset($pages[$index])) {
                unset($pages[$index]);
                update_option(self::OPTION_KEY, array_values($pages));
            }
            wp_safe_redirect(admin_url('admin.php?page=mfe_options_pages'));
            exit;
        }
    }

    private function update_field_groups_options_page_slug($old_slug, $new_slug)
    {
        $posts = get_posts([
            'post_type' => 'mfe_field_group',
            'posts_per_page' => -1,
            'post_status' => 'any',
        ]);

        foreach ($posts as $post) {
            $rules = get_post_meta($post->ID, 'rules', true);
            if (!is_array($rules))
                continue;

            $updated = false;
            foreach ($rules as &$group_rules) {
                if (!is_array($group_rules))
                    continue;
                foreach ($group_rules as &$rule) {
                    if (($rule['param'] ?? '') === 'options_page' && ($rule['value'] ?? '') === $old_slug) {
                        $rule['value'] = $new_slug;
                        $updated = true;
                    }
                }
            }

            if ($updated) {
                update_post_meta($post->ID, 'rules', $rules);
            }
        }

        MFE_Loader::clear_cache();
    }

    /**
     * Render a user-defined options page with MetaForge fields.
     */
    public function render_options_page(array $page)
    {
        $slug = sanitize_key($page['slug']);
        $title = esc_html($page['title']);
        $store_id = $this->get_or_create_store_post($slug, $page['title']);

        // Get all field groups assigned to this options page
        $groups = $this->get_groups_for_options_page($slug);

        $saved = false;
        if (isset($_POST['mfe_save_options'])) {
            check_admin_referer('mfe_options_save_' . $slug, 'mfe_options_nonce');
            if (current_user_can('manage_metaforge')) {
                if (!empty($_POST['mfe_opts_json'])) {
                    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw JSON payload unslashed and sanitized via map_deep below.
                    $raw_json = wp_unslash($_POST['mfe_opts_json']);
                    $json_data = json_decode($raw_json, true);
                    if (is_array($json_data)) {
                        $_POST['mfe_option'] = map_deep($json_data, 'sanitize_textarea_field');
                    }
                }
                $options_input = isset($_POST['mfe_option']) && is_array($_POST['mfe_option']) ? map_deep(wp_unslash($_POST['mfe_option']), 'sanitize_textarea_field') : [];
                $this->save_options_values($store_id, $groups, $options_input);
                $saved = true;
            }
        }
        ?>
        <div class="wrap mfe-wrap">
            <?php if (empty($groups)): ?>
                <div class="mfe-notice-warning">
                    <p>No field groups are assigned to this options page yet. <a
                            href="<?php echo esc_url(admin_url('admin.php?page=metaforge&action=add')); ?>">Create a Field Group</a>
                        and set its Location to <strong>Options Page → <?php echo esc_html($title); ?></strong>.</p>
                </div>
            <?php else: ?>
                <form method="post">
                    <?php wp_nonce_field('mfe_options_save_' . $slug, 'mfe_options_nonce'); ?>
                    <input type="hidden" name="mfe_save_options" value="1">

                    <div class="mfe-top-bar">
                        <div class="mfe-top-bar-left">
                            <h1><?php echo esc_html($title); ?></h1>
                        </div>
                        <div class="mfe-top-bar-right">
                            <button type="submit" class="mfe-btn-primary">
                                <span class="dashicons dashicons-saved"></span> Save Options
                            </button>
                        </div>
                    </div>

                    <?php if ($saved): ?>
                        <div class="mfe-notice-success">
                            <p>Options saved successfully.</p>
                        </div>
                    <?php endif; ?>

                    <div class="mfe-builder-wrap" style="margin-top:20px;">
                        <?php foreach ($groups as $group): ?>
                            <?php if (empty($group['fields']))
                                continue; ?>
                            <div class="mfe-post-edit-group" style="margin-bottom:20px;">
                                <?php if (strtolower($group['group_name'] ?? '') !== strtolower($title)): ?>
                                    <h3><?php echo esc_html($group['group_name'] ?? 'Settings'); ?></h3>
                                <?php endif; ?>
                                <?php foreach ($group['fields'] as $field): ?>
                                    <?php
                                    $field_name = $field['name'] ?? '';
                                    if (!$field_name)
                                        continue;
                                    $value = get_post_meta($store_id, $field_name, true);
                                    if (in_array($field['type'] ?? '', ['repeater', 'group'], true)) {
                                        if (!is_array($value)) {
                                            $value = [];
                                        } else {
                                            $value = $this->strip_template_rows_options($value);
                                            if (($field['type'] ?? '') === 'repeater') {
                                                $value = array_values($value);
                                            }
                                        }
                                    }
                                    MFE_FieldManager::render_field($field, $value, 'mfe_option[' . esc_attr($field_name) . ']');
                                    ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mfe-bottom-bar"
                        style="margin-top:20px; padding:15px 20px; background:#fff; border:1px solid #e2e8f0; border-radius:8px; display:flex; justify-content:flex-end;">
                        <button type="submit" class="mfe-btn-primary">
                            <span class="dashicons dashicons-saved"></span> Save Options
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * Save submitted options values to post meta on the store post.
     */
    private function save_options_values(int $store_id, array $groups, array $submitted)
    {
        // Build the embed fields map
        $embed_fields = [];
        foreach ($groups as $group) {
            foreach ($group['fields'] ?? [] as $f) {
                if (!empty($f['allow_embed'])) {
                    $embed_fields[$f['name']] = true;
                }
                if (!empty($f['sub_fields']) && is_array($f['sub_fields'])) {
                    foreach ($f['sub_fields'] as $sf) {
                        if (!empty($sf['allow_embed']) && !empty($sf['name'])) {
                            $embed_fields[$sf['name']] = true;
                        }
                    }
                }
            }
        }

        foreach ($groups as $group) {
            foreach ($group['fields'] ?? [] as $field) {
                $name = $field['name'] ?? '';
                $type = $field['type'] ?? 'text';
                if (!$name)
                    continue;

                $raw = $submitted[$name] ?? null;
                if ($raw === null) {
                    if ($type === 'repeater') {
                        $raw = [];
                    } else {
                        delete_post_meta($store_id, $name);
                        continue;
                    }
                }

                if (!empty($embed_fields[$name])) {
                    $field['allow_embed'] = 1;
                }

                // Sanitize based on field type to preserve data integrity
                $registry_instance = MFE_Field_Registry::get_field_type($type);
                if ($registry_instance) {
                    $clean = $registry_instance->sanitize($raw, $field);
                    if (is_array($clean) && in_array($type, ['repeater', 'group'], true)) {
                        $clean = $this->strip_template_rows_options($clean);
                        if ($type === 'repeater') {
                            $clean = array_values($clean);
                        }
                    }
                } else {
                    switch ($type) {
                        case 'textarea':
                        case 'wysiwyg':
                            $is_embed = !empty($embed_fields[$name]);
                            if ($is_embed) {
                                $allowed = array_merge(wp_kses_allowed_html('post'), [
                                    'iframe' => [
                                        'src' => true,
                                        'width' => true,
                                        'height' => true,
                                        'frameborder' => true,
                                        'allowfullscreen' => true,
                                        'allow' => true,
                                        'title' => true,
                                        'loading' => true,
                                        'sandbox' => true,
                                        'style' => true,
                                        'class' => true,
                                        'id' => true,
                                        'name' => true,
                                        'referrerpolicy' => true,
                                    ],
                                    'script' => [
                                        'src' => true,
                                        'type' => true,
                                        'async' => true,
                                        'defer' => true,
                                        'id' => true,
                                    ],
                                ]);
                                $clean = wp_kses(wp_unslash((string) $raw), $allowed);
                            } else {
                                $clean = wp_kses_post($raw);
                            }
                            break;
                        case 'true_false':
                            $clean = (bool) $raw ? 1 : 0;
                            break;
                        case 'checkbox':
                        case 'taxonomy':
                            // Multi-value: store as serialized array
                            $clean = is_array($raw)
                                ? array_map('sanitize_text_field', $raw)
                                : sanitize_text_field($raw);
                            break;
                        case 'image':
                        case 'file':
                            $clean = absint($raw);
                            break;
                        case 'repeater':
                        case 'group':
                            $is_embed = !empty($embed_fields[$name]);
                            $clean = $this->sanitize_recursive_options($raw, $is_embed, $embed_fields);
                            if (is_array($clean)) {
                                $clean = $this->strip_template_rows_options($clean);
                                if ($type === 'repeater') {
                                    $clean = array_values($clean);
                                }
                            }
                            break;
                        case 'link':
                            $clean = is_array($raw) ? [
                                'url' => esc_url_raw($raw['url'] ?? ''),
                                'text' => sanitize_text_field($raw['text'] ?? ($raw['title'] ?? '')),
                                'target' => in_array($raw['target'] ?? '', ['', '_blank']) ? ($raw['target'] ?? '') : '',
                            ] : sanitize_text_field($raw);
                            break;
                        default:
                            $clean = sanitize_text_field($raw);
                    }
                }
                update_post_meta($store_id, $name, $clean);
            }
        }
    }

    /**
     * Get all field groups whose location rule targets a specific options page slug.
     *
     * P-2: Reads from the shared mfe_all_field_groups_cache transient (same one used
     * everywhere else) instead of issuing a raw get_posts() on every options page render.
     */
    public function get_groups_for_options_page(string $slug): array
    {
        // Re-use the same transient populated by MFE_FieldManager::get_groups_by_post_type().
        $all_groups = get_transient('mfe_all_field_groups_cache');

        if (false === $all_groups) {
            // Cache miss: hydrate it the same way FieldManager does.
            $posts = get_posts([
                'post_type' => 'mfe_field_group',
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'orderby' => 'menu_order',
                'order' => 'ASC',
            ]);
            $all_groups = [];
            foreach ($posts as $post) {
                $config = get_post_meta($post->ID, '_mfe_group_config', true);
                if (is_array($config)) {
                    $all_groups[] = $config;
                }
            }
            set_transient('mfe_all_field_groups_cache', $all_groups, HOUR_IN_SECONDS * 24);
        }

        $result = [];
        foreach ($all_groups as $config) {
            if (!is_array($config))
                continue;
            foreach ($config['location_rules'] ?? [] as $rule_group) {
                foreach ($rule_group as $rule) {
                    if (($rule['param'] ?? '') === 'options_page' && ($rule['value'] ?? '') === $slug) {
                        $result[] = $config;
                        break 2;
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Ensure a backing store post exists for the given options page slug.
     * Returns the post ID.
     */
    private function get_or_create_store_post(string $slug, string $title): int
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Storage post ID lookup via custom post type query.
        $post_id = $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_title = %s AND post_type = %s AND post_status = 'publish' LIMIT 1",
            $slug,
            self::STORAGE_POST_TYPE
        ));

        if ($post_id) {
            return intval($post_id);
        }

        return wp_insert_post([
            'post_title' => $slug,
            'post_type' => self::STORAGE_POST_TYPE,
            'post_status' => 'publish',
        ]);
    }

    private function sanitize_recursive_options($value, $allow_embed = false, $embed_fields = [])
    {
        if (is_array($value)) {
            $out = [];
            foreach ($value as $k => $v) {
                $child_embed = $allow_embed || !empty($embed_fields[$k]);
                $out[$k] = $this->sanitize_recursive_options($v, $child_embed, $embed_fields);
            }
            return $out;
        }

        if ($allow_embed) {
            $allowed = array_merge(wp_kses_allowed_html('post'), [
                'iframe' => [
                    'src' => true,
                    'width' => true,
                    'height' => true,
                    'frameborder' => true,
                    'allowfullscreen' => true,
                    'allow' => true,
                    'title' => true,
                    'loading' => true,
                    'sandbox' => true,
                    'style' => true,
                    'class' => true,
                    'id' => true,
                    'name' => true,
                    'referrerpolicy' => true,
                ],
                'script' => [
                    'src' => true,
                    'type' => true,
                    'async' => true,
                    'defer' => true,
                    'id' => true,
                ],
            ]);
            return wp_kses(wp_unslash((string) $value), $allowed);
        }

        return wp_kses_post(wp_unslash((string) $value));
    }

    private function strip_template_rows_options($data)
    {
        if (!is_array($data)) {
            return $data;
        }
        $out = [];
        foreach ($data as $k => $v) {
            if ((string) $k === '999') {
                continue;
            }
            $out[$k] = is_array($v) ? $this->strip_template_rows_options($v) : $v;
        }
        return $out;
    }

    public function enqueue_sidebar_menu_assets()
    {
        $custom_css = '
        #toplevel_page_metaforge ul.wp-submenu > li:has(a[href*="page=mfe_opts_"]):not(:has(ul.mfe-sidebar-sub-submenu)),
        #toplevel_page_metaforge ul.wp-submenu > li:has(a[href*="page=mfe_post_types"][href*="action=add"]):not(:has(ul.mfe-sidebar-sub-submenu)),
        #toplevel_page_metaforge ul.wp-submenu > li:has(a[href*="page=mfe_taxonomies"][href*="action=add"]):not(:has(ul.mfe-sidebar-sub-submenu)),
        #toplevel_page_metaforge ul.wp-submenu > li:has(a[href*="page=mfe_options_pages"][href*="action=add"]):not(:has(ul.mfe-sidebar-sub-submenu)) {
            display: none;
        }
        #toplevel_page_metaforge ul.wp-submenu li {
            position: relative !important;
        }
        #toplevel_page_metaforge .mfe-sidebar-sub-submenu {
            display: none;
            position: absolute !important;
            left: 100% !important;
            top: -4px !important;
            min-width: 160px !important;
            background: #2c3338 !important;
            box-shadow: 2px 2px 8px rgba(0,0,0,0.15) !important;
            border-left: 1px solid rgba(255,255,255,0.07) !important;
            margin: 0 !important;
            padding: 4px 0 !important;
            list-style: none !important;
            z-index: 99999 !important;
        }
        #toplevel_page_metaforge .mfe-sidebar-sub-submenu li {
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
        }
        #toplevel_page_metaforge .mfe-sidebar-sub-submenu a {
            font-size: 13px !important;
            padding: 6px 12px !important;
            color: rgba(240, 246, 252, 0.7) !important;
            display: block !important;
            text-decoration: none !important;
        }
        #toplevel_page_metaforge .mfe-sidebar-sub-submenu a:hover {
            color: #72aee6 !important;
            background: rgba(255,255,255,0.04) !important;
        }
        #toplevel_page_metaforge .mfe-sidebar-sub-submenu li.current a {
            color: #fff !important;
            font-weight: 600 !important;
            background: rgba(255,255,255,0.08) !important;
        }
        #toplevel_page_metaforge ul.wp-submenu > li:has(ul.mfe-sidebar-sub-submenu) > a::after {
            content: "\f345";
            font-family: dashicons;
            float: right;
            font-size: 14px;
            line-height: 1.5;
            color: rgba(240, 246, 252, 0.4);
            transition: color 0.1s ease-in-out;
            margin-right: 4px;
        }
        #toplevel_page_metaforge ul.wp-submenu > li:has(ul.mfe-sidebar-sub-submenu):hover > a::after {
            color: #72aee6;
        }';

        $custom_js = '
        jQuery(document).ready(function($) {
            var $metaforgeSubmenu = $("#toplevel_page_metaforge ul.wp-submenu");
            if ($metaforgeSubmenu.length > 0) {
                function setupFlyout($parentLi, $childItems) {
                    if ($parentLi.length > 0 && $childItems.length > 0) {
                        var $subSubmenu = $(\'<ul class="mfe-sidebar-sub-submenu"></ul>\');
                        $childItems.appendTo($subSubmenu);
                        $parentLi.append($subSubmenu);
                        $parentLi.hover(
                            function() { $subSubmenu.stop(true, true).fadeIn(150); },
                            function() { $subSubmenu.stop(true, true).fadeOut(150); }
                        );
                    }
                }
                setupFlyout(
                    $metaforgeSubmenu.find(\'li:has(a[href="admin.php?page=mfe_options_pages"])\'),
                    $metaforgeSubmenu.find(\'li:has(a[href*="page=mfe_options_pages"][href*="action=add"]), li:has(a[href*="page=mfe_opts_"])\')
                );
            }
        });';

        wp_add_inline_style('mfe-admin-css', $custom_css);
        wp_add_inline_script('mfe-admin-js', $custom_js);
    }
}
