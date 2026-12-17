<?php
if (!defined('ABSPATH')) {
	exit;
}

class MetaForge_PostTypeManager
{

	private $form_error = null;

	public function __construct()
	{
		add_action('init', array($this, 'register_post_types'));
		add_action('admin_menu', array($this, 'admin_menu'), 15);
		add_action('admin_init', array($this, 'handle_submission'));
		add_action('wp_ajax_metaforge_delete_post_type', array($this, 'ajax_delete'));
		add_action('wp_ajax_metaforge_restore_post_type', array($this, 'ajax_restore'));
		add_action('wp_ajax_metaforge_ai_generate_cpt', array($this, 'ajax_generate_cpt'));
	}

	public function register_post_types()
	{
		$cpts = get_option('metaforge_post_types', array());
		foreach ($cpts as $cpt) {
			if (!empty($cpt['status']) && $cpt['status'] !== 'publish') {
				continue;
			}
			$slug = sanitize_key($cpt['slug'] ?? '');
			if (empty($slug)) {
				continue;
			}

			$singular = sanitize_text_field($cpt['singular_label'] ?? 'Custom Post');
			$plural = sanitize_text_field($cpt['plural_label'] ?? $singular . 's');

			$labels = array(
				'name' => $plural,
				'singular_name' => $singular,
				'menu_name' => $plural,
				'name_admin_bar' => $singular,
				'add_new' => 'Add New',
				'add_new_item' => 'Add New ' . $singular,
				'new_item' => 'New ' . $singular,
				'edit_item' => 'Edit ' . $singular,
				'view_item' => 'View ' . $singular,
				'all_items' => 'All ' . $plural,
				'search_items' => 'Search ' . $plural,
				'parent_item_colon' => 'Parent ' . $plural . ':',
				'not_found' => 'No ' . strtolower($plural) . ' found.',
				'not_found_in_trash' => 'No ' . strtolower($plural) . ' found in Trash.',
			);

			$args = array(
				'labels' => $labels,
				'public' => !empty($cpt['public']),
				'publicly_queryable' => !empty($cpt['public']),
				'show_ui' => !empty($cpt['public']),
				'show_in_menu' => !empty($cpt['public']),
				'query_var' => true,
				'rewrite' => array('slug' => $slug),
				'capability_type' => 'post',
				'has_archive' => !empty($cpt['has_archive']),
				'hierarchical' => false,
				'menu_position' => null,
				'menu_icon' => sanitize_text_field($cpt['menu_icon'] ?? 'dashicons-admin-post'),
				'show_in_rest' => !empty($cpt['show_in_rest']),
				'supports' => isset($cpt['supports']) && is_array($cpt['supports']) ? $cpt['supports'] : array('title', 'editor'),
			);

			register_post_type($slug, $args);
		}
	}

	public function admin_menu()
	{
		$hook = add_submenu_page(
			'metaforge',
			'Post Types',
			'Post Types',
			'manage_metaforge',
			'metaforge_post_types',
			array($this, 'admin_page')
		);

		add_action("load-{$hook}", array($this, 'load_screen'));

		add_submenu_page(
			null,
			'Add Post Type',
			'Add Post Type',
			'manage_metaforge',
			'metaforge_post_types_add',
			'__return_null'
		);
	}

	public function load_screen()
	{
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
		if ($action !== 'add' && $action !== 'edit') {
			require_once METAFORGE_PATH . 'admin/PostTypeListTable.php';
			$this->list_table = new MetaForge_PostTypeListTable();
			$this->list_table->process_bulk_action();

			$screen = get_current_screen();
			if ($screen) {
				register_column_headers($screen, $this->list_table->get_columns());
			}
		}
	}

	public function admin_page()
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
		if (isset($this->list_table)) {
			$list_table = $this->list_table;
		} else {
			require_once METAFORGE_PATH . 'admin/PostTypeListTable.php';
			$list_table = new MetaForge_PostTypeListTable();
		}
		$list_table->prepare_items();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search_val = isset($_REQUEST['s']) ? sanitize_text_field(wp_unslash($_REQUEST['s'])) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset($_GET['status']) ? sanitize_key(wp_unslash($_GET['status'])) : 'all';
		$all_cpts = get_option('metaforge_post_types', array());
		$is_empty = empty($all_cpts) && empty($search_val);
		?>
		<div class="wrap mfe-wrap">
			<?php MetaForge_AdminHeader::render_top_bar('post_types'); ?>

