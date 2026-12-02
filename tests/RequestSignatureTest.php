<?php

declare(strict_types=1);

namespace Send2Api\Tests;

use PHPUnit\Framework\TestCase;
use Send2Api\RequestSignature;

final class RequestSignatureTest extends TestCase
{
    public function test_signs_the_send2api_vector(): void
    {
        $header = RequestSignature::header(
            'whsec_test123',
            1764400000,
            '{"first_name":"Ada","email":"ada@example.org"}'
        );

        $this->assertSame(
            'sha256=88bcd19fcce7f233c5d940fab99684eec5b3946c7e6ae706096139a882d073aa',
            $header
        );
    }

    public function test_trims_the_secret_and_keeps_the_prefix(): void
    {
        $body = '{"first_name":"Ada","email":"ada@example.org"}';

        $this->assertSame(
            RequestSignature::header('whsec_test123', 1764400000, $body),
            RequestSignature::header("  whsec_test123\n", 1764400000, $body)
        );
    }
}
