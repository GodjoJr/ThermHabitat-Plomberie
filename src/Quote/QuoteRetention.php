<?php

namespace App\Quote;

use App\Entity\QuoteRequest;

final class QuoteRetention
{
    public const PERIOD = '3 years';

    public static function expiresAt(QuoteRequest $request): \DateTimeImmutable
    {
        return $request->lastContactAt->modify('+'.self::PERIOD);
    }
}
