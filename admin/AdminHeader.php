<?php
/**
 * MetaForge Engine Admin Header & UI Framework
 *
 * Provides a modern, elegant navigation bar, sub-headers,
 * empty states, and footers across all MetaForge admin interfaces.
 *
 * @package MetaForge-Engine
 */

if (!defined('ABSPATH')) {
    exit;
}

class MetaForge_AdminHeader
{
    /**
     * Render the top dark navigation bar
     *
     * @param string $active_tab Key of the currently active tab
     */
    public static function render_top_bar($active_tab = 'field_groups')
    {
        $is_pro = function_exists('metaforge_is_pro_active') ? metaforge_is_pro_active() : false;
        $pro_upgrade_url = 'https://searchnscore.com';
        ?>
        <div class="mfe-nav-header">
            <div class="mfe-nav-header-inner">
                <div class="mfe-nav-header-left">
                    <?php
                    $wl_settings = get_option('metaforge_pro_white_label_settings', []);
                    if (!empty($wl_settings['logo_url'])) {
                        $header_icon_url = esc_url($wl_settings['logo_url']);
                    } elseif ($is_pro) {
                        $header_icon_url = (defined('MetaForge_PRO_URL') && file_exists(MetaForge_PRO_PATH . 'assets/images/icon-pro.png'))
                            ? MetaForge_PRO_URL . 'assets/images/icon-pro.png'
                            : METAFORGE_URL . 'assets/images/icon-pro.png';
                    } else {
                        $header_icon_url = METAFORGE_URL . 'assets/images/icon.png';
                    }
                    ?>
                    <?php
                    $custom_brand_name = get_option('metaforge_pro_custom_brand_name', '');
                    $brand_display_name = !empty($wl_settings['brand_name']) 
                        ? esc_attr($wl_settings['brand_name']) 
                        : (!empty($custom_brand_name) ? esc_attr($custom_brand_name) : ($is_pro ? 'MetaForge Pro' : 'MetaForge Engine'));
                    ?>
                    <!-- Brand Logo -->
                    <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge')); ?>" class="mfe-header-brand" title="<?php echo esc_attr($brand_display_name); ?>">
                        <div class="mfe-brand-logo-wrap">
                            <img src="<?php echo esc_url($header_icon_url); ?>" alt="<?php echo esc_attr($brand_display_name); ?>" class="mfe-brand-logo-img">
                            <?php if ($is_pro && empty($wl_settings['hide_pro_badge'])): ?>
                                <span class="mfe-brand-pro-pill">PRO</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($wl_settings['brand_name']) || !empty($custom_brand_name)): ?>
                            <span class="mfe-header-brand-title"><?php echo esc_html($brand_display_name); ?></span>
                        <?php endif; ?>
                    </a>

                    <!-- Navigation Tabs -->
                    <nav class="mfe-main-nav" aria-label="MetaForge Navigation">
                        <!-- Field Groups -->
                        <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge')); ?>"
                           class="mfe-main-nav-item <?php echo $active_tab === 'field_groups' ? 'is-active' : ''; ?>">
                            <span class="dashicons dashicons-layout"></span>
                            <span class="mfe-main-nav-text">Field groups</span>
                        </a>

                        <!-- Post Types -->
                        <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_post_types')); ?>"
                           class="mfe-main-nav-item <?php echo $active_tab === 'post_types' ? 'is-active' : ''; ?>">
                            <span class="dashicons dashicons-admin-post"></span>
                            <span class="mfe-main-nav-text">Post Types</span>
                        </a>

                        <!-- Taxonomies -->
                        <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_taxonomies')); ?>"
                           class="mfe-main-nav-item <?php echo $active_tab === 'taxonomies' ? 'is-active' : ''; ?>">
                            <span class="dashicons dashicons-tag"></span>
                            <span class="mfe-main-nav-text">Taxonomies</span>
                        </a>

