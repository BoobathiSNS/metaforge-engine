<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MetaForge_TaxonomyManager {

	private $form_error = null;

	public function __construct() {
		add_action( 'init', array( $this, 'register_taxonomies' ) );
		add_action( 'admin_menu', array( $this, 'admin_menu' ), 25 );
		add_action( 'admin_init', array( $this, 'handle_submission' ) );
		add_action( 'wp_ajax_metaforge_delete_taxonomy', array( $this, 'ajax_delete' ) );
		add_action( 'wp_ajax_metaforge_restore_taxonomy', array( $this, 'ajax_restore' ) );
		add_action( 'wp_ajax_metaforge_ai_generate_taxonomy', array( $this, 'ajax_generate_taxonomy' ) );
	}

	public function register_taxonomies() {
		$taxs = get_option( 'metaforge_taxonomies', array() );
		foreach ( $taxs as $tax ) {
			if ( ! empty( $tax['status'] ) && $tax['status'] !== 'publish' ) {
				continue;
			}
			$slug = sanitize_key( $tax['slug'] ?? '' );
			if ( empty( $slug ) ) {
				continue;
			}

			$singular = sanitize_text_field( $tax['singular_label'] ?? 'Custom Taxonomy' );
			$plural   = sanitize_text_field( $tax['plural_label'] ?? $singular . 's' );

			$labels = array(
				'name'              => $plural,
				'singular_name'     => $singular,
				'search_items'      => 'Search ' . $plural,
				'all_items'         => 'All ' . $plural,
				'parent_item'       => 'Parent ' . $singular,
				'parent_item_colon' => 'Parent ' . $singular . ':',
				'edit_item'         => 'Edit ' . $singular,
				'update_item'       => 'Update ' . $singular,
				'add_new_item'      => 'Add New ' . $singular,
				'new_item_name'     => 'New ' . $singular . ' Name',
				'menu_name'         => $plural,
			);

			$args = array(
				'labels'            => $labels,
				'hierarchical'      => ! empty( $tax['hierarchical'] ),
				'public'            => ! empty( $tax['public'] ),
				'show_ui'           => ! empty( $tax['public'] ),
				'show_admin_column' => ! empty( $tax['show_admin_column'] ),
				'show_in_rest'      => ! empty( $tax['show_in_rest'] ),
				'query_var'         => true,
				'rewrite'           => array( 'slug' => $slug ),
			);

			$post_types = isset( $tax['post_types'] ) && is_array( $tax['post_types'] ) ? $tax['post_types'] : array( 'post' );

			register_taxonomy( $slug, $post_types, $args );
		}
	}

	public function admin_menu() {
		$hook = add_submenu_page(
			'metaforge',
			'Taxonomies',
			'Taxonomies',
			'manage_metaforge',
			'metaforge_taxonomies',
			array( $this, 'admin_page' )
		);

		add_action( "load-{$hook}", array( $this, 'load_screen' ) );

		add_submenu_page(
			null,
			'Add Taxonomy',
			'Add Taxonomy',
			'manage_metaforge',
			'metaforge_taxonomies_add',
			'__return_null'
		);
	}

	public function load_screen() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		if ( $action !== 'add' && $action !== 'edit' ) {
			require_once METAFORGE_PATH . 'admin/TaxonomyListTable.php';
			$this->list_table = new MetaForge_TaxonomyListTable();
			$this->list_table->process_bulk_action();

			$screen = get_current_screen();
			if ( $screen ) {
				register_column_headers( $screen, $this->list_table->get_columns() );
			}
		}
	}

	public function admin_page() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only UI action parameter.
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';

		if ( $action === 'add' || $action === 'edit' ) {
			$this->render_form();
			return;
		}

		$this->render_list();
	}

	private function render_list() {
		if ( isset( $this->list_table ) ) {
			$list_table = $this->list_table;
		} else {
			require_once METAFORGE_PATH . 'admin/TaxonomyListTable.php';
			$list_table = new MetaForge_TaxonomyListTable();
		}
		$list_table->prepare_items();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search_val = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status   = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		$all_taxs = get_option( 'metaforge_taxonomies', array() );
		$is_empty = empty( $all_taxs ) && empty( $search_val );
		?>
		<div class="wrap mfe-wrap">
			<?php MetaForge_AdminHeader::render_top_bar( 'taxonomies' ); ?>

			<?php
			ob_start();
			?>
			<form method="get" class="mfe-search-form">
				<input type="hidden" name="page" value="metaforge_taxonomies">
				<div class="mfe-search-wrap">
					<span class="mfe-search-icon"><span class="dashicons dashicons-search"></span></span>
					<input type="search" name="s" value="<?php echo esc_attr( $search_val ); ?>" placeholder="Search taxonomies...">
					<button type="submit">Search</button>
				</div>
			</form>
			<?php
			$search_html = ob_get_clean();

			MetaForge_AdminHeader::render_sub_header( 'Taxonomies', admin_url( 'admin.php?page=metaforge_taxonomies&action=add' ), $search_html );
			?>

			<?php
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
			if ( isset( $_GET['trashed'] ) ) :
				$trashed_count = intval( wp_unslash( $_GET['trashed'] ) );
				// phpcs:enable WordPress.Security.NonceVerification.Recommended
				?>
				<div class="mfe-notice-success">
					<span class="dashicons dashicons-trash mfe-notice-icon"></span>
					<p>
						<?php
						/* translators: %d: Number of taxonomies moved to trash. */
						echo esc_html( sprintf( _n( '%d taxonomy moved to trash.', '%d taxonomies moved to trash.', $trashed_count, 'metaforge-engine' ), $trashed_count ) );
						?>
					</p>
					<button type="button" class="mfe-notice-close" aria-label="<?php esc_attr_e( 'Dismiss notice', 'metaforge-engine' ); ?>">&times;</button>
				</div>
			<?php endif; ?>
			<?php
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
			if ( isset( $_GET['restored'] ) ) :
				$restored_count = intval( wp_unslash( $_GET['restored'] ) );
				$conflict_slug  = isset( $_GET['conflict_slug'] ) ? sanitize_key( wp_unslash( $_GET['conflict_slug'] ) ) : '';
				$conflicts_num  = isset( $_GET['conflicts'] ) ? intval( wp_unslash( $_GET['conflicts'] ) ) : 0;
				// phpcs:enable WordPress.Security.NonceVerification.Recommended
				?>
				<div class="mfe-notice-success">
					<span class="dashicons dashicons-yes mfe-notice-icon"></span>
					<p>
						<?php
						/* translators: %d: Number of taxonomies restored to draft. */
						echo esc_html( sprintf( _n( '%d taxonomy restored to Draft. You can now edit and save it to activate.', '%d taxonomies restored to Draft. You can now edit and save them to activate.', $restored_count, 'metaforge-engine' ), $restored_count ) );
						if ( $conflict_slug ) {
							/* translators: %s: Adjusted taxonomy slug. */
							echo '<br><em>' . esc_html( sprintf( __( 'Note: Slug was adjusted to "%s" because the original slug is already in use by an active taxonomy.', 'metaforge-engine' ), $conflict_slug ) ) . '</em>';
						} elseif ( $conflicts_num > 0 ) {
							/* translators: %d: Number of taxonomies with adjusted slugs. */
							echo '<br><em>' . esc_html( sprintf( _n( 'Note: %d taxonomy had its slug adjusted to prevent collision.', 'Note: %d taxonomies had their slugs adjusted to prevent collision.', $conflicts_num, 'metaforge-engine' ), $conflicts_num ) ) . '</em>';
						}
						?>
					</p>
					<button type="button" class="mfe-notice-close" aria-label="<?php esc_attr_e( 'Dismiss notice', 'metaforge-engine' ); ?>">&times;</button>
				</div>
			<?php endif; ?>
			<?php
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameters.
			if ( isset( $_GET['deleted_permanently'] ) ) :
				$deleted_perm_count = intval( wp_unslash( $_GET['deleted_permanently'] ) );
				// phpcs:enable WordPress.Security.NonceVerification.Recommended
				?>
				<div class="mfe-notice-success">
					<span class="dashicons dashicons-yes mfe-notice-icon"></span>
					<p>
						<?php
						/* translators: %d: Number of taxonomies permanently deleted. */
						echo esc_html( sprintf( _n( '%d taxonomy permanently deleted.', '%d taxonomies permanently deleted.', $deleted_perm_count, 'metaforge-engine' ), $deleted_perm_count ) );
						?>
					</p>
					<button type="button" class="mfe-notice-close" aria-label="<?php esc_attr_e( 'Dismiss notice', 'metaforge-engine' ); ?>">&times;</button>
				</div>
			<?php endif; ?>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( isset( $_GET['trash_emptied'] ) ) :
				?>
				<div class="mfe-notice-success">
					<span class="dashicons dashicons-yes mfe-notice-icon"></span>
					<p><?php esc_html_e( 'Trash emptied.', 'metaforge-engine' ); ?></p>
					<button type="button" class="mfe-notice-close" aria-label="<?php esc_attr_e( 'Dismiss notice', 'metaforge-engine' ); ?>">&times;</button>
				</div>
			<?php endif; ?>

			<?php if ( $is_empty ) : ?>
				<?php MetaForge_AdminHeader::render_empty_state( 'taxonomies', admin_url( 'admin.php?page=metaforge_taxonomies&action=add' ) ); ?>
			<?php else : ?>
				<form method="get" class="mfe-list-form">
					<input type="hidden" name="page" value="metaforge_taxonomies">
					<?php wp_nonce_field( 'metaforge_bulk_taxonomies', 'metaforge_bulk_taxonomies_nonce' ); ?>
					<?php $list_table->views(); ?>
					<?php $list_table->display(); ?>
				</form>
			<?php endif; ?>

			<?php MetaForge_AdminHeader::render_footer(); ?>
		</div>
		<?php
	}

	public function handle_submission() {
		if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'metaforge_taxonomies' ) {
			return;
		}

		// Handle GET Actions (Trash, Restore, Delete Permanently, Empty Trash)
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		if ( 'trash' === $action && isset( $_GET['slug'] ) ) {
			$slug = sanitize_key( wp_unslash( $_GET['slug'] ) );
			check_admin_referer( 'metaforge_trash_tax_' . $slug );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$this->trash_taxonomy( $slug );
			wp_safe_redirect( admin_url( 'admin.php?page=metaforge_taxonomies&trashed=1' ) );
			exit;
		}

		if ( 'restore' === $action && isset( $_GET['slug'] ) ) {
			$slug = sanitize_key( wp_unslash( $_GET['slug'] ) );
			check_admin_referer( 'metaforge_restore_tax_' . $slug );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$res = $this->restore_taxonomy( $slug );
			$redirect_url = admin_url( 'admin.php?page=metaforge_taxonomies&status=trash&restored=1' );
			if ( ! empty( $res['slug_changed'] ) ) {
				$redirect_url = add_query_arg( 'conflict_slug', rawurlencode( $res['new_slug'] ), $redirect_url );
			}
			wp_safe_redirect( $redirect_url );
			exit;
		}

		if ( 'delete_permanently' === $action && isset( $_GET['slug'] ) ) {
			$slug = sanitize_key( wp_unslash( $_GET['slug'] ) );
			check_admin_referer( 'metaforge_delete_permanently_tax_' . $slug );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$this->delete_taxonomy_completely( $slug );
			wp_safe_redirect( admin_url( 'admin.php?page=metaforge_taxonomies&status=trash&deleted_permanently=1' ) );
			exit;
		}

		if ( 'empty_trash' === $action ) {
			check_admin_referer( 'metaforge_empty_trash_taxs' );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$this->empty_trash();
			wp_safe_redirect( admin_url( 'admin.php?page=metaforge_taxonomies&trash_emptied=1' ) );
			exit;
		}

		if ( isset( $_POST['metaforge_save_tax'] ) ) {
			check_admin_referer( 'metaforge_save_tax_action', 'metaforge_save_tax_nonce' );

			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( 'You do not have sufficient permissions to access this page.' );
			}

			$taxs  = get_option( 'metaforge_taxonomies', array() );
			$index = null;
			if ( isset( $_GET['slug'] ) && ! empty( $_GET['slug'] ) ) {
				$search_slug = sanitize_key( wp_unslash( $_GET['slug'] ) );
				foreach ( $taxs as $i => $item ) {
					if ( ( $item['slug'] ?? '' ) === $search_slug ) {
						$index = $i;
						break;
					}
				}
			} elseif ( isset( $_GET['index'] ) ) {
				$index = absint( wp_unslash( $_GET['index'] ) );
			}

			$new_tax = array(
				'plural_label'      => sanitize_text_field( wp_unslash( $_POST['plural_label'] ?? '' ) ),
				'singular_label'    => sanitize_text_field( wp_unslash( $_POST['singular_label'] ?? '' ) ),
				'slug'              => sanitize_key( wp_unslash( $_POST['slug'] ?? '' ) ),
				'hierarchical'      => isset( $_POST['hierarchical'] ) ? 1 : 0,
				'public'            => isset( $_POST['public'] ) ? 1 : 0,
				'show_in_rest'      => isset( $_POST['show_in_rest'] ) ? 1 : 0,
				'show_admin_column' => isset( $_POST['show_admin_column'] ) ? 1 : 0,
				'post_types'        => isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['post_types'] ) ) : array(),
				'status'            => 'publish',
			);

			$active_taxs    = array_filter( $taxs, function( $t ) { return empty( $t['status'] ) || $t['status'] !== 'trash'; } );
			$existing_slugs = array_column( $active_taxs, 'slug' );
			if ( $index !== null && isset( $taxs[ $index ] ) ) {
				$current_slug   = $taxs[ $index ]['slug'];
				$existing_slugs = array_diff( $existing_slugs, array( $current_slug ) );
			} else {
				$current_slug = '';
			}

			if ( empty( $new_tax['plural_label'] ) ) {
				$this->form_error = '⚠️ Plural label cannot be empty.';
			} elseif ( empty( $new_tax['singular_label'] ) ) {
				$this->form_error = '⚠️ Singular label cannot be empty.';
			} elseif ( empty( $new_tax['slug'] ) ) {
				$this->form_error = '⚠️ Slug cannot be empty.';
			} elseif ( in_array( $new_tax['slug'], $existing_slugs, true ) || ( $new_tax['slug'] !== $current_slug && taxonomy_exists( $new_tax['slug'] ) ) ) {
				$this->form_error = '⚠️ A Taxonomy with this slug already exists. Please use a unique slug to prevent conflicts.';
			}

			if ( ! $this->form_error ) {
				if ( $index !== null && isset( $taxs[ $index ] ) ) {
					$taxs[ $index ] = $new_tax;
				} else {
					$taxs[] = $new_tax;
					$index  = array_key_last( $taxs );
				}
				update_option( 'metaforge_taxonomies', array_values( $taxs ) );
				// Flush caches so field groups using taxonomy fields pick up changes immediately
				delete_transient( 'metaforge_all_field_groups_cache' );
				flush_rewrite_rules();
				wp_safe_redirect( admin_url( 'admin.php?page=metaforge_taxonomies&action=edit&slug=' . rawurlencode( $new_tax['slug'] ) . '&saved=true' ) );
				exit;
			}
		}
	}

	private function render_form() {
		$taxs  = get_option( 'metaforge_taxonomies', array() );
		$index = null;
		$saved = false;
		$error = $this->form_error;
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only UI parameters.
		if ( isset( $_GET['slug'] ) && ! empty( $_GET['slug'] ) ) {
			$search_slug = sanitize_key( wp_unslash( $_GET['slug'] ) );
			foreach ( $taxs as $i => $item ) {
				if ( ( $item['slug'] ?? '' ) === $search_slug ) {
					$index = $i;
					break;
				}
			}
		} elseif ( isset( $_GET['index'] ) ) {
			$index = intval( wp_unslash( $_GET['index'] ) );
		}
		$tax = ( $index !== null && isset( $taxs[ $index ] ) ) ? $taxs[ $index ] : array();
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter.
		if ( isset( $_GET['saved'] ) && sanitize_text_field( wp_unslash( $_GET['saved'] ) ) === 'true' ) {
			$saved = true;
		}

        // phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce verified prior to setting form_error if submitted.
		if ( $error && isset( $_POST['metaforge_save_tax'] ) ) {
			$plural            = sanitize_text_field( wp_unslash( $_POST['plural_label'] ?? '' ) );
			$singular          = sanitize_text_field( wp_unslash( $_POST['singular_label'] ?? '' ) );
			$slug              = sanitize_key( wp_unslash( $_POST['slug'] ?? '' ) );
			$hierarchical      = isset( $_POST['hierarchical'] ) ? 1 : 0;
			$public            = isset( $_POST['public'] ) ? 1 : 0;
			$rest              = isset( $_POST['show_in_rest'] ) ? 1 : 0;
			$show_admin_column = isset( $_POST['show_admin_column'] ) ? 1 : 0;
			$pts               = isset( $_POST['post_types'] ) && is_array( $_POST['post_types'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['post_types'] ) ) : array();
		} else {
        // phpcs:enable WordPress.Security.NonceVerification.Missing
			$plural            = $tax['plural_label'] ?? '';
			$singular          = $tax['singular_label'] ?? '';
			$slug              = $tax['slug'] ?? '';
			$hierarchical      = $tax['hierarchical'] ?? 1;
			$public            = $tax['public'] ?? 1;
			$rest              = $tax['show_in_rest'] ?? 1;
			$show_admin_column = $tax['show_admin_column'] ?? 1;
			$pts               = $tax['post_types'] ?? array( 'post' );
		}

		// Get all post types to allow assigning taxonomy to them
		$all_post_types = get_post_types( array( 'public' => true ), 'objects' );
		if ( isset( $all_post_types['attachment'] ) ) {
			unset( $all_post_types['attachment'] );
		}

		$is_edit = $index !== null;
		?>
		<div class="wrap mfe-wrap">
			<?php MetaForge_AdminHeader::render_top_bar( 'taxonomies' ); ?>
			<form method="post">
				<?php wp_nonce_field( 'metaforge_save_tax_action', 'metaforge_save_tax_nonce' ); ?>
				
				<div class="mfe-top-bar">
					<div class="mfe-top-bar-left">
						<h1><?php echo $is_edit ? 'Edit Taxonomy' : 'Add Taxonomy'; ?></h1>
						<?php if ( ! empty( $error ) ) : ?>
							<span class="mfe-badge-warn">
								<span class="dashicons dashicons-warning"></span>
								<?php echo esc_html( $error ); ?>
							</span>
						<?php endif; ?>
					</div>
					<div class="mfe-top-bar-right">
						<a href="?page=metaforge_taxonomies" class="mfe-btn-secondary">← Back</a>
						<button type="submit" name="metaforge_save_tax" class="mfe-btn-primary">
							<span class="dashicons dashicons-saved"></span> Save Taxonomy
						</button>
					</div>
				</div>

				<?php if ( ! empty( $saved ) ) : ?>
					<div class="mfe-notice-success">
						<span class="dashicons dashicons-yes mfe-notice-icon"></span>
						<p><?php esc_html_e( 'Taxonomy saved.', 'metaforge-engine' ); ?></p>
						<button type="button" class="mfe-notice-close" aria-label="<?php esc_attr_e( 'Dismiss notice', 'metaforge-engine' ); ?>">&times;</button>
					</div>
				<?php endif; ?>

				<div class="mfe-builder-wrap mfe-mt-20">
					<?php if ( ! $is_edit ) : ?>
					<!-- AI Assistant Card -->
					<div class="mfe-card mfe-ai-assistant-card mfe-card-ai-assistant">
						<div class="mfe-card-header mfe-ai-card-header">
							<div class="mfe-card-header-left mfe-ai-card-title">
								<span class="dashicons dashicons-admin-network mfe-ai-card-icon"></span>
								<strong>AI Taxonomy Generator</strong>
							</div>
						</div>
						<div class="mfe-card-body">
							<p class="mfe-ai-desc">
								Describe the taxonomy you want to create, and the AI will auto-populate the labels, post type associations, and settings for you!
							</p>
							<div class="mfe-ai-prompt-row">
								<input type="text" id="mfe-ai-tax-prompt" placeholder="e.g., 'Project Categories or Departments, hierarchical like categories'..." class="mfe-ai-prompt-input">
								<button type="button" id="mfe-ai-tax-generate-btn" class="mfe-btn-primary mfe-ai-prompt-btn">
									<svg class="mfe-svg-btn-icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3M18 5l2 2"/></svg>
									<span>Generate Config</span>
								</button>
							</div>
							<div id="mfe-ai-tax-status" class="mfe-ai-status-text"></div>
						</div>
					</div>
					<?php endif; ?>

					<div class="mfe-card">
						<div class="mfe-card-header">
							<div class="mfe-card-header-left">General Settings</div>
						</div>
						<div class="mfe-card-body">
							<div class="mfe-setting-row">
								<div class="mfe-setting-label">Plural Label <small>e.g. Genres</small></div>
								<div class="mfe-setting-input">
									<input type="text" name="plural_label" value="<?php echo esc_attr( $plural ); ?>" required>
								</div>
							</div>
							<div class="mfe-setting-row">
								<div class="mfe-setting-label">Singular Label <small>e.g. Genre</small></div>
								<div class="mfe-setting-input">
									<input type="text" name="singular_label" value="<?php echo esc_attr( $singular ); ?>" required>
								</div>
							</div>
							<div class="mfe-setting-row">
								<div class="mfe-setting-label">Slug <small>e.g. genres (No spaces)</small></div>
								<div class="mfe-setting-input">
									<input type="text" name="slug" value="<?php echo esc_attr( $slug ); ?>" required>
								</div>
							</div>
							<div class="mfe-setting-row mfe-border-none">
								<div class="mfe-setting-label">Post Types <small>Attach this taxonomy to:</small></div>
								<div class="mfe-setting-input">
									<?php foreach ( $all_post_types as $pt ) : ?>
									<label class="mfe-checkbox-col">
										<input type="checkbox" name="post_types[]" value="<?php echo esc_attr( $pt->name ); ?>" <?php echo in_array( $pt->name, $pts ) ? 'checked' : ''; ?>>
										<?php echo esc_html( $pt->label ); ?>
									</label>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					</div>

					<div class="mfe-card">
						<div class="mfe-card-header">
							<div class="mfe-card-header-left">Advanced Configuration</div>
						</div>
						<div class="mfe-card-body">
							<div class="mfe-setting-row mfe-border-none">
								<div class="mfe-setting-label">Options</div>
								<div class="mfe-setting-input">
									<label class="mfe-switch mfe-mb-10">
										<input type="checkbox" name="public" value="1" <?php checked( $public, 1 ); ?>>
										<span>Public (Visible on frontend)</span>
									</label><br>
									<label class="mfe-switch mfe-mb-10">
										<input type="checkbox" name="hierarchical" value="1" <?php checked( $hierarchical, 1 ); ?>>
										<span>Hierarchical (Like Categories, instead of Tags)</span>
									</label><br>
									<label class="mfe-switch mfe-mb-10">
										<input type="checkbox" name="show_admin_column" value="1" <?php checked( $show_admin_column, 1 ); ?>>
										<span>Show Admin Column in post lists</span>
									</label><br>
									<label class="mfe-switch">
										<input type="checkbox" name="show_in_rest" value="1" <?php checked( $rest, 1 ); ?>>
										<span>Enable Block Editor &amp; REST API</span>
									</label>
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

	public function ajax_generate_taxonomy() {
		check_ajax_referer( 'metaforge_taxonomy_generation_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_metaforge' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$prompt = sanitize_text_field( wp_unslash( $_POST['prompt'] ?? '' ) );
		if ( empty( $prompt ) ) {
			wp_send_json_error( array( 'message' => 'Please provide a prompt.' ) );
		}

		$client = new MetaForge_APIClient();
		if ( ! $client->is_ready() ) {
			wp_send_json_error( array( 'message' => 'AI is not configured. Please set your API key in MetaForge -> AI Settings.' ) );
		}

		$all_post_types = get_post_types( array( 'public' => true ), 'objects' );
		$pt_list        = array();
		foreach ( $all_post_types as $pt ) {
			$pt_list[] = $pt->name;
		}

		$system_prompt = "You are a WordPress developer assistant.
Your task is to generate custom taxonomy registration configuration based on the user's prompt.
Respond ONLY with a valid raw JSON object. Do not include markdown blocks.
JSON format:
{
  \"plural_label\": \"Genres\",
  \"singular_label\": \"Genre\",
  \"slug\": \"genre\",
  \"hierarchical\": 1,
  \"public\": 1,
  \"show_admin_column\": 1,
  \"show_in_rest\": 1,
  \"post_types\": [\"post\"]
}
In post_types, select relevant values from: " . implode( ', ', $pt_list );

		$response = $client->generate( $system_prompt, 'Generate a taxonomy for: ' . $prompt, true );

		if ( is_wp_error( $response ) ) {
			wp_send_json_error( array( 'message' => $response->get_error_message() ) );
		}

		$response = trim( $response );
		if ( strpos( $response, '```json' ) === 0 ) {
			$response = trim( substr( $response, 7, -3 ) );
		} elseif ( strpos( $response, '```' ) === 0 ) {
			$response = trim( substr( $response, 3, -3 ) );
		}

		$decoded = json_decode( $response, true );
		if ( ! $decoded || empty( $decoded['slug'] ) ) {
			wp_send_json_error( array( 'message' => 'Failed to parse AI response.' ) );
		}

		$decoded = map_deep( $decoded, 'sanitize_text_field' );
		wp_send_json_success( $decoded );
	}

	public function delete_taxonomy_completely( $slug ) {
		$slug = sanitize_key( $slug );
		if ( empty( $slug ) ) {
			return false;
		}

		// 1. Remove from metaforge_taxonomies option
		$taxs  = get_option( 'metaforge_taxonomies', array() );
		$found = false;
		foreach ( $taxs as $index => $tax ) {
			if ( isset( $tax['slug'] ) && $tax['slug'] === $slug ) {
				unset( $taxs[ $index ] );
				$found = true;
				break;
			}
		}

		if ( ! $found ) {
			return false;
		}

		update_option( 'metaforge_taxonomies', array_values( $taxs ) );

		// 2. Unregister taxonomy from WP runtime
		if ( taxonomy_exists( $slug ) ) {
			unregister_taxonomy( $slug );
		}

		// 3. Remove taxonomy from metaforge_taxonomy_order_settings
		$order_settings = get_option( 'metaforge_taxonomy_order_settings', array() );
		if ( isset( $order_settings['enabled_taxonomies'] ) && is_array( $order_settings['enabled_taxonomies'] ) ) {
			if ( in_array( $slug, $order_settings['enabled_taxonomies'], true ) ) {
				$order_settings['enabled_taxonomies'] = array_values( array_diff( $order_settings['enabled_taxonomies'], array( $slug ) ) );
				update_option( 'metaforge_taxonomy_order_settings', $order_settings );
			}
		}

		// 4. Clean up Field Group location rules referencing this taxonomy
		$field_groups = get_posts(
			array(
				'post_type'      => 'metaforge_group',
				'posts_per_page' => -1,
				'post_status'    => 'any',
			)
		);
		foreach ( $field_groups as $fg ) {
			$config = get_post_meta( $fg->ID, '_metaforge_group_config', true );
			if ( is_array( $config ) && ! empty( $config['location_rules'] ) ) {
				$rule_groups_changed = false;
				$new_location_rules  = array();
				foreach ( $config['location_rules'] as $rule_group ) {
					$new_rule_group = array();
					foreach ( $rule_group as $rule ) {
						if ( ( $rule['param'] ?? '' ) === 'taxonomy' && ( $rule['value'] ?? '' ) === $slug ) {
							$rule_groups_changed = true;
						} else {
							$new_rule_group[] = $rule;
						}
					}
					if ( ! empty( $new_rule_group ) ) {
						$new_location_rules[] = $new_rule_group;
					}
				}
				if ( $rule_groups_changed ) {
					$config['location_rules'] = $new_location_rules;
					update_post_meta( $fg->ID, '_metaforge_group_config', $config );
				}
			}
		}

		// 5. Clear field groups cache transient
		delete_transient( 'metaforge_all_field_groups_cache' );

		// 6. Flush rewrite rules
		flush_rewrite_rules();

		return $found;
	}

	public function trash_taxonomy( $slug ) {
		$slug = sanitize_key( $slug );
		if ( empty( $slug ) ) {
			return false;
		}
		$taxs  = get_option( 'metaforge_taxonomies', array() );
		$found = false;
		foreach ( $taxs as &$tax ) {
			if ( ( $tax['slug'] ?? '' ) === $slug ) {
				$tax['status']     = 'trash';
				$tax['trashed_at'] = time();
				$found             = true;
				break;
			}
		}
		if ( $found ) {
			update_option( 'metaforge_taxonomies', array_values( $taxs ) );
			if ( taxonomy_exists( $slug ) ) {
				unregister_taxonomy( $slug );
			}
			flush_rewrite_rules();
		}
		return $found;
	}

	public function restore_taxonomy( $slug ) {
		$slug = sanitize_key( $slug );
		if ( empty( $slug ) ) {
			return array( 'success' => false );
		}
		$taxs         = get_option( 'metaforge_taxonomies', array() );
		$target_index = null;
		foreach ( $taxs as $i => $tax ) {
			if ( ( $tax['slug'] ?? '' ) === $slug ) {
				$target_index = $i;
				break;
			}
		}
		if ( $target_index === null ) {
			return array( 'success' => false );
		}

		// Duplicate slug check among active Taxonomies & WordPress registered taxonomies
		$active_slugs = array();
		foreach ( $taxs as $i => $t ) {
			if ( $i !== $target_index && ( empty( $t['status'] ) || $t['status'] !== 'trash' ) ) {
				$active_slugs[] = $t['slug'] ?? '';
			}
		}

		$collision    = in_array( $slug, $active_slugs, true ) || taxonomy_exists( $slug );
		$new_slug     = $slug;
		$slug_changed = false;

		if ( $collision ) {
			$counter = 1;
			// Max taxonomy slug length in WP is 32 chars
			$base = substr( $slug, 0, 20 );
			do {
				$suffix       = ( $counter === 1 ) ? '_restored' : '_' . $counter;
				$test_slug    = sanitize_key( $base . $suffix );
				$has_conflict = in_array( $test_slug, $active_slugs, true ) || taxonomy_exists( $test_slug );
				$counter++;
			} while ( $has_conflict && $counter < 50 );

			$new_slug     = $test_slug;
			$slug_changed = true;
		}

		$taxs[ $target_index ]['slug']   = $new_slug;
		$taxs[ $target_index ]['status'] = 'draft';
		unset( $taxs[ $target_index ]['trashed_at'] );

		if ( $slug_changed ) {
			$taxs[ $target_index ]['plural_label']   = ( $taxs[ $target_index ]['plural_label'] ?? '' ) . ' (Restored)';
			$taxs[ $target_index ]['singular_label'] = ( $taxs[ $target_index ]['singular_label'] ?? '' ) . ' (Restored)';
		}

		update_option( 'metaforge_taxonomies', array_values( $taxs ) );

		return array(
			'success'      => true,
			'slug_changed' => $slug_changed,
			'old_slug'     => $slug,
			'new_slug'     => $new_slug,
		);
	}

	public function empty_trash() {
		$taxs = get_option( 'metaforge_taxonomies', array() );
		foreach ( $taxs as $tax ) {
			if ( ( $tax['status'] ?? '' ) === 'trash' ) {
				$this->delete_taxonomy_completely( $tax['slug'] ?? '' );
			}
		}
	}

	public function ajax_delete() {
		if ( ! check_ajax_referer( 'metaforge_delete_tax_nonce', 'nonce', false ) && ! check_ajax_referer( 'metaforge_taxonomy_generation_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'Security check failed. Please refresh the page and try again.' ) );
		}

		if ( ! current_user_can( 'manage_metaforge' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$slug = isset( $_POST['slug'] ) ? sanitize_key( $_POST['slug'] ) : '';
		if ( empty( $slug ) ) {
			wp_send_json_error( array( 'message' => 'Invalid taxonomy slug.' ) );
		}

		$taxs       = get_option( 'metaforge_taxonomies', array() );
		$is_trashed = false;
		foreach ( $taxs as $t ) {
			if ( ( $t['slug'] ?? '' ) === $slug && ( $t['status'] ?? '' ) === 'trash' ) {
				$is_trashed = true;
				break;
			}
		}

		$permanent = ( isset( $_POST['permanent'] ) && ( $_POST['permanent'] === '1' || $_POST['permanent'] === 'true' ) ) || $is_trashed;

		if ( $permanent ) {
			$success = $this->delete_taxonomy_completely( $slug );
			if ( $success ) {
				wp_send_json_success( array( 'action' => 'deleted_permanently' ) );
			}
		} else {
			$success = $this->trash_taxonomy( $slug );
			if ( $success ) {
				wp_send_json_success( array( 'action' => 'trashed' ) );
			}
		}

		wp_send_json_error( array( 'message' => 'Taxonomy not found or could not be deleted.' ) );
	}

	public function ajax_restore() {
		if ( ! check_ajax_referer( 'metaforge_delete_tax_nonce', 'nonce', false ) && ! check_ajax_referer( 'metaforge_taxonomy_generation_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => 'Security check failed. Please refresh the page and try again.' ) );
		}

		if ( ! current_user_can( 'manage_metaforge' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$slug = isset( $_POST['slug'] ) ? sanitize_key( $_POST['slug'] ) : '';
		if ( empty( $slug ) ) {
			wp_send_json_error( array( 'message' => 'Invalid taxonomy slug.' ) );
		}

		$res = $this->restore_taxonomy( $slug );
		if ( $res && ! empty( $res['success'] ) ) {
			wp_send_json_success( $res );
		}

		wp_send_json_error( array( 'message' => 'Failed to restore taxonomy.' ) );
	}
}
