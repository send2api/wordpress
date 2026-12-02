<?php

declare(strict_types=1);

namespace Send2Api;

if (!defined('ABSPATH')) {
    exit;
}

final class WordPressTransport
{
    /**
     * @param array<string, string> $headers
     * @return array{status: int|null, body: string, headers: array<string, string>, error: string|null}
     */
    public function post(string $url, string $body, array $headers, int $timeout = 8): array
    {
        $response = wp_safe_remote_post($url, [
            'timeout' => $timeout,
            'redirection' => 0,
            'headers' => $headers,
            'body' => $body,
        ]);

        if (is_wp_error($response)) {
            return [
                'status' => null,
                'body' => '',
                'headers' => [],
                'error' => $response->get_error_message(),
            ];
        }

        $code = wp_remote_retrieve_response_code($response);
        $rawHeaders = wp_remote_retrieve_headers($response);
        $flat = [];
        if (is_array($rawHeaders) || $rawHeaders instanceof \Traversable) {
            foreach ($rawHeaders as $name => $value) {
                if (is_array($value)) {
                    $value = reset($value);
                }
                $flat[strtolower((string) $name)] = is_scalar($value) ? (string) $value : '';
            }
        }

        return [
            'status' => is_numeric($code) ? (int) $code : null,
            'body' => (string) wp_remote_retrieve_body($response),
            'headers' => $flat,
            'error' => null,
        ];
    }
}
