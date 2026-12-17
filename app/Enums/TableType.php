<?php

declare(strict_types=1);

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TableType: string implements HasLabel
{
    case WITH_TIME = 'con_tiempo';
    case GAMES = 'juegos';
    case WITHOUT_TIME = 'sin_tiempo';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::WITH_TIME => 'Billar (con tiempo)',
            self::GAMES => 'Juegos (dominó / cartas)',
            self::WITHOUT_TIME => 'Sin tiempo',
        };
    }

    public function usesTime(): bool
    {
        return match ($this) {
            self::WITH_TIME, self::GAMES => true,
            self::WITHOUT_TIME => false,
        };
    }
}
