<?php

declare(strict_types=1);

namespace Send2Api\GravityForms;

use Send2Api\WebhookUrl;

if (!defined('ABSPATH')) {
    exit;
}

class Addon extends \GFFeedAddOn
{
    protected $_version = SEND2API_VERSION;

    protected $_min_gravityforms_version = '2.5';

    protected $_slug = 'send2api';

    protected $_path = 'send2api/send2api.php';

    protected $_full_path = SEND2API_FILE;

    protected $_title = 'Send2Api';

    protected $_short_title = 'Send2Api';

    private static ?Addon $instance = null;

    public function __construct()
    {
        $this->_path = plugin_basename(SEND2API_FILE);
        $this->_full_path = SEND2API_FILE;
        $this->_version = SEND2API_VERSION;
        $this->_title = __('Send2Api', 'send2api');
        $this->_short_title = __('Send2Api', 'send2api');

        parent::__construct();
    }

    public static function get_instance(): Addon
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function init(): void
    {
        parent::init();

        add_action('admin_print_styles', [$this, 'print_menu_icon_css'], 99);

        $this->add_delayed_payment_support([
            'option_label' => esc_html__('Send the entry to Send2Api only after payment is received.', 'send2api'),
        ]);
    }

    public function print_menu_icon_css(): void
    {
        echo '<style id="send2api-gf-menu-icon">.send2api-gf-icon,.send2api-gf-icon path{fill:none!important;stroke:currentColor!important;stroke-width:2px!important;stroke-linejoin:miter!important;stroke-linecap:butt!important}.send2api-gf-icon{width:20px;height:20px;display:block}</style>';
    }

    public function minimum_requirements(): array
    {
        return [
            'php' => [
                'version' => '8.0',
            ],
            'wordpress' => [
                'version' => '6.0',
            ],
        ];
    }

    public function get_menu_icon(): string
    {
        return '<svg class="send2api-gf-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" style="width:20px;height:20px;display:block"><path d="M3.03 3.67 L5.87 11.3 L5.87 12.7 L3.03 20.33 L21.9 12 Z" style="fill:none;stroke:currentColor;stroke-width:2px;stroke-linejoin:miter;stroke-miterlimit:8;stroke-linecap:butt"/><path d="M6.2 12 H19.4" style="fill:none;stroke:currentColor;stroke-width:2px;stroke-linecap:butt"/></svg>';
    }

    public function feed_settings_fields(): array
    {
        return [
            [
                'title' => esc_html__('Send2Api feed', 'send2api'),
                'fields' => [
                    [
                        'name' => 'intro',
                        'type' => 'html',
                        'html' => $this->intro_html(),
                    ],
                    [
                        'name' => 'feedName',
                        'label' => esc_html__('Name', 'send2api'),
                        'type' => 'text',
                        'required' => true,
                        'class' => 'medium',
                        'tooltip' => esc_html__('Shown in the feed list. Send2Api does not see this name.', 'send2api'),
                    ],
                    [
                        'name' => 'webhookUrl',
                        'label' => esc_html__('Webhook URL', 'send2api'),
                        'type' => 'text',
                        'required' => true,
                        'class' => 'large',
                        'tooltip' => esc_html__('Copy this from the top of the webhook in Send2Api. It looks like https://hooks.send2api.com/h/...', 'send2api'),
                        'validation_callback' => [$this, 'validate_webhook_url'],
                    ],
                    [
                        'name' => 'signRequests',
                        'label' => esc_html__('Sign requests', 'send2api'),
                        'type' => 'toggle',
                        'default_value' => '0',
                    ],
                    ...$this->signing_secret_fields(),
                    [
                        'name' => 'bodyType',
                        'label' => esc_html__('What to send', 'send2api'),
                        'type' => 'radio',
                        'default_value' => 'named',
                        'choices' => [
                            [
                                'label' => esc_html__('Named fields. You choose names such as email. In Send2Api, use {{ input.body.email }}.', 'send2api'),
                                'value' => 'named',
                            ],
                            [
                                'label' => esc_html__('Full entry, by field ID. Includes the entry id, date, and source URL. In Send2Api, field 1.3 is read with bracket notation.', 'send2api'),
                                'value' => 'entry',
                            ],
                        ],
                    ],
                    [
                        'name' => 'fieldMap',
                        'label' => esc_html__('Fields', 'send2api'),
                        'type' => 'generic_map',
                        'key_field' => [
                            'title' => esc_html__('Name in Send2Api', 'send2api'),
                            'placeholder' => 'email',
                        ],
                        'value_field' => [
                            'title' => esc_html__('Form field', 'send2api'),
                        ],
                        'tooltip' => esc_html__('Use a name like email or first_name. Send2Api reads it as input.body.email.', 'send2api'),
                        'dependency' => [
                            'field' => 'bodyType',
                            'values' => ['named'],
                        ],
                        'validation_callback' => [$this, 'validate_field_map'],
                    ],
                    [
                        'name' => 'feedCondition',
                        'type' => 'feed_condition',
                        'label' => esc_html__('Condition', 'send2api'),
                        'checkbox_label' => esc_html__('Enable condition', 'send2api'),
                        'instructions' => esc_html__('Send this entry to Send2Api only when the condition matches.', 'send2api'),
                    ],
                ],
            ],
        ];
    }

