<?php
/**
 * The plugin's identifiers in one place.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

return [
    'name'           => 'Maze Product Filters',
    'slug'           => 'maze-product-filters',
    'prefix'         => 'mazewp_mpf',
    'rest_namespace' => 'mazewp-mpf/v1',
    'admin_page'     => 'maze-product-filters',
    'capability'     => 'manage_options',
];
