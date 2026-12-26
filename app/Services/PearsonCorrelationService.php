<?php

namespace App\Services;

use InvalidArgumentException;

class PearsonCorrelationService
{
    public function calculate(array $x, array $y): ?float
    {
        if (count($x) !== count($y) || count($x) === 0) {
            throw new InvalidArgumentException(
                'Both profiles must contain the same number of values.'
            );
        }

        $n = count($x);

        $meanX = array_sum($x) / $n;
        $meanY = array_sum($y) / $n;

        $numerator = 0;
        $sumSquaredX = 0;
        $sumSquaredY = 0;

        for ($i = 0; $i < $n; $i++) {
            $differenceX = $x[$i] - $meanX;
            $differenceY = $y[$i] - $meanY;

            $numerator += $differenceX * $differenceY;
            $sumSquaredX += $differenceX ** 2;
            $sumSquaredY += $differenceY ** 2;
        }

        $denominator = sqrt(
            $sumSquaredX * $sumSquaredY
        );

        if ($denominator == 0) {
            return null;
        }

        $r = $numerator / $denominator;

        return max(-1, min(1, $r));
    }
}