    public function feed_list_columns(): array
    {
        return [
            'feedName' => esc_html__('Name', 'send2api'),
            'webhookUrl' => esc_html__('Send2Api webhook', 'send2api'),
        ];
    }

    public function get_column_value_webhookUrl(array $feed): string
    {
        $url = (string) rgars($feed, 'meta/webhookUrl');

        return esc_html($url);
    }

    public function validate_webhook_url(object $field, mixed $value): void
    {
        if (!is_string($value) || trim($value) === '') {
            return;
        }

        if (WebhookUrl::canonical($value, WebhookUrl::allowedHosts()) === null) {
            $field->set_error(
                esc_html__('Paste the webhook URL from Send2Api. It looks like https://hooks.send2api.com/h/...', 'send2api')
            );
        }
    }

    public function validate_signing_secret(object $field, mixed $value): void
    {
        if (!$this->setting_enabled('signRequests')) {
            return;
        }

        $posted = is_string($value) ? trim($value) : '';
        $replacing = $this->setting_enabled('replaceSigningSecret');
        $stored = $this->current_stored('signingSecret');
        if ($posted === '' && $stored !== null && !$replacing) {
            return;
        }

        $length = strlen($posted);
        if ($length < 8 || $length > 200 || preg_match('/[[:cntrl:]]/', $posted) === 1) {
            $field->set_error(
                esc_html__('Paste the secret Send2Api generated for this webhook.', 'send2api')
            );
        }
    }

    public function validate_field_map(object $field, mixed $value): void
    {
        if ($this->get_setting('bodyType') !== 'named') {
            return;
        }

        $rows = is_array($value) ? $value : [];
        $seen = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $key = isset($row['key']) ? (string) $row['key'] : '';
            if ($key === 'gf_custom') {
                $key = isset($row['custom_key']) ? (string) $row['custom_key'] : '';
            }
            $key = trim($key);

            $selector = isset($row['value']) ? (string) $row['value'] : '';
            $custom = isset($row['custom_value']) ? trim((string) $row['custom_value']) : '';
            if ($key === '' && ($selector === '' || $selector === 'gf_custom') && $custom === '') {
                continue;
            }

            if (!Payload::isFieldKey($key)) {
                $label = str_replace('%', '%%', $key === ''
                    ? __('(empty)', 'send2api')
                    : $key);
                $field->set_error(
                    sprintf(
                        /* translators: %s: rejected field name */
                        __('%s needs to be a name like email or first_name. Names cannot start with a number or contain a dot.', 'send2api'),
                        $label
                    )
                );

                return;
            }

            if ($selector === '' || ($selector === 'gf_custom' && $custom === '')) {
                $field->set_error(
                    sprintf(
                        /* translators: %s: field name in the Send2Api payload */
                        esc_html__('Choose a form field for %s.', 'send2api'),
                        str_replace('%', '%%', $key)
                    )
                );

                return;
            }

            if (isset($seen[$key])) {
                $field->set_error(
                    sprintf(
                        /* translators: %s: duplicated field name */
                        esc_html__('The name %s is used more than once.', 'send2api'),
                        str_replace('%', '%%', $key)
                    )
                );

                return;
            }

            $seen[$key] = true;
        }

