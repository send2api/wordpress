<?php

declare(strict_types=1);

namespace Send2Api;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Filtered requests use the same 200, so the sender does not retry them.
 */
final class DeliveryResult
{
    private const HTTP_NOT_IMPLEMENTED = 501;
    /**
     * @param array<string, array<int, string>> $fieldErrors
     */
    public function __construct(
        public bool $accepted,
        public bool $retryable,
        public ?string $eventId,
        public ?int $status,
        public ?string $error,
        public array $fieldErrors,
        public ?int $retryAfterSeconds,
        public ?string $transportError
    ) {
    }

    /**
     * @param array<string, mixed> $headers
     */
    public static function fromHttp(?int $status, string $body, array $headers, ?string $transportError, int $now): self
    {
        $headers = self::lowerHeaders($headers);
        $decoded = json_decode($body, true);
        $error = null;
        $fieldErrors = [];
        $eventId = null;

        if (is_array($decoded)) {
            if (isset($decoded['event_id']) && is_string($decoded['event_id']) && $decoded['event_id'] !== '') {
                $eventId = $decoded['event_id'];
            }
            if (isset($decoded['error']) && is_string($decoded['error']) && $decoded['error'] !== '') {
                $error = $decoded['error'];
            }
            $fieldErrors = self::fieldErrors($decoded['errors'] ?? null);
        } elseif ($status === null || $status < 200 || $status >= 300) {
            $snippet = trim($body);
            if ($snippet !== '') {
                $error = function_exists('mb_substr') ? mb_substr($snippet, 0, 300) : substr($snippet, 0, 300);
            }
        }

        $transportError = is_string($transportError) && $transportError !== '' ? $transportError : null;
        $accepted = $transportError === null && $status !== null && $status >= 200 && $status < 300;
        $retryable = !$accepted && (
            $transportError !== null
            || $status === null
            || $status === 429
            || ($status >= 500 && $status !== self::HTTP_NOT_IMPLEMENTED)
        );

        $retryAfter = null;
        if ($status === 429) {
            $retryAfter = self::retryAfter($headers['retry-after'] ?? null, $now);
        }

        return new self($accepted, $retryable, $accepted ? $eventId : null, $status, $error, $fieldErrors, $retryAfter, $transportError);
    }

    public function detail(): string
    {
        $parts = [];
        if ($this->transportError !== null) {
            $parts[] = $this->transportError;
        } elseif ($this->error !== null) {
            $parts[] = $this->error;
        }

        if ($this->fieldErrors !== []) {
            $bits = [];
            foreach ($this->fieldErrors as $field => $messages) {
                $bits[] = $field . ': ' . implode(', ', $messages);
            }
            $parts[] = '(' . implode('; ', $bits) . ')';
        }

        return implode(' ', $parts);
    }

    private static function lowerHeaders(array $headers): array
    {
        $lower = [];
        foreach ($headers as $name => $value) {
            $lower[strtolower((string) $name)] = $value;
        }

        return $lower;
    }

    private static function fieldErrors(mixed $errors): array
    {
        if (!is_array($errors)) {
            return [];
        }

        $clean = [];
        foreach ($errors as $field => $messages) {
            $list = [];
            $items = is_array($messages) ? $messages : [$messages];
            foreach ($items as $message) {
                if (is_string($message) && $message !== '') {
                    $list[] = $message;
                }
            }
            if ($list !== []) {
                $clean[(string) $field] = $list;
            }
        }

        return $clean;
    }

    private static function retryAfter(mixed $value, int $now): ?int
    {
        if (is_array($value)) {
            $value = reset($value);
        }
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^\d+$/', $value) === 1) {
            return (int) $value;
        }

        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return null;
        }

        return max(0, $timestamp - $now);
    }
}
