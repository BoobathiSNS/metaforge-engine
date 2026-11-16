<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class MetaForge_PostTypeListTable extends WP_List_Table {

	protected function get_views() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		$cpts    = get_option( 'metaforge_post_types', array() );

		$all_count   = 0;
		$draft_count = 0;
		$trash_count = 0;

		foreach ( $cpts as $c ) {
			$st = $c['status'] ?? 'publish';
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
			admin_url( 'admin.php?page=metaforge_post_types' ),
			$all_class,
			__( 'All', 'metaforge-engine' ),
			$all_count
		);

		if ( $draft_count > 0 || $current === 'draft' ) {
			$draft_class    = ( $current === 'draft' ) ? 'class="current"' : '';
			$views['draft'] = sprintf(
				'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
				admin_url( 'admin.php?page=metaforge_post_types&status=draft' ),
				$draft_class,
				__( 'Draft', 'metaforge-engine' ),
				$draft_count
			);
		}

		if ( $trash_count > 0 || $current === 'trash' ) {
			$trash_class    = ( $current === 'trash' ) ? 'class="current"' : '';
			$views['trash'] = sprintf(
				'<a href="%s" %s>%s <span class="count mfe-views-count">(%d)</span></a>',
				admin_url( 'admin.php?page=metaforge_post_types&status=trash' ),
				$trash_class,
				__( 'Trash', 'metaforge-engine' ),
				$trash_count
			);
		}

		return $views;
	}

	public function get_columns() {
		return array(
			'cb'       => '<input type="checkbox" />',
			'title'    => 'Name',
			'slug'     => 'Slug',
			'supports' => 'Supports',
			'rest_api' => 'REST API',
		);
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
			check_admin_referer( 'metaforge_bulk_post_types', 'metaforge_bulk_post_types_nonce' );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$delete_slugs = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'sanitize_key', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
			if ( ! empty( $delete_slugs ) ) {
				require_once METAFORGE_PATH . 'admin/PostTypeManager.php';
				$manager = new MetaForge_PostTypeManager();
				foreach ( $delete_slugs as $slug ) {
					$manager->trash_post_type( $slug );
				}
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_post_types&trashed=' . count( $delete_slugs ) ) );
			} else {
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_post_types' ) );
			}
		} elseif ( 'bulk-restore' === $action ) {
			check_admin_referer( 'metaforge_bulk_post_types', 'metaforge_bulk_post_types_nonce' );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$restore_slugs = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'sanitize_key', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
			if ( ! empty( $restore_slugs ) ) {
				require_once METAFORGE_PATH . 'admin/PostTypeManager.php';
				$manager   = new MetaForge_PostTypeManager();
				$conflicts = 0;
				foreach ( $restore_slugs as $slug ) {
					$res = $manager->restore_post_type( $slug );
					if ( ! empty( $res['slug_changed'] ) ) {
						$conflicts++;
					}
				}
				$redirect_url = admin_url( 'admin.php?page=metaforge_post_types&status=trash&restored=' . count( $restore_slugs ) );
				if ( $conflicts > 0 ) {
					$redirect_url = add_query_arg( 'conflicts', $conflicts, $redirect_url );
				}
				self::safe_redirect( $redirect_url );
			} else {
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_post_types&status=trash' ) );
			}
		} elseif ( 'bulk-delete-permanently' === $action || ( 'bulk-delete' === $action && $status === 'trash' ) ) {
			check_admin_referer( 'metaforge_bulk_post_types', 'metaforge_bulk_post_types_nonce' );
			if ( ! current_user_can( 'manage_metaforge' ) ) {
				wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'metaforge-engine' ) );
			}
			$delete_slugs = isset( $_REQUEST['bulk-delete'] ) ? array_map( 'sanitize_key', wp_unslash( (array) $_REQUEST['bulk-delete'] ) ) : array();
			if ( ! empty( $delete_slugs ) ) {
				require_once METAFORGE_PATH . 'admin/PostTypeManager.php';
				$manager = new MetaForge_PostTypeManager();
				foreach ( $delete_slugs as $slug ) {
					$manager->delete_post_type_completely( $slug );
				}
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_post_types&status=trash&deleted_permanently=' . count( $delete_slugs ) ) );
			} else {
				self::safe_redirect( admin_url( 'admin.php?page=metaforge_post_types&status=trash' ) );
			}
		}
	}

	public function get_sortable_columns() {
		return array(
			'title' => array( 'plural_label', false ),
			'slug'  => array( 'slug', false ),
		);
	}

	public function column_default( $item, $column_name ) {
		return isset( $item[ $column_name ] ) ? $item[ $column_name ] : '';
	}

	public function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="bulk-delete[]" value="%s" />',
			esc_attr( $item['slug'] ?? '' )
		);
	}

	public function column_title( $item ) {
		$slug = esc_attr( $item['slug'] ?? '' );
		$icon = isset( $item['menu_icon'] ) ? esc_attr( $item['menu_icon'] ) : 'dashicons-admin-post';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status     = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		$is_trashed = ( $status === 'trash' ) || ( ( $item['status'] ?? '' ) === 'trash' );

		if ( $is_trashed ) {
			$restore_url            = wp_nonce_url( admin_url( 'admin.php?page=metaforge_post_types&action=restore&slug=' . rawurlencode( $slug ) ), 'metaforge_restore_cpt_' . $slug );
			$delete_permanently_url = wp_nonce_url( admin_url( 'admin.php?page=metaforge_post_types&action=delete_permanently&slug=' . rawurlencode( $slug ) ), 'metaforge_delete_permanently_cpt_' . $slug );
			$actions                = array(
				'restore'            => '<a href="' . esc_url( $restore_url ) . '" class="mfe-action-restore" data-slug="' . esc_attr( $slug ) . '">Restore</a>',
				'delete_permanently' => '<a href="' . esc_url( $delete_permanently_url ) . '" class="mfe-action-delete-permanently" onclick="mfeDeleteCpt(event, \'' . esc_js( $slug ) . '\', \'' . wp_create_nonce( 'metaforge_delete_cpt_nonce' ) . '\', true)">Delete Permanently</a>',
			);

			return '<strong><span class="dashicons ' . $icon . ' mfe-row-icon"></span> ' . esc_html( $item['plural_label'] ) . '</strong>'
				. $this->row_actions( $actions );
		}

		$edit_url  = '?page=metaforge_post_types&action=edit&slug=' . rawurlencode( $slug );
		$trash_url = wp_nonce_url( admin_url( 'admin.php?page=metaforge_post_types&action=trash&slug=' . rawurlencode( $slug ) ), 'metaforge_trash_cpt_' . $slug );
		$actions   = array(
			'edit'  => '<a href="' . esc_url( $edit_url ) . '">Edit</a>',
			'trash' => '<a href="#" class="mfe-action-delete" onclick="mfeDeleteCpt(event, \'' . esc_js( $slug ) . '\', \'' . wp_create_nonce( 'metaforge_delete_cpt_nonce' ) . '\')">Trash</a>',
		);

		$status_badge = '';
		if ( ( $item['status'] ?? '' ) === 'draft' ) {
			$status_badge = ' — <span class="post-state mfe-post-state-draft">' . esc_html__( 'Draft', 'metaforge-engine' ) . '</span>';
		}

		return '<strong><a href="' . esc_url( $edit_url ) . '"><span class="dashicons ' . $icon . ' mfe-row-icon"></span> ' . esc_html( $item['plural_label'] ) . '</a></strong>'
			. $status_badge
			. $this->row_actions( $actions );
	}

	public function column_slug( $item ) {
		return esc_html( $item['slug'] ?? '' );
	}

	public function column_supports( $item ) {
		$supports = $item['supports'] ?? array();
		if ( empty( $supports ) ) {
			return '<span class="mfe-dash-empty">—</span>';
		}
		$html = '';
		foreach ( $supports as $s ) {
			$html .= '<span class="mfe-location-tag mfe-tag-green">' . esc_html( $s ) . '</span>';
		}
		return $html;
	}

	public function column_rest_api( $item ) {
		$yes       = ! empty( $item['show_in_rest'] );
		$label     = $yes ? 'Yes' : 'No';
		$tag_class = $yes ? 'mfe-tag-green' : 'mfe-tag-gray';
		return '<span class="mfe-location-tag ' . $tag_class . '">' . $label . '</span>';
	}

	protected function extra_tablenav( $which ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		if ( $status === 'trash' && $which === 'top' && ! empty( $this->items ) ) {
			$empty_trash_url = wp_nonce_url( admin_url( 'admin.php?page=metaforge_post_types&action=empty_trash' ), 'metaforge_empty_trash_cpts' );
			echo '<div class="alignleft actions"><a href="' . esc_url( $empty_trash_url ) . '" class="button mfe-btn-empty-trash" onclick="return confirm(\'' . esc_js( __( 'Are you sure you want to permanently delete all items in Trash? This cannot be undone.', 'metaforge-engine' ) ) . '\');">' . esc_html__( 'Empty Trash', 'metaforge-engine' ) . '</a></div>';
		}
	}

	public function no_items() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
		if ( $status === 'trash' ) {
			esc_html_e( 'No post types found in Trash.', 'metaforge-engine' );
		} elseif ( $status === 'draft' ) {
			esc_html_e( 'No draft post types found.', 'metaforge-engine' );
		} else {
			esc_html_e( 'No post types found.', 'metaforge-engine' );
		}
	}

	public function prepare_items() {
		$this->process_bulk_action();

		$cpts   = get_option( 'metaforge_post_types', array() );
		$data   = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';

		foreach ( $cpts as $index => $cpt ) {
			$item_status = $cpt['status'] ?? 'publish';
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
			$cpt['index'] = $index;
			$data[]       = $cpt;
		}

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WP List Table search parameter.
		$search = isset( $_REQUEST['s'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['s'] ) ) : '';
		if ( $search ) {
			$data = array_filter(
				$data,
				function ( $cpt ) use ( $search ) {
					return stripos( $cpt['plural_label'], $search ) !== false || stripos( $cpt['slug'], $search ) !== false;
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

		$per_page     = $this->get_items_per_page( 'metaforge_post_types_per_page', 20 );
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

	// Assigning ID to rows for AJAX deletion
	public function single_row( $item ) {
		echo '<tr id="mfe-cpt-row-' . esc_attr( $item['slug'] ?? '' ) . '">';
		$this->single_row_columns( $item );
		echo '</tr>';
	}
}
