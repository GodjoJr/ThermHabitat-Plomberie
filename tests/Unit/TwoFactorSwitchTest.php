<?php

namespace App\Tests\Unit;

use App\Security\TwoFactorSwitch;
use PHPUnit\Framework\TestCase;

final class TwoFactorSwitchTest extends TestCase
{
    public function testCannotBeDisabledOnline(): void
    {
        self::assertTrue((new TwoFactorSwitch(false, 'prod'))->enabled);
        self::assertTrue((new TwoFactorSwitch(true, 'presentation'))->enabled);
        self::assertFalse((new TwoFactorSwitch(false, 'presentation'))->enabled);
    }
}
