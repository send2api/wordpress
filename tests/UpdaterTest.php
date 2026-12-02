<?php

declare(strict_types=1);

namespace Send2Api\Tests;

use PHPUnit\Framework\TestCase;
use Send2Api\Updater;
use YahnisElsts\PluginUpdateChecker\v5p7\Vcs\Api;
use YahnisElsts\PluginUpdateChecker\v5p7\Vcs\GitHubApi;

final class UpdaterTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['s2a_filters'] = [];
        $GLOBALS['s2a_gets'] = [];
        $GLOBALS['s2a_release_assets'] = [];
    }

    public function test_register_keeps_updates_on_the_release_asset(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__) . '/includes/Updater.php');

        $this->assertStringContainsString(
            "add_filter(self::STRATEGY_FILTER, [self::class, 'releaseAssetsOnly'])",
            $source
        );
    }

    public function test_only_the_release_strategy_is_kept(): void
    {
        $kept = Updater::releaseAssetsOnly([
            Api::STRATEGY_LATEST_RELEASE => 'release',
            Api::STRATEGY_LATEST_TAG => 'tag',
            Api::STRATEGY_BRANCH => 'branch',
        ]);

        $this->assertSame([Api::STRATEGY_LATEST_RELEASE => 'release'], $kept);
        $this->assertSame([], Updater::releaseAssetsOnly([Api::STRATEGY_LATEST_TAG => 'tag']));
    }

    public function test_a_release_without_the_plugin_zip_is_not_an_update(): void
    {
        $reference = $this->chooseReference();

        $this->assertNull($reference);
        $urls = implode("\n", $GLOBALS['s2a_gets']);
        $this->assertStringContainsString('/releases/latest', $urls);
        $this->assertStringNotContainsString('/tags', $urls);
        $this->assertStringNotContainsString('/zipball/', $urls);
    }

    public function test_a_release_asset_is_the_download(): void
    {
        $GLOBALS['s2a_release_assets'] = [[
            'name' => 'send2api.zip',
            'browser_download_url' => 'https://github.com/send2api/wordpress/releases/download/v1.0.0/send2api.zip',
            'url' => 'https://api.github.com/repos/send2api/wordpress/releases/assets/9',
            'download_count' => 1,
        ]];

        $reference = $this->chooseReference();

        $this->assertNotNull($reference);
        $this->assertSame(
            'https://github.com/send2api/wordpress/releases/download/v1.0.0/send2api.zip',
            $reference->downloadUrl
        );
    }

    private function chooseReference(): mixed
    {
        $GLOBALS['s2a_remote_get'] = static function (string $url): array {
            if (!str_contains($url, '/releases/latest')) {
                return ['code' => 404, 'body' => ''];
            }

            return ['code' => 200, 'body' => json_encode([
                'tag_name' => 'v2.0.0',
                'draft' => false,
                'prerelease' => false,
                'created_at' => '2026-11-01T00:00:00Z',
                'zipball_url' => 'https://api.github.com/repos/send2api/wordpress/zipball/v2.0.0',
                'body' => '',
                'assets' => $GLOBALS['s2a_release_assets'],
            ])];
        };

        $api = new GitHubApi('https://github.com/send2api/wordpress/');
        $api->enableReleaseAssets('#^send2api\\.zip$#', Api::REQUIRE_RELEASE_ASSETS);
        $api->setStrategyFilterName(Updater::STRATEGY_FILTER);
        add_filter(Updater::STRATEGY_FILTER, [Updater::class, 'releaseAssetsOnly']);

        return $api->chooseReference('master');
    }
}
