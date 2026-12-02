<?php

declare(strict_types=1);

namespace Send2Api;

if (!defined('ABSPATH')) {
    exit;
}

final class WebhookUrl
{
    public const DEFAULT_HOST = 'hooks.send2api.com';

    /**
     * @param array<int, string> $hosts
     */
    public static function isValid(string $url, array $hosts): bool
    {
        $parts = self::parts($url);
        if ($parts === null) {
            return false;
        }

        return in_array($parts['host'], self::normalizeHosts($hosts), true);
    }

    /**
     * @param array<int, string> $hosts
     */
    public static function canonical(string $url, array $hosts): ?string
    {
        $parts = self::parts($url);
        if ($parts === null || !in_array($parts['host'], self::normalizeHosts($hosts), true)) {
            return null;
        }

        return 'https://' . $parts['host'] . $parts['path'];
    }

    /**
     * @return array<int, string>
     */
    public static function allowedHosts(): array
    {
        $hosts = [self::DEFAULT_HOST];
        if (!function_exists('apply_filters')) {
            return $hosts;
        }

        $filtered = apply_filters('send2api_webhook_hosts', $hosts);
        $clean = self::normalizeHosts(is_array($filtered) ? $filtered : []);

        return $clean === [] ? $hosts : $clean;
    }

    private static function parts(string $url): ?array
    {
        $url = trim($url);
        if ($url === '' || preg_match('/\s/', $url) === 1) {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'https') {
            return null;
        }

        if (!empty($parts['user']) || !empty($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        if (!empty($parts['query']) || !empty($parts['fragment'])) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');
        if ($host === '' || preg_match('#^/h/[A-Za-z0-9_-]{8,64}/?$#', $path) !== 1) {
            return null;
        }

        return [
            'host' => $host,
            'path' => rtrim($path, '/'),
        ];
    }

    private static function normalizeHosts(array $hosts): array
    {
        $clean = [];
        foreach ($hosts as $host) {
            if (!is_string($host)) {
                continue;
            }
            $host = strtolower(trim($host));
            if ($host === '' || str_contains($host, '/') || str_contains($host, ':')) {
                continue;
            }
            $clean[] = $host;
        }

        return array_values(array_unique($clean));
    }
}
