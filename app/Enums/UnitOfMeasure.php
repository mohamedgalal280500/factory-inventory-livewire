<?php

namespace App\Enums;

enum UnitOfMeasure: string
{
    case Piece = 'pcs';
    case Box = 'box';
    case Kilogram = 'kg';
    case Metre = 'm';
    case Litre = 'l';

    public function label(): string
    {
        return match ($this) {
            self::Piece => 'Pieces',
            self::Box => 'Boxes',
            self::Kilogram => 'Kilograms',
            self::Metre => 'Metres',
            self::Litre => 'Litres',
        };
    }
}
