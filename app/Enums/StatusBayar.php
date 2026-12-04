<?php

namespace App\Enums;

enum StatusBayar: string
{
    case BelumLunas = 'belum_lunas';
    case Lunas = 'lunas';

    public function cssClass(): string
    {
        return match ($this) {
            self::BelumLunas => 't-unpaid',
            self::Lunas => 't-paid',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::BelumLunas => 'Belum lunas',
            self::Lunas => 'Lunas',
        };
    }
}