			<?php
			ob_start();
			?>
			<form method="get" class="mfe-search-form">
				<input type="hidden" name="page" value="metaforge_post_types">
				<div class="mfe-search-wrap">
					<span class="mfe-search-icon"><span class="dashicons dashicons-search"></span></span>
					<input type="search" name="s" value="<?php echo esc_attr($search_val); ?>"
						placeholder="Search post types...">
					<button type="submit">Search</button>
				</div>
			</form>
			<?php
			$search_html = ob_get_clean();

			MetaForge_AdminHeader::render_sub_header('Post Types', admin_url('admin.php?page=metaforge_post_types&action=add'), $search_html);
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
						/* translators: %d: Number of post types moved to trash. */
						echo esc_html(sprintf(_n('%d post type moved to trash.', '%d post types moved to trash.', $trashed_count, 'metaforge-engine'), $trashed_count));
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
				$conflict_slug = isset($_GET['conflict_slug']) ? sanitize_key(wp_unslash($_GET['conflict_slug'])) : '';
				$conflicts_num = isset($_GET['conflicts']) ? intval(wp_unslash($_GET['conflicts'])) : 0;
				// phpcs:enable WordPress.Security.NonceVerification.Recommended
				?>
				<div class="mfe-notice-success">
					<span class="dashicons dashicons-yes mfe-notice-icon"></span>
					<p>
						<?php
						/* translators: %d: Number of post types restored to draft. */
						echo esc_html(sprintf(_n('%d post type restored to Draft. You can now edit and save it to activate.', '%d post types restored to Draft. You can now edit and save them to activate.', $restored_count, 'metaforge-engine'), $restored_count));
						if ($conflict_slug) {
							/* translators: %s: Adjusted post type slug. */
							echo '<br><em>' . esc_html(sprintf(__('Note: Slug was adjusted to "%s" because the original slug is already in use by an active post type.', 'metaforge-engine'), $conflict_slug)) . '</em>';
						} elseif ($conflicts_num > 0) {
							/* translators: %d: Number of post types with adjusted slugs. */
							echo '<br><em>' . esc_html(sprintf(_n('Note: %d post type had its slug adjusted to prevent collision.', 'Note: %d post types had their slugs adjusted to prevent collision.', $conflicts_num, 'metaforge-engine'), $conflicts_num)) . '</em>';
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
						/* translators: %d: Number of post types permanently deleted. */
						echo esc_html(sprintf(_n('%d post type permanently deleted.', '%d post types permanently deleted.', $deleted_perm_count, 'metaforge-engine'), $deleted_perm_count));
						?>
					</p>
					<button type="button" class="mfe-notice-close"
						aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
				</div>
			<?php endif; ?>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if (isset($_GET['trash_emptied'])):
				?>
				<div class="mfe-notice-success">
					<span class="dashicons dashicons-yes mfe-notice-icon"></span>
					<p><?php esc_html_e('Trash emptied.', 'metaforge-engine'); ?></p>
					<button type="button" class="mfe-notice-close"
						aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
				</div>
			<?php endif; ?>

			<?php if ($is_empty): ?>
				<?php MetaForge_AdminHeader::render_empty_state('post_types', admin_url('admin.php?page=metaforge_post_types&action=add')); ?>
			<?php else: ?>
				<form method="get" class="mfe-list-form">
					<input type="hidden" name="page" value="metaforge_post_types">
					<?php wp_nonce_field('metaforge_bulk_post_types', 'metaforge_bulk_post_types_nonce'); ?>
					<?php $list_table->views(); ?>
					<?php $list_table->display(); ?>
				</form>
			<?php endif; ?>

			<?php MetaForge_AdminHeader::render_footer(); ?>
		</div>
		<?php
	}

