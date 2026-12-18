<?php
declare(strict_types=1);

namespace Bungalows;

class Remise
{
    public static function remiseLongueDuree($totalNuits): int
    {
        if ($totalNuits >= 14) {
            return 15;
        }
        if ($totalNuits >= 7) {
            return 10;
        }
        return 0;
    }

}