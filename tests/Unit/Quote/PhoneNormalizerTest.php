<?php

namespace App\Tests\Unit\Quote;

use App\Quote\PhoneNormalizer;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class PhoneNormalizerTest extends TestCase
{
    #[TestWith(['06 12 34 56 78'])]
    #[TestWith(['06.12.34.56.78'])]
    #[TestWith(['06-12-34-56-78'])]
    #[TestWith(['0612345678'])]
    #[TestWith(['+33 6 12 34 56 78'])]
    #[TestWith(['+33 (0)6 12 34 56 78'])]
    #[TestWith(['0033612345678'])]
    public function testPhoneFormatsAreAccepted(string $raw): void
    {
        self::assertSame('+33612345678', PhoneNormalizer::normalize($raw));
    }

    #[TestWith(['12345'])]
    #[TestWith(['06 12 34 56'])]
    #[TestWith(['00 12 34 56 78'])]
    #[TestWith(['06 12 34 56 78 90'])]
    #[TestWith(['appelez-moi'])]
    public function testInvalidPhoneIsRejected(string $raw): void
    {
        self::assertNull(PhoneNormalizer::normalize($raw));
    }
}