	public function handle_submission()
	{
		if (!isset($_GET['page']) || $_GET['page'] !== 'metaforge_post_types') {
			return;
		}

		// Handle GET Actions (Trash, Restore, Delete Permanently, Empty Trash)
		$action = isset($_GET['action']) ? sanitize_key(wp_unslash($_GET['action'])) : '';
		if ('trash' === $action && isset($_GET['slug'])) {
			$slug = sanitize_key(wp_unslash($_GET['slug']));
			check_admin_referer('metaforge_trash_cpt_' . $slug);
			if (!current_user_can('manage_metaforge')) {
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
			}
			$this->trash_post_type($slug);
			wp_safe_redirect(admin_url('admin.php?page=metaforge_post_types&trashed=1'));
			exit;
		}

		if ('restore' === $action && isset($_GET['slug'])) {
			$slug = sanitize_key(wp_unslash($_GET['slug']));
			check_admin_referer('metaforge_restore_cpt_' . $slug);
			if (!current_user_can('manage_metaforge')) {
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
			}
			$res = $this->restore_post_type($slug);
			$redirect_url = admin_url('admin.php?page=metaforge_post_types&status=trash&restored=1');
			if (!empty($res['slug_changed'])) {
				$redirect_url = add_query_arg('conflict_slug', rawurlencode($res['new_slug']), $redirect_url);
			}
			wp_safe_redirect($redirect_url);
			exit;
		}

		if ('delete_permanently' === $action && isset($_GET['slug'])) {
			$slug = sanitize_key(wp_unslash($_GET['slug']));
			check_admin_referer('metaforge_delete_permanently_cpt_' . $slug);
			if (!current_user_can('manage_metaforge')) {
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
			}
			$this->delete_post_type_completely($slug);
			wp_safe_redirect(admin_url('admin.php?page=metaforge_post_types&status=trash&deleted_permanently=1'));
			exit;
		}

		if ('empty_trash' === $action) {
			check_admin_referer('metaforge_empty_trash_cpts');
			if (!current_user_can('manage_metaforge')) {
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
			}
			$this->empty_trash();
			wp_safe_redirect(admin_url('admin.php?page=metaforge_post_types&trash_emptied=1'));
			exit;
		}

		if (isset($_POST['metaforge_save_cpt'])) {
			check_admin_referer('metaforge_save_cpt_action', 'metaforge_save_cpt_nonce');

			if (!current_user_can('manage_metaforge')) {
				wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'metaforge-engine'));
			}

			$cpts = get_option('metaforge_post_types', array());
			$index = null;
			if (isset($_GET['slug']) && !empty($_GET['slug'])) {
				$search_slug = sanitize_key(wp_unslash($_GET['slug']));
				foreach ($cpts as $i => $item) {
					if (($item['slug'] ?? '') === $search_slug) {
						$index = $i;
						break;
					}
				}
			} elseif (isset($_GET['index'])) {
				$index = absint(wp_unslash($_GET['index']));
			}

			$new_cpt = array(
				'plural_label' => sanitize_text_field(wp_unslash($_POST['plural_label'] ?? '')),
				'singular_label' => sanitize_text_field(wp_unslash($_POST['singular_label'] ?? '')),
				'slug' => sanitize_key(wp_unslash($_POST['slug'] ?? '')),
				'menu_icon' => sanitize_text_field(wp_unslash($_POST['menu_icon'] ?? 'dashicons-admin-post')),
				'public' => isset($_POST['public']) ? 1 : 0,
				'has_archive' => isset($_POST['has_archive']) ? 1 : 0,
				'show_in_rest' => isset($_POST['show_in_rest']) ? 1 : 0,
				'supports' => isset($_POST['supports']) && is_array($_POST['supports']) ? array_map('sanitize_text_field', wp_unslash($_POST['supports'])) : array(),
				'status' => 'publish',
			);

			$active_cpts = array_filter($cpts, function ($c) {
				return empty($c['status']) || $c['status'] !== 'trash'; });
			$existing_slugs = array_column($active_cpts, 'slug');
			if ($index !== null && isset($cpts[$index])) {
				$current_slug = $cpts[$index]['slug'];
				$existing_slugs = array_diff($existing_slugs, array($current_slug));
			} else {
				$current_slug = '';
			}

