<?php

declare(strict_types=1);

namespace Send2Api;

if (!defined('ABSPATH')) {
    exit;
}

final class RequestSignature
{
    public static function header(string $secret, int $timestamp, string $body): string
    {
        return 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $body, trim($secret));
    }
}
