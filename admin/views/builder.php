<?php
if (!defined('ABSPATH'))
    exit;

/**
 * Variables expected in this view:
 * @var string $group_name
 * @var string $post_type
 * @var array $fields
 * @var array $all_post_types
 * @var bool $is_edit
 * @var bool $saved
 * @var string|null $validation_error
 * @var array $group
 * @var MFE_Loader $this
 * @var int|null $index
 */
?>
<div class="wrap mfe-wrap">
    <?php MFE_AdminHeader::render_top_bar('field_groups'); ?>
    <form method="post" id="mfe-group-form">
        <input type="hidden" name="mfe_save_fields" value="1">
        <input type="hidden" id="mfe_group_json" name="mfe_group_json" value="">
        <?php wp_nonce_field('mfe_save_group', 'mfe_save_group_nonce'); ?>

        <!-- Sticky top bar -->
        <div class="mfe-top-bar">
            <div class="mfe-top-bar-left">
                <h1><?php echo $is_edit ? 'Edit Field Group' : 'Add Field Group'; ?></h1>
                <input type="text" name="group_name" value="<?php echo esc_attr($group_name); ?>"
                    placeholder="Enter group name…" required>
                <?php if (!empty($validation_error)): ?>
                    <span
                        style="display:inline-flex;align-items:center;gap:5px;background:#fef3c7;color:#92400e;border:1px solid #f59e0b;border-radius:5px;padding:4px 10px;font-size:12px;font-weight:600;margin-left:8px;">
                        <span class="dashicons dashicons-warning" style="font-size:14px;width:14px;height:14px;"></span>
                        <?php echo esc_html($validation_error); ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="mfe-top-bar-right">
                <a href="?page=metaforge" class="mfe-btn-secondary">← Back</a>
                <?php $can_show_group_code = ($is_edit && !empty($fields)); ?>
                <button type="button" onclick="mfeShowGroupCode()" class="mfe-btn-secondary<?php echo !$can_show_group_code ? ' is-disabled' : ''; ?>"
                    <?php echo !$can_show_group_code ? 'disabled="disabled" title="Save field group first to view PHP code"' : 'title="View PHP template code"'; ?>
                    style="border-color:#6366f1; color:#6366f1; font-weight:600; display:inline-flex; align-items:center; gap:6px; margin-right:8px;">
                    <span class="dashicons dashicons-editor-code"
                        style="color:#6366f1; font-size:16px; width:16px; height:16px; margin-top:2px;"></span>
                    PHP Code
                </button>
                <button type="submit" class="mfe-btn-primary">
                    <span class="dashicons dashicons-saved"
                        style="font-size:15px;width:15px;height:15px;margin-top:1px;"></span>
                    Save Changes
                </button>
            </div>
        </div>

        <?php if ($saved): ?>
            <div class="mfe-notice-success">
                <p>Field group saved.</p>
            </div>
        <?php endif; ?>

        <div class="mfe-builder-wrap">

            <!-- Fields card -->
            <div class="mfe-card" id="mfe-fields-card">
                <div class="mfe-card-header" onclick="mfeToggleCard(this)">
                    <div class="mfe-card-header-left">
                        <span class="dashicons dashicons-editor-ul"></span> Fields
                    </div>
                    <span class="mfe-card-toggle dashicons dashicons-arrow-up-alt2"></span>
                </div>
                <div class="mfe-card-body">
                    <div class="mfe-fields-table-header">
                        <div class="mfe-cell-drag"></div>
                        <div class="mfe-cell-order">#</div>
                        <div class="mfe-cell-label">Label</div>
                        <div class="mfe-cell-name">Name</div>
                        <div class="mfe-cell-type">Type</div>
                        <div class="mfe-cell-actions" style="text-align:right;">Actions</div>
                    </div>

                    <!-- Sortable field list -->
                    <div class="mfe-fields mfe-sf-list mfe-sortable">
                        <?php foreach ($fields as $i => $field): ?>
                            <?php $this->render_builder_field($field, "fields[$i]", $i, 0); ?>
                            <?php
                        endforeach; ?>
                    </div>

                    <div class="mfe-add-field-action"
                        style="display:flex; justify-content:space-between; align-items:center;">
                        <button type="button" class="mfe-btn-add" onclick="addFieldRow()">+ Add Field</button>
                        <?php
                        $ai_settings = get_option('mfe_ai_settings', []);
                        if (!empty($ai_settings['detect_layout'])):
                            ?>
                            <button type="button" id="mfe-ai-chat-trigger" class="mfe-btn-secondary"
                                style="display:flex; align-items:center; gap:6px; border-color:#8b5cf6; color:#8b5cf6; font-weight:600;">
                                <span class="dashicons dashicons-format-chat" style="color:#8b5cf6;"></span> Ask AI to
                                Generate
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Settings card -->
            <div class="mfe-card" id="mfe-settings-card">
                <div class="mfe-card-header" onclick="mfeToggleCard(this)">
                    <div class="mfe-card-header-left">
                        <span class="dashicons dashicons-admin-settings"></span> Settings
                    </div>
                    <span class="mfe-card-toggle dashicons dashicons-arrow-up-alt2"></span>
                </div>
                <div class="mfe-card-body">
                    <ul class="mfe-settings-tabs">
                        <li class="active" data-stab="location">Location Rules</li>
                        <li data-stab="presentation">Presentation</li>
                        <li data-stab="group-settings">Group Settings</li>
                        <li data-stab="block-settings">⬛ Block Settings</li>
                    </ul>

                    <!-- Location Rules -->
                    <div class="mfe-stab-content mfe-stab-location" style="display:block;">
                        <div class="mfe-location-rules">
                            <div class="mfe-rules-label">Rules</div>
                            <div class="mfe-rules-sublabel">Show this field group if</div>

                            <div class="mfe-rule-groups-wrap">
                                <?php
                                $location_rules = $group['location_rules'] ?? [];
                                if (empty($location_rules)) {
                                    $location_rules = [
                                        [['param' => 'post_type', 'operator' => '==', 'value' => $post_type]]
                                    ];
                                }

                                foreach ($location_rules as $group_index => $rule_group): ?>
                                    <div class="mfe-location-rule-group">
                                        <div class="mfe-location-drag-handle-wrap" style="position:relative;">
                                            <span class="mfe-location-drag-handle dashicons dashicons-move"
                                                style="position:absolute; left:-25px; top:50%; transform:translateY(-50%); font-size:16px; color:#94a3b8; cursor:move;"></span>
                                        </div>
                                        <div class="mfe-rule-or-label" style="font-size:11px;color:#9ca3af;margin:6px 0;font-weight:700; <?php if ($group_index === 0)
                                            echo 'display:none;'; ?>">OR</div>

                                        <?php foreach ($rule_group as $rule_index => $rule): ?>
                                            <div class="mfe-rule-group" style="<?php if ($rule_index > 0)
                                                echo 'margin-top: 8px;'; ?>">
                                                <span class="mfe-rule-and-label" style="font-size:12px;color:#6b7280;margin-right:8px;font-weight:600; <?php if ($rule_index === 0)
                                                    echo 'display:none;'; ?>">and</span>

                                                <select
                                                    name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][param]"
                                                    class="mfe-location-param">
                                                    <option value="post_type" <?php selected($rule['param'], 'post_type'); ?>>
                                                        Post Type</option>
                                                    <option value="page_template" <?php selected($rule['param'], 'page_template'); ?>>Page Template</option>
                                                    <option value="post_status" <?php selected($rule['param'], 'post_status'); ?>>Post Status</option>
                                                    <option value="options_page" <?php selected($rule['param'], 'options_page'); ?>>Options Page</option>
                                                    <option value="taxonomy" <?php selected($rule['param'], 'taxonomy'); ?>>
                                                        Taxonomy</option>
                                                    <option value="user_role" <?php selected($rule['param'], 'user_role'); ?>>
                                                        User Role</option>
                                                    <option value="comment" <?php selected($rule['param'], 'comment'); ?>>
                                                        Comment</option>
                                                </select>

                                                <select
                                                    name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][operator]"
                                                    class="mfe-location-operator">
                                                    <option value="==" <?php selected($rule['operator'], '=='); ?>>is equal to
                                                    </option>
                                                    <option value="!=" <?php selected($rule['operator'], '!='); ?>>is not equal
                                                        to</option>
                                                </select>

                                                <div class="mfe-location-value-wrap" style="display:inline-block;">
                                                    <?php if (($rule['param'] ?? '') === 'page_template'): ?>
                                                        <select
                                                            name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
                                                            class="mfe-location-value">
                                                            <option value="default" <?php selected($rule['value'] ?: '', 'default'); ?>>Default Template</option>
                                                            <?php
                                                            $templates = wp_get_theme()->get_page_templates();
                                                            foreach ($templates as $file => $name): ?>
                                                                <option value="<?php echo esc_attr($file); ?>" <?php selected($rule['value'] ?: '', $file); ?>>
                                                                    <?php echo esc_html($name); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php elseif (($rule['param'] ?? '') === 'post_status'): ?>
                                                        <select
                                                            name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
                                                            class="mfe-location-value">
                                                            <?php
                                                            $statuses = get_post_stati(['internal' => false], 'objects');
                                                            foreach ($statuses as $status): ?>
                                                                <option value="<?php echo esc_attr($status->name); ?>" <?php selected($rule['value'] ?: '', $status->name); ?>>
                                                                    <?php echo esc_html($status->label); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php elseif (($rule['param'] ?? '') === 'options_page'): ?>
                                                        <?php
                                                        $opts_pages = get_option(MFE_OptionsPageManager::OPTION_KEY, []);
                                                        if (!is_array($opts_pages)) {
                                                            $opts_pages = [];
                                                        }
                                                        ?>
                                                        <select
                                                            name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
                                                            class="mfe-location-value">
                                                            <option value="">— Select Options Page —</option>
                                                            <?php foreach ($opts_pages as $opts_page): ?>
                                                                <option value="<?php echo esc_attr($opts_page['slug']); ?>" <?php selected($rule['value'] ?? '', $opts_page['slug']); ?>>
                                                                    <?php echo esc_html($opts_page['title']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php elseif (($rule['param'] ?? '') === 'taxonomy'): ?>
                                                        <select
                                                            name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
                                                            class="mfe-location-value">
                                                            <?php
                                                            $taxonomies = get_taxonomies(['public' => true], 'objects');
                                                            foreach ($taxonomies as $tax): ?>
                                                                <option value="<?php echo esc_attr($tax->name); ?>" <?php selected($rule['value'] ?? '', $tax->name); ?>>
                                                                    <?php echo esc_html($tax->label); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php elseif (($rule['param'] ?? '') === 'user_role'): ?>
                                                        <select
                                                            name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
                                                            class="mfe-location-value">
                                                            <?php
                                                            $roles = wp_roles()->roles;
                                                            foreach ($roles as $role_slug => $role_details): ?>
                                                                <option value="<?php echo esc_attr($role_slug); ?>" <?php selected($rule['value'] ?? '', $role_slug); ?>>
                                                                    <?php echo esc_html($role_details['name']); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php elseif (($rule['param'] ?? '') === 'comment'): ?>
                                                        <select
                                                            name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
                                                            class="mfe-location-value">
                                                            <option value="all" <?php selected($rule['value'] ?? '', 'all'); ?>>All
                                                                Comments</option>
                                                        </select>
                                                    <?php else: // Default: post_type ?>
                                                        <select
                                                            name="location_rules[<?php echo intval($group_index); ?>][<?php echo intval($rule_index); ?>][value]"
                                                            class="mfe-location-value">
                                                            <?php foreach ($all_post_types as $pt): ?>
                                                                <option value="<?php echo esc_attr($pt->name); ?>" <?php selected($rule['value'] ?: $post_type, $pt->name); ?>>
                                                                    <?php echo esc_html($pt->label); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    <?php endif; ?>
                                                </div>

                                                <?php if ($rule_index === 0): ?>
                                                    <button type="button"
                                                        class="mfe-rule-and-btn mfe-add-location-rule">and</button>
                                                <?php endif; ?>
                                                <button type="button" class="button mfe-remove-location-rule">×</button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div style="margin-top:10px;">
                                <span class="mfe-rule-or-link">or</span>
                            </div>
                            <?php
                            $pts_json = wp_json_encode(array_values(array_map(fn($pt) => ['name' => $pt->name, 'label' => $pt->label], (array) $all_post_types)));
                            $templates_json = wp_json_encode(array_map(fn($name, $file) => ['name' => $file, 'label' => $name], wp_get_theme()->get_page_templates(), array_keys(wp_get_theme()->get_page_templates())));
                            $statuses_json = wp_json_encode(array_values(array_map(fn($s) => ['name' => $s->name, 'label' => $s->label], get_post_stati(['internal' => false], 'objects'))));
                            $opts_pages_raw = get_option(MFE_OptionsPageManager::OPTION_KEY, []);
                            if (!is_array($opts_pages_raw)) {
                                $opts_pages_raw = [];
                            }
                            $opts_pages_json = wp_json_encode(array_values(array_map(fn($p) => ['name' => $p['slug'], 'label' => $p['title']], $opts_pages_raw)));
                            $taxonomies_json = wp_json_encode(array_values(array_map(fn($t) => ['name' => $t->name, 'label' => $t->label], get_taxonomies(['public' => true], 'objects'))));
                            $user_roles_json = wp_json_encode(array_values(array_map(fn($role_slug, $role_details) => ['name' => $role_slug, 'label' => $role_details['name']], array_keys(wp_roles()->roles), wp_roles()->roles)));
                            $comments_json = wp_json_encode([['name' => 'all', 'label' => 'All Comments']]);
                            ?>
                            <button type="button" class="mfe-add-rule-group-btn" id="mfe-add-location-group"
                                data-post-types="<?php echo esc_attr($pts_json); ?>"
                                data-templates="<?php echo esc_attr($templates_json); ?>"
                                data-statuses="<?php echo esc_attr($statuses_json); ?>"
                                data-options-pages="<?php echo esc_attr($opts_pages_json); ?>"
                                data-taxonomies="<?php echo esc_attr($taxonomies_json); ?>"
                                data-user-roles="<?php echo esc_attr($user_roles_json); ?>"
                                data-comments="<?php echo esc_attr($comments_json); ?>">
                                + Add rule group
                            </button>
                        </div>
                    </div>

                    <!-- Presentation -->
                    <div class="mfe-stab-content mfe-stab-presentation" style="display:none;">
                        <div class="mfe-presentation-row">
                            <div class="mfe-presentation-label">Style</div>
                            <div class="mfe-presentation-input">
                                <select name="style">
                                    <option>Default (WP Metabox)</option>
                                    <option>Seamless (no metabox)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mfe-presentation-row">
                            <div class="mfe-presentation-label">Position</div>
                            <div class="mfe-presentation-input">
                                <select name="position">
                                    <option>Normal</option>
                                    <option>Side</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Group Settings -->
                    <div class="mfe-stab-content mfe-stab-group-settings" style="display:none;">
                        <div class="mfe-presentation-row">
                            <div class="mfe-presentation-label">Active</div>
                            <div class="mfe-presentation-input">
                                <label class="mfe-switch">
                                    <input type="checkbox" name="active" value="1" checked>
                                    <span>Enable this field group</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Block Settings -->
                    <?php
                    $register_as_block = !empty($group['register_as_block']);
                    $block_title = esc_attr($group['block_title'] ?? $group_name);
                    $block_slug = esc_attr($group['block_slug'] ?? sanitize_title($group_name));
                    $block_category = $group['block_category'] ?? 'common';
                    $block_icon = esc_attr($group['block_icon'] ?? 'admin-generic');
                    ?>
                    <div class="mfe-stab-content mfe-stab-block-settings" style="display:none;">
                        <div class="mfe-presentation-row">
                            <div class="mfe-presentation-label">Register as Block
                                <small style="display:block;color:#9ca3af;font-weight:400;font-size:11px;">Exposes this
                                    group as a native Gutenberg block</small>
                            </div>
                            <div class="mfe-presentation-input">
                                <label class="mfe-switch">
                                    <input type="checkbox" name="register_as_block" value="1" id="mfe-register-as-block"
                                        <?php checked($register_as_block, true); ?>>
                                    <span>Enable Gutenberg Block</span>
                                </label>
                            </div>
                        </div>
                        <div class="mfe-block-settings-fields"
                            style="<?php echo $register_as_block ? '' : 'display:none;'; ?>">
                            <div class="mfe-presentation-row">
                                <div class="mfe-presentation-label">Block Title</div>
                                <div class="mfe-presentation-input">
                                    <input type="text" name="block_title" value="<?php echo esc_attr($block_title); ?>"
                                        placeholder="e.g. Hero Banner" class="regular-text">
                                </div>
                            </div>
                            <div class="mfe-presentation-row">
                                <div class="mfe-presentation-label">Block Slug <small
                                        style="display:block;color:#9ca3af;font-size:11px;">No spaces. Used as block
                                        identifier.</small></div>
                                <div class="mfe-presentation-input">
                                    <input type="text" name="block_slug" value="<?php echo esc_attr($block_slug); ?>"
                                        placeholder="e.g. hero-banner" class="regular-text">
                                    <p class="description">Registered as
                                        <code>mfe/<?php echo esc_html($block_slug ?: 'your-slug'); ?></code></p>
                                </div>
                            </div>
                            <div class="mfe-presentation-row">
                                <div class="mfe-presentation-label">Category</div>
                                <div class="mfe-presentation-input">
                                    <select name="block_category">
                                        <option value="common" <?php selected($block_category, 'common'); ?>>Common
                                        </option>
                                        <option value="text" <?php selected($block_category, 'text'); ?>>Text</option>
                                        <option value="media" <?php selected($block_category, 'media'); ?>>Media
                                        </option>
                                        <option value="design" <?php selected($block_category, 'design'); ?>>Design
                                        </option>
                                        <option value="widgets" <?php selected($block_category, 'widgets'); ?>>Widgets
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="mfe-presentation-row">
                                <div class="mfe-presentation-label">Icon <small
                                        style="color:#9ca3af;font-size:11px;">Dashicons slug</small></div>
                                <div class="mfe-presentation-input">
                                    <input type="text" name="block_icon" value="<?php echo esc_attr($block_icon); ?>"
                                        placeholder="e.g. admin-generic" class="regular-text">
                                    <p class="description">Any <a
                                            href="https://developer.wordpress.org/resource/dashicons/"
                                            target="_blank">Dashicons</a> slug without the <code>dashicons-</code>
                                        prefix.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


        </div><!-- /.mfe-builder-wrap -->
        <div class="mfe-bottom-bar" style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
            <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge')); ?>" class="mfe-btn-secondary"
                style="color:#6b7280!important; border-color:#d1d5db;">Cancel</a>
            <button type="submit" class="mfe-btn-primary">
                <span class="dashicons dashicons-saved"></span> Save Changes
            </button>
        </div>
    </form>

    <!-- ══ MFE AI Chatbot Panel ══ -->
    <div id="mfe-ai-chat-overlay" style="display:none;"></div>
    <div id="mfe-ai-chat-panel" class="mfe-ai-chat-panel" style="display:none;">
        <div class="mfe-chat-header">
            <div class="mfe-chat-header-left">
                <div class="mfe-chat-avatar">
                    <span class="dashicons dashicons-admin-network"></span>
                </div>
                <div>
                    <div class="mfe-chat-title">MetaForge AI</div>
                    <div class="mfe-chat-subtitle">Field Builder Assistant</div>
                </div>
            </div>
            <button type="button" id="mfe-ai-chat-close" class="mfe-chat-close-btn" title="Close">
                <span class="dashicons dashicons-no-alt"></span>
            </button>
        </div>
        <div class="mfe-chat-messages" id="mfe-chat-messages">
            <div class="mfe-chat-bubble mfe-chat-ai">
                <div class="mfe-bubble-avatar"><span class="dashicons dashicons-admin-network"></span></div>
                <div class="mfe-bubble-content">
                    <p>👋 Hi! I'm your MetaForge AI assistant.</p>
                    <p>Tell me what kind of fields you need, and I'll generate them instantly!</p>
                    <ul style="margin: 8px 0 0 16px; font-size: 11px; color:#4b5563; list-style-type: disc;">
                        <li><strong>Describe:</strong> <em>"Add Name, Email, and Phone"</em></li>
                        <li><strong>Repeater Wizard:</strong> <em>"create page layout"</em></li>
                        <li><strong>Fresh Layout:</strong> <em>"new layout group"</em></li>
                        <li><strong>Import JSON:</strong> Type <em>"import"</em> to paste raw fields</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="mfe-chat-typing" id="mfe-chat-typing" style="display:none;">
            <div class="mfe-chat-bubble mfe-chat-ai">
                <div class="mfe-bubble-avatar"><span class="dashicons dashicons-admin-network"></span></div>
                <div class="mfe-bubble-content">
                    <div class="mfe-typing-dots"><span></span><span></span><span></span></div>
                </div>
            </div>
        </div>
        <div class="mfe-chat-input-wrap">
            <textarea id="mfe-ai-chat-input" class="mfe-chat-textarea"
                placeholder="Describe the fields you need… (Press Enter to send)" rows="2"></textarea>
            <button type="button" id="mfe-ai-chat-send" class="mfe-chat-send-btn">
                <span class="dashicons dashicons-arrow-right-alt2"></span>
            </button>
        </div>
        <div class="mfe-chat-footer">
            <span class="dashicons dashicons-shield"
                style="font-size:11px; width:11px; height:11px; color:#9ca3af;"></span>
            Powered by MetaForge AI · Fields will be added to your group
        </div>
    </div>
    <?php MFE_AdminHeader::render_footer(); ?>
</div><!-- /.mfe-wrap -->

<!-- Code Generator Modal -->
<div id="mfe-code-modal" class="mfe-code-modal-overlay" style="display:none;">
    <div class="mfe-code-modal-box">
        <div class="mfe-code-modal-header">
            <div class="mfe-code-modal-title">
                <span class="dashicons dashicons-editor-code"></span>
                PHP Template Code
            </div>
            <div class="mfe-code-modal-actions">
                <button type="button" id="mfe-copy-code" class="mfe-btn-primary"
                    style="padding: 6px 12px; font-size: 11px;">
                    <span class="dashicons dashicons-admin-page"></span> Copy Code
                </button>
                <button type="button" id="mfe-close-modal" class="mfe-code-modal-close">
                    <span class="dashicons dashicons-no-alt"></span>
                </button>
            </div>
        </div>
        <div class="mfe-code-modal-body">
            <p class="mfe-code-desc">Copy this block to the top of your layout template to extract fields into
                variables.</p>
            <div class="mfe-code-viewport">
                <pre id="mfe-generated-code"><code></code></pre>
            </div>
        </div>
    </div>
</div>

<script type="text/html" id="mfe-field-template">
    <?php $this->render_builder_field([], 'MFE_FIELD_PREFIX', 'MFE_INDEX', 0, true); ?>
</script>