<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter;

use HiTechCloud\Reseller\Exception\ResellerException;

/** Maps a Paymenter plan (billing_period + billing_unit) to a HiTechCloud cycle code. */
final class Cycle
{
    private const MONTHS = [1 => 'm', 3 => 'q', 6 => 's', 12 => 'a', 24 => 'b', 36 => 't', 48 => 'p4', 60 => 'p5'];

    public static function fromPlan(?string $type, int $period, ?string $unit): string
    {
        if ($type === 'one-time' || $type === 'free') {
            return 'free';
        }
        $months = match ($unit) {
            'month' => $period,
            'year' => $period * 12,
            default => 0,
        };
        if (!isset(self::MONTHS[$months])) {
            throw new ResellerException(sprintf('HiTechCloud has no billing cycle of %d %s(s); use 1/3/6 months or 1/2/3/4/5 years.', $period, (string) $unit));
        }

        return self::MONTHS[$months];
    }

    /** @return array{0: int, 1: string} billing_period, billing_unit */
    public static function toPlan(string $code): array
    {
        $months = array_search($code, self::MONTHS, true);
        if ($months === false) {
            throw new ResellerException('Unknown HiTechCloud cycle ' . $code);
        }

        return $months % 12 === 0 ? [intdiv($months, 12), 'year'] : [$months, 'month'];
    }
}
