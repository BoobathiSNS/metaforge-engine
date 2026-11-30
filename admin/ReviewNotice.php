<?php
/**
 * Review Notice Handler for MetaForge Engine
 *
 * Prompts active users for a 5-star review on WordPress.org after reaching positive usage milestones.
 * Fully compliant with WordPress.org guidelines:
 * - Rendered strictly on MetaForge administration screens to avoid dashboard clutter.
 * - Requires 'manage_metaforge' capability.
 * - Completely dismissible (permanently or snoozed for 14 days).
 * - Secured with nonce verification and capability checks on AJAX actions.
 *
 * @package MetaForge
 */

if (!defined('ABSPATH')) {
	exit;
}

class MetaForge_ReviewNotice
{
	const OPTION_DISMISSED    = 'metaforge_review_notice_dismissed';
	const OPTION_INSTALL_TIME = 'metaforge_install_time';
	const NONCE_ACTION        = 'metaforge_review_notice_nonce';

	public function __construct()
	{
		add_action('admin_notices', array($this, 'render_notice'));
		add_action('wp_ajax_metaforge_dismiss_review_notice', array($this, 'ajax_dismiss'));
	}

	/**
	 * Determine if review notice should be displayed.
	 *
	 * Conditions:
	 * 1. Current user has 'manage_metaforge' capability.
	 * 2. Current screen is a MetaForge plugin screen.
	 * 3. Notice is not dismissed forever or within snooze interval.
	 * 4. Value milestone: Installed for at least 4 days OR created >= 2 field groups/custom post types.
	 *
	 * @return bool True if notice should render, false otherwise.
	 */
	public function should_display()
	{
		if (!current_user_can('manage_metaforge')) {
			return false;
		}

		$screen = get_current_screen();
		if (!$screen || (strpos($screen->id, 'metaforge') === false && strpos($screen->id, 'mfe') === false)) {
			return false;
		}

		$dismissed = get_option(self::OPTION_DISMISSED, false);
		if ($dismissed === 'forever') {
			return false;
		}
		if (is_numeric($dismissed) && time() < (int) $dismissed) {
			return false;
		}

		$install_time = (int) get_option(self::OPTION_INSTALL_TIME, 0);
		if (!$install_time) {
			update_option(self::OPTION_INSTALL_TIME, time(), false);
			return false;
		}

		// Time since install (at least 4 full days)
		$has_days = (time() - $install_time) >= (4 * DAY_IN_SECONDS);

		// Check for active content milestone (at least 2 field groups or created post types)
		$group_count      = wp_count_posts('metaforge_group');
		$published_groups = isset($group_count->publish) ? (int) $group_count->publish : 0;
		$cpts             = get_option('metaforge_post_types', array());
		$has_content      = ($published_groups >= 2) || (!empty($cpts));

		// Show if user is active with real content and at least 2 days of usage, or 4+ days since install
		if ($has_content && (time() - $install_time) >= (2 * DAY_IN_SECONDS)) {
			return true;
		}

		return $has_days;
	}

	/**
	 * Render the review encouragement notice on MetaForge screens.
	 */
	public function render_notice()
	{
		if (!$this->should_display()) {
			return;
		}

		$review_url = 'https://wordpress.org/support/plugin/metaforge-engine/reviews/#new-post';
		$nonce      = wp_create_nonce(self::NONCE_ACTION);
		?>
		<div id="metaforge-review-notice" class="notice notice-info is-dismissible metaforge-review-notice" data-nonce="<?php echo esc_attr($nonce); ?>">
			<div class="metaforge-review-notice-inner">
				<div class="metaforge-review-notice-stars" aria-hidden="true">
					&#9733;&#9733;&#9733;&#9733;&#9733;
				</div>
				<div class="metaforge-review-notice-content">
					<h3 class="metaforge-review-notice-title">
						<?php esc_html_e('Enjoying MetaForge Engine?', 'metaforge-engine'); ?>
					</h3>
					<p class="metaforge-review-notice-desc">
						<?php esc_html_e('If MetaForge Engine is helping you build custom fields and content models faster with zero lock-in, would you take 30 seconds to give us a 5-star rating on WordPress.org? Your review helps independent WordPress developers discover the engine and keeps core development 100% active and free!', 'metaforge-engine'); ?>
					</p>
					<div class="metaforge-review-notice-actions">
						<a href="<?php echo esc_url($review_url); ?>" 
						   target="_blank" 
						   rel="noopener noreferrer" 
						   class="button button-primary metaforge-review-btn metaforge-review-btn-primary" 
						   data-action="forever">
							<?php esc_html_e('Leave a ★★★★★ Review', 'metaforge-engine'); ?>
						</a>
						<button type="button" 
								class="button button-secondary metaforge-review-btn" 
								data-action="later">
							<?php esc_html_e('Remind Me Later', 'metaforge-engine'); ?>
						</button>
						<button type="button" 
								class="button-link metaforge-review-btn metaforge-review-dismiss-link" 
								data-action="forever">
							<?php esc_html_e('I already gave a review', 'metaforge-engine'); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * AJAX handler for dismissing or snoozing the review notice.
	 */
	public function ajax_dismiss()
	{
		check_ajax_referer(self::NONCE_ACTION, 'nonce');

		if (!current_user_can('manage_metaforge')) {
			wp_send_json_error(array('message' => 'Unauthorized'), 403);
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified via check_ajax_referer above.
		$dismiss_type = isset($_POST['dismiss_type']) ? sanitize_text_field(wp_unslash($_POST['dismiss_type'])) : 'forever';

		if ($dismiss_type === 'later') {
			// Snooze for 14 days
			update_option(self::OPTION_DISMISSED, time() + (14 * DAY_IN_SECONDS), false);
		} else {
			// Dismiss permanently
			update_option(self::OPTION_DISMISSED, 'forever', false);
		}

		wp_send_json_success();
	}
}
