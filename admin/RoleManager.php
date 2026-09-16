<?php
/**
 * MetaForge Engine — Role Manager / Access Control
 *
 * Allows administrators to restrict access to specific WordPress modules (menus/pages)
 * for standard or custom user roles. Elevates capabilities dynamically for allowed modules.
 */

if (!defined('ABSPATH')) {
    exit;
}

class MFE_RoleManager
{
    public function __construct()
    {
        // add_action('admin_menu', [$this, 'admin_menu'], 15); // Removed from sidebar as requested
        add_action('admin_menu', [$this, 'restrict_menu_access'], 9999);
        add_action('admin_init', [$this, 'restrict_page_access'], 1);
        add_action('admin_init', [$this, 'handle_save']);
        add_action('admin_init', [$this, 'handle_role_actions']);
        add_filter('user_has_cap', [$this, 'dynamic_role_capabilities'], 10, 4);
        add_filter('map_meta_cap', [$this, 'map_privacy_capabilities'], 10, 4);
    }

    public function admin_menu()
    {
        add_submenu_page(
            'metaforge',
            'Role Manager',
            'Role Manager',
            'manage_metaforge',
            'mfe_role_manager',
            [$this, 'render_admin_page']
        );
    }

    /**
     * Clean and retrieve all registered menus and submenus from the global variables.
     * Also updates the option mapping slugs to required capabilities.
     */
    private function get_all_menus()
    {
        global $menu, $submenu;
        $result = [];
        $cap_map = [];

        if (empty($menu)) {
            return $result;
        }

        foreach ($menu as $item) {
            if (empty($item[0]) || empty($item[2])) {
                continue;
            }

            // Skip menu separators
            if (strpos($item[4] ?? '', 'wp-menu-separator') !== false) {
                continue;
            }

            $title = $item[0];
            $slug = $item[2];
            $cap = $item[1];

            // Strip badges, HTML tags
            $clean_title = preg_replace('/<span.*<\/span>/U', '', $title);
            $clean_title = wp_strip_all_tags(trim($clean_title));
            if (empty($clean_title)) {
                $clean_title = $slug;
            }

            $cap_map[$slug] = $cap;

            $sub_items = [];
            if (!empty($submenu[$slug])) {
                foreach ($submenu[$slug] as $sub_item) {
                    if (empty($sub_item[0]) || empty($sub_item[2])) {
                        continue;
                    }
                    $sub_title = $sub_item[0];
                    $sub_slug = $sub_item[2];
                    $sub_cap = $sub_item[1];

                    $clean_sub_title = preg_replace('/<span.*<\/span>/U', '', $sub_title);
                    $clean_sub_title = wp_strip_all_tags(trim($clean_sub_title));
                    if (empty($clean_sub_title)) {
                        $clean_sub_title = $sub_slug;
                    }

                    $cap_map[$sub_slug] = $sub_cap;

                    $sub_items[] = [
                        'title' => $clean_sub_title,
                        'slug' => $sub_slug,
                        'capability' => $sub_cap,
                    ];
                }
            }

            $result[] = [
                'title' => $clean_title,
                'slug' => $slug,
                'icon' => $item[6] ?? 'dashicons-admin-generic',
                'capability' => $cap,
                'sub_menus' => $sub_items,
            ];
        }

        // Save capability mapping in background so we can use it to elevate capabilities dynamically
        if (current_user_can('administrator') && !empty($cap_map)) {
            $existing_map = get_option('mfe_menu_capabilities_map', []);
            $merged_map = array_merge($existing_map, $cap_map);
            update_option('mfe_menu_capabilities_map', $merged_map);
        }

        return $result;
    }

