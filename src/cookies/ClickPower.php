<?php

declare(strict_types=1);

namespace cookies;

use user\SaveFile;

final class ClickPower
{
    /** Aantal gekochte verdubbelaars; bepaalt de klik-vermenigvuldiger. */
    public const SESSIE_DUBBELINGEN = 'verdubbelaar_aantal';

    private int $clickPower;
    private int $perSecond;

    public function __construct(private SaveFile $save)
    {
        $this->clickPower = (int) ($_SESSION['clickPower'] ?? 1);
        $this->perSecond  = (int) ($_SESSION['perSecond'] ?? 0);
    }

    /** Eén klik: voeg clickPower cookies toe aan het totaal. */
    public function cookieClick(): void
    {
        $this->save->addAmount($this->clickPower);
    }

    /**
     * Passieve inkomsten syncen op basis van verstreken tijd.
     * Roep dit bovenaan elk request aan (load, click, buy, tick).
     */
    public function syncTime(): void
    {
        $now  = microtime(true);
        $last = (int) ($_SESSION['last_tick'] ?? $now);

        $elapsed = max(0, $now - $last);

        if ($this->perSecond > 0) {
            $this->save->addAmount($this->perSecond * $elapsed);
        }

        $_SESSION['last_tick'] = $now;
    }

    public function getAmount(): int
    {
        return $this->clickPower;
    }
    public function getPerSecond(): int
    {
        return $this->perSecond;
    }
    public function addPerSecond(): void
    {
        $this->perSecond;
    }

    /**
     * Hoeveel keer de clickkracht al verdubbeld is.
     */
    public function getVerdubbelingen(): int
    {
        return (int) ($_SESSION[self::SESSIE_DUBBELINGEN] ?? 0);
    }

    /**
     * Elke +1 clickkracht is nu deze waarde waard (1, 2, 4, 8, ...).
     */
    public function getClickMultiplier(): int
    {
        return 1 << min($this->getVerdubbelingen(), 30);
    }

    public function verdubbelClickPower(): void
    {
        $this->clickPower *= 2;
        $_SESSION['clickPower'] = $this->clickPower;
        $_SESSION[self::SESSIE_DUBBELINGEN] = $this->getVerdubbelingen() + 1;
    }

    /**
     * Verhoogt de clickkracht. Nieuwe clickers krijgen automatisch
     * de boost van alle gekochte verdubbelaars.
     */
    public function verhoogClickPower(int $x): void
    {
        $this->clickPower += $x * $this->getClickMultiplier();
        $_SESSION['clickPower'] = $this->clickPower;
    }

    public function verhoogPerSecond(int $x): void
    {
        $this->perSecond += $x;
        $_SESSION['perSecond'] = $this->perSecond;
    }
}
