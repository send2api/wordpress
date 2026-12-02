<?php

declare(strict_types=1);

namespace Send2Api;

use Send2Api\ContactForm7\Integration as ContactForm7;
use Send2Api\GravityForms\Addon;
use Send2Api\GravityForms\Dispatcher;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Each integration loads only when its form plugin is active.
 */
final class Plugin
{
    public static function boot(): void
    {
        add_action('init', [self::class, 'loadTextdomain']);
        add_action('gform_loaded', [self::class, 'loadGravityForms'], 5);
        add_action(Dispatcher::RETRY_HOOK, [Dispatcher::class, 'retry'], 10, 3);
        add_action('plugins_loaded', [self::class, 'loadContactForm7']);
        add_action('plugins_loaded', [self::class, 'registerUpdater'], 20);
        add_action('admin_notices', [self::class, 'noticeIfNoFormPlugin']);
        add_filter('plugin_row_meta', [self::class, 'rowMeta'], 10, 2);
    }

    public static function loadTextdomain(): void
    {
        load_plugin_textdomain('send2api', false, dirname(plugin_basename(SEND2API_FILE)) . '/languages');
    }

    public static function loadGravityForms(): void
    {
        if (!method_exists('GFForms', 'include_feed_addon_framework')) {
            return;
        }

        \GFForms::include_feed_addon_framework();
        \GFAddOn::register(Addon::class);
    }

    public static function loadContactForm7(): void
    {
        if (defined('WPCF7_VERSION')) {
            ContactForm7::boot();
        }
    }

    public static function registerUpdater(): void
    {
        Updater::register(SEND2API_FILE);
    }

    public static function noticeIfNoFormPlugin(): void
    {
        if (!current_user_can('activate_plugins') || class_exists('GFForms') || defined('WPCF7_VERSION')) {
            return;
        }

        echo '<div class="notice notice-warning"><p>' . esc_html__(
            'Send2Api sends entries from Gravity Forms 2.5 or newer, or Contact Form 7. Activate one of them to connect a form.',
            'send2api'
        ) . '</p></div>';
    }

    /**
     * @param array<int, string> $links
     * @return array<int, string>
     */
    public static function rowMeta(array $links, string $file): array
    {
        if ($file !== plugin_basename(SEND2API_FILE)) {
            return $links;
        }

        $guides = [
            'gravity-forms' => __('Gravity Forms guide', 'send2api'),
            'contact-form-7' => __('Contact Form 7 guide', 'send2api'),
        ];
        foreach ($guides as $page => $label) {
            $links[] = '<a href="' . esc_url('https://send2api.com/docs/guides/' . $page) . '" target="_blank" rel="noopener noreferrer">' . esc_html($label) . '</a>';
        }

        return $links;
    }
}
