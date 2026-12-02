<?php

declare(strict_types=1);

namespace Send2Api\Tests;

use PHPUnit\Framework\TestCase;
use Send2Api\WebhookUrl;

final class WebhookUrlTest extends TestCase
{
    private const HOSTS = ['hooks.send2api.com'];

    public function test_accepts_a_production_ingest_url(): void
    {
        $url = 'https://hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE';

        $this->assertTrue(WebhookUrl::isValid($url, self::HOSTS));
        $this->assertSame($url, WebhookUrl::canonical($url, self::HOSTS));
    }

    public function test_canonical_trims_whitespace_and_a_trailing_slash(): void
    {
        $this->assertSame(
            'https://hooks.send2api.com/h/AbCdEf12',
            WebhookUrl::canonical("  HTTPS://HOOKS.SEND2API.COM/h/AbCdEf12/ \n", self::HOSTS)
        );
    }

    public function test_rejects_urls_that_are_not_send2api_webhooks(): void
    {
        $rejected = [
            'http://hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE',
            'https://example.com/h/oxlnCOkqowMonJRtsN7417eE',
            'https://hooks.send2api.com.evil.com/h/oxlnCOkqowMonJRtsN7417eE',
            'https://user:pass@hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE',
            'https://hooks.send2api.com:443/h/oxlnCOkqowMonJRtsN7417eE',
            'https://hooks.send2api.com/h/short',
            'https://hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE/extra',
            'https://hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE?x=1',
            'https://hooks.send2api.com/webhooks/oxlnCOkqowMonJRtsN7417eE',
            'https://api.example.com/v1/contacts',
        ];

        foreach ($rejected as $url) {
            $this->assertNull(WebhookUrl::canonical($url, self::HOSTS), $url);
        }
    }

    public function test_an_extra_staging_host_is_exact(): void
    {
        $hosts = ['hooks.send2api.com', 'hooks.example.test'];

        $this->assertNotNull(WebhookUrl::canonical('https://hooks.example.test/h/oxlnCOkqowMonJRtsN7417eE', $hosts));
        $this->assertNull(WebhookUrl::canonical('https://hooks.example.test/h/oxlnCOkqowMonJRtsN7417eE', self::HOSTS));
    }

    public function test_default_host_is_only_the_production_ingest_host(): void
    {
        $this->assertSame(['hooks.send2api.com'], WebhookUrl::allowedHosts());
    }
}
