<?php

declare(strict_types=1);

if (!defined('SEND2API_VERSION')) {
    define('SEND2API_VERSION', '1.0.0');
}

if (!defined('SEND2API_FILE')) {
    define('SEND2API_FILE', dirname(__DIR__) . '/send2api.php');
}

if (!defined('SEND2API_DIR')) {
    define('SEND2API_DIR', dirname(__DIR__));
}

if (!function_exists('__')) {
    function __($text, $domain = null)
    {
        return $text;
    }
}

if (!function_exists('esc_html__')) {
    function esc_html__($text, $domain = null)
    {
        return $text;
    }
}

if (!function_exists('esc_html')) {
    function esc_html($text)
    {
        return (string) $text;
    }
}

if (!function_exists('esc_url')) {
    function esc_url($url)
    {
        return (string) $url;
    }
}

if (!function_exists('esc_attr')) {
    function esc_attr($text)
    {
        return (string) $text;
    }
}

if (!function_exists('plugin_basename')) {
    function plugin_basename($file)
    {
        return 'send2api/send2api.php';
    }
}

if (!function_exists('add_action')) {
    function add_action(...$args): void
    {
    }
}

if (!function_exists('do_action')) {
    function do_action(...$args): void
    {
    }
}

if (!function_exists('add_filter')) {
    function add_filter($hook, $callback, $priority = 10, $accepted = 1): void
    {
        $GLOBALS['s2a_filters'][$hook][] = $callback;
    }
}

if (!function_exists('apply_filters')) {
    function apply_filters($hook, $value, ...$args)
    {
        foreach ($GLOBALS['s2a_filters'][$hook] ?? [] as $callback) {
            $value = $callback($value, ...$args);
        }

        return $value;
    }
}

if (!function_exists('rgar')) {
    function rgar($array, $prop, $default = null)
    {
        if (is_array($array) && array_key_exists($prop, $array)) {
            return $array[$prop];
        }

        return $default;
    }
}

if (!function_exists('rgars')) {
    function rgars($array, $name, $default = null)
    {
        if (!is_array($array)) {
            return $default;
        }

        foreach (explode('/', (string) $name) as $part) {
            if (!is_array($array) || !array_key_exists($part, $array)) {
                return $default;
            }
            $array = $array[$part];
        }

        return $array;
    }
}

if (!function_exists('wp_parse_url')) {
    function wp_parse_url($url, $component = -1)
    {
        return parse_url((string) $url, $component);
    }
}

if (!function_exists('wp_doing_cron')) {
    function wp_doing_cron()
    {
        return false;
    }
}

if (!function_exists('is_wp_error')) {
    function is_wp_error($value): bool
    {
        return $value instanceof WP_Error;
    }
}

if (!function_exists('wp_remote_retrieve_response_code')) {
    function wp_remote_retrieve_response_code($response)
    {
        if (is_array($response) && array_key_exists('code', $response)) {
            return $response['code'];
        }

        return $response['response']['code'] ?? null;
    }
}

if (!function_exists('wp_remote_retrieve_body')) {
    function wp_remote_retrieve_body($response)
    {
        return is_array($response) ? (string) ($response['body'] ?? '') : '';
    }
}

if (!function_exists('wp_remote_retrieve_headers')) {
    function wp_remote_retrieve_headers($response)
    {
        return is_array($response) ? ($response['headers'] ?? []) : [];
    }
}

if (!function_exists('wp_remote_get')) {
    function wp_remote_get($url, $args = [])
    {
        $GLOBALS['s2a_gets'][] = $url;
        $handler = $GLOBALS['s2a_remote_get'] ?? null;

        return is_callable($handler) ? $handler($url) : ['code' => 404, 'body' => '', 'headers' => []];
    }
}

if (!function_exists('wp_safe_remote_post')) {
    function wp_safe_remote_post($url, $args = [])
    {
        $GLOBALS['s2a_posts'][] = [
            'url' => $url,
            'headers' => $args['headers'] ?? [],
            'body' => $args['body'] ?? '',
        ];

        return $GLOBALS['s2a_http'] ?? ['code' => 200, 'body' => '{"event_id":"evt_ok"}', 'headers' => []];
    }
}

if (!function_exists('get_transient')) {
    function get_transient($key)
    {
        return $GLOBALS['s2a_transients'][$key] ?? false;
    }
}

if (!function_exists('set_transient')) {
    function set_transient($key, $value, $ttl)
    {
        $GLOBALS['s2a_transients'][$key] = $value;

        return true;
    }
}

if (!function_exists('delete_transient')) {
    function delete_transient($key)
    {
        unset($GLOBALS['s2a_transients'][$key]);

        return true;
    }
}

