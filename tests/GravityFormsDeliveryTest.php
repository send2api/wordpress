<?php

declare(strict_types=1);

namespace Send2Api\Tests;

use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Send2Api\GravityForms\Addon;
use Send2Api\GravityForms\Dispatcher;
use Send2Api\RequestSignature;

final class DeliveryGuardsTest extends TestCase
{
    private const SECRET = 'whsec_test123';

    private const SIGNATURE_NOTE = 'Send2Api rejected the entry because the signature didn\'t match. Check that the secret in this feed is the one Send2Api generated for this webhook.';

    protected function setUp(): void
    {
        $GLOBALS['s2a_feeds'] = [];
        $GLOBALS['s2a_posts'] = [];
        $GLOBALS['s2a_notes'] = [];
        $GLOBALS['s2a_meta'] = [];
        $GLOBALS['s2a_logs'] = [];
        $GLOBALS['s2a_scheduled'] = [];
        $GLOBALS['s2a_transients'] = [];
        $GLOBALS['s2a_fail_decrypt'] = false;
        $GLOBALS['s2a_http'] = ['code' => 200, 'body' => '{"event_id":"evt_ok"}', 'headers' => []];
        $GLOBALS['s2a_entry'] = ['id' => 42, 'form_id' => 3, '3' => 'ada@example.com'];
        $GLOBALS['s2a_form'] = ['id' => 3];
        $GLOBALS['s2a_current_feed'] = false;
        $GLOBALS['s2a_settings'] = [];

        $instance = new ReflectionProperty(Addon::class, 'instance');
        $instance->setAccessible(true);
        $instance->setValue(null, null);
    }

    public function test_a_secret_that_cannot_be_decrypted_is_not_sent(): void
    {
        $addon = $this->saveSignedFeed();
        $stored = $GLOBALS['s2a_feeds'][7]['meta']['signingSecret'];
        $GLOBALS['s2a_fail_decrypt'] = true;
        $GLOBALS['s2a_posts'] = [];

        $addon->process_feed($GLOBALS['s2a_feeds'][7], $GLOBALS['s2a_entry'], $GLOBALS['s2a_form']);

        $this->assertSame([], $GLOBALS['s2a_posts']);
        $this->assertSame('failed', $GLOBALS['s2a_meta'][42]['send2api_gf_7']['status']);
        $this->assertStringNotContainsString(self::SECRET, $GLOBALS['s2a_notes'][0]);
        $this->assertStringNotContainsString('s2a1:', $GLOBALS['s2a_notes'][0]);
        $this->assertStringNotContainsString('s2a1:', $GLOBALS['s2a_logs'][0]);
        $this->assertSame($stored, $GLOBALS['s2a_feeds'][7]['meta']['signingSecret']);
    }

    public function test_saving_the_feed_keeps_a_secret_that_cannot_be_decrypted(): void
    {
        $addon = $this->saveSignedFeed();
        $stored = $GLOBALS['s2a_feeds'][7]['meta']['signingSecret'];
        $GLOBALS['s2a_fail_decrypt'] = true;

        $shown = $addon->get_feed(7);
        $addon->save_feed_settings(7, 3, $shown['meta']);

        $this->assertSame('', $shown['meta']['signingSecret']);
        $this->assertArrayNotHasKey('webhookSecret', $shown['meta']);
        $this->assertSame($stored, $GLOBALS['s2a_feeds'][7]['meta']['signingSecret']);

        $GLOBALS['s2a_fail_decrypt'] = false;
        $this->assertSame(self::SECRET, $addon->signing_secret($GLOBALS['s2a_feeds'][7]));
    }

    public function test_a_signed_request_uses_the_body_that_was_just_signed(): void
    {
        $addon = $this->saveSignedFeed();
        $shown = $addon->get_feed(7);
        $this->assertSame('', $shown['meta']['signingSecret']);
        $this->assertStringNotContainsString(self::SECRET, json_encode($shown));

        $addon->process_feed($GLOBALS['s2a_feeds'][7], $GLOBALS['s2a_entry'], $GLOBALS['s2a_form']);

        $post = $GLOBALS['s2a_posts'][0];
        $this->assertSame('https://hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE', $post['url']);
        $this->assertSame('{"email":"ada@example.com"}', $post['body']);
        $this->assertSame('application/json', $post['headers']['Content-Type']);
        $this->assertArrayNotHasKey('X-Webhook-Secret', $post['headers']);
        $this->assertSame(
            RequestSignature::header(self::SECRET, (int) $post['headers']['X-Send2Api-Timestamp'], $post['body']),
            $post['headers']['X-Send2Api-Signature']
        );
        $this->assertSame('sent', $GLOBALS['s2a_meta'][42]['send2api_gf_7']['status']);
    }

    public function test_a_saved_secret_is_masked_until_it_is_replaced(): void
    {
        $addon = $this->saveSignedFeed();
        $stored = $GLOBALS['s2a_feeds'][7]['meta']['signingSecret'];
        $GLOBALS['s2a_current_feed'] = $GLOBALS['s2a_feeds'][7];

        $fields = $addon->feed_settings_fields()[0]['fields'];
        $saved = $this->fieldNamed($fields, 'signingSecretSaved');
        $this->assertStringContainsString('whsec_••••••••', $saved['html']);
        $this->assertStringNotContainsString(self::SECRET, $saved['html']);
        $this->assertStringContainsString('Generate a secret', $saved['html']);
        $this->assertNotNull($this->fieldNamed($fields, 'replaceSigningSecret'));
        $this->assertNull($this->fieldNamed($fields, 'webhookSecret'));

        $addon->save_feed_settings(7, 3, [
            'webhookUrl' => 'https://hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE',
            'signRequests' => '1',
            'signingSecret' => '  whsec_replaced123  ',
            'replaceSigningSecret' => '1',
            'bodyType' => 'named',
            'fieldMap' => [
                ['key' => 'email', 'value' => '3'],
            ],
        ]);

        $this->assertNotSame($stored, $GLOBALS['s2a_feeds'][7]['meta']['signingSecret']);
        $this->assertSame('whsec_replaced123', $addon->signing_secret($GLOBALS['s2a_feeds'][7]));
        $this->assertArrayNotHasKey('replaceSigningSecret', $GLOBALS['s2a_feeds'][7]['meta']);
    }

