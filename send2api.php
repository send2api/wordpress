<?php
/**
 * Plugin Name: Send2Api
 * Plugin URI: https://send2api.com
 * Description: Send form entries from Gravity Forms and Contact Form 7 to a Send2Api webhook.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 8.0
 * Author: Jeffrey van Rossum
 * Author URI: https://send2api.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: send2api
 * Domain Path: /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('SEND2API_VERSION', '1.0.0');
define('SEND2API_FILE', __FILE__);
define('SEND2API_DIR', __DIR__);

if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'Send2Api\\')) {
        return;
    }

    $path = __DIR__ . '/includes/' . str_replace('\\', '/', substr($class, strlen('Send2Api\\'))) . '.php';
    if (is_readable($path)) {
        require_once $path;
    }
});

Send2Api\Plugin::boot();
