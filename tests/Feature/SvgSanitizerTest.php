<?php

namespace Tests\Feature;

use App\Services\Media\SvgSanitizer;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SvgSanitizerTest extends TestCase
{
    public function test_removes_active_svg_content_and_external_references(): void
    {
        $sanitized = (new SvgSanitizer)->sanitize(
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="10" height="10" onload="alert(1)" fill="red"/><image href="https://example.test/image.png"/></svg>',
        );

        $this->assertStringContainsString('<rect', $sanitized);
        $this->assertStringNotContainsString('<script', $sanitized);
        $this->assertStringNotContainsString('onload', $sanitized);
        $this->assertStringNotContainsString('href', $sanitized);
    }

    public function test_rejects_svg_document_type_declarations(): void
    {
        $this->expectException(ValidationException::class);

        (new SvgSanitizer)->sanitize(
            '<!DOCTYPE svg [<!ENTITY xxe SYSTEM "file:///etc/passwd">]><svg xmlns="http://www.w3.org/2000/svg">&xxe;</svg>',
        );
    }
}