    public function test_the_secret_field_says_where_to_get_it(): void
    {
        $fields = Addon::get_instance()->feed_settings_fields()[0]['fields'];

        $secret = $this->fieldNamed($fields, 'signingSecret');
        $this->assertSame(
            'In Send2Api, open your webhook, set Only accept requests from to WordPress (Send2Api plugin) and click Generate a secret. Paste it here.',
            $secret['description']
        );
    }

    public function test_a_rejected_signature_is_explained_without_the_secret(): void
    {
        $addon = $this->saveSignedFeed();
        $GLOBALS['s2a_http'] = ['code' => 401, 'body' => '{"error":"signature mismatch ' . self::SECRET . '"}', 'headers' => []];

        $addon->process_feed($GLOBALS['s2a_feeds'][7], $GLOBALS['s2a_entry'], $GLOBALS['s2a_form']);

        $this->assertSame(self::SIGNATURE_NOTE, $GLOBALS['s2a_notes'][0]);
        $this->assertSame(self::SIGNATURE_NOTE, $GLOBALS['s2a_meta'][42]['send2api_gf_7']['last_error']);
        $this->assertStringNotContainsString(self::SECRET, $GLOBALS['s2a_notes'][0]);
        $this->assertStringNotContainsString(self::SECRET, $GLOBALS['s2a_logs'][0]);
        $this->assertSame('failed', $GLOBALS['s2a_meta'][42]['send2api_gf_7']['status']);
    }

    public function test_a_retry_that_cannot_load_the_entry_is_scheduled_again(): void
    {
        $this->saveFeed();
        $GLOBALS['s2a_entry'] = new \WP_Error('gf_entry', 'Could not read the entry.');
        $GLOBALS['s2a_meta'][42]['send2api_gf_7'] = [
            'status' => 'retrying',
            'attempts' => 1,
            'last_error' => 'Could not reach Send2Api.',
        ];

        Dispatcher::retry(42, 7, 2);

        $this->assertSame([], $GLOBALS['s2a_posts']);
        $this->assertSame([42, 7, 3], $GLOBALS['s2a_scheduled'][0][1]);
        $this->assertSame('retrying', $GLOBALS['s2a_meta'][42]['send2api_gf_7']['status']);
        $this->assertStringContainsString('could not be loaded', $GLOBALS['s2a_notes'][0]);
        $this->assertStringContainsString('try again', $GLOBALS['s2a_notes'][0]);
    }

    public function test_the_last_retry_records_a_failure_when_the_entry_or_form_is_missing(): void
    {
        $this->saveFeed();
        $GLOBALS['s2a_entry'] = new \WP_Error('gf_entry', 'Could not read the entry.');

        Dispatcher::retry(42, 7, 3);

        $this->assertSame([], $GLOBALS['s2a_posts']);
        $this->assertSame([], $GLOBALS['s2a_scheduled']);
        $this->assertSame('failed', $GLOBALS['s2a_meta'][42]['send2api_gf_7']['status']);
        $this->assertStringContainsString('could not be loaded', $GLOBALS['s2a_notes'][0]);

        $GLOBALS['s2a_posts'] = [];
        $GLOBALS['s2a_notes'] = [];
        $GLOBALS['s2a_scheduled'] = [];
        $GLOBALS['s2a_meta'] = [];
        $GLOBALS['s2a_entry'] = ['id' => 42, 'form_id' => 3, '3' => 'ada@example.com'];
        $GLOBALS['s2a_form'] = false;

        Dispatcher::retry(42, 7, 3);

        $this->assertSame([], $GLOBALS['s2a_posts']);
        $this->assertSame([], $GLOBALS['s2a_scheduled']);
        $this->assertSame('failed', $GLOBALS['s2a_meta'][42]['send2api_gf_7']['status']);
        $this->assertStringContainsString('form for this entry could not be loaded', $GLOBALS['s2a_notes'][0]);
    }

    private function fieldNamed(array $fields, string $name): ?array
    {
        foreach ($fields as $field) {
            if (($field['name'] ?? '') === $name) {
                return $field;
            }
        }

        return null;
    }

    private function saveFeed(): Addon
    {
        $addon = Addon::get_instance();
        $addon->save_feed_settings(7, 3, [
            'webhookUrl' => 'https://hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE',
            'bodyType' => 'named',
            'fieldMap' => [
                ['key' => 'email', 'value' => '3'],
            ],
        ]);

        return $addon;
    }

    private function saveSignedFeed(): Addon
    {
        $addon = Addon::get_instance();
        $addon->save_feed_settings(7, 3, [
            'webhookUrl' => 'https://hooks.send2api.com/h/oxlnCOkqowMonJRtsN7417eE',
            'signRequests' => '1',
            'signingSecret' => '  ' . self::SECRET . '  ',
            'bodyType' => 'named',
            'fieldMap' => [
                ['key' => 'email', 'value' => '3'],
            ],
        ]);

        return $addon;
    }
}
