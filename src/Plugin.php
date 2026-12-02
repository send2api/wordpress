<?php

declare(strict_types=1);

namespace Send2Api;

use GFAddOn;
use GFForms;
use Send2Api\ContactForm7\Integration as ContactForm7;
use Send2Api\GravityForms\Addon;
use Send2Api\GravityForms\Dispatcher;

/**
 * Each integration loads only when its form plugin is active.
 */
final class Plugin
{
    private static ?self $instance = null;

    public static function instance(): self
    {
        return self::$instance ??= new self;
    }

    private function __construct()
    {
        add_action('init', $this->loadTextdomain(...));
        add_action('gform_loaded', $this->loadGravityForms(...), 5);
        add_action(Dispatcher::RETRY_HOOK, Dispatcher::retry(...), 10, 3);
        add_action('plugins_loaded', $this->loadContactForm7(...));
        add_action('plugins_loaded', fn () => Updater::register(SEND2API_FILE), 20);
        add_action('admin_notices', $this->noticeIfNoFormPlugin(...));
        add_filter('plugin_row_meta', $this->rowMeta(...), 10, 2);
    }

    private function loadTextdomain(): void
    {
        load_plugin_textdomain('send2api', false, dirname(plugin_basename(SEND2API_FILE)).'/languages');
    }

    private function loadGravityForms(): void
    {
        GFForms::include_feed_addon_framework();
        GFAddOn::register(Addon::class);
    }

    private function loadContactForm7(): void
    {
        if (defined('WPCF7_VERSION')) {
            ContactForm7::boot();
        }
    }

    private function noticeIfNoFormPlugin(): void
    {
        if (! current_user_can('activate_plugins') || class_exists(GFForms::class) || defined('WPCF7_VERSION')) {
            return;
        }

        printf(
            '<div class="notice notice-warning"><p>%s</p></div>',
            esc_html__('Send2Api sends entries from Gravity Forms 2.5 or newer, or Contact Form 7. Activate one of them to connect a form.', 'send2api')
        );
    }

    /**
     * @param  array<int, string>  $links
     * @return array<int, string>
     */
    private function rowMeta(array $links, string $file): array
    {
        if ($file !== plugin_basename(SEND2API_FILE)) {
            return $links;
        }

        $guides = [
            'gravity-forms' => __('Gravity Forms guide', 'send2api'),
            'contact-form-7' => __('Contact Form 7 guide', 'send2api'),
        ];

        foreach ($guides as $page => $label) {
            $links[] = sprintf(
                '<a href="%s" target="_blank" rel="noopener noreferrer">%s</a>',
                esc_url("https://send2api.com/docs/guides/{$page}"),
                esc_html($label)
            );
        }

        return $links;
    }
}