        if ($seen === []) {
            $field->set_error(esc_html__('Add at least one field to send.', 'send2api'));
        }
    }

    public function save_feed_settings($feed_id, $form_id, $settings)
    {
        unset($settings['replaceSigningSecret'], $settings['signingSecretSaved']);

        $posted = isset($settings['signingSecret']) && is_string($settings['signingSecret'])
            ? trim($settings['signingSecret'])
            : '';
        $existing = $this->stored_setting($feed_id, 'signingSecret');
        if ($posted === '') {
            if ($existing !== null) {
                $settings['signingSecret'] = $existing;
            } else {
                unset($settings['signingSecret']);
            }
        } elseif ($existing !== null && strlen($existing) === strlen($posted) && hash_equals($existing, $posted)) {
            $settings['signingSecret'] = $existing;
        } else {
            $encrypted = $this->encrypt_secret($posted);
            $settings['signingSecret'] = $encrypted ?? $posted;
        }

        return parent::save_feed_settings($feed_id, $form_id, $settings);
    }

    public function get_feed($id)
    {
        $feed = parent::get_feed($id);
        if (!is_array($feed)) {
            return $feed;
        }

        if (isset($feed['meta']) && is_array($feed['meta'])) {
            $feed['meta']['signingSecret'] = '';
        }

        return $feed;
    }

    public function stored_feed($id)
    {
        return parent::get_feed($id);
    }

    public function process_feed($feed, $entry, $form): void
    {
        (new Dispatcher($this))->send($feed, $entry, $form, 1);
    }

    public function webhook_target(array $feed): ?string
    {
        return WebhookUrl::canonical((string) rgars($feed, 'meta/webhookUrl'), WebhookUrl::allowedHosts());
    }

    public function requests_are_signed(array $feed): bool
    {
        $value = rgars($feed, 'meta/signRequests');

        return $value === '1' || $value === 1 || $value === true || $value === 'true';
    }

    public function signing_secret(array $feed): ?string
    {
        return $this->readable_secret($feed, 'signingSecret');
    }

    public function mapped_fields(array $feed, array $entry, array $form): array
    {
        $rows = rgars($feed, 'meta/fieldMap');
        if (!is_array($rows)) {
            return [];
        }

        $fields = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $key = isset($row['key']) ? (string) $row['key'] : '';
            if ($key === 'gf_custom') {
                $key = isset($row['custom_key']) ? (string) $row['custom_key'] : '';
            }
            $key = trim($key);
            if ($key === '') {
                continue;
            }

            $selector = isset($row['value']) ? (string) $row['value'] : '';
            if ($selector === 'gf_custom') {
                $custom = isset($row['custom_value']) ? (string) $row['custom_value'] : '';
                $fields[$key] = class_exists('GFCommon')
                    ? \GFCommon::replace_variables($custom, $form, $entry, false, false, false, 'text')
                    : $custom;
                continue;
            }

            if ($selector === '') {
                $fields[$key] = '';
                continue;
            }

            $fields[$key] = $this->get_field_value($form, $entry, $selector);
        }

        return $fields;
    }

    public function filter_payload(array $payload, array $feed, array $entry, array $form): array
    {
        if (!function_exists('apply_filters')) {
            return $payload;
        }

        $filtered = apply_filters('send2api_gf_payload', $payload, $feed, $entry, $form);

        return is_array($filtered) ? $filtered : $payload;
    }

    public function note(int $entryId, string $message): void
    {
        if (!class_exists('GFAPI')) {
            return;
        }

        \GFAPI::add_note($entryId, 0, 'Send2Api', $message, 'send2api');
    }

    public function recall(int $entryId, int $feedId): array
    {
        if (!function_exists('gform_get_meta')) {
            return [];
        }

        $meta = gform_get_meta($entryId, $this->meta_key($feedId));

        return is_array($meta) ? $meta : [];
    }

    public function remember(int $entryId, int $feedId, array $meta): void
    {
        if (!function_exists('gform_update_meta')) {
            return;
        }

        $meta['updated_at'] = gmdate('c');
        gform_update_meta($entryId, $this->meta_key($feedId), $meta);
    }

    private function meta_key(int $feedId): string
    {
        return 'send2api_gf_' . $feedId;
    }

    private function intro_html(): string
    {
        $events = '<a href="' . esc_url('https://send2api.com/docs/events') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Events', 'send2api') . '</a>';
        $guide = '<a href="' . esc_url('https://send2api.com/docs/guides/gravity-forms') . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Setup guide', 'send2api') . '</a>';

        return '<p>' . sprintf(
            /* translators: 1: link to the Send2Api events docs, 2: link to the Gravity Forms guide */
            esc_html__('Paste a Send2Api webhook URL. When the form is submitted, this feed posts the entry there. Send2Api records it under %1$s and runs the steps you published. The official Webhooks Add-On is not required. %2$s.', 'send2api'),
            $events,
            $guide
        ) . '</p>';
    }

    private function encrypt_secret(string $secret): ?string
    {
        if (!class_exists('GFCommon') || !method_exists('GFCommon', 'openssl_encrypt')) {
            return null;
        }

        $encrypted = \GFCommon::openssl_encrypt($secret);
        if (!is_string($encrypted) || $encrypted === '' || $encrypted === $secret) {
            return null;
        }

        return 's2a1:' . $encrypted;
    }

    private function signing_secret_fields(): array
    {
        $whenSigned = [
            'live' => true,
            'fields' => [
                [
                    'field' => 'signRequests',
                    'values' => ['1', 1, true, 'true'],
                ],
            ],
        ];
        $help = esc_html__('In Send2Api, open your webhook, set Only accept requests from to WordPress (Send2Api plugin) and click Generate a secret. Paste it here.', 'send2api');
        $plain = $this->saved_signing_secret_plain();
        if ($plain === null && $this->current_stored('signingSecret') === null) {
            return [[
                'name' => 'signingSecret',
                'label' => esc_html__('Secret from Send2Api', 'send2api'),
                'type' => 'text',
                'class' => 'large',
                'description' => $help,
                'dependency' => $whenSigned,
                'validation_callback' => [$this, 'validate_signing_secret'],
            ]];
        }

        $fields = [];
        if (is_string($plain)) {
            $fields[] = [
                'name' => 'signingSecretSaved',
                'type' => 'html',
                'html' => '<p>' . esc_html__('Secret from Send2Api', 'send2api') . ' <code>' . esc_html($this->mask_secret($plain)) . '</code></p><p class="description">' . $help . '</p>',
                'dependency' => $whenSigned,
            ];
            $fields[] = [
                'name' => 'replaceSigningSecret',
                'label' => esc_html__('Replace secret', 'send2api'),
                'type' => 'checkbox',
                'choices' => [
                    [
                        'name' => 'replaceSigningSecret',
                        'label' => esc_html__('Paste a new secret', 'send2api'),
                    ],
                ],
                'dependency' => $whenSigned,
            ];
        } else {
            $fields[] = [
                'name' => 'signingSecretSaved',
                'type' => 'html',
                'html' => '<p class="description">' . esc_html__('The saved secret could not be read. Paste it again.', 'send2api') . '</p>',
                'dependency' => $whenSigned,
            ];
        }

        $inputDependency = $whenSigned;
        if (is_string($plain)) {
            $inputDependency['fields'][] = [
                'field' => 'replaceSigningSecret',
                'values' => ['1', 1, true, 'true'],
            ];
        }
        $fields[] = [
            'name' => 'signingSecret',
            'label' => esc_html__('Secret from Send2Api', 'send2api'),
            'type' => 'text',
            'class' => 'large',
            'description' => $help,
            'dependency' => $inputDependency,
            'validation_callback' => [$this, 'validate_signing_secret'],
        ];

        return $fields;
    }

    private function saved_signing_secret_plain(): ?string
    {
        $stored = $this->current_stored('signingSecret');
        if ($stored === null) {
            return null;
        }

        return $this->decrypt_secret($stored);
    }

    private function mask_secret(string $secret): string
    {
        $secret = trim($secret);
        if (str_starts_with($secret, 'whsec_')) {
            return 'whsec_' . str_repeat('•', 8);
        }

        return str_repeat('•', 12);
    }

    private function current_stored(string $key): ?string
    {
        if (!method_exists($this, 'get_current_feed')) {
            return null;
        }

        $feed = $this->get_current_feed();
        if (!is_array($feed) || !isset($feed['meta']) || !is_array($feed['meta'])) {
            return null;
        }

        $value = $feed['meta'][$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }

    private function setting_enabled(string $name): bool
    {
        if (!method_exists($this, 'get_setting')) {
            return false;
        }

        $value = $this->get_setting($name);

        return $value === '1' || $value === 1 || $value === true || $value === 'true';
    }

    private function readable_secret(array $feed, string $key): ?string
    {
        $stored = rgars($feed, 'meta/' . $key);
        if (!is_string($stored) || $stored === '') {
            return '';
        }

        $plain = $this->decrypt_secret($stored);

        return is_string($plain) ? trim($plain) : null;
    }

    private function stored_setting($feedId, string $key): ?string
    {
        $feed = parent::get_feed($feedId);
        if (!is_array($feed) || empty($feed['meta'][$key]) || !is_string($feed['meta'][$key])) {
            return null;
        }

        return $feed['meta'][$key];
    }

    private function decrypt_secret(string $stored): ?string
    {
        if (!str_starts_with($stored, 's2a1:')) {
            return $stored;
        }

        $payload = substr($stored, 5);
        if ($payload === '' || !class_exists('GFCommon') || !method_exists('GFCommon', 'openssl_decrypt')) {
            return null;
        }

        $plain = \GFCommon::openssl_decrypt($payload);
        if (!is_string($plain) || $plain === '') {
            return null;
        }

        return $plain;
    }
}