                        <!-- More / Further Dropdown -->
                        <div class="mfe-main-nav-dropdown">
                            <button type="button" class="mfe-main-nav-item mfe-dropdown-toggle <?php echo in_array($active_tab, ['options_pages', 'post_order', 'taxonomy_order', 'tools', 'ai_settings', 'white_label', 'license'], true) ? 'is-active' : ''; ?>" aria-expanded="false">
                                <span class="dashicons dashicons-grid-view"></span>
                                <span class="mfe-main-nav-text">Further</span>
                                <span class="dashicons dashicons-arrow-down-alt2 mfe-dropdown-arrow"></span>
                            </button>
                            <div class="mfe-dropdown-menu">
                                <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_options_pages')); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'options_pages' ? 'is-active' : ''; ?>">
                                    <span class="dashicons dashicons-admin-generic"></span> Options Pages
                                </a>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_post_order')); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'post_order' ? 'is-active' : ''; ?>">
                                    <span class="dashicons dashicons-sort"></span> Post Order
                                </a>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_term_order')); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'taxonomy_order' ? 'is-active' : ''; ?>">
                                    <span class="dashicons dashicons-randomize"></span> Taxonomy Order
                                </a>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_tools')); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'tools' ? 'is-active' : ''; ?>">
                                    <span class="dashicons dashicons-database-export"></span> Tools &amp; Sync
                                </a>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_ai_settings')); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'ai_settings' ? 'is-active' : ''; ?>">
                                    <span class="dashicons dashicons-admin-settings"></span> AI Settings
                                </a>
                                <?php if ($is_pro): ?>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_white_label')); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'white_label' ? 'is-active' : ''; ?>">
                                        <span class="dashicons dashicons-art"></span> White Label
                                    </a>
                                    <a href="<?php echo esc_url(admin_url('admin.php?page=metaforge_pro_license')); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'license' ? 'is-active' : ''; ?>">
                                        <span class="dashicons dashicons-admin-network"></span> License
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </nav>
                </div>

                <div class="mfe-nav-header-right">
                    <?php if ($is_pro): ?>
                        <?php if (empty($wl_settings['hide_pro_badge'])): ?>
                            <div class="mfe-pro-active-badge">
                                <span class="mfe-pro-dot"></span>
                                <span>MetaForge PRO Active</span>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="<?php echo esc_url($pro_upgrade_url); ?>" target="_blank" class="mfe-btn-pro-cta" title="Upgrade to MetaForge PRO">
                            <span class="mfe-pro-sparkle">✦</span>
                            <span>Upgrade to MetaForge PRO</span>
                            <span class="mfe-pro-badge-tag">⚡ 50+ Pro Fields</span>
                        </a>
                    <?php endif; ?>

                    <?php
                    $agency_title    = !empty($wl_settings['agency_name']) ? $wl_settings['agency_name'] : 'SearchNScore Solutions';
                    $agency_href     = !empty($wl_settings['agency_url']) ? $wl_settings['agency_url'] : 'https://searchnscore.com';
                    $agency_logo_url = !empty($wl_settings['agency_logo_url']) ? esc_url($wl_settings['agency_logo_url']) : METAFORGE_URL . 'assets/images/sns-logo.png';
                    ?>
                    <a href="<?php echo esc_url($agency_href); ?>" target="_blank" class="mfe-brand-badge" title="<?php echo esc_attr($agency_title); ?>">
                        <img src="<?php echo esc_url($agency_logo_url); ?>" alt="<?php echo esc_attr($agency_title); ?>" class="mfe-brand-icon-img" width="20" height="20">
                        <span class="mfe-brand-name"><?php echo esc_html($agency_title); ?></span>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render the page sub-header with Title and inline Add New button
     *
     * @param string $title Page title (e.g. "Field groups")
     * @param string $add_new_url URL for the "+ Add new" action
     * @param string $extra_html Optional HTML for search bar or status badges
     */
    public static function render_sub_header($title, $add_new_url = '', $extra_html = '')
    {
        ?>
        <div class="mfe-sub-header">
            <div class="mfe-sub-header-left">
                <h1 class="mfe-page-title"><?php echo esc_html($title); ?></h1>
                <?php if (!empty($add_new_url)): ?>
                    <a href="<?php echo esc_url($add_new_url); ?>" class="mfe-btn-add-new">
                        <span class="dashicons dashicons-plus-alt2"></span>
                        <span>Add new</span>
                    </a>
                <?php endif; ?>
            </div>
            <?php if (!empty($extra_html)): ?>
                <div class="mfe-sub-header-right">
                    <?php echo $extra_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                </div>
            <?php endif; ?>
        </div>
        <hr class="wp-header-end" style="display:none;margin:0;border:0;">
        <?php
    }

    /**
     * Render the Community / Newsletter Banner (disabled as requested)
     */
    public static function render_community_banner()
    {
        return;
    }

