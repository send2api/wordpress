<?php

declare(strict_types=1);

namespace Send2Api;

use YahnisElsts\PluginUpdateChecker\v5p7\Vcs\Api;

if (!defined('ABSPATH')) {
    exit;
}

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

        $library = SEND2API_DIR . '/vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php';
        if (!class_exists(\YahnisElsts\PluginUpdateChecker\v5\PucFactory::class) && is_readable($library)) {
            require_once $library;
        }
        if (!class_exists(\YahnisElsts\PluginUpdateChecker\v5\PucFactory::class)) {
            return;
        }

        try {
            $checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
                $repository,
                $pluginFile,
                'send2api'
            );
        } catch (\Throwable $exception) {
            return;
        }

        $api = method_exists($checker, 'getVcsApi') ? $checker->getVcsApi() : null;
        if (is_object($api) && method_exists($api, 'enableReleaseAssets')) {
            $api->enableReleaseAssets('#^send2api\\.zip$#', Api::REQUIRE_RELEASE_ASSETS);
        }
        if (function_exists('add_filter')) {
            add_filter(self::STRATEGY_FILTER, [self::class, 'releaseAssetsOnly']);
        }

        $token = self::token();
        if ($token !== '' && method_exists($checker, 'setAuthentication')) {
            $checker->setAuthentication($token);
        }
    }

    /**
     * @param array<string, mixed> $strategies
     * @return array<string, mixed>
     */
    public static function releaseAssetsOnly(array $strategies): array
    {
        if (!isset($strategies[Api::STRATEGY_LATEST_RELEASE])) {
            return [];
        }

        return [
            Api::STRATEGY_LATEST_RELEASE => $strategies[Api::STRATEGY_LATEST_RELEASE],
        ];
    }

    public static function repository(): string
    {
        $url = self::DEFAULT_REPOSITORY;
        if (defined('SEND2API_GITHUB_REPOSITORY') && is_string(SEND2API_GITHUB_REPOSITORY) && SEND2API_GITHUB_REPOSITORY !== '') {
            $url = SEND2API_GITHUB_REPOSITORY;
        }
        if (function_exists('apply_filters')) {
            $filtered = apply_filters('send2api_github_repository', $url);
            if (is_string($filtered) && $filtered !== '') {
                $url = $filtered;
            }
        }

        return preg_match('#^https://github\.com/[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+/?$#', $url) === 1 ? $url : '';
    }

    private static function token(): string
    {
        $token = '';
        if (defined('SEND2API_GITHUB_TOKEN') && is_string(SEND2API_GITHUB_TOKEN)) {
            $token = SEND2API_GITHUB_TOKEN;
        }
        if (function_exists('apply_filters')) {
            $filtered = apply_filters('send2api_github_token', $token);
            if (is_string($filtered)) {
                $token = $filtered;
            }
        }

        return trim($token);
    }
}
