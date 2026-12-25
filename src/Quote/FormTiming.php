<?php

namespace App\Quote;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Horodatage signé : un formulaire rempli en moins de trois secondes vient d'un robot. */
final readonly class FormTiming
{
    private const MIN_SECONDS = 3;

    public function __construct(private ClockInterface $clock, #[Autowire('%kernel.secret%')] private string $secret)
    {
    }

    public function stamp(): string
    {
        return $this->sign((string) $this->clock->now()->getTimestamp());
    }

    public function isHuman(string $stamp): bool
    {
        [$time] = explode('.', $stamp, 2);

        return hash_equals($this->sign($time), $stamp) && $this->clock->now()->getTimestamp() - (int) $time >= self::MIN_SECONDS;
    }

    private function sign(string $time): string
    {
        return $time.'.'.hash_hmac('sha256', 'formulaire'.$time, $this->secret);
    }
}
