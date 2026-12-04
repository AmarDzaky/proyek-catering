<?php

namespace App\Enums;

enum StatusPesanan: string
{
    case MenungguKonfirmasi = 'menunggu_konfirmasi';
    case Diproses = 'diproses';
    case Diantar = 'diantar';
    case Selesai = 'selesai';

    /** Kelas CSS tag status (satu sumber untuk semua view). */
    public function cssClass(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 't-wait',
            self::Diproses => 't-proc',
            self::Diantar => 't-send',
            self::Selesai => 't-done',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::MenungguKonfirmasi => 'Menunggu konfirmasi',
            self::Diproses => 'Diproses',
            self::Diantar => 'Diantar',
            self::Selesai => 'Selesai',
        };
    }
}
