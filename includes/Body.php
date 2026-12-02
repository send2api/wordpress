<?php

declare(strict_types=1);

namespace Send2Api;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The body of a request to the webhook. Plain PHP, so the tests run without WordPress.
 */
final class Body
{
    /**
     * JSON when there are no files. With files, multipart/form-data, where a list value repeats its name
     * and Send2Api reads it back as a list.
     *
     * @param array<string, mixed> $fields
     * @param array<string, list<array{path: string, type: string}>> $files
     * @return array{0: string, 1: string} The body and its content type.
     */
    public static function build(array $fields, array $files, string $boundary): array
    {
        if ($files === []) {
            $json = json_encode((object) $fields, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

            return [(string) $json, 'application/json'];
        }

        $body = '';
        foreach ($fields as $name => $value) {
            foreach (is_array($value) ? $value : [$value] as $item) {
                $body .= "--{$boundary}\r\n"
                    . 'Content-Disposition: form-data; name="' . self::quote((string) $name) . "\"\r\n\r\n"
                    . (is_scalar($item) ? (string) $item : '') . "\r\n";
            }
        }
        foreach ($files as $name => $list) {
            foreach ($list as $file) {
                $body .= "--{$boundary}\r\n"
                    . 'Content-Disposition: form-data; name="' . self::quote((string) $name) . '"; filename="' . self::quote(basename($file['path'])) . "\"\r\n"
                    . 'Content-Type: ' . $file['type'] . "\r\n\r\n"
                    . (string) file_get_contents($file['path']) . "\r\n";
            }
        }

        return [$body . "--{$boundary}--\r\n", "multipart/form-data; boundary={$boundary}"];
    }

    private static function quote(string $value): string
    {
        return str_replace(['"', "\r", "\n"], ['%22', '', ''], $value);
    }
}
