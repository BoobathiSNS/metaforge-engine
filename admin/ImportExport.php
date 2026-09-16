<?php
if (!defined('ABSPATH')) exit;

class MFE_ImportExport
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'admin_menu'], 45);
        add_action('admin_init', [$this, 'process_export']);
        add_action('admin_init', [$this, 'process_import']);
        add_action('admin_init', [$this, 'process_clear_logs']);
        add_action('admin_init', [$this, 'process_direct_migration']);
    }

    public function admin_menu()
    {
        add_submenu_page('metaforge', 'Tools', 'Tools', 'manage_metaforge', 'mfe_tools', [$this, 'admin_page']);
    }

    // ── Helpers ─────────────────────────────────────────────────────────────

    /** Return all published mfe_field_group posts as [ post_id => [post, config] ] */
    private function get_all_groups()
    {
        $posts = get_posts([
            'post_type'      => 'mfe_field_group',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'menu_order',
            'order'          => 'ASC',
        ]);

        $groups = [];
        foreach ($posts as $post) {
            $config = get_post_meta($post->ID, '_mfe_group_config', true);
            if (is_array($config)) {
                $groups[$post->ID] = ['post' => $post, 'config' => $config];
            }
        }
        return $groups;
    }

    private function get_all_post_types()
    {
        return get_option('mfe_post_types', []);
    }

    private function get_all_taxonomies()
    {
        return get_option('mfe_taxonomies', []);
    }

    private function get_all_options_pages()
    {
        return get_option('mfe_options_pages', []);
    }

    // ── Export ───────────────────────────────────────────────────────────────

    public function process_export()
    {
        if (!isset($_GET['mfe_action']) || $_GET['mfe_action'] !== 'export') return;
        if (!isset($_GET['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['nonce'])), 'mfe_export_nonce')) wp_die('Invalid nonce');
        if (!current_user_can('manage_metaforge')) wp_die('Insufficient permissions.');

        // ── Multi-select export via parameters ──
        $ids_raw = isset($_GET['mfe_ids']) ? sanitize_text_field(wp_unslash($_GET['mfe_ids'])) : '';
        $ids = array_filter(array_map('intval', explode(',', $ids_raw)));

        $pts_raw = isset($_GET['mfe_pts']) ? sanitize_text_field(wp_unslash($_GET['mfe_pts'])) : '';
        $pt_slugs = array_filter(array_map('sanitize_key', explode(',', $pts_raw)));

        $taxs_raw = isset($_GET['mfe_taxs']) ? sanitize_text_field(wp_unslash($_GET['mfe_taxs'])) : '';
        $tax_slugs = array_filter(array_map('sanitize_key', explode(',', $taxs_raw)));

        $opts_raw = isset($_GET['mfe_opts']) ? sanitize_text_field(wp_unslash($_GET['mfe_opts'])) : '';
        $opt_slugs = array_filter(array_map('sanitize_key', explode(',', $opts_raw)));

        if (!empty($ids) || !empty($pt_slugs) || !empty($tax_slugs) || !empty($opt_slugs)) {
            $export_data = [
                'mfe_version' => MFE_VERSION,
                'exported_at' => gmdate('Y-m-d\TH:i:s\Z'),
                'export_type' => 'selective',
            ];

            if (!empty($ids)) {
                $groups = [];
                foreach ($ids as $pid) {
                    $post = get_post($pid);
                    if (!$post || $post->post_type !== 'mfe_field_group') continue;
                    $c = get_post_meta($pid, '_mfe_group_config', true);
                    if (is_array($c)) $groups[] = $c;
                }
                $export_data['mfe_field_groups'] = $groups;
            }

            if (!empty($pt_slugs)) {
                $all_pts = get_option('mfe_post_types', []);
                $pts = [];
                foreach ($all_pts as $pt) {
                    if (in_array($pt['slug'] ?? '', $pt_slugs)) {
                        $pts[] = $pt;
                    }
                }
                $export_data['mfe_post_types'] = $pts;
            }

            if (!empty($tax_slugs)) {
                $all_taxs = get_option('mfe_taxonomies', []);
                $taxs = [];
                foreach ($all_taxs as $tax) {
                    if (in_array($tax['slug'] ?? '', $tax_slugs)) {
                        $taxs[] = $tax;
                    }
                }
                $export_data['mfe_taxonomies'] = $taxs;
            }

            if (!empty($opt_slugs)) {
                $all_opts = get_option('mfe_options_pages', []);
                $opts = [];
                foreach ($all_opts as $opt) {
                    if (in_array($opt['slug'] ?? '', $opt_slugs)) {
                        $opts[] = $opt;
                    }
                }
                $export_data['mfe_options_pages'] = $opts;
            }

            MFE_Logger::log('data_selective_exported', [
                'groups'     => count($export_data['mfe_field_groups'] ?? []),
                'post_types' => count($export_data['mfe_post_types'] ?? []),
                'taxonomies' => count($export_data['mfe_taxonomies'] ?? []),
                'options'    => count($export_data['mfe_options_pages'] ?? []),
            ]);

            $this->send_download($export_data, 'mfe-selective-export-' . gmdate('Y-m-d') . '.json');
            return;
        }

        // ── Full export (all data) ──
        $groups = [];
        foreach (get_posts(['post_type' => 'mfe_field_group', 'posts_per_page' => -1, 'post_status' => 'publish', 'orderby' => 'menu_order', 'order' => 'ASC']) as $post) {
            $c = get_post_meta($post->ID, '_mfe_group_config', true);
            if (is_array($c)) $groups[] = $c;
        }

        $this->send_download([
            'mfe_version'       => MFE_VERSION,
            'exported_at'       => gmdate('Y-m-d\TH:i:s\Z'),
            'export_type'       => 'full',
            'mfe_field_groups'  => $groups,
            'mfe_post_types'    => get_option('mfe_post_types', []),
            'mfe_taxonomies'    => get_option('mfe_taxonomies', []),
            'mfe_options_pages' => get_option('mfe_options_pages', []),
        ], 'metaforge-full-export-' . gmdate('Y-m-d') . '.json');
    }

    private function send_download($data, $filename)
    {
        $json = wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        header('Content-Type: application/json; charset=' . get_option('blog_charset'));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($json));
        header('Cache-Control: must-revalidate');
        echo $json; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    // ── Import ───────────────────────────────────────────────────────────────

    public function process_import()
    {
        if (!isset($_POST['mfe_action']) || $_POST['mfe_action'] !== 'import') return;
        if (!isset($_POST['mfe_import_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mfe_import_nonce_field'])), 'mfe_import_nonce')) wp_die('Invalid nonce');
        if (!current_user_can('manage_metaforge')) wp_die('Insufficient permissions.');

        $json = '';
        if (!empty($_FILES['mfe_import_file']['tmp_name'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File structure validated via finfo mime check below.
            $f = $_FILES['mfe_import_file'];
            if ($f['error'] !== UPLOAD_ERR_OK) { wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=upload_error')); exit; }
            if ($f['size'] > 2097152) { wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=too_large')); exit; }
            if (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'json') { wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=bad_file_type')); exit; }

            // S-4: Verify the actual MIME type server-side (extension alone is trivially spoofed).
            $detected_mime = '';
            if (function_exists('finfo_file')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $detected_mime = finfo_file($finfo, $f['tmp_name']);
                finfo_close($finfo);
            } elseif (function_exists('mime_content_type')) {
                $detected_mime = mime_content_type($f['tmp_name']);
            }
            $allowed_mimes = ['application/json', 'text/plain', 'text/json', 'application/octet-stream'];
            if ($detected_mime && !in_array($detected_mime, $allowed_mimes, true)) {
                wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=bad_file_type')); exit;
            }

            $json = file_get_contents($f['tmp_name']);
        } else {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw JSON payload decoded and schema validated below.
            $json = wp_unslash($_POST['mfe_import_json'] ?? '');
            if (strlen($json) > 500000) { wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=too_large')); exit; }
        }

        if (empty(trim($json))) { wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=empty')); exit; }

        $data = json_decode($json, true, 64);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) { wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=invalid_json')); exit; }

        // Check if data is an ACF export format and convert to MFE schema
        if (!isset($data['mfe_field_groups']) && (isset($data['key']) || (isset($data[0]) && is_array($data[0]) && isset($data[0]['key'])))) {
            $data = self::convert_acf_json_to_mfe($data);
        }

        $data = array_intersect_key($data, array_flip(['mfe_field_groups', 'mfe_post_types', 'mfe_taxonomies', 'mfe_options_pages']));
        if (empty($data)) { wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=no_valid_data')); exit; }

        $data = map_deep($data, 'sanitize_textarea_field');

        $strategy = sanitize_text_field(wp_unslash($_POST['mfe_import_strategy'] ?? 'merge'));

        if (isset($data['mfe_field_groups']) && is_array($data['mfe_field_groups'])) {
            if ($strategy === 'replace') {
                $valid = array_filter($data['mfe_field_groups'], function ($g) { return is_array($g) && !empty($g['group_name']); });
                if (!empty($valid)) { foreach (get_posts(['post_type' => 'mfe_field_group', 'posts_per_page' => -1]) as $p) wp_delete_post($p->ID, true); }
                $data['mfe_field_groups'] = array_values($valid);
            }
            foreach ($data['mfe_field_groups'] as $i => $group) {
                if (!is_array($group) || empty($group['group_name'])) continue;
                $sanitized_group = MFE_Loader::sanitize_group_config($group);
                if (!$sanitized_group) continue;
                $title = $sanitized_group['group_name'];
                
                $existing_id = null;
                if ($strategy !== 'replace') {
                    $existing = get_posts([
                        'post_type'   => 'mfe_field_group',
                        'title'       => $title,
                        'post_status' => 'publish',
                        'numberposts' => 1,
                    ]);
                    if (!empty($existing)) {
                        $existing_id = $existing[0]->ID;
                    }
                }

                if ($existing_id) {
                    update_post_meta($existing_id, '_mfe_group_config', $sanitized_group);
                } else {
                    $pid = wp_insert_post(['post_title' => $title, 'post_type' => 'mfe_field_group', 'post_status' => 'publish', 'menu_order' => $i]);
                    if ($pid && !is_wp_error($pid)) update_post_meta($pid, '_mfe_group_config', $sanitized_group);
                }
            }
            MFE_Loader::clear_cache();
        }

        if (isset($data['mfe_post_types']) && is_array($data['mfe_post_types'])) {
            $sanitized_pts = [];
            foreach ($data['mfe_post_types'] as $pt) {
                $s_pt = MFE_Loader::sanitize_post_type_config($pt);
                if ($s_pt && !empty($s_pt['slug'])) {
                    $sanitized_pts[] = $s_pt;
                }
            }
            if ($strategy === 'replace') {
                update_option('mfe_post_types', $sanitized_pts);
            } else {
                $e = get_option('mfe_post_types', []);
                $s = array_column($e, 'slug');
                foreach ($sanitized_pts as $pt) {
                    if (!in_array($pt['slug'], $s, true)) {
                        $e[] = $pt;
                    }
                }
                update_option('mfe_post_types', $e);
            }
        }

        if (isset($data['mfe_taxonomies']) && is_array($data['mfe_taxonomies'])) {
            $sanitized_taxs = [];
            foreach ($data['mfe_taxonomies'] as $tax) {
                $s_tax = MFE_Loader::sanitize_taxonomy_config($tax);
                if ($s_tax && !empty($s_tax['slug'])) {
                    $sanitized_taxs[] = $s_tax;
                }
            }
            if ($strategy === 'replace') {
                update_option('mfe_taxonomies', $sanitized_taxs);
            } else {
                $e = get_option('mfe_taxonomies', []);
                $s = array_column($e, 'slug');
                foreach ($sanitized_taxs as $tax) {
                    if (!in_array($tax['slug'], $s, true)) {
                        $e[] = $tax;
                    }
                }
                update_option('mfe_taxonomies', $e);
            }
        }

        if (isset($data['mfe_options_pages']) && is_array($data['mfe_options_pages'])) {
            $sanitized_opts = [];
            foreach ($data['mfe_options_pages'] as $op) {
                $s_op = MFE_Loader::sanitize_options_page_config($op);
                if ($s_op && !empty($s_op['slug'])) {
                    $sanitized_opts[] = $s_op;
                }
            }
            if ($strategy === 'replace') {
                update_option('mfe_options_pages', $sanitized_opts);
            } else {
                $e = get_option('mfe_options_pages', []);
                $s = array_column($e, 'slug');
                foreach ($sanitized_opts as $op) {
                    if (!in_array($op['slug'], $s, true)) {
                        $e[] = $op;
                    }
                }
                update_option('mfe_options_pages', $e);
            }
        }

        MFE_Logger::log('data_imported', [
            'strategy'   => $strategy,
            'groups'     => count($data['mfe_field_groups'] ?? []),
            'post_types' => count($data['mfe_post_types'] ?? []),
            'taxonomies' => count($data['mfe_taxonomies'] ?? []),
            'options'    => count($data['mfe_options_pages'] ?? []),
        ]);
        flush_rewrite_rules();
        wp_safe_redirect(admin_url('admin.php?page=mfe_tools&mfe_import=success'));
        exit;
    }

    public function process_clear_logs()
    {
        if (!isset($_POST['mfe_action']) || $_POST['mfe_action'] !== 'clear_logs') return;
        if (!isset($_POST['mfe_clear_logs_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mfe_clear_logs_nonce_field'])), 'mfe_clear_logs_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_metaforge')) {
            wp_die('Insufficient permissions.');
        }

        MFE_Logger::clear_logs();
        wp_safe_redirect(admin_url('admin.php?page=mfe_tools&tab=logs&mfe_logs_cleared=1'));
        exit;
    }

    public function process_direct_migration()
    {
        if (!isset($_POST['mfe_action']) || $_POST['mfe_action'] !== 'direct_acf_migrate') return;
        if (!isset($_POST['mfe_migrate_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['mfe_migrate_nonce_field'])), 'mfe_migrate_acf_nonce')) {
            wp_die('Security check failed.');
        }
        if (!current_user_can('manage_metaforge')) {
            wp_die('Insufficient permissions.');
        }

        $acf_posts = get_posts([
            'post_type'      => 'acf-field-group',
            'posts_per_page' => -1,
            'post_status'    => 'any',
        ]);

        $migrated_count = 0;
        foreach ($acf_posts as $post) {
            $raw_fields = [];
            $sub_field_posts = get_posts([
                'post_type'      => 'acf-field',
                'post_parent'    => $post->ID,
                'posts_per_page' => -1,
                'orderby'        => 'menu_order',
                'order'          => 'ASC',
            ]);

            foreach ($sub_field_posts as $sfp) {
                $field_data = maybe_unserialize($sfp->post_content);
                if (is_array($field_data)) {
                    $raw_fields[] = $field_data;
                }
            }

            $acf_group_data = [
                'title'    => $post->post_title,
                'key'      => $post->post_name ?: ('group_' . substr(md5($post->post_title), 0, 12)),
                'fields'   => $raw_fields,
                'location' => maybe_unserialize(get_post_meta($post->ID, 'rule', true) ?: []),
            ];

            $converted = self::convert_acf_json_to_mfe([$acf_group_data]);
            if (!empty($converted['mfe_field_groups'])) {
                foreach ($converted['mfe_field_groups'] as $cfg) {
                    $sanitized = MFE_Loader::sanitize_group_config($cfg);
                    if ($sanitized) {
                        $new_id = wp_insert_post([
                            'post_title'  => $sanitized['group_name'],
                            'post_type'   => 'mfe_field_group',
                            'post_status' => 'publish',
                        ]);
                        if ($new_id && !is_wp_error($new_id)) {
                            update_post_meta($new_id, '_mfe_group_config', $sanitized);
                            $migrated_count++;
                        }
                    }
                }
            }
        }

        MFE_Loader::clear_cache();
        MFE_Logger::log('acf_migration_completed', ['migrated_count' => $migrated_count]);

        wp_safe_redirect(admin_url('admin.php?page=mfe_tools&tab=migrate&mfe_migrated=' . $migrated_count));
        exit;
    }

    // ── Admin Page ────────────────────────────────────────────────────────────

    public function admin_page()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI navigation parameter.
        $active_tab  = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'import_export';
        $all_groups  = $this->get_all_groups();
        $all_pts     = $this->get_all_post_types();
        $all_taxs    = $this->get_all_taxonomies();
        $all_opts    = $this->get_all_options_pages();

        $full_url    = wp_nonce_url(admin_url('admin.php?page=mfe_tools&mfe_action=export'), 'mfe_export_nonce', 'nonce');
        $base_export = wp_nonce_url(admin_url('admin.php?page=mfe_tools&mfe_action=export'), 'mfe_export_nonce', 'nonce');
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter.
        $status      = isset($_GET['mfe_import']) ? sanitize_key(wp_unslash($_GET['mfe_import'])) : '';
        ?>
        <div class="wrap mfe-wrap">
            <?php MFE_AdminHeader::render_top_bar('tools'); ?>
            <?php MFE_AdminHeader::render_sub_header('Tools & Sync'); ?>

            <!-- TAB NAVIGATION -->
            <nav class="nav-tab-wrapper" style="margin-bottom:20px; border-bottom:1px solid #cbd5e1;">
                <a href="?page=mfe_tools&tab=import_export" class="nav-tab <?php echo $active_tab === 'import_export' ? 'nav-tab-active' : ''; ?>" style="display:inline-flex;align-items:center;gap:6px;">
                    <span class="dashicons dashicons-database" style="font-size:16px;width:16px;height:16px;"></span> Import &amp; Export
                </a>
                <a href="?page=mfe_tools&tab=migrate" class="nav-tab <?php echo $active_tab === 'migrate' ? 'nav-tab-active' : ''; ?>" style="display:inline-flex;align-items:center;gap:6px;">
                    <span class="dashicons dashicons-randomize" style="font-size:16px;width:16px;height:16px;"></span> Switch to MetaForge
                </a>
                <a href="?page=mfe_tools&tab=logs" class="nav-tab <?php echo $active_tab === 'logs' ? 'nav-tab-active' : ''; ?>" style="display:inline-flex;align-items:center;gap:6px;">
                    <span class="dashicons dashicons-visibility" style="font-size:16px;width:16px;height:16px;"></span> System Logs &amp; Audit
                </a>
            </nav>

            <?php if ($active_tab === 'logs'): ?>
                <?php $this->render_logs_tab(); ?>
            <?php elseif ($active_tab === 'migrate'): ?>
                <?php $this->render_migrate_tab(); ?>
            <?php else: ?>

            <?php if ($status === 'invalid_json'): ?><div class="mfe-notice-error"><p><strong>Error:</strong> Invalid JSON format.</p></div>
            <?php elseif ($status === 'too_large'): ?><div class="mfe-notice-error"><p><strong>Error:</strong> File too large (max 2 MB upload / 500 KB paste).</p></div>
            <?php elseif ($status === 'bad_file_type'): ?><div class="mfe-notice-error"><p><strong>Error:</strong> Only <code>.json</code> files accepted.</p></div>
            <?php elseif ($status === 'upload_error'): ?><div class="mfe-notice-error"><p><strong>Error:</strong> Upload failed. Check PHP <code>upload_max_filesize</code>.</p></div>
            <?php elseif ($status === 'empty'): ?><div class="mfe-notice-warning"><p><strong>Notice:</strong> No data provided.</p></div>
            <?php elseif ($status === 'no_valid_data'): ?><div class="mfe-notice-warning"><p><strong>Notice:</strong> No recognised MetaForge data keys found.</p></div>
            <?php elseif ($status === 'success'): ?><div class="mfe-notice-success"><p><strong>Success:</strong> Data imported successfully.</p></div>
            <?php endif; ?>

            <div class="mfe-builder-wrap mfe-tools-grid" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(420px, 1fr)); gap:24px; margin-top:20px; align-items:start;">

                <!-- ── EXPORT ─────────────────────────────────────────────── -->
                <div class="mfe-card" style="margin:0;">
                    <div class="mfe-card-header" style="cursor:default;">
                        <div class="mfe-card-header-left">
                            <span class="dashicons dashicons-download"></span>
                            Export Data
                        </div>
                    </div>
                    <div class="mfe-card-body" style="padding:24px;">

                        <!-- Full export row -->
                        <div style="display:flex; align-items:center; justify-content:space-between; padding:14px 16px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:20px;">
                            <div>
                                <p style="margin:0; font-weight:600; color:#1e293b; font-size:13px;">Full Export</p>
                                <p style="margin:4px 0 0; color:#64748b; font-size:12px;">All field groups, post types, taxonomies &amp; options pages</p>
                            </div>
                            <a href="<?php echo esc_url($full_url); ?>" class="mfe-btn-primary" style="text-decoration:none; padding:8px 18px; font-size:13px;">
                                <span class="dashicons dashicons-download" style="font-size:14px;width:14px;height:14px;vertical-align:middle;"></span>
                                Export All
                            </a>
                        </div>

                        <!-- Selective export checklist layout -->
                        <div style="border:1px solid #cbd5e1; border-radius:8px; overflow:hidden;">
                            
                            <!-- 1. Field Groups Collapsible Section -->
                            <div class="mfe-export-section" style="border-bottom: 1px solid #cbd5e1;">
                                <div class="mfe-export-section-toggle" style="background: #f8fafc; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; user-select: none;">
                                    <span style="font-weight: 600; color: #1e293b; font-size: 13px; display: flex; align-items: center; gap: 8px;">
                                        <span class="dashicons dashicons-arrow-right-alt2 mfe-section-arrow" style="font-size: 16px; width: 16px; height: 16px; transition: transform 0.2s; color: #64748b;"></span>
                                        <span class="dashicons dashicons-list-view" style="color: #64748b; font-size: 16px; width: 16px; height: 16px;"></span>
                                        Field Groups
                                    </span>
                                    <div style="display: flex; align-items: center; gap: 12px;" onclick="event.stopPropagation();">
                                        <span class="mfe-section-badge mfe-badge-groups" style="font-size: 11px; background: #e2e8f0; padding: 2px 8px; border-radius: 12px; color: #475569; font-weight: 600;">0 selected</span>
                                        <input type="checkbox" class="mfe-select-all-groups" style="width: 15px; height: 15px; cursor: pointer; accent-color: #2271b1;">
                                    </div>
                                </div>
                                <div class="mfe-export-section-content" style="max-height: 250px; overflow-y: auto; display: none; background: #ffffff; border-top: 1px solid #e2e8f0;">
                                    <?php if (!empty($all_groups)): ?>
                                        <?php foreach ($all_groups as $pid => $item):
                                            $config     = $item['config'];
                                            $group_name = esc_html($config['group_name'] ?? 'Unnamed Group');
                                            $field_count = count($config['fields'] ?? []);
                                            $post_type   = esc_html($config['post_type'] ?? '');
                                        ?>
                                        <label class="mfe-export-check-row" style="display:flex; align-items:center; gap:12px; padding:11px 16px; border-bottom:1px solid #f1f5f9; cursor:pointer; transition:background .15s;">
                                            <input type="checkbox" class="mfe-group-checkbox" value="<?php echo esc_attr($pid); ?>"
                                                style="width:16px;height:16px;accent-color:#2271b1;cursor:pointer;flex-shrink:0;">
                                            <div style="flex:1; min-width:0;">
                                                <span style="font-weight:600; color:#1e293b; font-size:13px; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                    <?php echo esc_html($group_name); ?>
                                                </span>
                                                <span style="font-size:11px; color:#94a3b8;">
                                                    <?php echo absint($field_count); ?> field<?php echo $field_count !== 1 ? 's' : ''; ?>
                                                    <?php if ($post_type): ?>&nbsp;·&nbsp;<?php echo esc_html($post_type); ?><?php endif; ?>
                                                </span>
                                            </div>
                                            <span class="mfe-check-badge" style="display:none; font-size:11px; font-weight:600; color:#2271b1; background:#dbeafe; border-radius:12px; padding:2px 8px;">Selected</span>
                                        </label>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p style="color:#94a3b8; font-size:13px; text-align:center; padding:20px 0; margin:0;">No field groups found.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- 2. Post Types Collapsible Section -->
                            <div class="mfe-export-section" style="border-bottom: 1px solid #cbd5e1;">
                                <div class="mfe-export-section-toggle" style="background: #f8fafc; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; user-select: none;">
                                    <span style="font-weight: 600; color: #1e293b; font-size: 13px; display: flex; align-items: center; gap: 8px;">
                                        <span class="dashicons dashicons-arrow-right-alt2 mfe-section-arrow" style="font-size: 16px; width: 16px; height: 16px; transition: transform 0.2s; color: #64748b;"></span>
                                        <span class="dashicons dashicons-admin-post" style="color: #64748b; font-size: 16px; width: 16px; height: 16px;"></span>
                                        Post Types
                                    </span>
                                    <div style="display: flex; align-items: center; gap: 12px;" onclick="event.stopPropagation();">
                                        <span class="mfe-section-badge mfe-badge-pts" style="font-size: 11px; background: #e2e8f0; padding: 2px 8px; border-radius: 12px; color: #475569; font-weight: 600;">0 selected</span>
                                        <input type="checkbox" class="mfe-select-all-pts" style="width: 15px; height: 15px; cursor: pointer; accent-color: #2271b1;">
                                    </div>
                                </div>
                                <div class="mfe-export-section-content" style="max-height: 250px; overflow-y: auto; display: none; background: #ffffff; border-top: 1px solid #e2e8f0;">
                                    <?php if (!empty($all_pts)): ?>
                                        <?php foreach ($all_pts as $pt):
                                            $singular_name = esc_html($pt['singular_label'] ?? 'Post Type');
                                            $plural_name   = esc_html($pt['plural_label'] ?? $singular_name . 's');
                                            $slug          = esc_html($pt['slug'] ?? '');
                                        ?>
                                        <label class="mfe-export-check-row" style="display:flex; align-items:center; gap:12px; padding:11px 16px; border-bottom:1px solid #f1f5f9; cursor:pointer; transition:background .15s;">
                                            <input type="checkbox" class="mfe-pt-checkbox" value="<?php echo esc_attr($slug); ?>"
                                                style="width:16px;height:16px;accent-color:#2271b1;cursor:pointer;flex-shrink:0;">
                                            <div style="flex:1; min-width:0;">
                                                <span style="font-weight:600; color:#1e293b; font-size:13px; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                    <?php echo esc_html($plural_name); ?>
                                                </span>
                                                <span style="font-size:11px; color:#94a3b8;">
                                                    Slug: <?php echo esc_html($slug); ?>
                                                </span>
                                            </div>
                                            <span class="mfe-check-badge" style="display:none; font-size:11px; font-weight:600; color:#2271b1; background:#dbeafe; border-radius:12px; padding:2px 8px;">Selected</span>
                                        </label>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p style="color:#94a3b8; font-size:13px; text-align:center; padding:20px 0; margin:0;">No custom post types found.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- 3. Taxonomies Collapsible Section -->
                            <div class="mfe-export-section" style="border-bottom: 1px solid #cbd5e1;">
                                <div class="mfe-export-section-toggle" style="background: #f8fafc; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; user-select: none;">
                                    <span style="font-weight: 600; color: #1e293b; font-size: 13px; display: flex; align-items: center; gap: 8px;">
                                        <span class="dashicons dashicons-arrow-right-alt2 mfe-section-arrow" style="font-size: 16px; width: 16px; height: 16px; transition: transform 0.2s; color: #64748b;"></span>
                                        <span class="dashicons dashicons-category" style="color: #64748b; font-size: 16px; width: 16px; height: 16px;"></span>
                                        Taxonomies
                                    </span>
                                    <div style="display: flex; align-items: center; gap: 12px;" onclick="event.stopPropagation();">
                                        <span class="mfe-section-badge mfe-badge-taxs" style="font-size: 11px; background: #e2e8f0; padding: 2px 8px; border-radius: 12px; color: #475569; font-weight: 600;">0 selected</span>
                                        <input type="checkbox" class="mfe-select-all-taxs" style="width: 15px; height: 15px; cursor: pointer; accent-color: #2271b1;">
                                    </div>
                                </div>
                                <div class="mfe-export-section-content" style="max-height: 250px; overflow-y: auto; display: none; background: #ffffff; border-top: 1px solid #e2e8f0;">
                                    <?php if (!empty($all_taxs)): ?>
                                        <?php foreach ($all_taxs as $tax):
                                            $singular_name = esc_html($tax['singular_label'] ?? 'Taxonomy');
                                            $plural_name   = esc_html($tax['plural_label'] ?? $singular_name . 's');
                                            $slug          = esc_html($tax['slug'] ?? '');
                                            $post_types    = implode(', ', array_map('esc_html', (array) ($tax['post_types'] ?? [])));
                                        ?>
                                        <label class="mfe-export-check-row" style="display:flex; align-items:center; gap:12px; padding:11px 16px; border-bottom:1px solid #f1f5f9; cursor:pointer; transition:background .15s;">
                                            <input type="checkbox" class="mfe-tax-checkbox" value="<?php echo esc_attr($slug); ?>"
                                                style="width:16px;height:16px;accent-color:#2271b1;cursor:pointer;flex-shrink:0;">
                                            <div style="flex:1; min-width:0;">
                                                <span style="font-weight:600; color:#1e293b; font-size:13px; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                    <?php echo esc_html($plural_name); ?>
                                                </span>
                                                <span style="font-size:11px; color:#94a3b8;">
                                                    Slug: <?php echo esc_html($slug); ?><?php if ($post_types): ?> &middot; <?php echo esc_html($post_types); ?><?php endif; ?>
                                                </span>
                                            </div>
                                            <span class="mfe-check-badge" style="display:none; font-size:11px; font-weight:600; color:#2271b1; background:#dbeafe; border-radius:12px; padding:2px 8px;">Selected</span>
                                        </label>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p style="color:#94a3b8; font-size:13px; text-align:center; padding:20px 0; margin:0;">No custom taxonomies found.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- 4. Options Pages Collapsible Section -->
                            <div class="mfe-export-section">
                                <div class="mfe-export-section-toggle" style="background: #f8fafc; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; cursor: pointer; user-select: none;">
                                    <span style="font-weight: 600; color: #1e293b; font-size: 13px; display: flex; align-items: center; gap: 8px;">
                                        <span class="dashicons dashicons-arrow-right-alt2 mfe-section-arrow" style="font-size: 16px; width: 16px; height: 16px; transition: transform 0.2s; color: #64748b;"></span>
                                        <span class="dashicons dashicons-admin-generic" style="color: #64748b; font-size: 16px; width: 16px; height: 16px;"></span>
                                        Options Pages
                                    </span>
                                    <div style="display: flex; align-items: center; gap: 12px;" onclick="event.stopPropagation();">
                                        <span class="mfe-section-badge mfe-badge-opts" style="font-size: 11px; background: #e2e8f0; padding: 2px 8px; border-radius: 12px; color: #475569; font-weight: 600;">0 selected</span>
                                        <input type="checkbox" class="mfe-select-all-opts" style="width: 15px; height: 15px; cursor: pointer; accent-color: #2271b1;">
                                    </div>
                                </div>
                                <div class="mfe-export-section-content" style="max-height: 250px; overflow-y: auto; display: none; background: #ffffff; border-top: 1px solid #e2e8f0;">
                                    <?php if (!empty($all_opts)): ?>
                                        <?php foreach ($all_opts as $opt):
                                            $title = esc_html($opt['title'] ?? 'Options Page');
                                            $slug  = esc_html($opt['slug'] ?? '');
                                        ?>
                                        <label class="mfe-export-check-row" style="display:flex; align-items:center; gap:12px; padding:11px 16px; border-bottom:1px solid #f1f5f9; cursor:pointer; transition:background .15s;">
                                            <input type="checkbox" class="mfe-opt-checkbox" value="<?php echo esc_attr($slug); ?>"
                                                style="width:16px;height:16px;accent-color:#2271b1;cursor:pointer;flex-shrink:0;">
                                            <div style="flex:1; min-width:0;">
                                                <span style="font-weight:600; color:#1e293b; font-size:13px; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                                    <?php echo esc_html($title); ?>
                                                </span>
                                                <span style="font-size:11px; color:#94a3b8;">
                                                    Slug: <?php echo esc_html($slug); ?>
                                                </span>
                                            </div>
                                            <span class="mfe-check-badge" style="display:none; font-size:11px; font-weight:600; color:#2271b1; background:#dbeafe; border-radius:12px; padding:2px 8px;">Selected</span>
                                        </label>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p style="color:#94a3b8; font-size:13px; text-align:center; padding:20px 0; margin:0;">No options pages found.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Export selected footer -->
                            <div style="padding:12px 16px; background:#f8fafc; border-top:1px solid #cbd5e1; display:flex; align-items:center; justify-content:space-between; gap:10px;">
                                <span id="mfe-selected-count" style="font-size:12px; color:#64748b; font-weight:600;">0 selected</span>
                                <button type="button" id="mfe-export-selected-btn"
                                    class="mfe-btn-primary"
                                    style="padding:8px 18px; font-size:13px; opacity:.4; pointer-events:none;"
                                    disabled
                                    data-base-url="<?php echo esc_attr($base_export); ?>">
                                    <span class="dashicons dashicons-download" style="font-size:14px;width:14px;height:14px;vertical-align:middle;"></span>
                                    Export Selected
                                </button>
                            </div>

                        </div>

                    </div>
                </div>

                <!-- ── IMPORT ─────────────────────────────────────────────── -->
                <div class="mfe-card" style="margin:0;">
                    <div class="mfe-card-header" style="cursor:default;">
                        <div class="mfe-card-header-left">
                            <span class="dashicons dashicons-upload"></span>
                            Import Data
                        </div>
                    </div>
                    <div class="mfe-card-body" style="padding:24px;">
                        <form method="post" enctype="multipart/form-data">
                            <?php wp_nonce_field('mfe_import_nonce', 'mfe_import_nonce_field'); ?>
                            <input type="hidden" name="mfe_action" value="import">

                            <div style="margin-bottom:20px;">
                                <label style="display:block; font-weight:600; color:#1e293b; margin-bottom:8px;">
                                    Upload JSON File <span style="color:#94a3b8; font-weight:400;">(max 2 MB)</span>
                                </label>
                                <div style="border:2px dashed #cbd5e1; border-radius:8px; padding:20px; text-align:center; background:#f8fafc;" id="mfe-drop-zone">
                                    <span class="dashicons dashicons-upload" style="font-size:32px; color:#94a3b8; display:block; margin-bottom:8px;"></span>
                                    <p style="color:#64748b; margin:0 0 12px;">Drag &amp; drop or</p>
                                    <input type="file" name="mfe_import_file" id="mfe_import_file" accept=".json" style="display:none;">
                                    <label for="mfe_import_file" class="mfe-btn-secondary" style="cursor:pointer; display:inline-block;">Choose File</label>
                                    <p id="mfe-file-name" style="color:#059669; margin:10px 0 0; font-size:13px; display:none;"></p>
                                </div>
                            </div>

                            <details style="margin-bottom:16px;">
                                <summary style="cursor:pointer; color:#64748b; font-size:13px;">Or paste JSON directly</summary>
                                <textarea name="mfe_import_json" rows="7"
                                    style="width:100%; font-family:monospace; font-size:12px; padding:10px; border:1px solid #cbd5e1; border-radius:6px; margin-top:8px;"
                                    placeholder='{"mfe_field_groups":[]}'></textarea>
                            </details>

                            <div style="margin-bottom:20px; padding:14px; background:#f8fafc; border-radius:8px; border:1px solid #e2e8f0;">
                                <p style="margin:0 0 10px; font-weight:600; color:#1e293b; font-size:13px;">Import Strategy</p>
                                <label style="display:flex; align-items:flex-start; gap:10px; margin-bottom:10px; cursor:pointer;">
                                    <input type="radio" name="mfe_import_strategy" value="merge" checked style="margin-top:3px;">
                                    <span><strong>Merge</strong><span style="display:block; color:#64748b; font-size:12px;">Append new, keep existing.</span></span>
                                </label>
                                <label style="display:flex; align-items:flex-start; gap:10px; cursor:pointer;">
                                    <input type="radio" name="mfe_import_strategy" value="replace" style="margin-top:3px;">
                                    <span><strong style="color:#dc2626;">Replace</strong><span style="display:block; color:#64748b; font-size:12px;">Delete existing, then import. Cannot be undone.</span></span>
                                </label>
                            </div>

                            <div style="display:flex; justify-content:flex-end;">
                                <button type="submit" class="mfe-btn-primary" style="padding:8px 20px; font-size:13px;">
                                    <span class="dashicons dashicons-upload" style="font-size:14px; width:14px; height:14px; vertical-align:middle;"></span>
                                    Import
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div><!-- /.mfe-builder-wrap -->
            <?php endif; ?>
            <?php MFE_AdminHeader::render_footer(); ?>
        </div><!-- /.wrap -->
        <?php
    }

    /**
     * Render System Logs & Audit Tab
     */
    private function render_logs_tab()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only log filter.
        $filter = isset($_GET['event_filter']) ? sanitize_text_field(wp_unslash($_GET['event_filter'])) : '';
        $logs = MFE_Logger::get_logs(150, $filter);
        $raw_logs = MFE_Logger::get_raw_log_string();
        ?>
        <?php
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query flag.
        if (isset($_GET['mfe_logs_cleared'])):
        ?>
            <div class="mfe-notice-success"><p><strong>Success:</strong> System audit logs cleared successfully.</p></div>
        <?php endif; ?>

        <div class="mfe-card" style="margin-top:20px;">
            <div class="mfe-card-header" style="display:flex;align-items:center;justify-content:space-between;cursor:default;">
                <div class="mfe-card-header-left" style="display:flex;align-items:center;gap:8px;">
                    <span class="dashicons dashicons-visibility"></span>
                    <strong>System Logs &amp; Audit Trail</strong>
                </div>
                <div style="display:flex;align-items:center;gap:10px;">
                    <form method="get" style="display:flex;align-items:center;gap:6px;margin:0;">
                        <input type="hidden" name="page" value="mfe_tools">
                        <input type="hidden" name="tab" value="logs">
                        <select name="event_filter" onchange="this.form.submit();" style="padding:4px 8px;font-size:12px;border-radius:6px;">
                            <option value="" <?php selected($filter, ''); ?>>-- All Events --</option>
                            <option value="field_group" <?php selected($filter, 'field_group'); ?>>Field Groups</option>
                            <option value="ai" <?php selected($filter, 'ai'); ?>>AI Prompts &amp; Generation</option>
                            <option value="migration" <?php selected($filter, 'migration'); ?>>Migrations &amp; Imports</option>
                            <option value="error" <?php selected($filter, 'error'); ?>>Errors</option>
                        </select>
                    </form>
                    <button type="button" class="mfe-btn-secondary" onclick="navigator.clipboard.writeText(document.getElementById('mfe-raw-logs-data').value); if (typeof mfeAlert === 'function') { mfeAlert('Logs copied to clipboard!', 'Audit Logs', 'success'); } else { alert('Logs copied to clipboard!'); }" style="font-size:12px;padding:6px 12px;">
                        <span class="dashicons dashicons-clipboard" style="font-size:14px;width:14px;height:14px;vertical-align:middle;"></span> Copy Logs
                    </button>
                    <form method="post" style="margin:0;" onsubmit="event.preventDefault(); var f = this; if (typeof mfeSafeConfirm === 'function') { mfeSafeConfirm('Clear Audit Logs', 'Are you sure you want to clear all audit logs?', 'Clear Logs', function() { f.submit(); }); } else if (confirm('Are you sure you want to clear all audit logs?')) { f.submit(); }">
                        <?php wp_nonce_field('mfe_clear_logs_nonce', 'mfe_clear_logs_nonce_field'); ?>
                        <input type="hidden" name="mfe_action" value="clear_logs">
                        <button type="submit" class="mfe-btn-secondary" style="color:#ef4444;border-color:#fca5a5;font-size:12px;padding:6px 12px;">
                            <span class="dashicons dashicons-trash" style="font-size:14px;width:14px;height:14px;vertical-align:middle;"></span> Clear Logs
                        </button>
                    </form>
                </div>
            </div>
            <div class="mfe-card-body" style="padding:0;">
                <textarea id="mfe-raw-logs-data" style="display:none;"><?php echo esc_textarea($raw_logs); ?></textarea>
                <?php if (empty($logs)): ?>
                    <p style="color:#64748b;text-align:center;padding:40px 0;margin:0;">No audit log records found.</p>
                <?php else: ?>
                    <table class="wp-list-table widefat fixed striped" style="border:none;box-shadow:none;">
                        <thead>
                            <tr>
                                <th style="width:160px;">Timestamp</th>
                                <th style="width:180px;">Event</th>
                                <th style="width:120px;">User</th>
                                <th>Context Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $l): ?>
                                <tr>
                                    <td style="font-family:monospace;font-size:12px;color:#64748b;"><?php echo esc_html($l['time'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span style="font-size:11px;font-weight:600;padding:2px 8px;border-radius:12px;background:#e0e7ff;color:#3730a3;display:inline-block;">
                                            <?php echo esc_html(strtoupper($l['event'] ?? 'INFO')); ?>
                                        </span>
                                    </td>
                                    <td style="font-weight:500;color:#0f172a;"><?php echo esc_html($l['user'] ?? 'system'); ?></td>
                                    <td style="font-family:monospace;font-size:11px;color:#334155;word-break:break-all;">
                                        <?php 
                                        if (!empty($l['ctx']) && is_array($l['ctx'])) {
                                            echo esc_html(wp_json_encode($l['ctx']));
                                        } else {
                                            echo '<span style="color:#94a3b8;">None</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render Switch to MetaForge (ACF Importer) Tab
     */
    private function render_migrate_tab()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query flag.
        $migrated_status = isset($_GET['mfe_migrated']) ? intval(wp_unslash($_GET['mfe_migrated'])) : null;

        $acf_posts = get_posts([
            'post_type'      => 'acf-field-group',
            'posts_per_page' => -1,
            'post_status'    => 'any',
        ]);
        ?>
        <?php if ($migrated_status !== null): ?>
            <div class="mfe-notice-success">
                <p><strong>Migration Complete:</strong> Successfully migrated <?php echo esc_html($migrated_status); ?> field group(s) into native MetaForge Engine field groups! Your existing MetaForge field groups and data are 100% preserved.</p>
            </div>
        <?php endif; ?>

        <div class="mfe-card" style="margin-top:20px;">
            <div class="mfe-card-header" style="cursor:default;">
                <div class="mfe-card-header-left" style="display:flex;align-items:center;gap:8px;">
                    <span class="dashicons dashicons-randomize"></span>
                    <strong>Switch to MetaForge: Direct Field Group Migration</strong>
                </div>
            </div>
            <div class="mfe-card-body" style="padding:24px;">
                <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:16px;margin-bottom:24px;display:flex;align-items:flex-start;gap:12px;">
                    <span class="dashicons dashicons-shield-alt" style="color:#2563eb;font-size:24px;width:24px;height:24px;margin-top:2px;"></span>
                    <div>
                        <h4 style="margin:0 0 4px;color:#1e3a8a;font-size:14px;">Zero Lock-In &amp; Non-Destructive Migration</h4>
                        <p style="margin:0;color:#1e40af;font-size:13px;line-height:1.5;">
                            This tool scans your database for external ACF (Advanced Custom Fields) field groups and converts them into native <strong>MetaForge Engine (MFE)</strong> field groups in 1 click.
                            Your existing MetaForge field groups and database values will NOT be deleted or overwritten.
                        </p>
                    </div>
                </div>

                <div style="border:1px solid #e2e8f0;border-radius:8px;padding:20px;background:#f8fafc;">
                    <h3 style="margin:0 0 12px;font-size:15px;color:#0f172a;">Detected External Field Groups</h3>
                    <?php if (empty($acf_posts)): ?>
                        <p style="color:#64748b;margin:0 0 16px;font-size:13px;">No external ACF field groups were detected in your database. You can build field groups natively in MetaForge Engine or import schemas via the Import &amp; Export tab.</p>
                    <?php else: ?>
                        <p style="color:#334155;margin:0 0 16px;font-size:13px;">Found <strong><?php echo count($acf_posts); ?></strong> external field group(s) ready for instant conversion:</p>
                        <ul style="margin:0 0 20px;padding-left:20px;color:#475569;font-size:13px;">
                            <?php foreach ($acf_posts as $ap): ?>
                                <li style="margin-bottom:6px;">
                                    <strong><?php echo esc_html($ap->post_title ?: 'Untitled Group'); ?></strong> 
                                    <span style="color:#94a3b8;font-size:11px;">(ID: #<?php echo absint($ap->ID); ?>)</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <form method="post" onsubmit="event.preventDefault(); var f = this; if (typeof mfeSafeConfirm === 'function') { mfeSafeConfirm('Convert ACF Field Groups', 'Convert all detected ACF field groups to native MetaForge field groups?', 'Convert Now', function() { f.submit(); }); } else if (confirm('Convert all detected ACF field groups to native MetaForge field groups?')) { f.submit(); }">
                            <?php wp_nonce_field('mfe_migrate_acf_nonce', 'mfe_migrate_nonce_field'); ?>
                            <input type="hidden" name="mfe_action" value="direct_acf_migrate">
                            <button type="submit" class="mfe-btn-primary" style="padding:10px 24px;font-size:14px;">
                                <span class="dashicons dashicons-randomize" style="margin-top:3px;"></span> Convert to MetaForge Field Groups Now
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Convert ACF (Advanced Custom Fields) export JSON into MetaForge Engine schema.
     */
    public static function convert_acf_json_to_mfe($raw_data) {
        if (!is_array($raw_data)) return [];

        if (isset($raw_data['key']) && isset($raw_data['title'])) {
            $raw_data = [$raw_data];
        }

        $mfe_groups = [];
        foreach ($raw_data as $acf_group) {
            if (!is_array($acf_group) || empty($acf_group['title'])) continue;

            $group_name = $acf_group['title'];
            $group_key  = $acf_group['key'] ?? ('group_' . substr(md5($group_name), 0, 12));

            $fields = [];
            if (!empty($acf_group['fields']) && is_array($acf_group['fields'])) {
                $fields = self::convert_acf_fields_to_mfe($acf_group['fields']);
            }

            $location_rules = [];
            if (!empty($acf_group['location']) && is_array($acf_group['location'])) {
                foreach ($acf_group['location'] as $rule_group) {
                    $mfe_rule_group = [];
                    foreach ($rule_group as $rule) {
                        $param = $rule['param'] ?? 'post_type';
                        $mfe_rule_group[] = [
                            'param'    => $param,
                            'operator' => $rule['operator'] ?? '==',
                            'value'    => $rule['value'] ?? '',
                        ];
                    }
                    $location_rules[] = $mfe_rule_group;
                }
            }

            $mfe_groups[] = [
                'group_name'     => $group_name,
                'group_key'      => $group_key,
                'post_type'      => 'post',
                'fields'         => $fields,
                'location_rules' => $location_rules,
            ];
        }

        return ['mfe_field_groups' => $mfe_groups];
    }

    private static function convert_acf_fields_to_mfe(array $acf_fields) {
        $type_map = [
            'text'               => 'text',
            'textarea'           => 'textarea',
            'number'             => 'number',
            'image'              => 'image',
            'file'               => 'file',
            'wysiwyg'            => 'wysiwyg',
            'select'             => 'select',
            'checkbox'           => 'checkbox',
            'radio'              => 'radio',
            'true_false'         => 'true_false',
            'link'               => 'link',
            'color_picker'       => 'color_picker',
            'date_time_picker'   => 'date_time',
            'date_picker'        => 'date_time',
            'oembed'             => 'oembed',
            'relationship'       => 'relationship',
            'gallery'            => 'gallery',
            'user'               => 'user',
            'repeater'           => 'repeater',
            'group'              => 'group',
            'flexible_content'   => 'flexible_content',
            'tab'                => 'tab',
            'accordion'          => 'accordion',
        ];

        $mfe_fields = [];
        foreach ($acf_fields as $f) {
            if (!is_array($f)) continue;

            $acf_type = $f['type'] ?? 'text';
            $mfe_type = $type_map[$acf_type] ?? 'text';

            $field = [
                'label'       => $f['label'] ?? ($f['name'] ?? 'Field'),
                'name'        => $f['name'] ?? sanitize_title($f['label'] ?? 'field'),
                'type'        => $mfe_type,
                'required'    => !empty($f['required']) ? 1 : 0,
                'placeholder' => $f['placeholder'] ?? '',
                'instructions'=> $f['instructions'] ?? '',
            ];

            if (!empty($f['sub_fields']) && is_array($f['sub_fields'])) {
                $field['sub_fields'] = self::convert_acf_fields_to_mfe($f['sub_fields']);
            }

            if (!empty($f['choices']) && is_array($f['choices'])) {
                $options_array = [];
                foreach ($f['choices'] as $k => $v) {
                    $options_array[] = ['key' => $k, 'value' => $v];
                }
                $field['options'] = $options_array;
            }

            $mfe_fields[] = $field;
        }

        return $mfe_fields;
    }
}
