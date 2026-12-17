<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

if ( ! class_exists( 'MetaForge_FieldGroupListTable' ) ) {
	class MetaForge_FieldGroupListTable extends WP_List_Table {


		protected function get_views() {
			$views = array();
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status filter.
			$current = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';

			wp_cache_delete( 'metaforge_group', 'counts' );
			$total_posts   = wp_count_posts( 'metaforge_group' );
			$publish_count = (int) ( $total_posts->publish ?? 0 );
			$draft_count   = (int) ( $total_posts->draft ?? 0 );
			$trash_count   = (int) ( $total_posts->trash ?? 0 );
			$all_count     = $publish_count + $draft_count;

			$sync_count = MetaForge_JSONSyncManager::count_pending_sync();

			$all_class    = ( $current === 'all' || empty( $current ) ) ? 'class="current"' : '';
			$views['all'] = sprintf(
				'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
				admin_url( 'admin.php?page=metaforge' ),
				$all_class,
				__( 'All', 'metaforge-engine' ),
				$all_count
			);

			if ( $draft_count > 0 || $current === 'draft' ) {
				$draft_class    = ( $current === 'draft' ) ? 'class="current"' : '';
				$views['draft'] = sprintf(
					'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
					admin_url( 'admin.php?page=metaforge&status=draft' ),
					$draft_class,
					__( 'Draft', 'metaforge-engine' ),
					$draft_count
				);
			}

			if ( $trash_count > 0 || $current === 'trash' ) {
				$trash_class    = ( $current === 'trash' ) ? 'class="current"' : '';
				$views['trash'] = sprintf(
					'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
					admin_url( 'admin.php?page=metaforge&status=trash' ),
					$trash_class,
					__( 'Trash', 'metaforge-engine' ),
					$trash_count
				);
			}

			if ( $sync_count > 0 || $current === 'sync' ) {
				$sync_class    = ( $current === 'sync' ) ? 'class="current"' : '';
				$views['sync'] = sprintf(
					'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
					admin_url( 'admin.php?page=metaforge&status=sync' ),
					$sync_class,
					__( 'Sync Available', 'metaforge-engine' ),
					$sync_count
				);
			}

			return $views;
		}

		public function get_columns() {
			return array(
				'cb'        => '<input type="checkbox" />',
				'title'     => 'Title',
				'key'       => 'Group Key',
				'post_type' => 'Location',
				'fields'    => 'Fields',
			);
		}

		protected function get_primary_column_name() {
			return 'title';
		}

		public function get_sortable_columns() {
			return array(
				'title'     => array( 'group_name', false ),
				'post_type' => array( 'post_type', false ),
				'fields'    => array( 'fields', false ),
			);
		}

		public function get_bulk_actions() {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status filter.
			$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
			if ( $status === 'sync' ) {
				return array(
					'bulk-sync'        => __( 'Sync Selected', 'metaforge-engine' ),
					'bulk-delete-sync' => __( 'Delete Selected', 'metaforge-engine' ),
				);
			}
			if ( $status === 'trash' ) {
				return array(
					'bulk-restore'            => __( 'Restore', 'metaforge-engine' ),
					'bulk-delete-permanently' => __( 'Delete Permanently', 'metaforge-engine' ),
				);
			}
			return array(
				'bulk-trash' => __( 'Move to Trash', 'metaforge-engine' ),
			);
		}

		public static function safe_redirect( $url ) {
			if ( ! headers_sent() ) {
				wp_safe_redirect( $url );
				exit;
			}
			echo '<script type="text/javascript">window.location.replace(' . wp_json_encode( $url ) . ');</script>';
			echo '<noscript><meta http-equiv="refresh" content="0;url=' . esc_url( $url ) . '"></noscript>';
			exit;
		}

		public function process_bulk_action() {
			$action = $this->current_action();
			if ( ! $action ) {
				return;
			}

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';

			if ( 'bulk-trash' === $action || ( 'bulk-delete' === $action && $status !== 'trash' ) ) {
				check_admin_referer( 'metaforge_bulk_field_groups', 'metaforge_bulk_field_groups_nonce' );
				if ( ! current_user_can( 'manage_metaforge' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
				}
				$delete_ids = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'intval', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
				if ( ! empty( $delete_ids ) ) {
					$trashed_count = 0;
					foreach ( $delete_ids as $id ) {
						$post_id = intval( $id );
						if ( get_post_type( $post_id ) !== 'metaforge_group' ) {
							continue;
						}
						MetaForge_JSONSyncManager::delete_group( $post_id );
						wp_trash_post( $post_id );
						++$trashed_count;
					}
					MetaForge_Loader::clear_cache();
					self::safe_redirect( admin_url( 'admin.php?page=metaforge&trashed=' . $trashed_count ) );
				} else {
					self::safe_redirect( admin_url( 'admin.php?page=metaforge' ) );
				}
			} elseif ( 'bulk-restore' === $action ) {
				check_admin_referer( 'metaforge_bulk_field_groups', 'metaforge_bulk_field_groups_nonce' );
				if ( ! current_user_can( 'manage_metaforge' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
				}
				$restore_ids = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'intval', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
				if ( ! empty( $restore_ids ) ) {
					$conflicts      = 0;
					$restored_count = 0;
					foreach ( $restore_ids as $id ) {
						$post_id = intval( $id );
						if ( get_post_type( $post_id ) !== 'metaforge_group' ) {
							continue;
						}
						$res = MetaForge_Loader::restore_group( $post_id );
						++$restored_count;
						if ( ! empty( $res['title_changed'] ) ) {
							$conflicts++;
						}
					}
					MetaForge_Loader::clear_cache();
					$redirect_url = admin_url( 'admin.php?page=metaforge&status=trash&restored=' . $restored_count );
					if ( $conflicts > 0 ) {
						$redirect_url = add_query_arg( 'conflicts', $conflicts, $redirect_url );
					}
					self::safe_redirect( $redirect_url );
				} else {
					self::safe_redirect( admin_url( 'admin.php?page=metaforge&status=trash' ) );
				}
			} elseif ( 'bulk-delete-permanently' === $action || ( 'bulk-delete' === $action && $status === 'trash' ) ) {
				check_admin_referer( 'metaforge_bulk_field_groups', 'metaforge_bulk_field_groups_nonce' );
				if ( ! current_user_can( 'manage_metaforge' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
				}
				$delete_ids = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'intval', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
				if ( ! empty( $delete_ids ) ) {
					$deleted_count = 0;
					foreach ( $delete_ids as $id ) {
						$post_id = intval( $id );
						if ( get_post_type( $post_id ) !== 'metaforge_group' ) {
							continue;
						}
						MetaForge_JSONSyncManager::delete_group( $post_id );
						wp_delete_post( $post_id, true );
						++$deleted_count;
					}
					MetaForge_Loader::clear_cache();
					self::safe_redirect( admin_url( 'admin.php?page=metaforge&status=trash&deleted_permanently=' . $deleted_count ) );
				} else {
					self::safe_redirect( admin_url( 'admin.php?page=metaforge&status=trash' ) );
				}
			} elseif ( 'bulk-sync' === $action ) {
				check_admin_referer( 'metaforge_bulk_field_groups', 'metaforge_bulk_field_groups_nonce' );
				if ( ! current_user_can( 'manage_metaforge' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
				}
				$keys = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
				if ( ! empty( $keys ) ) {
					$count        = MetaForge_JSONSyncManager::sync_groups( $keys );
					$remaining    = MetaForge_JSONSyncManager::count_pending_sync();
					$redirect_url = ( $remaining > 0 )
						? admin_url( 'admin.php?page=metaforge&status=sync&synced=' . $count )
						: admin_url( 'admin.php?page=metaforge&synced=' . $count );
					self::safe_redirect( $redirect_url );
				} else {
					self::safe_redirect( admin_url( 'admin.php?page=metaforge&status=sync' ) );
				}
			} elseif ( 'bulk-delete-sync' === $this->current_action() ) {
				check_admin_referer( 'metaforge_bulk_field_groups', 'metaforge_bulk_field_groups_nonce' );
				if ( ! current_user_can( 'manage_metaforge' ) ) {
					wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
				}
				$keys = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
				if ( ! empty( $keys ) ) {
					$del_count = 0;
					foreach ( $keys as $k ) {
						if ( MetaForge_JSONSyncManager::delete_sync_file_by_key( $k ) ) {
							++$del_count;
						}
					}
					$remaining    = MetaForge_JSONSyncManager::count_pending_sync();
					$redirect_url = ( $remaining > 0 )
						? admin_url( 'admin.php?page=metaforge&status=sync&sync_deleted=' . $del_count )
						: admin_url( 'admin.php?page=metaforge&sync_deleted=' . $del_count );
					self::safe_redirect( $redirect_url );
				} else {
					self::safe_redirect( admin_url( 'admin.php?page=metaforge&status=sync' ) );
				}
			}
		}

		/**
		 * Determine whether a field group item is configured as a Gutenberg block.
		 *
		 * @param array $item Field group list item.
		 * @return bool
		 */
		private function is_block_group( $item ) {
			if ( ! empty( $item['register_as_block'] ) ) {
				return true;
			}

			if ( ! empty( $item['index'] ) && is_numeric( $item['index'] ) ) {
				$post_id = intval( $item['index'] );
				return get_post_meta( $post_id, '_metaforge_is_gutenberg_block', true ) === '1'
					|| get_post_meta( $post_id, '_mfe_is_gutenberg_block', true ) === '1';
			}

			return false;
		}

		public function column_default( $item, $column_name ) {
			return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
		}

		public function column_cb( $item ) {
			return sprintf( '<input type="checkbox" name="bulk-delete[]" value="%s" />', esc_attr( $item['index'] ) );
		}

		public function column_title( $item ) {
			$title       = ! empty( $item['group_name'] ) ? esc_html( $item['group_name'] ) : '(no title)';
			$drag_handle = '<span class="mfe-group-drag-handle" data-index="' . esc_attr( $item['index'] ) . '" title="Drag to reorder"><svg width="10" height="16" viewBox="0 0 10 16" fill="currentColor"><circle cx="3" cy="2.5" r="1.5"/><circle cx="7" cy="2.5" r="1.5"/><circle cx="3" cy="7" r="1.5"/><circle cx="7" cy="7" r="1.5"/><circle cx="3" cy="11.5" r="1.5"/><circle cx="7" cy="11.5" r="1.5"/></svg></span>';

			if ( ! empty( $item['is_sync_item'] ) ) {
				$sync_url        = wp_nonce_url(
					admin_url( 'admin.php?page=metaforge&action=sync_one&key=' . rawurlencode( $item['index'] ) ),
					'metaforge_sync_one'
				);
				$delete_sync_url = wp_nonce_url(
					admin_url( 'admin.php?page=metaforge&action=delete_sync_file&key=' . rawurlencode( $item['index'] ) ),
					'metaforge_delete_sync_file'
				);
				$actions         = array(
					'sync'   => '<a href="' . esc_url( $sync_url ) . '" class="mfe-action-sync">Sync Now</a>',
					'delete' => '<a href="' . esc_url( $delete_sync_url ) . '" class="mfe-action-delete" onclick="return confirm(\'Are you sure you want to delete this JSON sync file? This cannot be undone.\')">Delete JSON</a>',
				);
				return sprintf(
					'<div class="mfe-title-row"><div class="mfe-title-content"><strong>%s</strong> %s</div></div>',
					$title,
					$this->row_actions( $actions )
				);
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$status     = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
			$is_trashed = ( $status === 'trash' ) || ( ( $item['post_status'] ?? '' ) === 'trash' );

			if ( $is_trashed ) {
				$plain_title            = ! empty( $item['group_name'] ) ? $item['group_name'] : '(no title)';
				$restore_url            = wp_nonce_url( admin_url( 'admin.php?page=metaforge&action=restore&index=' . $item['index'] ), 'metaforge_restore_group_' . $item['index'] );
				$delete_permanently_url = wp_nonce_url( admin_url( 'admin.php?page=metaforge&action=delete_permanently&index=' . $item['index'] ), 'metaforge_delete_permanently_group_' . $item['index'] );
				$actions                = array(
					'restore'            => '<a href="' . esc_url( $restore_url ) . '" class="mfe-action-restore" data-index="' . esc_attr( $item['index'] ) . '" data-title="' . esc_attr( $plain_title ) . '">Restore</a>',
					'delete_permanently' => '<a href="' . esc_url( $delete_permanently_url ) . '" class="mfe-action-delete-permanently" data-index="' . esc_attr( $item['index'] ) . '" data-title="' . esc_attr( $plain_title ) . '" data-fallback-url="' . esc_url( $delete_permanently_url ) . '">Delete Permanently</a>',
				);

				return sprintf(
					'<div class="mfe-title-row"><div class="mfe-title-content"><strong>%s</strong> %s</div></div>',
					$title,
					$this->row_actions( $actions )
				);
			}

			$plain_title   = ! empty( $item['group_name'] ) ? $item['group_name'] : '(no title)';
			$is_block      = $this->is_block_group( $item );
			$edit_url      = '?page=metaforge&action=edit&index=' . $item['index'] . ( $is_block ? '&stab=block-settings' : '' );
			$duplicate_url = wp_nonce_url( admin_url( 'admin.php?page=metaforge&action=duplicate&index=' . $item['index'] ), 'metaforge_duplicate_group' );
			$trash_url     = wp_nonce_url( admin_url( 'admin.php?page=metaforge&action=trash&index=' . $item['index'] ), 'metaforge_trash_group_' . $item['index'] );
			$actions       = array(
				'edit'      => '<a href="' . esc_url( $edit_url ) . '">Edit</a>',
				'duplicate' => '<a href="#" class="mfe-action-duplicate" data-index="' . esc_attr( $item['index'] ) . '" data-title="' . esc_attr( $plain_title ) . '" data-fallback-url="' . esc_url( $duplicate_url ) . '">Duplicate</a>',
				'trash'     => '<a href="#" class="mfe-action-delete" data-index="' . esc_attr( $item['index'] ) . '" data-title="' . esc_attr( $plain_title ) . '" data-fallback-url="' . esc_url( $trash_url ) . '" data-action="trash">Trash</a>',
			);

			$status_badge = '';
			if ( ( $item['post_status'] ?? '' ) === 'draft' ) {
				$status_badge .= ' — <span class="post-state mfe-post-state-draft">' . esc_html__( 'Draft', 'metaforge-engine' ) . '</span>';
			}
			if ( isset( $item['active'] ) && (int) $item['active'] === 0 ) {
				$status_badge .= ' <span class="post-state mfe-post-state-inactive">' . esc_html__( 'Inactive', 'metaforge-engine' ) . '</span>';
			}

			return sprintf(
				'<div class="mfe-title-row">%s<div class="mfe-title-content"><strong><a class="row-title" href="%s">%s</a></strong>%s %s</div></div>',
				$drag_handle,
				esc_url( $edit_url ),
				$title,
				$status_badge,
				$this->row_actions( $actions )
			);
		}

		protected function extra_tablenav( $which ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
			if ( $status === 'trash' && $which === 'top' && ! empty( $this->items ) ) {
				$empty_trash_url = wp_nonce_url( admin_url( 'admin.php?page=metaforge&action=empty_trash' ), 'metaforge_empty_trash_groups' );
				echo '<div class="alignleft actions"><a href="' . esc_url( $empty_trash_url ) . '" class="button mfe-btn-empty-trash" onclick="return confirm(\'' . esc_js( __( 'Are you sure you want to permanently delete all items in Trash? This cannot be undone.', 'metaforge-engine' ) ) . '\');">' . esc_html__( 'Empty Trash', 'metaforge-engine' ) . '</a></div>';
			}
		}

		public function single_row( $item ) {
			echo '<tr id="mfe-group-row-' . esc_attr( $item['index'] ) . '">';
			$this->single_row_columns( $item );
			echo '</tr>';
		}

		public function column_key( $item ) {
			$key = ! empty( $item['group_key'] ) ? $item['group_key'] : ( ! empty( $item['config']['group_key'] ) ? $item['config']['group_key'] : ( 'group_' . substr( md5( $item['group_name'] . ( $item['index'] ?? '' ) ), 0, 12 ) ) );
			return '<code class="mfe-code-muted">' . esc_html( $key ) . '</code>';
		}


		public function column_post_type( $item ) {
			$locations = array();
			$is_block  = $this->is_block_group( $item );

			if ( $is_block ) {
				$block_name  = ! empty( $item['block_title'] ) ? $item['block_title'] : ( ! empty( $item['group_name'] ) ? $item['group_name'] : 'Block' );
				$locations[] = 'Block: ' . $block_name;
			}

			if ( ! empty( $item['location_rules'] ) ) {
				foreach ( $item['location_rules'] as $rule_group ) {
					foreach ( $rule_group as $rule ) {
						$param = $rule['param'] ?? '';
						$value = $rule['value'] ?? '';
						if ( empty( $value ) ) {
							continue;
						}

						// When registered as a block, skip redundant default 'post' location rule
						if ( $is_block && $param === 'post_type' && $value === 'post' ) {
							continue;
						}

						if ( $param === 'post_type' ) {
							$locations[] = ucfirst( $value );
						} elseif ( $param === 'options_page' ) {
							$locations[] = 'Options: ' . ucwords( str_replace( array( '_', '-' ), ' ', $value ) );
						} elseif ( $param === 'page_template' ) {
							$theme_templates = function_exists( 'wp_get_theme' ) ? wp_get_theme()->get_page_templates() : array();
							$tpl_label       = $theme_templates[ $value ] ?? '';
							if ( ! $tpl_label ) {
								foreach ( $theme_templates as $f => $n ) {
									if ( basename( $f ) === basename( $value ) ) {
										$tpl_label = $n;
										break;
									}
								}
							}
							if ( ! $tpl_label ) {
								$tpl_label = ucwords( str_replace( array( '_', '-' ), ' ', basename( $value, '.php' ) ) );
							}
							$locations[] = 'Template: ' . $tpl_label;
						} elseif ( $param === 'post_status' ) {
							$locations[] = 'Status: ' . ucfirst( $value );
						} elseif ( $param === 'page_type' ) {
							$page_type_labels = array(
								'front_page' => 'Front Page',
								'posts_page' => 'Posts Page',
								'top_level'  => 'Top Level Page',
								'parent'     => 'Parent Page',
								'child'      => 'Child Page',
							);
							$locations[]      = $page_type_labels[ $value ] ?? ( 'Page: ' . ucwords( str_replace( array( '_', '-' ), ' ', $value ) ) );
						} elseif ( $param === 'page' || $param === 'post' ) {
							$post_title  = get_the_title( absint( $value ) );
							$locations[] = ucfirst( $param ) . ': ' . ( $post_title ? $post_title : ( '#' . absint( $value ) ) );
						} elseif ( $param === 'taxonomy' ) {
							$locations[] = 'Taxonomy: ' . ucwords( str_replace( array( '_', '-' ), ' ', $value ) );
						} elseif ( $param === 'user_role' ) {
							$locations[] = 'Role: ' . ucfirst( $value );
						} else {
							$locations[] = ucwords( str_replace( array( '_', '-' ), ' ', $param ) ) . ': ' . ucwords( str_replace( array( '_', '-' ), ' ', $value ) );
						}
					}
				}
			}

			if ( empty( $locations ) ) {
				return '<span class="mfe-dash-empty">—</span>';
			}

			$html = '';
			foreach ( array_unique( $locations ) as $loc ) {
				$tag_class = ( strpos( $loc, 'Block:' ) === 0 || $loc === 'Block' ) ? 'mfe-location-tag mfe-tag-block' : 'mfe-location-tag';
				$html     .= '<span class="' . esc_attr( $tag_class ) . '">' . esc_html( $loc ) . '</span>';
			}
			return $html;
		}

		public function column_fields( $item ) {
			$count     = count( $item['fields'] );
			$tag_class = $count > 0 ? 'mfe-tag-blue' : 'mfe-tag-gray';
			return '<span class="mfe-location-tag ' . $tag_class . '">'
				. $count . ' field' . ( $count !== 1 ? 's' : '' ) . '</span>';
		}

		public function prepare_items() {
			$this->process_bulk_action();

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table standard status filter parameter.
			$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
			$data   = array();

			if ( $status === 'sync' ) {
				$pending = MetaForge_JSONSyncManager::get_sync_status();
				foreach ( $pending as $key => $item ) {
					$config                 = $item['json_config'];
					$config['index']        = $key;
					$config['menu_order']   = 0;
					$config['group_name']   = $config['group_name'] . ' (' . ( $item['type'] === 'new' ? 'New' : 'Update' ) . ')';
					$config['is_sync_item'] = true;
					$config['sync_type']    = $item['type'];
					$data[]                 = $config;
				}
			} else {
				$query_status = 'publish';
				if ( $status === 'trash' ) {
					$query_status = 'trash';
				} elseif ( $status === 'draft' ) {
					$query_status = 'draft';
				} elseif ( $status === 'all' || empty( $status ) ) {
					$query_status = array( 'publish', 'draft' );
				}

				$posts = get_posts(
					array(
						'post_type'      => 'metaforge_group',
						'posts_per_page' => -1,
						'post_status'    => $query_status,
						'orderby'        => 'menu_order',
						'order'          => 'ASC',
					)
				);

				foreach ( $posts as $post ) {
					$group = get_post_meta( $post->ID, '_metaforge_group_config', true );
					if ( ! is_array( $group ) ) {
						$group = array(
							'group_name'     => $post->post_title,
							'fields'         => array(),
							'location_rules' => array(),
						);
					}
					$group['index']       = $post->ID;
					$group['menu_order']  = (int) $post->menu_order;
					$group['group_name']  = ! empty( $group['group_name'] ) ? $group['group_name'] : $post->post_title;
					$group['post_status'] = $post->post_status;
					$data[]               = $group;
				}
			}

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table search parameter.
			$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
			if ( $search ) {
				$data = array_filter(
					$data,
					function ( $group ) use ( $search ) {
						return stripos( $group['group_name'], $search ) !== false;
					}
				);
			}

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table sorting parameters.
			$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : 'menu_order';
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table sorting parameters.
			$order = isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'asc';

            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table sorting parameter check.
			if ( ! isset( $_GET['orderby'] ) ) {
				// Default: use menu_order (already sorted by get_posts above)
				// Just keep the current order — no additional usort needed
			} else {
				usort(
					$data,
					function ( $a, $b ) use ( $orderby, $order ) {
						if ( $orderby === 'fields' ) {
							$valA = count( $a['fields'] );
							$valB = count( $b['fields'] );
						} else {
							$valA = isset( $a[ $orderby ] ) ? $a[ $orderby ] : '';
							$valB = isset( $b[ $orderby ] ) ? $b[ $orderby ] : '';
						}
						$result = strnatcasecmp( strval( $valA ), strval( $valB ) );
						return ( $order === 'asc' ) ? $result : -$result;
					}
				);
			}

			$per_page     = $this->get_items_per_page( 'metaforge_field_groups_per_page', 20 );
			$current_page = $this->get_pagenum();
			$total_items  = count( $data );

			$data = array_slice( $data, ( ( $current_page - 1 ) * $per_page ), $per_page );

			$this->items = $data;

			$this->_column_headers = array(
				$this->get_columns(),
				get_hidden_columns( $this->screen ),
				$this->get_sortable_columns(),
				'title',
			);

			$this->set_pagination_args(
				array(
					'total_items' => $total_items,
					'per_page'    => $per_page,
					'total_pages' => ceil( $total_items / $per_page ),
				)
			);
		}

		public function no_items() {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
			if ( $status === 'sync' ) {
				esc_html_e( 'No field groups available to sync.', 'metaforge-engine' );
			} elseif ( $status === 'trash' ) {
				esc_html_e( 'No field groups found in Trash.', 'metaforge-engine' );
			} elseif ( $status === 'draft' ) {
				esc_html_e( 'No draft field groups found.', 'metaforge-engine' );
			} else {
				esc_html_e( 'No field groups found.', 'metaforge-engine' );
			}
		}
	}
}