    /**
     * Hook to hide admin menus for restricted roles.
     */
    public function restrict_menu_access()
    {
        // Never restrict administrators
        if (current_user_can('administrator')) {
            return;
        }

        $user = wp_get_current_user();
        if (empty($user->roles)) {
            return;
        }

        $restrictions = get_option('mfe_role_restrictions', []);
        if (empty($restrictions)) {
            return;
        }

        // Collect restricted roles the user belongs to
        $restricted_roles = [];
        foreach ($user->roles as $role) {
            if (!empty($restrictions[$role]['enabled'])) {
                $restricted_roles[] = $role;
            }
        }

        if (empty($restricted_roles)) {
            return;
        }

        // Build combined list of allowed menu slugs
        $allowed_slugs = [];
        foreach ($restricted_roles as $role) {
            if (isset($restrictions[$role]['allowed_menus']) && is_array($restrictions[$role]['allowed_menus'])) {
                $allowed_slugs = array_merge($allowed_slugs, $restrictions[$role]['allowed_menus']);
            }
        }
        $allowed_slugs = array_unique($allowed_slugs);

        // Filter global menu and submenu lists
        global $menu, $submenu;
        if (empty($menu)) {
            return;
        }

        foreach ($menu as $key => $item) {
            $parent_slug = $item[2];

            // If the parent menu is not explicitly allowed, remove it
            if (!in_array($parent_slug, $allowed_slugs, true)) {
                unset($menu[$key]);
            }

            // Filter submenus if they exist
            if (!empty($submenu[$parent_slug])) {
                foreach ($submenu[$parent_slug] as $sub_key => $sub_item) {
                    $sub_slug = $sub_item[2];
                    if (!in_array($sub_slug, $allowed_slugs, true)) {
                        unset($submenu[$parent_slug][$sub_key]);
                    }
                }

                // If parent has no submenus left, remove the submenu list
                if (empty($submenu[$parent_slug])) {
                    unset($submenu[$parent_slug]);
                }
            }
        }
    }

