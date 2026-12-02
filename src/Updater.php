<?php

declare(strict_types=1);

namespace Send2Api;

use Throwable;
use YahnisElsts\PluginUpdateChecker\v5\PucFactory;
use YahnisElsts\PluginUpdateChecker\v5p7\Vcs\Api;

/**
 * WordPress offers updates from send2api.zip on the latest GitHub release.
 */
final class Updater
{
    public const DEFAULT_REPOSITORY = 'https://github.com/send2api/wordpress/';

    public const STRATEGY_FILTER = 'puc_vcs_update_detection_strategies-send2api';

    public static function register(string $pluginFile): void
    {
        $repository = self::repository();
        if ($repository === '') {
            return;
        }

        try {
            $checker = PucFactory::buildUpdateChecker($repository, $pluginFile, 'send2api');
        } catch (Throwable) {
            return;
        }

        $checker->getVcsApi()->enableReleaseAssets('#^send2api\.zip$#', Api::REQUIRE_RELEASE_ASSETS);
        add_filter(self::STRATEGY_FILTER, self::releaseAssetsOnly(...));

        $token = self::token();
        if ($token !== '') {
            $checker->setAuthentication($token);
        }
    }

    /**
     * @param  array<string, mixed>  $strategies
     * @return array<string, mixed>
     */
    public static function releaseAssetsOnly(array $strategies): array
    {
        return array_intersect_key($strategies, [Api::STRATEGY_LATEST_RELEASE => true]);
    }

    public static function repository(): string
    {
        $url = defined('SEND2API_GITHUB_REPOSITORY') && is_string(SEND2API_GITHUB_REPOSITORY) && SEND2API_GITHUB_REPOSITORY !== ''
            ? SEND2API_GITHUB_REPOSITORY
            : self::DEFAULT_REPOSITORY;

        $filtered = apply_filters('send2api_github_repository', $url);
        if (is_string($filtered) && $filtered !== '') {
            $url = $filtered;
        }

        return preg_match('#^https://github\.com/[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+/?$#', $url) === 1 ? $url : '';
    }

    private static function token(): string
    {
        $token = defined('SEND2API_GITHUB_TOKEN') && is_string(SEND2API_GITHUB_TOKEN) ? SEND2API_GITHUB_TOKEN : '';
        $token = apply_filters('send2api_github_token', $token);

        return is_string($token) ? trim($token) : '';
    }
}
