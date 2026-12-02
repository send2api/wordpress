<?php

declare(strict_types=1);

namespace Send2Api\GravityForms;

use Send2Api\DeliveryResult;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Send2Api retries the steps after it has accepted an entry.
 */
final class RetryPolicy
{
    public static function nextDelay(DeliveryResult $result, int $attempt): ?int
    {
        if (!$result->retryable || $attempt < 1) {
            return null;
        }

        if ($result->status === 429) {
            if ($attempt >= 2) {
                return null;
            }

            $after = $result->retryAfterSeconds ?? 3600;
            if ($after < 60) {
                $after = 60;
            }

            $week = 7 * 24 * 60 * 60;
            if ($after > $week) {
                $after = $week;
            }

            return $after;
        }

        if ($attempt === 1) {
            return 60;
        }
        if ($attempt === 2) {
            return 300;
        }

        return null;
    }
}