if (!function_exists('gform_get_meta')) {
    function gform_get_meta($entryId, $key)
    {
        return $GLOBALS['s2a_meta'][$entryId][$key] ?? [];
    }
}

if (!function_exists('gform_update_meta')) {
    function gform_update_meta($entryId, $key, $value): void
    {
        $GLOBALS['s2a_meta'][$entryId][$key] = $value;
    }
}

if (!function_exists('wp_schedule_single_event')) {
    function wp_schedule_single_event($timestamp, $hook, $args = [])
    {
        $GLOBALS['s2a_scheduled'][] = [$hook, $args, $timestamp];

        return true;
    }
}

if (!function_exists('wp_clear_scheduled_hook')) {
    function wp_clear_scheduled_hook($hook, $args = []): void
    {
    }
}

if (!function_exists('wp_json_encode')) {
    function wp_json_encode($data, $options = 0, $depth = 512)
    {
        $json = json_encode($data, $options | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE, $depth);

        return $json === false ? false : $json;
    }
}

if (!function_exists('human_time_diff')) {
    function human_time_diff($from, $to)
    {
        return '5 minutes';
    }
}

if (!class_exists('WP_Error')) {
    class WP_Error
    {
        public function __construct(public string $code = '', public string $message = '')
        {
        }

        public function get_error_message(): string
        {
            return $this->message;
        }
    }
}

if (!class_exists('GFAPI')) {
    class GFAPI
    {
        public static function add_note($entryId, $userId, $name, $note, $type = ''): void
        {
            $GLOBALS['s2a_notes'][] = $note;
        }

        public static function get_entry($id)
        {
            return $GLOBALS['s2a_entry'] ?? [];
        }

        public static function get_form($id)
        {
            return $GLOBALS['s2a_form'] ?? false;
        }
    }
}

if (!class_exists('GFCommon')) {
    class GFCommon
    {
        public static function openssl_encrypt($text, $encryption_key = null, $cipher_name = 'aes-256-ctr', $mac_key = null)
        {
            $nonce = openssl_random_pseudo_bytes(16);
            $ciphertext = openssl_encrypt((string) $text, $cipher_name, self::key(), OPENSSL_RAW_DATA, $nonce);
            if (!is_string($ciphertext) || $ciphertext === '') {
                return false;
            }
            $mac = hash_hmac('sha512', $nonce . $ciphertext, self::mac(), true);

            return base64_encode($mac . $nonce . $ciphertext);
        }

        public static function openssl_decrypt($text, $encryption_key = null, $cipher_name = 'aes-256-ctr', $mac_key = null)
        {
            if (!empty($GLOBALS['s2a_fail_decrypt'])) {
                return false;
            }

            $decoded = base64_decode((string) $text, true);
            if (!is_string($decoded) || strlen($decoded) < 81) {
                return false;
            }
            $mac = substr($decoded, 0, 64);
            $nonce = substr($decoded, 64, 16);
            $ciphertext = substr($decoded, 80);
            $check = hash_hmac('sha512', $nonce . $ciphertext, self::mac(), true);
            if (!hash_equals($check, $mac)) {
                return false;
            }
            $plain = openssl_decrypt($ciphertext, $cipher_name, self::key(), OPENSSL_RAW_DATA, $nonce);

            return is_string($plain) && $plain !== '' ? $plain : false;
        }

        private static function key(): string
        {
            return 'gravityforms_encryption_key|' . 'test-salt';
        }

        private static function mac(): string
        {
            return 'gravityforms_encryption_mac|' . 'test-salt';
        }
    }
}

if (!class_exists('GFFeedAddOn')) {
    class GFFeedAddOn
    {
        public function __construct()
        {
        }

        public function get_feed($id)
        {
            return $GLOBALS['s2a_feeds'][$id] ?? false;
        }

        public function save_feed_settings($feed_id, $form_id, $settings)
        {
            $feed = $GLOBALS['s2a_feeds'][$feed_id] ?? ['id' => $feed_id, 'is_active' => 1, 'meta' => []];
            $feed['meta'] = $settings;
            $GLOBALS['s2a_feeds'][$feed_id] = $feed;

            return $settings;
        }

        public function log_debug($message): void
        {
            $GLOBALS['s2a_logs'][] = $message;
        }

        public function log_error($message): void
        {
            $GLOBALS['s2a_logs'][] = $message;
        }

        public function get_field_value($form, $entry, $selector)
        {
            return (string) ($entry[$selector] ?? '');
        }

        public function get_current_feed()
        {
            return $GLOBALS['s2a_current_feed'] ?? false;
        }

        public function get_setting($name, $default = '')
        {
            return $GLOBALS['s2a_settings'][$name] ?? $default;
        }
    }
}
