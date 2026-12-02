<?php

declare(strict_types=1);

namespace Send2Api\ContactForm7;

use Send2Api\Body;
use Send2Api\DeliveryResult;
use Send2Api\RequestSignature;
use Send2Api\WebhookUrl;
use Send2Api\WordPressTransport;

if (!defined('ABSPATH')) {
    exit;
}

final class Integration
{
    private const PROPERTY = 'send2api';

    public static function boot(): void
    {
        add_filter('wpcf7_pre_construct_contact_form_properties', [self::class, 'registerProperty'], 10, 1);
        add_filter('wpcf7_editor_panels', [self::class, 'addPanel']);
        add_action('wpcf7_save_contact_form', [self::class, 'save'], 10, 1);
        add_action('wpcf7_before_send_mail', [self::class, 'send'], 10, 3);
    }

    public static function registerProperty(array $properties): array
    {
        return $properties + [self::PROPERTY => ['url' => '', 'secret' => '']];
    }

    public static function addPanel(array $panels): array
    {
        $panels['send2api-panel'] = [
            'title' => 'Send2Api',
            'callback' => [self::class, 'renderPanel'],
        ];

        return $panels;
    }

    public static function renderPanel(\WPCF7_ContactForm $form): void
    {
        $settings = self::settings($form);
        $url = $settings['url'];
        $invalid = $url !== '' && WebhookUrl::canonical($url, WebhookUrl::allowedHosts()) === null;
        ?>
        <h2>Send2Api</h2>
        <fieldset>
            <legend><?php printf(
                /* translators: %s: link to the setup guide */
                esc_html__('Each submission is sent to this webhook, with any uploaded files. See the %s.', 'send2api'),
                '<a href="https://send2api.com/docs/guides/contact-form-7" target="_blank" rel="noopener noreferrer">' . esc_html__('setup guide', 'send2api') . '</a>'
            ); ?></legend>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="send2api-url"><?php esc_html_e('Webhook URL', 'send2api'); ?></label></th>
                    <td>
                        <input type="url" id="send2api-url" name="send2api[url]" class="large-text code" placeholder="https://hooks.send2api.com/h/..." value="<?php echo esc_attr($url); ?>" />
                        <?php if ($invalid) : ?>
                            <p class="description" style="color:#b32d2e"><?php esc_html_e('This is not a Send2Api webhook URL. Copy it from the top of the webhook editor in Send2Api.', 'send2api'); ?></p>
                        <?php else : ?>
                            <p class="description"><?php esc_html_e('Leave empty to stop sending this form.', 'send2api'); ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="send2api-secret"><?php esc_html_e('Secret (optional)', 'send2api'); ?></label></th>
                    <td>
                        <input type="password" id="send2api-secret" name="send2api[secret]" class="large-text code" autocomplete="new-password" value="<?php echo esc_attr($settings['secret']); ?>" />
                        <p class="description"><?php esc_html_e('Only needed when the webhook in Send2Api only accepts requests from WordPress. Paste the secret Send2Api generated.', 'send2api'); ?></p>
                    </td>
                </tr>
            </table>
        </fieldset>
        <?php
    }

    public static function save(\WPCF7_ContactForm $form): void
    {
        if (!isset($_POST['send2api']) || !is_array($_POST['send2api'])) {
            return;
        }

        $input = wp_unslash($_POST['send2api']);
        $form->set_properties([self::PROPERTY => [
            'url' => sanitize_text_field((string) ($input['url'] ?? '')),
            'secret' => sanitize_text_field((string) ($input['secret'] ?? '')),
        ]]);
    }

    public static function send(\WPCF7_ContactForm $form, mixed &$abort, \WPCF7_Submission $submission): void
    {
        $settings = self::settings($form);
        $url = WebhookUrl::canonical($settings['url'], WebhookUrl::allowedHosts());
        if ($abort || $url === null) {
            return;
        }

        $files = [];
        foreach ($submission->uploaded_files() as $name => $paths) {
            foreach ((array) $paths as $path) {
                $type = wp_check_filetype((string) $path)['type'] ?: 'application/octet-stream';
                $files[$name][] = ['path' => (string) $path, 'type' => $type];
            }
        }
        $fields = array_diff_key($submission->get_posted_data(), $files);
        $fields = (array) apply_filters('send2api_cf7_payload', $fields, $form, $submission);

        [$body, $contentType] = Body::build($fields, $files, 'send2api-' . wp_generate_password(24, false));
        $headers = ['Content-Type' => $contentType, 'Accept' => 'application/json'];
        $secret = trim($settings['secret']);
        if ($secret !== '') {
            $timestamp = time();
            $headers['X-Send2Api-Timestamp'] = (string) $timestamp;
            $headers['X-Send2Api-Signature'] = RequestSignature::header($secret, $timestamp, $body);
        }

        $response = (new WordPressTransport())->post($url, $body, $headers, 30);
        $result = DeliveryResult::fromHttp($response['status'], $response['body'], $response['headers'], $response['error'], time());
        if (!$result->accepted) {
            error_log(sprintf('Send2Api: Contact Form 7 form %d was not accepted (HTTP %s): %s', $form->id(), $result->status ?? '-', $result->detail()));
        }
    }

    /**
     * @return array{url: string, secret: string}
     */
    private static function settings(\WPCF7_ContactForm $form): array
    {
        $settings = (array) $form->prop(self::PROPERTY);

        return [
            'url' => (string) ($settings['url'] ?? ''),
            'secret' => (string) ($settings['secret'] ?? ''),
        ];
    }
}
