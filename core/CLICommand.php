<?php
if (!defined('ABSPATH')) exit;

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
    public function sync($args, $assoc_args) {
        if (!class_exists('MetaForge_JSONSyncManager')) {
            WP_CLI::error('MetaForge JSONSyncManager is not loaded.');
            return;
        }

        WP_CLI::line('Checking MetaForge Engine local JSON configurations...');

        $status = MetaForge_JSONSyncManager::get_sync_status();
        if (empty($status)) {
            WP_CLI::success('All field groups are up to date with local JSON.');
            return;
        }

        $keys = array_keys($status);
        $count = MetaForge_JSONSyncManager::sync_groups($keys);

        WP_CLI::success(sprintf('Successfully synchronized %d field group(s) from local JSON.', $count));
    }
}

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('metaforge', 'MetaForge_CLI_Command');
}
