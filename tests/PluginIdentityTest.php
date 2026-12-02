<?php

declare(strict_types=1);

namespace Send2Api\Tests;

use PHPUnit\Framework\TestCase;
use Send2Api\Updater;

final class PluginIdentityTest extends TestCase
{
    public function test_plugin_header_is_send2api_and_not_a_wordpress_org_package(): void
    {
        $header = (string) file_get_contents(dirname(__DIR__).'/send2api.php');

        preg_match_all('/^ \\* ([A-Za-z ]+):\\s+(.+)$/m', $header, $matches);
        $fields = array_combine($matches[1], $matches[2]);

        $this->assertSame('Send2Api', $fields['Plugin Name']);
        $this->assertSame('https://send2api.com', $fields['Plugin URI']);
        $this->assertSame('8.1', $fields['Requires PHP']);
        $this->assertSame('send2api', $fields['Text Domain']);
        $this->assertStringNotContainsString('Send to API', $header);
        $this->assertStringNotContainsString('wordpress.org', strtolower($header));
        $this->assertDoesNotMatchRegularExpression('/License:\\s*Commercial/i', $header);
    }

    public function test_php_sources_do_not_reuse_the_paid_plugin_identity(): void
    {
        $files = array_merge(
            glob(dirname(__DIR__).'/*.php') ?: [],
            glob(dirname(__DIR__).'/src/*.php') ?: [],
            glob(dirname(__DIR__).'/src/*/*.php') ?: []
        );

        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $contents = (string) file_get_contents($file);
            $this->assertStringNotContainsString('gf-send-to-api', $contents, $file);
            $this->assertStringNotContainsString('GFSendToApi', $contents, $file);
            $this->assertStringNotContainsString('vanrossum.dev/api', $contents, $file);
        }
    }

    public function test_updates_point_at_a_jeffreyvr_github_repository(): void
    {
        $this->assertSame(
            'https://github.com/send2api/wordpress/',
            Updater::DEFAULT_REPOSITORY
        );
        $this->assertSame(Updater::DEFAULT_REPOSITORY, Updater::repository());
    }
}
