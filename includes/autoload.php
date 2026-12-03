<?php
/**
 * PSR-4 autoloader for the plugin's own classes, so the shipped plugin needs no Composer install.
 *
 * @package MazewpMpf
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

spl_autoload_register(static function (string $class): void {
    $prefix = 'MazewpMpf\\';

    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
