<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserNameNormalizationTest extends TestCase
{
    public function test_it_uppercases_and_normalizes_a_user_name_before_saving(): void
    {
        $user = new User();
        $user->name = '  ñandú   josé  ';

        $this->assertSame('ÑANDÚ JOSÉ', $user->name);
    }
}
