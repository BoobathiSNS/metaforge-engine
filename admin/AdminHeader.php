<?php
/**
 * MetaForge Engine Admin Header & UI Framework
 *
 * Provides a modern, elegant navigation bar, sub-headers,
 * empty states, and footers across all MetaForge admin interfaces.
 *
 * @package MetaForge-Engine
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_AdminHeader {

	/**
	 * Render the top dark navigation bar
	 *
	 * @param string $active_tab Key of the currently active tab
	 */
	public static function render_top_bar( $active_tab = 'field_groups' ) {
		$is_pro          = function_exists( 'metaforge_is_pro_active' ) ? metaforge_is_pro_active() : false;
		$pro_upgrade_url = 'https://metaforgeengine.com/pricing';
		?>
		<div class="mfe-nav-header">
			<div class="mfe-nav-header-inner">
				<div class="mfe-nav-header-left">
					<?php
					$wl_settings = get_option( 'metaforge_pro_white_label_settings', array() );
					if ( ! empty( $wl_settings['logo_url'] ) ) {
						$header_icon_url = esc_url( $wl_settings['logo_url'] );
					} elseif ( $is_pro ) {
						$header_icon_url = ( defined( 'MetaForge_PRO_URL' ) && file_exists( MetaForge_PRO_PATH . 'assets/images/icon-pro.png' ) )
							? MetaForge_PRO_URL . 'assets/images/icon-pro.png'
							: METAFORGE_URL . 'assets/images/icon-pro.png';
					} else {
						$header_icon_url = METAFORGE_URL . 'assets/images/icon.png';
					}
					?>
					<?php
					$custom_brand_name  = get_option( 'metaforge_pro_custom_brand_name', '' );
					$brand_display_name = ! empty( $wl_settings['brand_name'] )
						? esc_attr( $wl_settings['brand_name'] )
						: ( ! empty( $custom_brand_name ) ? esc_attr( $custom_brand_name ) : ( $is_pro ? 'MetaForge Pro' : 'MetaForge Engine' ) );
					?>
					<!-- Brand Logo -->
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge' ) ); ?>" class="mfe-header-brand" title="<?php echo esc_attr( $brand_display_name ); ?>">
						<div class="mfe-brand-logo-wrap">
							<img src="<?php echo esc_url( $header_icon_url ); ?>" alt="<?php echo esc_attr( $brand_display_name ); ?>" class="mfe-brand-logo-img">
							<?php if ( $is_pro && empty( $wl_settings['hide_pro_badge'] ) ) : ?>
								<span class="mfe-brand-pro-pill">PRO</span>
							<?php endif; ?>
						</div>
						<?php if ( ! empty( $wl_settings['brand_name'] ) || ! empty( $custom_brand_name ) ) : ?>
							<span class="mfe-header-brand-title"><?php echo esc_html( $brand_display_name ); ?></span>
						<?php endif; ?>
					</a>

					<!-- Navigation Tabs -->
					<nav class="mfe-main-nav" aria-label="MetaForge Navigation">
						<!-- Field Groups -->
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge' ) ); ?>"
							class="mfe-main-nav-item <?php echo $active_tab === 'field_groups' ? 'is-active' : ''; ?>">
							<span class="dashicons dashicons-layout"></span>
							<span class="mfe-main-nav-text">Field groups</span>
						</a>

						<!-- Post Types -->
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_post_types' ) ); ?>"
							class="mfe-main-nav-item <?php echo $active_tab === 'post_types' ? 'is-active' : ''; ?>">
							<span class="dashicons dashicons-admin-post"></span>
							<span class="mfe-main-nav-text">Post Types</span>
						</a>

						<!-- Taxonomies -->
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_taxonomies' ) ); ?>"
							class="mfe-main-nav-item <?php echo $active_tab === 'taxonomies' ? 'is-active' : ''; ?>">
							<span class="dashicons dashicons-tag"></span>
							<span class="mfe-main-nav-text">Taxonomies</span>
						</a>

						<!-- More / Further Dropdown -->
						<div class="mfe-main-nav-dropdown">
							<button type="button" class="mfe-main-nav-item mfe-dropdown-toggle <?php echo in_array( $active_tab, array( 'options_pages', 'post_order', 'taxonomy_order', 'tools', 'ai_settings', 'white_label', 'license' ), true ) ? 'is-active' : ''; ?>" aria-expanded="false">
								<span class="dashicons dashicons-grid-view"></span>
								<span class="mfe-main-nav-text">Further</span>
								<span class="dashicons dashicons-arrow-down-alt2 mfe-dropdown-arrow"></span>
							</button>
							<div class="mfe-dropdown-menu">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_options_pages' ) ); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'options_pages' ? 'is-active' : ''; ?>">
									<span class="dashicons dashicons-admin-generic"></span> Options Pages
								</a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_post_order' ) ); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'post_order' ? 'is-active' : ''; ?>">
									<span class="dashicons dashicons-sort"></span> Post Order
								</a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_term_order' ) ); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'taxonomy_order' ? 'is-active' : ''; ?>">
									<span class="dashicons dashicons-randomize"></span> Taxonomy Order
								</a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_tools' ) ); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'tools' ? 'is-active' : ''; ?>">
									<span class="dashicons dashicons-database-export"></span> Tools &amp; Sync
								</a>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_ai_settings' ) ); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'ai_settings' ? 'is-active' : ''; ?>">
									<span class="dashicons dashicons-admin-settings"></span> AI Settings
								</a>
								<?php if ( $is_pro ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_white_label' ) ); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'white_label' ? 'is-active' : ''; ?>">
										<span class="dashicons dashicons-art"></span> White Label
									</a>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=metaforge_pro_license' ) ); ?>" class="mfe-dropdown-link <?php echo $active_tab === 'license' ? 'is-active' : ''; ?>">
										<span class="dashicons dashicons-admin-network"></span> License
									</a>
								<?php endif; ?>
							</div>
						</div>
					</nav>
				</div>

				<div class="mfe-nav-header-right">
					<?php if ( $is_pro ) : ?>
						<?php if ( empty( $wl_settings['hide_pro_badge'] ) ) : ?>
							<div class="mfe-pro-active-badge">
								<span class="mfe-pro-check" style="color:#10b981;font-weight:700;font-size:12px;margin-right:2px;">✔</span>
								<span>MetaForge PRO Active</span>
							</div>
						<?php endif; ?>
					<?php else : ?>
						<a href="<?php echo esc_url( $pro_upgrade_url ); ?>" target="_blank" class="mfe-btn-pro-cta" title="Upgrade to MetaForge PRO">
							<span class="mfe-pro-sparkle">✦</span>
							<span>Upgrade to MetaForge PRO</span>
							<span class="mfe-pro-badge-tag">for More Fields</span>
						</a>
					<?php endif; ?>

					<?php
					$agency_title    = ! empty( $wl_settings['agency_name'] ) ? $wl_settings['agency_name'] : 'SearchnScore Solutions';
					$agency_href     = ! empty( $wl_settings['agency_url'] ) ? $wl_settings['agency_url'] : 'https://searchnscore.com';
					$agency_logo_url = ! empty( $wl_settings['agency_logo_url'] ) ? esc_url( $wl_settings['agency_logo_url'] ) : METAFORGE_URL . 'assets/images/sns-logo.png';
					?>
					<a href="<?php echo esc_url( $agency_href ); ?>" target="_blank" class="mfe-brand-badge" title="<?php echo esc_attr( $agency_title ); ?>">
						<img src="<?php echo esc_url( $agency_logo_url ); ?>" alt="<?php echo esc_attr( $agency_title ); ?>" class="mfe-brand-icon-img" width="20" height="20">
						<span class="mfe-brand-name"><?php echo esc_html( $agency_title ); ?></span>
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
	public static function render_sub_header( $title, $add_new_url = '', $extra_html = '' ) {
		?>
		<div class="mfe-sub-header">
			<div class="mfe-sub-header-left">
				<h1 class="mfe-page-title"><?php echo esc_html( $title ); ?></h1>
				<?php if ( ! empty( $add_new_url ) ) : ?>
					<a href="<?php echo esc_url( $add_new_url ); ?>" class="mfe-btn-add-new">
						<span class="dashicons dashicons-plus-alt2"></span>
						<span>Add new</span>
					</a>
				<?php endif; ?>
			</div>
			<?php if ( ! empty( $extra_html ) ) : ?>
				<div class="mfe-sub-header-right">
					<?php
					$allowed_extra_html = array_merge(
						wp_kses_allowed_html( 'post' ),
						array(
							'form'   => array(
								'action' => true,
								'method' => true,
								'class'  => true,
								'id'     => true,
								'role'   => true,
							),
							'input'  => array(
								'type'         => true,
								'name'         => true,
								'value'        => true,
								'placeholder'  => true,
								'class'        => true,
								'id'           => true,
								'autocomplete' => true,
								'aria-label'   => true,
							),
							'button' => array(
								'type'       => true,
								'class'      => true,
								'id'         => true,
								'name'       => true,
								'value'      => true,
								'aria-label' => true,
							),
							'label'  => array(
								'for'   => true,
								'class' => true,
								'id'    => true,
							),
						)
					);
					echo wp_kses( $extra_html, $allowed_extra_html );
					?>
				</div>
			<?php endif; ?>
		</div>
		<hr class="wp-header-end">
		<?php
	}

	/**
	 * Render the Community / Newsletter Banner (disabled as requested)
	 */
	public static function render_community_banner() {
		return;
	}

	/**
	 * Render the Empty State card
	 *
	 * @param string $type 'field_groups' | 'post_types' | 'taxonomies'
	 * @param string $add_new_url Target URL for the CTA button
	 */
	public static function render_empty_state( $type = 'field_groups', $add_new_url = '' ) {
		switch ( $type ) {
			case 'post_types':
				$glyphs_html = '
                    <span class="mfe-glyph-icon dashicons dashicons-admin-post" title="Post"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-admin-page" title="Page"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-portfolio" title="Portfolio"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-cart" title="Products"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-archive" title="Archive"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-book" title="Docs"></span>';
				$heading     = 'Add your first post type';
				$subtext     = 'MetaForge uses post types to help you structure and manage custom content on your site.';
				$btn_label   = 'Add post type';
				break;

			case 'taxonomies':
				$glyphs_html = '
                    <span class="mfe-glyph-icon dashicons dashicons-tag" title="Tag"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-category" title="Category"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-groups" title="Group"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-networking" title="Network"></span>
                    <span class="mfe-glyph-icon dashicons dashicons-filter" title="Filter"></span>';
				$heading     = 'Add your first taxonomy';
				$subtext     = 'MetaForge uses taxonomies to group your post types together.';
				$btn_label   = 'Add taxonomy';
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
				$heading     = 'Add your first group of fields';
				$subtext     = 'MetaForge uses field groups to group custom fields together, and then add those fields to the editing screens.';
				$btn_label   = 'Add field group';
				break;
		}
		?>
		<div class="mfe-empty-card">
			<div class="mfe-empty-glyph-pill">
				<?php echo wp_kses_post( $glyphs_html ); ?>
			</div>
			<h2 class="mfe-empty-heading"><?php echo esc_html( $heading ); ?></h2>
			<p class="mfe-empty-desc"><?php echo esc_html( $subtext ); ?></p>
			<?php if ( ! empty( $add_new_url ) ) : ?>
				<div class="mfe-empty-action">
					<a href="<?php echo esc_url( $add_new_url ); ?>" class="mfe-btn-cta-large">
						<span class="dashicons dashicons-plus-alt2"></span> <?php echo esc_html( $btn_label ); ?>
					</a>
				</div>
			<?php endif; ?>
			<div class="mfe-empty-footer">
				New to MetaForge? Check out our <a href="https://metaforgeengine.com/docs" target="_blank" rel="noopener noreferrer">guide to getting started</a>.
			</div>
		</div>
		<?php
	}

	/**
	 * Hook MetaForge branding into WordPress admin footer (matching ACF bottom-bar style).
	 */
	public static function init() {
		add_filter( 'admin_footer_text', array( __CLASS__, 'filter_admin_footer_left' ), 999 );
		add_filter( 'update_footer', array( __CLASS__, 'filter_admin_footer_right' ), 999 );
	}

	/**
	 * Check if the current admin request is for a MetaForge page.
	 *
	 * @return bool
	 */
	public static function is_metaforge_admin_screen() {
		if ( ! is_admin() ) {
			return false;
		}

		// Check $_GET['page']
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( ! empty( $page ) && ( strpos( $page, 'metaforge' ) !== false || strpos( $page, 'mfe' ) !== false ) ) {
			return true;
		}

		// Check $_GET['post_type']
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_type = isset( $_GET['post_type'] ) ? sanitize_text_field( wp_unslash( $_GET['post_type'] ) ) : '';
		if ( ! empty( $post_type ) && strpos( $post_type, 'metaforge' ) !== false ) {
			return true;
		}

		if ( function_exists( 'get_current_screen' ) ) {
			$screen = get_current_screen();
			if ( $screen ) {
				if ( ! empty( $screen->post_type ) && strpos( $screen->post_type, 'metaforge' ) !== false ) {
					return true;
				}
				if ( ! empty( $screen->id ) && ( strpos( $screen->id, 'metaforge' ) !== false || strpos( $screen->id, 'mfe' ) !== false ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Replace WordPress admin footer left text on MetaForge screens.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function filter_admin_footer_left( $text ) {
		if ( ! self::is_metaforge_admin_screen() ) {
			return $text;
		}

		$is_pro      = function_exists( 'metaforge_is_pro_active' ) ? metaforge_is_pro_active() : false;
		$wl_settings = get_option( 'metaforge_pro_white_label_settings', array() );
		$has_agency  = ! empty( $wl_settings['agency_name'] );
		$agency_name = $has_agency ? esc_html( $wl_settings['agency_name'] ) : 'SearchnScore Solutions Pvt Ltd';
		$agency_url  = ! empty( $wl_settings['agency_url'] ) ? esc_url( $wl_settings['agency_url'] ) : 'https://searchnscore.com';
		$brand_label = ! empty( $wl_settings['brand_name'] ) ? esc_html( $wl_settings['brand_name'] ) : ( $is_pro ? 'MetaForge Pro&reg;' : 'MetaForge Engine&reg;' );

		if ( $has_agency ) {
			return wp_kses_post( $brand_label ) . ' is developed and maintained by <a href="' . esc_url( $agency_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $agency_name ) . '</a>.';
		} elseif ( $is_pro ) {
			return '<a href="https://metaforgeengine.com" target="_blank" rel="noopener noreferrer">MetaForge Engine&reg;</a> and <a href="https://metaforgeengine.com/pricing" target="_blank" rel="noopener noreferrer">MetaForge Pro&reg;</a> are developed and maintained by <a href="https://searchnscore.com" target="_blank" rel="noopener noreferrer">SearchnScore Solutions Pvt Ltd</a>.';
		}

		return '<a href="https://metaforgeengine.com" target="_blank" rel="noopener noreferrer">MetaForge Engine&reg;</a> is developed and maintained by <a href="https://searchnscore.com" target="_blank" rel="noopener noreferrer">SearchnScore Solutions Pvt Ltd</a>.';
	}

	/**
	 * Replace WordPress admin footer right text on MetaForge screens.
	 *
	 * @param string $text
	 * @return string
	 */
	public static function filter_admin_footer_right( $text ) {
		if ( ! self::is_metaforge_admin_screen() ) {
			return $text;
		}

		$is_pro      = function_exists( 'metaforge_is_pro_active' ) ? metaforge_is_pro_active() : false;
		$version_str = $is_pro
			? 'MetaForge Pro ' . ( defined( 'METAFORGE_PRO_VERSION' ) ? esc_html( METAFORGE_PRO_VERSION ) : '1.0.9' )
			: 'MetaForge Engine ' . ( defined( 'METAFORGE_VERSION' ) ? esc_html( METAFORGE_VERSION ) : '1.0.9' );

		$wl_settings = get_option( 'metaforge_pro_white_label_settings', array() );
		$docs_url    = ! empty( $wl_settings['docs_url'] ) ? esc_url( $wl_settings['docs_url'] ) : 'https://metaforgeengine.com/docs';
		$support_url = ! empty( $wl_settings['support_url'] ) ? esc_url( $wl_settings['support_url'] ) : 'https://metaforgeengine.com/support';

		return '<a href="' . esc_url( $docs_url ) . '" target="_blank" rel="noopener noreferrer">Documentation</a> &middot; ' .
			'<a href="' . esc_url( $support_url ) . '" target="_blank" rel="noopener noreferrer">Support</a> &middot; ' .
			'<a href="https://wordpress.org/support/plugin/metaforge-engine/reviews/#new-post" target="_blank" rel="noopener noreferrer">Rating</a> &middot; ' .
			'<span class="mfe-version" style="font-weight:600;color:#50575e;">' . esc_html( $version_str ) . '</span>';
	}

	/**
	 * Render the admin footer
	 */
	public static function render_footer() {
		// Footer text is rendered natively via admin_footer_text and update_footer in the WP footer bar.
		echo '<!-- MetaForge Admin Footer Rendered in #wpfooter -->';
	}
}
