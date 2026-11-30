<?php

declare(strict_types=1);

namespace Shop;

use cookies\ClickPower;
use user\SaveFile;

/**
 * Verdubbelt de clickkracht.
 * Elke aankoop kost 5x zoveel als de vorige; de eerste kost 100.
 */
final class Verdubbelaar implements Koopbaar
{
    private const BASIS_KOST  = 100;
    private const GROEIFACTOR = 5;

    public function getNaam(): string
    {
        return 'verdubbelaar';
    }

    /** Hoe vaak deze upgrade al gekocht is. */
    public function getAantal(): int
    {
        return (int) ($_SESSION[ClickPower::SESSIE_DUBBELINGEN] ?? 0);
    }

    public function getKost(): int
    {
        $kost = self::BASIS_KOST;

        for ($i = 0; $i < $this->getAantal(); $i++) {
            if ($kost > intdiv(PHP_INT_MAX, self::GROEIFACTOR)) {
                return PHP_INT_MAX;
            }
            $kost *= self::GROEIFACTOR;
        }

        return $kost;
    }

    public function pasToe(ClickPower $clickPower, SaveFile $save): void
    {
        $clickPower->verdubbelClickPower();
    }
}
