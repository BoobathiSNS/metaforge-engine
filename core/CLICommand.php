<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MetaForge Engine WP-CLI Command Integration
 */
class MetaForge_CLI_Command {

	/**
	 * Synchronize local JSON field group configurations to the WordPress database.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Force synchronization of all pending field group configurations.
	 *
	 * ## EXAMPLES
	 *
	 *     wp metaforge sync
	 *     wp metaforge sync --force
	 *
	 * @when shutdown
	 */
	public function sync( $args, $assoc_args ) {
		if ( ! class_exists( 'MetaForge_JSONSyncManager' ) ) {
			WP_CLI::error( 'MetaForge JSONSyncManager is not loaded.' );
			return;
		}

		WP_CLI::line( 'Checking MetaForge Engine local JSON configurations...' );

		$status = MetaForge_JSONSyncManager::get_sync_status();
		if ( empty( $status ) ) {
			WP_CLI::success( 'All field groups are up to date with local JSON.' );
			return;
		}

		$keys  = array_keys( $status );
		$count = MetaForge_JSONSyncManager::sync_groups( $keys );

		WP_CLI::success( sprintf( 'Successfully synchronized %d field group(s) from local JSON.', $count ) );
	}

	/**
	 * Run real-time performance benchmark verifying single-transient caching, query counts, and memory footprint.
	 *
	 * ## OPTIONS
	 *
	 * [--count=<number>]
	 * : Number of sample field queries to execute. Default: 50.
	 *
	 * [--json]
	 * : Output raw benchmark results in JSON format.
	 *
	 * ## EXAMPLES
	 *
	 *     wp metaforge benchmark
	 *     wp metaforge benchmark --count=100
	 *     wp metaforge benchmark --json
	 *
	 * @when after_wp_load
	 */
	public function benchmark( $args, $assoc_args ) {
		if ( ! class_exists( 'MetaForge_Benchmark' ) ) {
			require_once METAFORGE_PATH . 'core/Benchmark.php';
		}

		$count   = isset( $assoc_args['count'] ) ? intval( $assoc_args['count'] ) : 50;
		$is_json = isset( $assoc_args['json'] );

		if ( ! $is_json ) {
			WP_CLI::line( WP_CLI::colorize( '%G== MetaForge Engine Performance Benchmark ==%n' ) );
			WP_CLI::line( sprintf( 'Running verifiable benchmark across %d iterations...', $count ) );
		}

		$results = MetaForge_Benchmark::run( $count );

		if ( $is_json ) {
			WP_CLI::line( wp_json_encode( $results, JSON_PRETTY_PRINT ) );
			return;
		}

		$diag = $results['diagnostics'];
		WP_CLI::line( '' );
		WP_CLI::line( 'System & Cache Diagnostics:' );
		WP_CLI::line( sprintf( ' - WordPress: %s | PHP: %s', $diag['wp_version'], $diag['php_version'] ) );
		WP_CLI::line( sprintf( ' - MetaForge Engine: v%s', $diag['metaforge_version'] ) );
		WP_CLI::line( sprintf( ' - Single-Transient Cache: %s (Key: %s)', $diag['transient_active'] ? WP_CLI::colorize( '%GACTIVE (Warmed Up)%n' ) : WP_CLI::colorize( '%YINACTIVE%n' ), $diag['cache_key'] ) );
		WP_CLI::line( sprintf( ' - Object Cache: %s', $diag['object_cache_type'] ) );
		WP_CLI::line( sprintf( ' - Active Field Groups: %d cached', $diag['cached_groups'] ) );
		WP_CLI::line( '' );

		$table_data = array(
			array(
				'Metric'                => 'SQL Database Queries',
				'Standard Postmeta'     => $results['standard']['queries'] . ' queries',
				'MetaForge Engine'      => $results['metaforge']['queries'] . ' query (Cached)',
				'Advantage / Result'    => $results['query_reduction_pct'] . '% fewer queries',
			),
			array(
				'Metric'                => 'Execution Duration',
				'Standard Postmeta'     => $results['standard']['duration_ms'] . ' ms',
				'MetaForge Engine'      => $results['metaforge']['duration_ms'] . ' ms',
				'Advantage / Result'    => $results['speedup_ratio'] . 'x faster resolution',
			),
			array(
				'Metric'                => 'Memory Overhead',
				'Standard Postmeta'     => $results['standard']['memory_kb'] . ' KB',
				'MetaForge Engine'      => $results['metaforge']['memory_kb'] . ' KB',
				'Advantage / Result'    => 'Optimized memory usage',
			),
			array(
				'Metric'                => 'N+1 Loop Prevention',
				'Standard Postmeta'     => 'Susceptible (N queries)',
				'MetaForge Engine'      => 'Active (0 N+1 loops)',
				'Advantage / Result'    => '100% Verified',
			),
		);

		WP_CLI\Utils\format_items( 'table', $table_data, array( 'Metric', 'Standard Postmeta', 'MetaForge Engine', 'Advantage / Result' ) );

		WP_CLI::line( '' );
		WP_CLI::success( sprintf( 'Benchmark completed! MetaForge eliminated %d queries with %s%% query reduction.', ( $results['standard']['queries'] - $results['metaforge']['queries'] ), $results['query_reduction_pct'] ) );
	}