    /**
     * Hook to block direct access to restricted admin pages.
     */
    public function restrict_page_access()
    {
        if (defined('DOING_AJAX') && DOING_AJAX) {
            return;
        }

        if (current_user_can('administrator')) {
            return;
        }

        $user = wp_get_current_user();
        if (empty($user->roles)) {
            return;
        }

        $restrictions = get_option('mfe_role_restrictions', []);
        if (empty($restrictions)) {
            return;
        }

        $restricted_roles = [];
        foreach ($user->roles as $role) {
            if (!empty($restrictions[$role]['enabled'])) {
                $restricted_roles[] = $role;
            }
        }

        if (empty($restricted_roles)) {
            return;
        }

        // Build combined list of allowed slugs
        $allowed_slugs = [];
        foreach ($restricted_roles as $role) {
            if (isset($restrictions[$role]['allowed_menus']) && is_array($restrictions[$role]['allowed_menus'])) {
                $allowed_slugs = array_merge($allowed_slugs, $restrictions[$role]['allowed_menus']);
            }
        }
        $allowed_slugs = array_unique($allowed_slugs);

        global $pagenow;
        if (empty($pagenow)) {
            return;
        }

        // Whitelist safe pages that users should always be able to access
        $whitelist = [
            'admin-ajax.php',
            'admin-post.php',
            'profile.php',
            'user-edit.php',
            'async-upload.php',
        ];

        if (in_array($pagenow, $whitelist, true)) {
            return;
        }

        // Determine current request's target slug
        $current_slug = $pagenow;
        $post_type = '';
        $taxonomy = '';

        // phpcs:disable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing -- Read-only current screen URL determination.
        if (isset($_GET['page'])) {
            $current_slug = sanitize_text_field(wp_unslash($_GET['page']));
        } elseif ($pagenow === 'edit.php') {
            if (isset($_GET['post_type'])) {
                $post_type = sanitize_key(wp_unslash($_GET['post_type']));
                $current_slug = 'edit.php?post_type=' . $post_type;
            } else {
                $post_type = 'post';
                $current_slug = 'edit.php';
            }
        } elseif ($pagenow === 'post-new.php') {
            if (isset($_GET['post_type'])) {
                $post_type = sanitize_key(wp_unslash($_GET['post_type']));
                $current_slug = 'edit.php?post_type=' . $post_type;
            } else {
                $post_type = 'post';
                $current_slug = 'edit.php';
            }
        } elseif ($pagenow === 'post.php') {
            $post_id = isset($_GET['post']) ? intval(wp_unslash($_GET['post'])) : (isset($_POST['post_ID']) ? intval(wp_unslash($_POST['post_ID'])) : 0);
            if ($post_id) {
                $post_type = get_post_type($post_id);
                $current_slug = $post_type === 'post' ? 'edit.php' : 'edit.php?post_type=' . $post_type;
            }
        } elseif ($pagenow === 'edit-tags.php' || $pagenow === 'term.php') {
            if (isset($_GET['taxonomy'])) {
                $taxonomy = sanitize_key(wp_unslash($_GET['taxonomy']));
                $current_slug = 'edit-tags.php?taxonomy=' . $taxonomy;
            }
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended, WordPress.Security.NonceVerification.Missing

        // Handle redirecting away from restricted Dashboard to Profile page
        if ($current_slug === 'index.php' && !in_array('index.php', $allowed_slugs, true)) {
            wp_safe_redirect(admin_url('profile.php'));
            exit;
        }

        // Determine if the current page/module is allowed
        $is_allowed = false;
        if (in_array($current_slug, $allowed_slugs, true) || in_array($pagenow, $allowed_slugs, true)) {
            $is_allowed = true;
        }

        if (!$is_allowed && !empty($post_type)) {
            if ($post_type === 'post') {
                foreach ($allowed_slugs as $slug) {
                    if ($slug === 'edit.php' || (strpos($slug, 'post-new.php') === 0 && strpos($slug, 'post_type=') === false)) {
                        $is_allowed = true;
                        break;
                    }
                }
            } elseif ($post_type === 'attachment') {
                foreach ($allowed_slugs as $slug) {
                    if ($slug === 'upload.php' || $slug === 'media-new.php') {
                        $is_allowed = true;
                        break;
                    }
                }
            } else {
                $target_param = 'post_type=' . $post_type;
                foreach ($allowed_slugs as $slug) {
                    if (strpos($slug, $target_param) !== false) {
                        $is_allowed = true;
                        break;
                    }
                }
            }
        }

        if (!$is_allowed && !empty($taxonomy)) {
            $target_param = 'taxonomy=' . $taxonomy;
            foreach ($allowed_slugs as $slug) {
                if (strpos($slug, $target_param) !== false) {
                    $is_allowed = true;
                    break;
                }
            }
        }

        if (!$is_allowed) {
            // Block access with a beautiful error message
            wp_die(
                '<h1>Access Denied</h1><p>You do not have permission to access this module.</p><p><a href="' . esc_url(admin_url('profile.php')) . '">Go to Profile</a> | <a href="' . esc_url(wp_logout_url()) . '">Log Out</a></p>',
                'Access Denied',
                ['response' => 403]
            );
        }
    }

    /**
     * Filter to dynamically grant capabilities to restricted users for allowed modules.
     */
    public function dynamic_role_capabilities($allcaps, $caps, $args, $user)
    {
        // Never restrict administrators
        if (in_array('administrator', $user->roles, true)) {
            return $allcaps;
        }

        $restrictions = get_option('mfe_role_restrictions', []);
        if (empty($restrictions)) {
            return $allcaps;
        }

        // Find restricted roles the user belongs to
        $restricted_roles = [];
        foreach ($user->roles as $role) {
            if (!empty($restrictions[$role]['enabled'])) {
                $restricted_roles[] = $role;
            }
        }

        if (empty($restricted_roles)) {
            return $allcaps;
        }

        // Build allowed slugs
        $allowed_slugs = [];
        foreach ($restricted_roles as $role) {
            if (isset($restrictions[$role]['allowed_menus']) && is_array($restrictions[$role]['allowed_menus'])) {
                $allowed_slugs = array_merge($allowed_slugs, $restrictions[$role]['allowed_menus']);
            }
        }
        $allowed_slugs = array_unique($allowed_slugs);

        // Debug log
        $debug_log = "User Roles: " . implode(', ', $user->roles) . "\n";
        $debug_log .= "Allowed Slugs: " . implode(', ', $allowed_slugs) . "\n";

        if (empty($allowed_slugs)) {
            return $allcaps;
        }

        // 1. Grant CPT / Page Capabilities dynamically if the module is allowed
        $post_types = get_post_types([], 'objects');
        foreach ($post_types as $pt) {
            $is_allowed = false;
            if ($pt->name === 'post') {
                foreach ($allowed_slugs as $slug) {
                    if ($slug === 'edit.php' || (strpos($slug, 'post-new.php') === 0 && strpos($slug, 'post_type=') === false)) {
                        $is_allowed = true;
                        break;
                    }
                }
            } elseif ($pt->name === 'attachment') {
                foreach ($allowed_slugs as $slug) {
                    if ($slug === 'upload.php' || $slug === 'media-new.php') {
                        $is_allowed = true;
                        break;
                    }
                }
            } else {
                $target_param = 'post_type=' . $pt->name;
                $target_slug = 'edit.php?post_type=' . $pt->name;
                foreach ($allowed_slugs as $slug) {
                    if ($slug === $target_slug || strpos($slug, $target_param) !== false) {
                        $is_allowed = true;
                        break;
                    }
                }
            }

            if ($is_allowed) {
                foreach ((array) $pt->cap as $cap_name) {
                    $allcaps[$cap_name] = true;
                }
                if ($pt->name === 'page') {
                    $allcaps['manage_privacy_options'] = true;
                }
            }
        }

        // 2. Grant Taxonomy Capabilities dynamically if the module is allowed
        $taxonomies = get_taxonomies([], 'objects');
        foreach ($taxonomies as $tax) {
            $is_allowed = false;
            $target_param = 'taxonomy=' . $tax->name;
            foreach ($allowed_slugs as $slug) {
                if (strpos($slug, $target_param) !== false) {
                    $is_allowed = true;
                    break;
                }
            }
            if ($is_allowed) {
                foreach ((array) $tax->cap as $cap_name) {
                    $allcaps[$cap_name] = true;
                }
            }
        }

        // 3. Grant general menu capabilities
        $cap_map = get_option('mfe_menu_capabilities_map', []);
        if (!empty($cap_map)) {
            foreach ($caps as $cap) {
                // Find which menu slugs require this capability
                $slugs_requiring_cap = array_keys($cap_map, $cap, true);

                // If any slug requiring this capability is in the user's allowed list, grant it
                $has_allowed_slug = false;
                foreach ($slugs_requiring_cap as $slug) {
                    if (in_array($slug, $allowed_slugs, true)) {
                        $has_allowed_slug = true;
                        break;
                    }
                }

                if ($has_allowed_slug) {
                    $allcaps[$cap] = true;
                }
            }
        }

        return $allcaps;
    }

    /**
     * Map privacy policy page meta capabilities to edit_pages instead of manage_options
     * if the custom role is allowed to access the Pages module.
     */
    public function map_privacy_capabilities($caps, $cap, $user_id, $args)
    {
        if ($cap !== 'manage_privacy_options') {
            return $caps;
        }

        $user = get_userdata($user_id);
        if (!$user) {
            return $caps;
        }

        // Never filter for administrators
        if (in_array('administrator', $user->roles, true)) {
            return $caps;
        }

        $restrictions = get_option('mfe_role_restrictions', []);
        if (empty($restrictions)) {
            return $caps;
        }

        // Check if any role they have has Pages allowed
        $has_pages_allowed = false;
        foreach ($user->roles as $role) {
            if (!empty($restrictions[$role]['enabled'])) {
                if (isset($restrictions[$role]['allowed_menus']) && is_array($restrictions[$role]['allowed_menus'])) {
                    if (in_array('edit.php?post_type=page', $restrictions[$role]['allowed_menus'], true)) {
                        $has_pages_allowed = true;
                        break;
                    }
                }
            }
        }

        if ($has_pages_allowed) {
            $caps = array_diff($caps, ['manage_options']);
            $caps[] = 'edit_pages';
        }

        return $caps;
    }

    /**
     * Process save action.
     */
    public function handle_save()
    {
        if (!isset($_POST['mfe_save_role_restrictions'])) {
            return;
        }

        check_admin_referer('mfe_save_role_restrictions_action', 'mfe_save_role_restrictions_nonce');

        if (!current_user_can('manage_metaforge')) {
            wp_die('Unauthorized');
        }

        $role = isset($_POST['role_to_restrict']) ? sanitize_key(wp_unslash($_POST['role_to_restrict'])) : '';
        if ($role === 'administrator' || empty($role)) {
            wp_die('Cannot restrict administrator role or invalid role.');
        }

        $enabled = !empty($_POST['restrict_enabled']) ? 1 : 0;
        $allowed = isset($_POST['allowed_menus']) && is_array($_POST['allowed_menus'])
            ? array_map('sanitize_text_field', wp_unslash($_POST['allowed_menus']))
            : [];

        $restrictions = get_option('mfe_role_restrictions', []);
        $restrictions[$role] = [
            'enabled' => $enabled,
            'allowed_menus' => $allowed
        ];

        update_option('mfe_role_restrictions', $restrictions);

        wp_safe_redirect(admin_url('admin.php?page=mfe_role_manager&role=' . $role . '&saved=1'));
        exit;
    }

    /**
     * Handle creating or deleting custom roles.
     */
    public function handle_role_actions()
    {
        // 1. Create Role
        if (isset($_POST['mfe_create_role'])) {
            check_admin_referer('mfe_create_role_action', 'mfe_create_role_nonce');

            if (!current_user_can('manage_metaforge')) {
                wp_die('Unauthorized');
            }

            $role_name = sanitize_text_field(wp_unslash($_POST['new_role_name'] ?? ''));
            $role_slug = sanitize_key(wp_unslash($_POST['new_role_slug'] ?? ''));

            if ($role_name && $role_slug) {
                if (get_role($role_slug)) {
                    wp_safe_redirect(admin_url('admin.php?page=mfe_role_manager&error=role_exists'));
                    exit;
                }

                // Create role with basic 'read' capability
                add_role($role_slug, $role_name, ['read' => true]);
                wp_safe_redirect(admin_url('admin.php?page=mfe_role_manager&role=' . $role_slug . '&role_created=1'));
                exit;
            }
        }

        // 2. Delete Role
        if (isset($_POST['mfe_delete_role'])) {
            check_admin_referer('mfe_delete_role_action', 'mfe_delete_role_nonce');

            if (!current_user_can('manage_metaforge')) {
                wp_die('Unauthorized');
            }

            $role = isset($_POST['role_to_delete']) ? sanitize_key(wp_unslash($_POST['role_to_delete'])) : '';
            if (in_array($role, ['administrator', 'editor', 'author', 'contributor', 'subscriber'], true)) {
                wp_die('Cannot delete default WordPress roles.');
            }

            remove_role($role);

            // Clean up restrictions
            $restrictions = get_option('mfe_role_restrictions', []);
            if (isset($restrictions[$role])) {
                unset($restrictions[$role]);
                update_option('mfe_role_restrictions', $restrictions);
            }

            wp_safe_redirect(admin_url('admin.php?page=mfe_role_manager&role_deleted=1'));
            exit;
        }
    }

    /**
     * Render settings page UI.
     */
    public function render_admin_page()
    {
        if (!current_user_can('manage_metaforge')) {
            return;
        }

        $editable_roles = get_editable_roles();
        unset($editable_roles['administrator']); // Prevent Administrator lockout

        $role_keys = array_keys($editable_roles);
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only UI state parameters.
        $selected_role = isset($_GET['role']) ? sanitize_key(wp_unslash($_GET['role'])) : (!empty($role_keys) ? $role_keys[0] : '');

        $restrictions = get_option('mfe_role_restrictions', []);
        $role_restriction = $restrictions[$selected_role] ?? [
            'enabled' => 0,
            'allowed_menus' => []
        ];

        $all_menus = $this->get_all_menus();
        $saved = isset($_GET['saved']);
        $role_created = isset($_GET['role_created']);
        $role_deleted = isset($_GET['role_deleted']);
        $error = isset($_GET['error']) ? sanitize_key(wp_unslash($_GET['error'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended
        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('role_manager'); ?>
            <?php MFE_AdminHeader::render_sub_header('Role Manager'); ?>

            <?php if ($saved): ?>
                <div class="mfe-notice-success">
                    <p>Restrictions saved successfully.</p>
                </div>
            <?php endif; ?>
            <?php if ($role_created): ?>
                <div class="mfe-notice-success">
                    <p>New custom role created successfully!</p>
                </div>
            <?php endif; ?>
            <?php if ($role_deleted): ?>
                <div class="mfe-notice-success">
                    <p>Custom role deleted successfully.</p>
                </div>
            <?php endif; ?>
            <?php if ($error === 'role_exists'): ?>
                <div class="mfe-notice-error">
                    <p>Error: A role with that ID already exists.</p>
                </div>
            <?php endif; ?>

            <div class="mfe-card mfe-notice-warning"
                style="margin-bottom: 20px; border-left-color: #eab308; background-color: #fefce8; border: 1px solid #fef08a; padding: 15px; border-radius: 6px;">
                <p style="margin:0; font-size:13px; color: #854d0e;">
                    <strong>Security Notice:</strong> The <strong>Administrator</strong> role cannot be restricted. For other
                    roles, enabling restrictions elevations are applied automatically so users can access allowed modules
                    correctly, and blocks access to unselected modules.
                </p>
            </div>

            <div class="mfe-role-manager-layout">
                <!-- Sidebar: Role List & Role Creator -->
                <div class="mfe-role-sidebar">
                    <!-- Role List Card -->
                    <div class="mfe-card">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">
                                <span class="dashicons dashicons-admin-users"></span> Editable Roles
                            </div>
                        </div>
                        <div class="mfe-card-body">
                            <ul class="mfe-role-list">
                                <?php foreach ($editable_roles as $role_key => $role_data): ?>
                                    <?php
                                    $is_active = $role_key === $selected_role;
                                    $is_restricted = !empty($restrictions[$role_key]['enabled']);
                                    ?>
                                    <li class="mfe-role-item <?php echo $is_active ? 'active' : ''; ?>">
                                        <a href="?page=mfe_role_manager&role=<?php echo esc_attr($role_key); ?>">
                                            <span class="dashicons dashicons-groups"></span>
                                            <span><?php echo esc_html($role_data['name']); ?></span>
                                            <?php if ($is_restricted): ?>
                                                <span class="mfe-role-badge restricted">Restricted</span>
                                            <?php else: ?>
                                                <span class="mfe-role-badge normal">Normal</span>
                                            <?php endif; ?>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

                    <!-- Role Creator Card -->
                    <div class="mfe-card mfe-role-creator">
                        <div class="mfe-card-header">
                            <div class="mfe-card-header-left">
                                <span class="dashicons dashicons-plus-alt"></span> Create Custom Role
                            </div>
                        </div>
                        <div class="mfe-card-body">
                            <form method="post" action="" class="mfe-creator-form">
                                <?php wp_nonce_field('mfe_create_role_action', 'mfe_create_role_nonce'); ?>

                                <label style="display:block; margin-bottom:4px; font-weight:600; font-size:12px;">Role
                                    Name</label>
                                <input type="text" name="new_role_name" id="mfe-new-role-name" placeholder="e.g. Sales Agent"
                                    required>

                                <label style="display:block; margin-bottom:4px; font-weight:600; font-size:12px;">Role ID
                                    (Slug)</label>
                                <input type="text" name="new_role_slug" id="mfe-new-role-slug" placeholder="e.g. sales_agent"
                                    required>

                                <button type="submit" name="mfe_create_role" class="mfe-btn-primary"
                                    style="width:100%; justify-content:center; padding:8px 0; font-size:12px;">
                                    <span class="dashicons dashicons-plus-alt"></span> Add Role
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Main Section: Module Configuration -->
                <div class="mfe-role-content">
                    <?php if ($selected_role && isset($editable_roles[$selected_role])): ?>
                        <form method="post" action="">
                            <?php wp_nonce_field('mfe_save_role_restrictions_action', 'mfe_save_role_restrictions_nonce'); ?>
                            <input type="hidden" name="role_to_restrict" value="<?php echo esc_attr($selected_role); ?>">

                            <div class="mfe-card">
                                <div class="mfe-card-header">
                                    <div class="mfe-card-header-left">
                                        <span class="dashicons dashicons-admin-tools"></span> Configure Access:
                                        <?php echo esc_html($editable_roles[$selected_role]['name']); ?>
                                    </div>
                                    <div class="mfe-top-bar-right" style="gap:10px;">
                                        <?php if (!in_array($selected_role, ['editor', 'author', 'contributor', 'subscriber'], true)): ?>
                                            <button type="button" id="mfe-delete-role-trigger" class="mfe-btn-secondary"
                                                style="border-color:#fca5a5; color:#ef4444 !important; background:#fef2f2; padding: 6px 14px; font-size: 13px;">
                                                <span class="dashicons dashicons-trash"></span> Delete Role
                                            </button>
                                        <?php endif; ?>
                                        <button type="submit" name="mfe_save_role_restrictions" class="mfe-btn-primary"
                                            style="padding: 6px 16px; font-size: 13px;">
                                            <span class="dashicons dashicons-saved"></span> Save Restrictions
                                        </button>
                                    </div>
                                </div>

                                <div class="mfe-card-body">
                                    <!-- Enable Restriction Switch -->
                                    <div class="mfe-switch-row">
                                        <div class="mfe-switch-info">
                                            <h3>Enable Restrictions</h3>
                                            <p>Toggle ON to restrict this role to specific admin modules. Toggle OFF to restore
                                                default access.</p>
                                        </div>
                                        <label class="mfe-toggle-switch">
                                            <input type="checkbox" name="restrict_enabled" value="1" id="mfe-restrict-toggle" <?php checked($role_restriction['enabled'], 1); ?>>
                                            <span class="mfe-slider"></span>
                                        </label>
                                    </div>

                                    <!-- Module Checkbox Tree -->
                                    <div id="mfe-modules-container"
                                        class="<?php echo $role_restriction['enabled'] ? '' : 'mfe-disabled-overlay'; ?>">
                                        <div class="mfe-quick-actions" style="margin-top: 20px;">
                                            <button type="button" id="mfe-select-all">Select All</button>
                                            <button type="button" id="mfe-deselect-all">Deselect All</button>
                                        </div>

                                        <div class="mfe-menu-tree">
                                            <?php foreach ($all_menus as $menu_item): ?>
                                                <?php
                                                $parent_slug = $menu_item['slug'];
                                                $is_parent_checked = in_array($parent_slug, $role_restriction['allowed_menus'], true);
                                                ?>
                                                <div class="mfe-menu-parent-item">
                                                    <div class="mfe-menu-parent-header">
                                                        <label>
                                                            <input type="checkbox" name="allowed_menus[]"
                                                                value="<?php echo esc_attr($parent_slug); ?>"
                                                                class="mfe-parent-checkbox" <?php checked($is_parent_checked); ?>>
                                                            <span class="dashicons <?php echo esc_attr($menu_item['icon']); ?>"></span>
                                                            <span><?php echo esc_html($menu_item['title']); ?></span>
                                                        </label>
                                                    </div>

                                                    <?php if (!empty($menu_item['sub_menus'])): ?>
                                                        <div class="mfe-menu-children-list">
                                                            <?php foreach ($menu_item['sub_menus'] as $sub_item): ?>
                                                                <?php
                                                                $sub_slug = $sub_item['slug'];
                                                                $is_sub_checked = in_array($sub_slug, $role_restriction['allowed_menus'], true);
                                                                ?>
                                                                <div class="mfe-menu-child-item">
                                                                    <label>
                                                                        <input type="checkbox" name="allowed_menus[]"
                                                                            value="<?php echo esc_attr($sub_slug); ?>"
                                                                            class="mfe-child-checkbox" <?php checked($is_sub_checked); ?>>
                                                                        <span><?php echo esc_html($sub_item['title']); ?></span>
                                                                    </label>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <!-- Hidden Delete Form -->
                        <form method="post" action="" id="mfe-delete-role-form" style="display:none;">
                            <?php wp_nonce_field('mfe_delete_role_action', 'mfe_delete_role_nonce'); ?>
                            <input type="hidden" name="role_to_delete" value="<?php echo esc_attr($selected_role); ?>">
                            <input type="hidden" name="mfe_delete_role" value="1">
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php MFE_AdminHeader::render_footer(); ?>
        </div>
        <?php
    }
}
