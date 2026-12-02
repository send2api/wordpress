<?php

declare(strict_types=1);

namespace Send2Api\Tests;

use PHPUnit\Framework\TestCase;
use Send2Api\Body;

final class BodyTest extends TestCase
{
    public function test_sends_json_without_files(): void
    {
        ['body' => $body, 'contentType' => $type] = Body::build(['your-name' => 'Zoë', 'topics' => ['a', 'b']], [], 'b');

        $this->assertSame('application/json', $type);
        $this->assertSame('{"your-name":"Zoë","topics":["a","b"]}', $body);
        $this->assertSame('{}', Body::build([], [], 'b')['body']);
    }

    public function test_sends_multipart_with_files_and_repeats_list_values(): void
    {
        $path = sys_get_temp_dir().'/cv "final".pdf';
        file_put_contents($path, "%PDF\r\nbytes");

        ['body' => $body, 'contentType' => $type] = Body::build(['topics' => ['a', 'b']], ['your-file' => [['path' => $path, 'type' => 'application/pdf']]], 'XYZ');
        unlink($path);

        $this->assertSame('multipart/form-data; boundary=XYZ', $type);
        $this->assertSame(
            "--XYZ\r\nContent-Disposition: form-data; name=\"topics\"\r\n\r\na\r\n"
            ."--XYZ\r\nContent-Disposition: form-data; name=\"topics\"\r\n\r\nb\r\n"
            ."--XYZ\r\nContent-Disposition: form-data; name=\"your-file\"; filename=\"cv %22final%22.pdf\"\r\nContent-Type: application/pdf\r\n\r\n%PDF\r\nbytes\r\n"
            ."--XYZ--\r\n",
            $body
        );
    }
}
