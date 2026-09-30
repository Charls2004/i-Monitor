<?php

namespace Tests\Unit;

use App\Services\VehicleRegistrationParser;
use PHPUnit\Framework\TestCase;

class VehicleRegistrationParserTest extends TestCase
{
    public function test_it_parses_or_number_from_text(): void
    {
        $result = VehicleRegistrationParser::parse('or_document', [
            'text' => "OFFICIAL RECEIPT\nOR NO. 1234567890\nDATE ISSUED 01/15/2024",
            'lines' => [],
            'key_values' => [],
        ]);

        $this->assertSame('1234567890', $result['fields']['or_number']);
        $this->assertSame(['or_number'], $result['filled']);
        $this->assertSame([], $result['missing']);
    }

    public function test_it_parses_cr_fields_from_text(): void
    {
        $result = VehicleRegistrationParser::parse('cr_document', [
            'text' => "CERTIFICATE OF REGISTRATION\nCR NO. ABC1234567\nDATE ISSUED 02/20/2024\nENGINE NO. ENG123456\nCHASSIS NO. CHS987654",
            'lines' => [],
            'key_values' => [],
        ]);

        $this->assertSame('ABC1234567', $result['fields']['cr_number']);
        $this->assertSame('2024-02-20', $result['fields']['registration_issue_date']);
        $this->assertSame('ENG123456', $result['fields']['engine_number']);
        $this->assertSame('CHS987654', $result['fields']['chassis_number']);
        $this->assertSame(['cr_number', 'registration_issue_date', 'engine_number', 'chassis_number'], $result['filled']);
        $this->assertSame([], $result['missing']);
    }
}