    /**
     * Render the Empty State card
     *
     * @param string $type 'field_groups' | 'post_types' | 'taxonomies'
     * @param string $add_new_url Target URL for the CTA button
     */
    public static function render_empty_state($type = 'field_groups', $add_new_url = '')
    {
        switch ($type) {
            case 'post_types':
                $glyphs_html = '
                    <span class="mfe-glyph-icon dashicons dashicons-admin-post" title="Post"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-admin-page" title="Page"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-portfolio" title="Portfolio"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-cart" title="Products"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-archive" title="Archive"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-book" title="Docs"></span>';
                $heading = 'Add your first post type';
                $subtext = 'MetaForge uses post types to help you structure and manage custom content on your site.';
                $btn_label = 'Add post type';
                break;

            case 'taxonomies':
                $glyphs_html = '
                    <span class="mfe-glyph-icon dashicons dashicons-tag" title="Tag"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-category" title="Category"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-groups" title="Group"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-networking" title="Network"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-filter" title="Filter"></span>';
                $heading = 'Add your first taxonomy';
                $subtext = 'MetaForge uses taxonomies to group your post types together.';
                $btn_label = 'Add taxonomy';
                break;

            case 'field_groups':
            default:
                $glyphs_html = '
                    <span class="mfe-glyph-icon mfe-glyph-text" title="Text">T</span>
                    <span class="mfe-glyph-icon mfe-glyph-infinity" title="Repeater">&infin;</span>
                    <span class="mfe-glyph-icon dashicons dashicons-format-image" title="Image"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-location" title="Map"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-calendar-alt" title="Date"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-color-picker" title="Color"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-admin-site-alt3" title="URL"></span>';
                $heading = 'Add your first group of fields';
                $subtext = 'MetaForge uses field groups to group custom fields together, and then add those fields to the editing screens.';
                $btn_label = 'Add field group';
                break;
        }
        ?>
        <div class="mfe-empty-card">
            <div class="mfe-empty-glyph-pill">
                <?php echo $glyphs_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>
            <h2 class="mfe-empty-heading"><?php echo esc_html($heading); ?></h2>
            <p class="mfe-empty-desc"><?php echo esc_html($subtext); ?></p>
            <?php if (!empty($add_new_url)): ?>
                <div class="mfe-empty-action">
                    <a href="<?php echo esc_url($add_new_url); ?>" class="mfe-btn-cta-large">
                        <span class="dashicons dashicons-plus-alt2"></span> <?php echo esc_html($btn_label); ?>
                    </a>
                </div>
            <?php endif; ?>
            <div class="mfe-empty-footer">
                New to MetaForge? Check out our <a href="https://github.com/BoobathiSNS/metaforge-engine/tree/dev" target="_blank">guide to getting started</a>.
            </div>
        </div>
        <?php
    }

    /**
     * Render the admin footer
     */
    public static function render_footer()
    {
        $is_pro = function_exists('metaforge_is_pro_active') ? metaforge_is_pro_active() : false;
        $version_str = $is_pro 
            ? 'MetaForge Pro ' . (defined('METAFORGE_PRO_VERSION') ? esc_html(METAFORGE_PRO_VERSION) : '1.0.0')
            : 'MetaForge Engine ' . (defined('METAFORGE_VERSION') ? esc_html(METAFORGE_VERSION) : '1.0.0');
        ?>
        <div class="mfe-admin-footer">
            <div class="mfe-footer-left">
                <?php
                $wl_settings = get_option('metaforge_pro_white_label_settings', []);
                $has_agency  = !empty($wl_settings['agency_name']);
                $agency_name = $has_agency ? esc_html($wl_settings['agency_name']) : 'SearchNScore Solutions Pvt Ltd';
                $agency_url  = !empty($wl_settings['agency_url']) ? esc_url($wl_settings['agency_url']) : 'https://searchnscore.com';
                $brand_label = !empty($wl_settings['brand_name']) ? esc_html($wl_settings['brand_name']) : ($is_pro ? 'MetaForge Pro&reg;' : 'MetaForge Engine&reg;');
                ?>
                <?php if ($has_agency): ?>
                    <?php echo wp_kses_post($brand_label); ?> is developed and maintained by <a href="<?php echo esc_url($agency_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($agency_name); ?></a>.
                <?php elseif ($is_pro): ?>
                    <a href="https://searchnscore.com" target="_blank">MetaForge Engine&reg;</a> and <a href="https://searchnscore.com" target="_blank">MetaForge Pro&reg;</a> are developed and maintained by <a href="https://searchnscore.com" target="_blank">SearchNScore Solutions Pvt Ltd</a>.
                <?php else: ?>
                    <a href="https://searchnscore.com" target="_blank">MetaForge Engine&reg;</a> is developed and maintained by <a href="https://searchnscore.com" target="_blank">SearchNScore Solutions Pvt Ltd</a>.
                <?php endif; ?>
            </div>
            <div class="mfe-footer-right">
                <a href="<?php echo !empty($wl_settings['agency_url']) ? esc_url($wl_settings['agency_url']) : 'https://github.com/BoobathiSNS/metaforge-engine/tree/dev'; ?>" target="_blank">Documentation</a> &middot;
                <a href="<?php echo !empty($wl_settings['agency_url']) ? esc_url($wl_settings['agency_url']) : 'https://searchnscore.com'; ?>" target="_blank">Support</a> &middot;
                <a href="<?php echo !empty($wl_settings['agency_url']) ? esc_url($wl_settings['agency_url']) : 'https://searchnscore.com'; ?>" target="_blank">Comments</a> &middot;
                <span class="mfe-version"><?php echo esc_html($version_str); ?></span>
            </div>
        </div>
        <?php
    }
}
