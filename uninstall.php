<?php
/**
 * Runs when the plugin is deleted. Presets, settings and swatches stay unless a person chose "Remove all data" in
 * Settings (RD-12). WooCommerce's own data is never touched.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

$mazewp_mpf_framework = __DIR__ . '/lib/Illuminate/MazeWP/autoload.php';
if (!is_readable($mazewp_mpf_framework)) {
    $mazewp_mpf_framework = __DIR__ . '/vendor/Illuminate/MazeWP/autoload.php';
}
if (!is_readable($mazewp_mpf_framework)) {
    return;
}
require_once $mazewp_mpf_framework;

$mazewp_mpf_db       = new \Illuminate\MazeProductFilters\Database\MySqlConnection();
$mazewp_mpf_settings = new \Illuminate\MazeProductFilters\WordPress\Settings\SettingsRepository('maze-product-filters', $mazewp_mpf_db);

// Cached counts and price bounds are not data: they always go.
global $wpdb;
$wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like('_transient_mazewp_mpf_c_') . '%', $wpdb->esc_like('_transient_timeout_mazewp_mpf_c_') . '%')); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-time cleanup of this plugin's own transients.

if (!filter_var($mazewp_mpf_settings->get('uninstall_remove_data', false), FILTER_VALIDATE_BOOLEAN)) {
    return;
}

$mazewp_mpf_uninstaller = new \Illuminate\MazeProductFilters\WordPress\Foundation\Uninstaller($mazewp_mpf_db);
$mazewp_mpf_uninstaller->dropTables(['mazewp_mpf_presets']);
$mazewp_mpf_uninstaller->removeMigrations('maze-product-filters');
$mazewp_mpf_uninstaller->clearOptions('maze-product-filters');
$mazewp_mpf_uninstaller->dropSharedTablesIfUnused();
delete_metadata('term', 0, 'mazewp_mpf_swatch', '', true);
