<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class MetaForge_OptionsPageListTable extends WP_List_Table {

	protected function get_views() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		$pages   = get_option( 'metaforge_options_pages', array() );

		$all_count   = 0;
		$draft_count = 0;
		$trash_count = 0;

		foreach ( $pages as $p ) {
			$st = $p['status'] ?? 'publish';
			if ( $st === 'trash' ) {
				$trash_count++;
			} else {
				$all_count++;
				if ( $st === 'draft' ) {
					$draft_count++;
				}
			}
		}

		$views = array();

		$all_class    = ( $current === 'all' || empty( $current ) ) ? 'class="current"' : '';
		$views['all'] = sprintf(
			'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
			admin_url( 'admin.php?page=metaforge_options_pages' ),
			$all_class,
			__( 'All', 'metaforge-engine' ),
			$all_count
		);

		if ( $draft_count > 0 || $current === 'draft' ) {
			$draft_class    = ( $current === 'draft' ) ? 'class="current"' : '';
			$views['draft'] = sprintf(
				'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
				admin_url( 'admin.php?page=metaforge_options_pages&status=draft' ),
				$draft_class,
				__( 'Draft', 'metaforge-engine' ),
				$draft_count
			);
		}

		if ( $trash_count > 0 || $current === 'trash' ) {
			$trash_class    = ( $current === 'trash' ) ? 'class="current"' : '';
			$views['trash'] = sprintf(
				'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
				admin_url( 'admin.php?page=metaforge_options_pages&status=trash' ),
				$trash_class,
				__( 'Trash', 'metaforge-engine' ),
				$trash_count
			);
		}

		return $views;
	}

	public function get_columns() {
		return array(
			'cb'     => '<input type="checkbox" />',
			'title'  => 'Title',
			'slug'   => 'Slug / Menu Slug',
			'parent' => 'Parent Menu',
			'fields' => 'Fields',
		);
	}

	protected function get_primary_column_name() {
		return 'title';
	}

	public function get_bulk_actions() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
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
			check_admin_referer( 'metaforge_bulk_options_pages', 'metaforge_bulk_options_pages_nonce' );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$delete_ids = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'intval', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
			if ( ! empty( $delete_ids ) ) {
				require_once METAFORGE_PATH . 'admin/OptionsPageManager.php';
				$manager = new MetaForge_OptionsPageManager();
				foreach ( $delete_ids as $id ) {
					$manager->trash_options_page( $id );
				}
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_options_pages&trashed=' . count( $delete_ids ) ) );
			} else {
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_options_pages' ) );
			}
		} elseif ( 'bulk-restore' === $action ) {
			check_admin_referer( 'metaforge_bulk_options_pages', 'metaforge_bulk_options_pages_nonce' );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$restore_ids = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'intval', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
			if ( ! empty( $restore_ids ) ) {
				require_once METAFORGE_PATH . 'admin/OptionsPageManager.php';
				$manager   = new MetaForge_OptionsPageManager();
				$conflicts = 0;
				foreach ( $restore_ids as $id ) {
					$res = $manager->restore_options_page( $id );
					if ( ! empty( $res['slug_changed'] ) ) {
						$conflicts++;
					}
				}
				$redirect_url = admin_url( 'admin.php?page=metaforge_options_pages&status=trash&restored=' . count( $restore_ids ) );
				if ( $conflicts > 0 ) {
					$redirect_url = add_query_arg( 'conflicts', $conflicts, $redirect_url );
				}
				self::safe_redirect( $redirect_url );
			} else {
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_options_pages&status=trash' ) );
			}
		} elseif ( 'bulk-delete-permanently' === $action || ( 'bulk-delete' === $action && $status === 'trash' ) ) {
			check_admin_referer( 'metaforge_bulk_options_pages', 'metaforge_bulk_options_pages_nonce' );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$delete_ids = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'intval', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
			if ( ! empty( $delete_ids ) ) {
				require_once METAFORGE_PATH . 'admin/OptionsPageManager.php';
				$manager = new MetaForge_OptionsPageManager();
				// Sort reverse to delete cleanly by index
				rsort( $delete_ids );
				foreach ( $delete_ids as $id ) {
					$manager->delete_options_page_completely( $id );
				}
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_options_pages&status=trash&deleted_permanently=' . count( $delete_ids ) ) );
			} else {
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_options_pages&status=trash' ) );
			}
		}
	}

	public function get_sortable_columns() {
		return array(
			'title'  => array( 'title', false ),
			'slug'   => array( 'slug', false ),
			'parent' => array( 'parent', false ),
			'fields' => array( 'fields_count', false ),
		);
	}

	public function column_default( $item, $column_name ) {
		return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
	}

	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="bulk-delete[]" value="%s" />',
			esc_attr( $item['index'] )
		);
	}

	public function column_title( $item ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status     = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		$is_trashed = ( $status === 'trash' ) || ( ( $item['status'] ?? '' ) === 'trash' );

		if ( $is_trashed ) {
			$restore_url            = wp_nonce_url( admin_url( 'admin.php?page=metaforge_options_pages&action=restore&index=' . $item['index'] ), 'metaforge_restore_opts_page' );
			$delete_permanently_url = wp_nonce_url( admin_url( 'admin.php?page=metaforge_options_pages&action=delete_permanently&index=' . $item['index'] ), 'metaforge_delete_permanently_opts_page' );
			$actions                = array(
				'restore'            => '<a href="' . esc_url( $restore_url ) . '" class="mfe-action-restore" data-index="' . esc_attr( $item['index'] ) . '">Restore</a>',
				'delete_permanently' => '<a href="' . esc_url( $delete_permanently_url ) . '" class="mfe-action-delete-opts mfe-action-delete-permanently" data-title="' . esc_attr( $item['title'] ) . '" data-url="' . esc_url( $delete_permanently_url ) . '">Delete Permanently</a>',
			);

			return sprintf(
				'<div class="mfe-title-row"><div class="mfe-title-content"><strong>%s</strong> %s</div></div>',
				esc_html( $item['title'] ),
				$this->row_actions( $actions )
			);
		}

		$view_url   = admin_url( 'admin.php?page=metaforge_opts_' . $item['slug'] );
		$edit_url   = admin_url( 'admin.php?page=metaforge_options_pages&action=edit&index=' . $item['index'] );
		$trash_url  = wp_nonce_url( admin_url( 'admin.php?page=metaforge_options_pages&action=trash&index=' . $item['index'] ), 'metaforge_trash_opts_page' );

		$actions = array(
			'view'  => '<a href="' . esc_url( $view_url ) . '">View</a>',
			'edit'  => '<a href="' . esc_url( $edit_url ) . '">Edit</a>',
			'trash' => '<a href="' . esc_url( $trash_url ) . '" class="mfe-action-delete-opts" data-title="' . esc_attr( $item['title'] ) . '" data-url="' . esc_url( $trash_url ) . '">Trash</a>',
		);

		$status_badge = '';
		if ( ( $item['status'] ?? '' ) === 'draft' ) {
			$status_badge = ' — <span class="post-state mfe-post-state-draft">' . esc_html__( 'Draft', 'metaforge-engine' ) . '</span>';
		}

		return sprintf(
			'<div class="mfe-title-row"><div class="mfe-title-content"><strong><a class="row-title" href="%s">%s</a></strong>%s %s</div></div>',
			esc_url( $view_url ),
			esc_html( $item['title'] ),
			$status_badge,
			$this->row_actions( $actions )
		);
	}

	protected function extra_tablenav( $which ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		if ( $status === 'trash' && $which === 'top' && ! empty( $this->items ) ) {
			$empty_trash_url = wp_nonce_url( admin_url( 'admin.php?page=metaforge_options_pages&action=empty_trash' ), 'metaforge_empty_trash_opts_pages' );
			echo '<div class="alignleft actions"><a href="' . esc_url( $empty_trash_url ) . '" class="button mfe-btn-empty-trash" onclick="return confirm(\'' . esc_js( __( 'Are you sure you want to permanently delete all items in Trash? This cannot be undone.', 'metaforge-engine' ) ) . '\');">' . esc_html__( 'Empty Trash', 'metaforge-engine' ) . '</a></div>';
		}
	}

	public function no_items() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		if ( $status === 'trash' ) {
			esc_html_e( 'No options pages found in Trash.', 'metaforge-engine' );
		} elseif ( $status === 'draft' ) {
			esc_html_e( 'No draft options pages found.', 'metaforge-engine' );
		} else {
			esc_html_e( 'No options pages found.', 'metaforge-engine' );
		}
	}

	public function prepare_items() {
		$this->process_bulk_action();

		$pages  = get_option( 'metaforge_options_pages', array() );
		$data   = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';

		$mgr = null;
		if ( class_exists( 'MetaForge_OptionsPageManager' ) ) {
			$mgr = new MetaForge_OptionsPageManager();
		}

		foreach ( $pages as $index => $page ) {
			$item_status = $page['status'] ?? 'publish';
			if ( $status === 'trash' ) {
				if ( $item_status !== 'trash' ) {
					continue;
				}
			} elseif ( $status === 'draft' ) {
				if ( $item_status !== 'draft' ) {
					continue;
				}
			} else {
				if ( $item_status === 'trash' ) {
					continue;
				}
			}

			$page['index'] = $index;
			$slug          = $page['slug'] ?? '';
			$field_count   = 0;
			if ( $mgr && ! empty( $slug ) ) {
				$groups = $mgr->get_groups_for_options_page( $slug );
				foreach ( $groups as $g ) {
					$field_count += count( $g['fields'] ?? array() );
				}
			}
			$page['fields_count'] = $field_count;
			$data[]               = $page;
		}

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table search parameter.
		$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		if ( $search ) {
			$data = array_filter(
				$data,
				function ( $page ) use ( $search ) {
					return stripos( $page['title'], $search ) !== false || stripos( $page['slug'], $search ) !== false;
				}
			);
		}

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- WP List Table sorting parameters.
		if ( isset( $_GET['orderby'] ) ) {
			$orderby = sanitize_key( wp_unslash( $_GET['orderby'] ) );
			$order   = isset( $_GET['order'] ) ? sanitize_key( wp_unslash( $_GET['order'] ) ) : 'asc';

			usort(
				$data,
				function ( $a, $b ) use ( $orderby, $order ) {
					$valA = isset( $a[ $orderby ] ) ? $a[ $orderby ] : '';
					$valB = isset( $b[ $orderby ] ) ? $b[ $orderby ] : '';

					$result = strnatcasecmp( strval( $valA ), strval( $valB ) );
					return ( $order === 'asc' ) ? $result : -$result;
				}
			);
		}
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

		$per_page     = $this->get_items_per_page( 'metaforge_options_pages_per_page', 20 );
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

	public function single_row( $item ) {
		echo '<tr id="mfe-opts-row-' . esc_attr( $item['index'] ) . '">';
		$this->single_row_columns( $item );
		echo '</tr>';
	}
}
