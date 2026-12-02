<?php

declare(strict_types=1);

namespace Send2Api\GravityForms;

use Send2Api\DeliveryResult;

/**
 * Send2Api retries the steps after it has accepted an entry.
 */
final class RetryPolicy
{
    private const HOUR = 3600;

    private const WEEK = 7 * 24 * 3600;

    public static function nextDelay(DeliveryResult $result, int $attempt): ?int
    {
        if (! $result->retryable || $attempt < 1) {
            return null;
        }

        if ($result->status === 429) {
            return $attempt === 1 ? min(max($result->retryAfterSeconds ?? self::HOUR, 60), self::WEEK) : null;
        }

        return match ($attempt) {
            1 => 60,
            2 => 300,
            default => null,
        };
    }
}