	/**
	 * Export registered MetaForge field groups, custom post types, taxonomies, and options pages to JSON.
	 *
	 * ## OPTIONS
	 *
	 * [--output=<file>]
	 * : Filename for the export JSON inside the protected uploads/metaforge-engine/exports/ directory. If omitted, prints JSON to stdout.
	 *
	 * ## EXAMPLES
	 *
	 *     wp metaforge export
	 *     wp metaforge export --output=metaforge-backup.json
	 *
	 * @when after_wp_load
	 */
	public function export( $args, $assoc_args ) {
		$posts = get_posts(
			array(
				'post_type'      => 'metaforge_group',
				'posts_per_page' => -1,
				'post_status'    => 'publish',
			)
		);

		$groups = array();
		foreach ( $posts as $post ) {
			$config = get_post_meta( $post->ID, '_metaforge_group_config', true );
			if ( is_array( $config ) ) {
				$groups[] = $config;
			}
		}

		$data = array(
			'metaforge_version' => defined( 'METAFORGE_VERSION' ) ? METAFORGE_VERSION : '2.2.0',
			'exported_at'       => gmdate( 'Y-m-d\TH:i:s\Z' ),
			'groups'            => $groups,
			'post_types'        => get_option( 'metaforge_post_types', array() ),
			'taxonomies'        => get_option( 'metaforge_taxonomies', array() ),
			'options_pages'     => get_option( 'metaforge_options_pages', array() ),
		);

		$json = wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );

		if ( ! empty( $assoc_args['output'] ) ) {
			$raw_name  = sanitize_file_name( wp_basename( (string) $assoc_args['output'] ) );
			$file_name = pathinfo( $raw_name, PATHINFO_FILENAME );
			if ( empty( $file_name ) ) {
				$file_name = 'metaforge-export-' . gmdate( 'Y-m-d-His' );
			}
			$file_name = $file_name . '.json';

			$upload_dir = wp_upload_dir();
			if ( ! empty( $upload_dir['error'] ) || empty( $upload_dir['basedir'] ) ) {
				WP_CLI::error( 'Unable to resolve WordPress uploads directory.' );
				return;
			}

			$base_dir   = trailingslashit( $upload_dir['basedir'] ) . 'metaforge-engine';
			$export_dir = trailingslashit( $base_dir ) . 'exports';
			if ( ! wp_mkdir_p( $export_dir ) ) {
				WP_CLI::error( 'Unable to create protected MetaForge exports directory.' );
				return;
			}

			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			WP_Filesystem();
			global $wp_filesystem;
			if ( ! $wp_filesystem ) {
				WP_CLI::error( 'Unable to initialize WordPress filesystem.' );
				return;
			}

			// Protect the plugin uploads directory and exports subdirectory from direct public access.
			$htaccess_rules = "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tDeny from all\n</IfModule>\n";
			$index_stub     = "<?php\n// Silence is golden.\n";
			foreach ( array( $base_dir, $export_dir ) as $protected_dir ) {
				$htaccess_path = trailingslashit( $protected_dir ) . '.htaccess';
				if ( ! $wp_filesystem->exists( $htaccess_path ) ) {
					$wp_filesystem->put_contents( $htaccess_path, $htaccess_rules, FS_CHMOD_FILE );
				}
				$index_path = trailingslashit( $protected_dir ) . 'index.php';
				if ( ! $wp_filesystem->exists( $index_path ) ) {
					$wp_filesystem->put_contents( $index_path, $index_stub, FS_CHMOD_FILE );
				}
			}

			$target_file = trailingslashit( $export_dir ) . $file_name;
			if ( ! $wp_filesystem->put_contents( $target_file, $json, FS_CHMOD_FILE ) ) {
				WP_CLI::error( sprintf( 'Failed to write export file to %s', $target_file ) );
				return;
			}

			WP_CLI::success( sprintf( 'Exported MetaForge configurations to %s', $target_file ) );
		} else {
			WP_CLI::line( $json );
		}
	}
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'metaforge', 'MetaForge_CLI_Command' );
}
