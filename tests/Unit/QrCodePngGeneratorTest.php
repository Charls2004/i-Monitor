<?php

namespace Tests\Unit;

use App\Support\QrCodePngGenerator;
use Tests\TestCase;

class QrCodePngGeneratorTest extends TestCase
{
    public function test_generate_returns_png_bytes_when_gd_is_unavailable(): void
    {
        $png = QrCodePngGenerator::generate('test-content', 100, 2);

        $this->assertNotEmpty($png);
        $this->assertSame("\x89PNG\r\n\x1a\n", substr($png, 0, 8));
    }
}
