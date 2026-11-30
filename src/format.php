<?php

declare(strict_types=1);

/**
 * Korte weergave van grote getallen:
 * 1.000.000 => 1mil, 1.234.567 => 1.23mil, 1.000.000.000 => 1bil.
 * Maximaal 2 cijfers achter de komma (afgekapt), zonder overbodige nullen.
 */
function formatteerGetal(int $getal): string
{
    $abs = abs($getal);

    if ($abs < 1_000_000) {
        return (string) $getal;
    }

    $eenheden = [
        [1_000_000_000_000_000_000, 'quint'],
        [1_000_000_000_000_000, 'quad'],
        [1_000_000_000_000, 'tril'],
        [1_000_000_000, 'bil'],
        [1_000_000, 'mil'],
    ];

    foreach ($eenheden as [$waarde, $suffix]) {
        if ($abs >= $waarde) {
            // Exact met integers, zodat afkappen niet door floats afrondt.
            $hele     = intdiv($abs, $waarde);
            $rest     = $abs - $hele * $waarde;
            $decimalen = intdiv($rest, intdiv($waarde, 100));

            if ($decimalen === 0) {
                return $hele . $suffix;
            }

            if ($decimalen % 10 === 0) {
                return $hele . '.' . intdiv($decimalen, 10) . $suffix;
            }

            return $hele . '.' . str_pad((string) $decimalen, 2, '0', STR_PAD_LEFT) . $suffix;
        }
    }

    return (string) $getal;
}
