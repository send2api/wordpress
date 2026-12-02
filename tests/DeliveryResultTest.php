<?php

declare(strict_types=1);

namespace Send2Api\Tests;

use PHPUnit\Framework\TestCase;
use Send2Api\DeliveryResult;
use Send2Api\GravityForms\RetryPolicy;

final class DeliveryResultTest extends TestCase
{
    private const NOW = 1700000000;

    public function test_accepted_response_includes_the_event_id(): void
    {
        $result = DeliveryResult::fromHttp(200, '{"event_id":"evt_abc"}', [], null, self::NOW);

        $this->assertTrue($result->accepted);
        $this->assertFalse($result->retryable);
        $this->assertSame('evt_abc', $result->eventId);
        $this->assertNull(RetryPolicy::nextDelay($result, 1));
    }

    public function test_a_filtered_request_is_accepted_without_an_event_and_not_retried(): void
    {
        $result = DeliveryResult::fromHttp(200, '{}', [], null, self::NOW);

        $this->assertTrue($result->accepted);
        $this->assertNull($result->eventId);
        $this->assertNull(RetryPolicy::nextDelay($result, 1));
    }

    public function test_validation_errors_are_not_retried(): void
    {
        $body = '{"error":"some fields are invalid","errors":{"email":["must be a valid email address"],"plan":"Pick a plan."}}';
        $result = DeliveryResult::fromHttp(422, $body, [], null, self::NOW);

        $this->assertFalse($result->accepted);
        $this->assertFalse($result->retryable);
        $this->assertSame('some fields are invalid (email: must be a valid email address; plan: Pick a plan.)', $result->detail());
        $this->assertNull(RetryPolicy::nextDelay($result, 1));
    }

    public function test_client_errors_that_will_not_change_are_final(): void
    {
        foreach ([400, 401, 403, 404, 405, 413, 501] as $status) {
            $result = DeliveryResult::fromHttp($status, '{"error":"no"}', [], null, self::NOW);
            $this->assertFalse($result->retryable, (string) $status);
            $this->assertNull(RetryPolicy::nextDelay($result, 1), (string) $status);
        }
    }

    public function test_quota_response_retries_once_using_retry_after(): void
    {
        $result = DeliveryResult::fromHttp(429, '{"error":"event quota exceeded"}', ['Retry-After' => '120'], null, self::NOW);

        $this->assertTrue($result->retryable);
        $this->assertSame(120, $result->retryAfterSeconds);
        $this->assertSame(120, RetryPolicy::nextDelay($result, 1));
        $this->assertNull(RetryPolicy::nextDelay($result, 2));
    }

    public function test_retry_after_http_date_is_a_delay(): void
    {
        $header = gmdate('D, d M Y H:i:s', self::NOW + 600).' GMT';
        $result = DeliveryResult::fromHttp(429, '{"error":"event quota exceeded"}', ['retry-after' => $header], null, self::NOW);

        $this->assertNotNull($result->retryAfterSeconds);
        $this->assertGreaterThan(500, $result->retryAfterSeconds);
        $this->assertLessThan(700, $result->retryAfterSeconds);
    }

    public function test_unavailable_and_network_errors_back_off_then_stop(): void
    {
        $unavailable = DeliveryResult::fromHttp(503, '{"error":"webhook is not ready yet"}', [], null, self::NOW);
        $this->assertTrue($unavailable->retryable);
        $this->assertSame(60, RetryPolicy::nextDelay($unavailable, 1));
        $this->assertSame(300, RetryPolicy::nextDelay($unavailable, 2));
        $this->assertNull(RetryPolicy::nextDelay($unavailable, 3));

        $network = DeliveryResult::fromHttp(null, '', [], 'cURL error 28: Operation timed out', self::NOW);
        $this->assertFalse($network->accepted);
        $this->assertTrue($network->retryable);
        $this->assertSame('cURL error 28: Operation timed out', $network->detail());
        $this->assertSame(60, RetryPolicy::nextDelay($network, 1));
    }

    public function test_quota_delay_is_at_least_a_minute_and_at_most_a_week(): void
    {
        $soon = DeliveryResult::fromHttp(429, '{"error":"event quota exceeded"}', ['Retry-After' => '1'], null, self::NOW);
        $this->assertSame(60, RetryPolicy::nextDelay($soon, 1));

        $later = DeliveryResult::fromHttp(429, '{"error":"event quota exceeded"}', ['Retry-After' => (string) (40 * 24 * 60 * 60)], null, self::NOW);
        $this->assertSame(7 * 24 * 60 * 60, RetryPolicy::nextDelay($later, 1));

        $missing = DeliveryResult::fromHttp(429, '{"error":"event quota exceeded"}', [], null, self::NOW);
        $this->assertSame(3600, RetryPolicy::nextDelay($missing, 1));
    }
}
