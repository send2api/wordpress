<?php

declare(strict_types=1);

namespace Send2Api\Tests;

use PHPUnit\Framework\TestCase;
use Send2Api\GravityForms\Payload;

final class GravityFormsPayloadTest extends TestCase
{
    public function test_named_fields_keep_the_names_send2api_documents(): void
    {
        $json = Payload::encode(Payload::named([
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'message' => 'Please call me back.',
        ]));

        $this->assertSame(
            '{"first_name":"Ada","last_name":"Lovelace","email":"ada@example.com","message":"Please call me back."}',
            $json
        );
    }

    public function test_named_fields_reject_ids_and_blank_names(): void
    {
        $this->assertSame([], Payload::named([
            '' => 'Ada',
            '1.3' => 'Ada',
            '3' => 'ada@example.com',
            'first-name' => 'Ada',
        ]));
        $this->assertSame('{}', Payload::encode([]));
    }

    public function test_full_entry_keeps_field_ids_for_bracket_notation(): void
    {
        $json = Payload::encode(Payload::fullEntry([
            'id' => '1002',
            'form_id' => '43',
            'date_created' => '2026-11-24 03:27:24',
            'source_url' => 'https://example.com/contact/',
            '1.3' => 'Ada',
            '1.6' => 'Lovelace',
            '3' => 'ada@example.com',
            '4' => 'Please call me back.',
        ]));

        $decoded = json_decode((string) $json, true);

        $this->assertSame('1002', $decoded['id']);
        $this->assertSame('2026-11-24 03:27:24', $decoded['date_created']);
        $this->assertSame('Ada', $decoded['1.3']);
        $this->assertSame('ada@example.com', $decoded['3']);
        $this->assertStringContainsString('"1.3":"Ada"', (string) $json);
    }

    public function test_lists_stay_lists_and_objects_are_dropped(): void
    {
        $json = Payload::encode(Payload::named([
            'tags' => ['a', 'b'],
            'skip' => new \stdClass,
        ]));

        $this->assertSame('{"tags":["a","b"]}', $json);
    }

    public function test_numeric_field_ids_do_not_become_a_json_array(): void
    {
        $json = Payload::encode(Payload::fullEntry([
            '1' => 'Ada',
            '2' => 'ada@example.com',
        ]));

        $this->assertSame('{"1":"Ada","2":"ada@example.com"}', $json);
    }

    public function test_json_over_one_mebibyte_is_too_large(): void
    {
        $json = Payload::encode(['message' => str_repeat('a', Payload::MAX_BYTES)]);

        $this->assertNotNull($json);
        $this->assertTrue(Payload::exceedsLimit((string) $json));
        $this->assertFalse(Payload::exceedsLimit('{"email":"ada@example.com"}'));
    }

    public function test_field_names_match_plain_liquid_keys(): void
    {
        $this->assertTrue(Payload::isFieldKey('first_name'));
        $this->assertFalse(Payload::isFieldKey('1.3'));
        $this->assertFalse(Payload::isFieldKey('first-name'));
        $this->assertFalse(Payload::isFieldKey(''));
    }
}