			if (empty($new_cpt['plural_label'])) {
				$this->form_error = '⚠️ Plural label cannot be empty.';
			} elseif (empty($new_cpt['singular_label'])) {
				$this->form_error = '⚠️ Singular label cannot be empty.';
			} elseif (empty($new_cpt['slug'])) {
				$this->form_error = '⚠️ Slug cannot be empty.';
			} elseif (in_array($new_cpt['slug'], $existing_slugs, true) || ($new_cpt['slug'] !== $current_slug && post_type_exists($new_cpt['slug']))) {
				$this->form_error = '⚠️ A Post Type with this slug already exists. Please use a unique slug to prevent conflicts.';
			}

			if (!$this->form_error) {
				if ($index !== null && isset($cpts[$index])) {
					$cpts[$index] = $new_cpt;
				} else {
					$cpts[] = $new_cpt;
					$index = array_key_last($cpts);
				}
				update_option('metaforge_post_types', array_values($cpts));
				flush_rewrite_rules();
				wp_safe_redirect(admin_url('admin.php?page=metaforge_post_types&action=edit&slug=' . rawurlencode($new_cpt['slug']) . '&saved=true'));
				exit;
			}
		}
	}

	private function render_form()
	{
		$cpts = get_option('metaforge_post_types', array());
		$index = null;
		$saved = false;
		$error = $this->form_error;
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only UI parameters.
		if (isset($_GET['slug']) && !empty($_GET['slug'])) {
			$search_slug = sanitize_key(wp_unslash($_GET['slug']));
			foreach ($cpts as $i => $item) {
				if (($item['slug'] ?? '') === $search_slug) {
					$index = $i;
					break;
				}
			}
		} elseif (isset($_GET['index'])) {
			$index = intval(wp_unslash($_GET['index']));
		}
		$cpt = ($index !== null && isset($cpts[$index])) ? $cpts[$index] : array();
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter.
		if (isset($_GET['saved']) && sanitize_text_field(wp_unslash($_GET['saved'])) === 'true') {
			$saved = true;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified prior to setting form_error if submitted.
		if ($error && isset($_POST['metaforge_save_cpt'])) {
			$plural = sanitize_text_field(wp_unslash($_POST['plural_label'] ?? ''));
			$singular = sanitize_text_field(wp_unslash($_POST['singular_label'] ?? ''));
			$slug = sanitize_key(wp_unslash($_POST['slug'] ?? ''));
			$icon = sanitize_text_field(wp_unslash($_POST['menu_icon'] ?? 'dashicons-admin-post'));
			$public = isset($_POST['public']) ? 1 : 0;
			$archive = isset($_POST['has_archive']) ? 1 : 0;
			$rest = isset($_POST['show_in_rest']) ? 1 : 0;
			$supports = isset($_POST['supports']) && is_array($_POST['supports']) ? array_map('sanitize_text_field', wp_unslash($_POST['supports'])) : array();
		} else {
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			$plural = $cpt['plural_label'] ?? '';
			$singular = $cpt['singular_label'] ?? '';
			$slug = $cpt['slug'] ?? '';
			$icon = $cpt['menu_icon'] ?? 'dashicons-admin-post';
			$public = $cpt['public'] ?? 1;
			$archive = $cpt['has_archive'] ?? 0;
			$rest = $cpt['show_in_rest'] ?? 1;
			$supports = $cpt['supports'] ?? array('title', 'editor', 'thumbnail');
		}

		$is_edit = $index !== null;
		?>
		<div class="wrap mfe-wrap">
			<?php MetaForge_AdminHeader::render_top_bar('post_types'); ?>
			<form method="post">
				<?php wp_nonce_field('metaforge_save_cpt_action', 'metaforge_save_cpt_nonce'); ?>

				<div class="mfe-top-bar">
					<div class="mfe-top-bar-left">
						<h1><?php echo $is_edit ? 'Edit Post Type' : 'Add Post Type'; ?></h1>
						<?php if (!empty($error)): ?>
							<span class="mfe-badge-warn">
								<span class="dashicons dashicons-warning"></span>
								<?php echo esc_html($error); ?>
							</span>
						<?php endif; ?>
					</div>
					<div class="mfe-top-bar-right">
						<a href="?page=metaforge_post_types" class="mfe-btn-secondary">← Back</a>
						<button type="submit" name="metaforge_save_cpt" class="mfe-btn-primary">
							<span class="dashicons dashicons-saved"></span> Save Post Type
						</button>
					</div>
				</div>

				<?php if (!empty($saved)): ?>
					<div class="mfe-notice-success">
						<span class="dashicons dashicons-yes mfe-notice-icon"></span>
						<p><?php esc_html_e('Post type saved.', 'metaforge-engine'); ?></p>
						<button type="button" class="mfe-notice-close"
							aria-label="<?php esc_attr_e('Dismiss notice', 'metaforge-engine'); ?>">&times;</button>
					</div>
				<?php endif; ?>

				<div class="mfe-builder-wrap mfe-mt-20">
					<?php if (!$is_edit): ?>
						<!-- AI Assistant Card -->
						<div class="mfe-card mfe-card-ai-assistant">
							<div class="mfe-card-header">
								<div class="mfe-card-header-left">
									<span class="dashicons dashicons-admin-network"></span>
									<strong>AI Post Type Generator</strong>
								</div>
							</div>
							<div class="mfe-card-body">
								<p class="mfe-ai-prompt-box">
									Describe the post type you want to create, and the AI will auto-populate the labels, supports,
									and settings for you!
								</p>
								<div class="mfe-ai-prompt-row">
									<input type="text" id="mfe-ai-cpt-prompt"
										placeholder="e.g., 'Real estate properties with thumbnail support, author, and public archives'..."
										class="mfe-ai-prompt-input">
									<button type="button" id="mfe-ai-cpt-generate-btn" class="mfe-btn-primary mfe-ai-prompt-btn">
										<svg class="mfe-svg-btn-icon" width="15" height="15" viewBox="0 0 24 24" fill="none"
											stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
											<circle cx="7.5" cy="15.5" r="5.5" />
											<path d="m21 2-9.6 9.6" />
											<path d="m15.5 7.5 3 3M18 5l2 2" />
										</svg>
										<span>Generate Config</span>
									</button>
								</div>
								<div id="mfe-ai-cpt-status" class="mfe-ai-status-text"></div>
							</div>
						</div>
					<?php endif; ?>

					<div class="mfe-card">
						<div class="mfe-card-header">
							<div class="mfe-card-header-left">General Settings</div>
						</div>
						<div class="mfe-card-body">
							<div class="mfe-setting-row">
								<div class="mfe-setting-label">Plural Label <small>e.g. Projects</small></div>
								<div class="mfe-setting-input">
									<input type="text" name="plural_label" value="<?php echo esc_attr($plural); ?>" required>
								</div>
							</div>
							<div class="mfe-setting-row">
								<div class="mfe-setting-label">Singular Label <small>e.g. Project</small></div>
								<div class="mfe-setting-input">
									<input type="text" name="singular_label" value="<?php echo esc_attr($singular); ?>"
										required>
								</div>
							</div>
							<div class="mfe-setting-row">
								<div class="mfe-setting-label">Slug <small>e.g. projects (No spaces)</small></div>
								<div class="mfe-setting-input">
									<input type="text" name="slug" value="<?php echo esc_attr($slug); ?>" required>
								</div>
							</div>
							<div class="mfe-setting-row mfe-border-none">
								<div class="mfe-setting-label">Menu Icon <small>Dashicons class<br>(e.g.
										dashicons-portfolio)</small></div>
								<div class="mfe-setting-input">
									<input type="text" name="menu_icon" value="<?php echo esc_attr($icon); ?>">
									<p class="mfe-dashicons-helper"><a
											href="https://developer.wordpress.org/resource/dashicons/" target="_blank">View
											Dashicons</a></p>
								</div>
							</div>
						</div>
					</div>

					<div class="mfe-card">
						<div class="mfe-card-header">
							<div class="mfe-card-header-left">Advanced Configuration</div>
						</div>
						<div class="mfe-card-body">
							<div class="mfe-setting-row">
								<div class="mfe-setting-label">Options</div>
								<div class="mfe-setting-input">
									<label class="mfe-switch mfe-mb-10">
										<input type="checkbox" name="public" value="1" <?php checked($public, 1); ?>>
										<span>Public (Visible on frontend)</span>
									</label><br>
									<label class="mfe-switch mfe-mb-10">
										<input type="checkbox" name="has_archive" value="1" <?php checked($archive, 1); ?>>
										<span>Has Archive (E.g. /projects/)</span>
									</label><br>
									<label class="mfe-switch">
										<input type="checkbox" name="show_in_rest" value="1" <?php checked($rest, 1); ?>>
										<span>Enable Block Editor & REST API</span>
									</label>
								</div>
							</div>
							<div class="mfe-setting-row mfe-border-none">
								<div class="mfe-setting-label">Supports</div>
								<div class="mfe-setting-input">
									<?php
									$all_supports = array(
										'title' => 'Title',
										'editor' => 'Editor',
										'author' => 'Author',
										'thumbnail' => 'Featured Image',
										'excerpt' => 'Excerpt',
										'trackbacks' => 'Trackbacks',
										'custom-fields' => 'Custom Fields',
										'comments' => 'Comments',
										'revisions' => 'Revisions',
										'page-attributes' => 'Page Attributes',
									);
									foreach ($all_supports as $val => $lbl):
										?>
										<label class="mfe-checkbox-col">
											<input type="checkbox" name="supports[]" value="<?php echo esc_attr($val); ?>" <?php echo in_array($val, $supports) ? 'checked' : ''; ?>>
											<?php echo esc_html($lbl); ?>
										</label>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</form>
			<?php MetaForge_AdminHeader::render_footer(); ?>
		</div>
		<?php
	}

	public function ajax_generate_cpt()
	{
		check_ajax_referer('metaforge_cpt_generation_nonce', 'nonce');
		if (!current_user_can('manage_metaforge')) {
			wp_send_json_error(array('message' => 'Unauthorized'));
		}

		$prompt = sanitize_text_field(wp_unslash($_POST['prompt'] ?? ''));
		if (empty($prompt)) {
			wp_send_json_error(array('message' => 'Please provide a prompt.'));
		}

		$client = new MetaForge_APIClient();
		if (!$client->is_ready()) {
			wp_send_json_error(array('message' => 'AI is not configured. Please set your API key in MetaForge -> AI Settings.'));
		}

		$system_prompt = "You are a WordPress developer assistant.
Your task is to generate custom post type registration configuration based on the user's prompt.
Respond ONLY with a valid raw JSON object. Do not include markdown blocks.
JSON format:
{
  \"plural_label\": \"Projects\",
  \"singular_label\": \"Project\",
  \"slug\": \"project\",
  \"menu_icon\": \"dashicons-portfolio\",
  \"public\": 1,
  \"has_archive\": 0,
  \"show_in_rest\": 1,
  \"supports\": [\"title\", \"editor\", \"thumbnail\", \"excerpt\"]
}
Use a valid dashicons class for menu_icon. In supports, choose from: title, editor, author, thumbnail, excerpt, trackbacks, custom-fields, comments, revisions, page-attributes. Note: has_archive must be 0 by default unless specifically requested in the prompt.";

		$response = $client->generate($system_prompt, 'Generate a CPT for: ' . $prompt, true);

		if (is_wp_error($response)) {
			wp_send_json_error(array('message' => $response->get_error_message()));
		}

		$response = trim($response);
		if (strpos($response, '```json') === 0) {
			$response = trim(substr($response, 7, -3));
		} elseif (strpos($response, '```') === 0) {
			$response = trim(substr($response, 3, -3));
		}

		$decoded = json_decode($response, true);
		if (!$decoded || empty($decoded['slug'])) {
			wp_send_json_error(array('message' => 'Failed to parse AI response.'));
		}

		$decoded = map_deep($decoded, 'sanitize_text_field');

		// has_archive should be unchecked (0) by default unless specifically requested
		if (!isset($decoded['has_archive']) || !preg_match('/\b(archive|archives)\b/i', $prompt)) {
			$decoded['has_archive'] = 0;
		} else {
			$decoded['has_archive'] = !empty($decoded['has_archive']) ? 1 : 0;
		}

		wp_send_json_success($decoded);
	}

	public function delete_post_type_completely($slug)
	{
		$slug = sanitize_key($slug);
		if (empty($slug)) {
			return false;
		}

		// 1. Remove from metaforge_post_types option
		$cpts = get_option('metaforge_post_types', array());
		$found = false;
		foreach ($cpts as $index => $cpt) {
			if (isset($cpt['slug']) && $cpt['slug'] === $slug) {
				unset($cpts[$index]);
				$found = true;
				break;
			}
		}

		if (!$found) {
			return false;
		}

		update_option('metaforge_post_types', array_values($cpts));

		// 2. Unregister post type if active in WP runtime
		if (post_type_exists($slug)) {
			unregister_post_type($slug);
		}

		// 3. Remove post_type from registered taxonomies in metaforge_taxonomies option
		$taxs = get_option('metaforge_taxonomies', array());
		$tax_updated = false;
		foreach ($taxs as &$tax) {
			if (isset($tax['post_types']) && is_array($tax['post_types'])) {
				if (in_array($slug, $tax['post_types'], true)) {
					$tax['post_types'] = array_values(array_diff($tax['post_types'], array($slug)));
					$tax_updated = true;
				}
			}
		}
		if ($tax_updated) {
			update_option('metaforge_taxonomies', $taxs);
		}

		// 4. Remove post_type from metaforge_post_order_settings
		$order_settings = get_option('metaforge_post_order_settings', array());
		if (isset($order_settings['enabled_post_types']) && is_array($order_settings['enabled_post_types'])) {
			if (in_array($slug, $order_settings['enabled_post_types'], true)) {
				$order_settings['enabled_post_types'] = array_values(array_diff($order_settings['enabled_post_types'], array($slug)));
				update_option('metaforge_post_order_settings', $order_settings);
			}
		}

		// 5. Clean up Field Group location rules referencing this post_type
		$field_groups = get_posts(
			array(
				'post_type' => 'metaforge_group',
				'posts_per_page' => -1,
				'post_status' => 'any',
			)
		);
		foreach ($field_groups as $fg) {
			$config = get_post_meta($fg->ID, '_metaforge_group_config', true);
			if (is_array($config) && !empty($config['location_rules'])) {
				$rule_groups_changed = false;
				$new_location_rules = array();
				foreach ($config['location_rules'] as $rule_group) {
					$new_rule_group = array();
					foreach ($rule_group as $rule) {
						if (($rule['param'] ?? '') === 'post_type' && ($rule['value'] ?? '') === $slug) {
							$rule_groups_changed = true;
						} else {
							$new_rule_group[] = $rule;
						}
					}
					if (!empty($new_rule_group)) {
						$new_location_rules[] = $new_rule_group;
					}
				}
				if ($rule_groups_changed) {
					$config['location_rules'] = $new_location_rules;
					update_post_meta($fg->ID, '_metaforge_group_config', $config);
				}
			}
		}

		// 6. Clear field groups cache transient
		delete_transient('metaforge_all_field_groups_cache');

		// 7. Flush rewrite rules
		flush_rewrite_rules();

		return $found;
	}

	public function trash_post_type($slug)
	{
		$slug = sanitize_key($slug);
		if (empty($slug)) {
			return false;
		}
		$cpts = get_option('metaforge_post_types', array());
		$found = false;
		foreach ($cpts as &$cpt) {
			if (($cpt['slug'] ?? '') === $slug) {
				$cpt['status'] = 'trash';
				$cpt['trashed_at'] = time();
				$found = true;
				break;
			}
		}
		if ($found) {
			update_option('metaforge_post_types', array_values($cpts));
			if (post_type_exists($slug)) {
				unregister_post_type($slug);
			}
			flush_rewrite_rules();
		}
		return $found;
	}

	public function restore_post_type($slug)
	{
		$slug = sanitize_key($slug);
		if (empty($slug)) {
			return array('success' => false);
		}
		$cpts = get_option('metaforge_post_types', array());
		$target_index = null;
		foreach ($cpts as $i => $cpt) {
			if (($cpt['slug'] ?? '') === $slug) {
				$target_index = $i;
				break;
			}
		}
		if ($target_index === null) {
			return array('success' => false);
		}

		// Duplicate slug check among active CPTs & WordPress registered post types
		$active_slugs = array();
		foreach ($cpts as $i => $c) {
			if ($i !== $target_index && (empty($c['status']) || $c['status'] !== 'trash')) {
				$active_slugs[] = $c['slug'] ?? '';
			}
		}

		$collision = in_array($slug, $active_slugs, true) || post_type_exists($slug);
		$new_slug = $slug;
		$slug_changed = false;

		if ($collision) {
			$counter = 1;
			// Max CPT slug length in WP is 20 chars
			$base = substr($slug, 0, 11);
			do {
				$suffix = ($counter === 1) ? '_restored' : '_' . $counter;
				$test_slug = sanitize_key($base . $suffix);
				$has_conflict = in_array($test_slug, $active_slugs, true) || post_type_exists($test_slug);
				$counter++;
			} while ($has_conflict && $counter < 50);

			$new_slug = $test_slug;
			$slug_changed = true;
		}

		$cpts[$target_index]['slug'] = $new_slug;
		$cpts[$target_index]['status'] = 'draft';
		unset($cpts[$target_index]['trashed_at']);

		if ($slug_changed) {
			$cpts[$target_index]['plural_label'] = ($cpts[$target_index]['plural_label'] ?? '') . ' (Restored)';
			$cpts[$target_index]['singular_label'] = ($cpts[$target_index]['singular_label'] ?? '') . ' (Restored)';
		}

		update_option('metaforge_post_types', array_values($cpts));

		return array(
			'success' => true,
			'slug_changed' => $slug_changed,
			'old_slug' => $slug,
			'new_slug' => $new_slug,
		);
	}

	public function empty_trash()
	{
		$cpts = get_option('metaforge_post_types', array());
		foreach ($cpts as $cpt) {
			if (($cpt['status'] ?? '') === 'trash') {
				$this->delete_post_type_completely($cpt['slug'] ?? '');
			}
		}
	}

	public function ajax_delete()
	{
		if (!check_ajax_referer('metaforge_delete_cpt_nonce', 'nonce', false) && !check_ajax_referer('metaforge_cpt_generation_nonce', 'nonce', false)) {
			wp_send_json_error(array('message' => 'Security check failed. Please refresh the page and try again.'));
		}

		if (!current_user_can('manage_metaforge')) {
			wp_send_json_error(array('message' => 'Unauthorized'));
		}

		$slug = isset($_POST['slug']) ? sanitize_key($_POST['slug']) : '';
		if (empty($slug)) {
			wp_send_json_error(array('message' => 'Invalid post type slug.'));
		}

		$cpts = get_option('metaforge_post_types', array());
		$is_trashed = false;
		foreach ($cpts as $c) {
			if (($c['slug'] ?? '') === $slug && ($c['status'] ?? '') === 'trash') {
				$is_trashed = true;
				break;
			}
		}

		$permanent = (isset($_POST['permanent']) && ($_POST['permanent'] === '1' || $_POST['permanent'] === 'true')) || $is_trashed;

		if ($permanent) {
			$success = $this->delete_post_type_completely($slug);
			if ($success) {
				wp_send_json_success(array('action' => 'deleted_permanently'));
			}
		} else {
			$success = $this->trash_post_type($slug);
			if ($success) {
				wp_send_json_success(array('action' => 'trashed'));
			}
		}

		wp_send_json_error(array('message' => 'Post type not found or could not be deleted.'));
	}

	public function ajax_restore()
	{
		if (!check_ajax_referer('metaforge_delete_cpt_nonce', 'nonce', false) && !check_ajax_referer('metaforge_cpt_generation_nonce', 'nonce', false)) {
			wp_send_json_error(array('message' => 'Security check failed. Please refresh the page and try again.'));
		}

		if (!current_user_can('manage_metaforge')) {
			wp_send_json_error(array('message' => 'Unauthorized'));
		}

		$slug = isset($_POST['slug']) ? sanitize_key($_POST['slug']) : '';
		if (empty($slug)) {
			wp_send_json_error(array('message' => 'Invalid post type slug.'));
		}

		$res = $this->restore_post_type($slug);
		if ($res && !empty($res['success'])) {
			wp_send_json_success($res);
		}

		wp_send_json_error(array('message' => 'Failed to restore post type.'));
	}
}
