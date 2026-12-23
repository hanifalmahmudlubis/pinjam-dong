<?php

namespace App\Enums;

enum AssetType: string
{
    case Room = 'room';
    case Vehicle = 'vehicle';
    case Tool = 'tool';

    public function label(): string
    {
        return match ($this) {
            self::Room => 'Ruang',
            self::Vehicle => 'Kendaraan',
            self::Tool => 'Alat',
        };
    }

    /** Ruang tidak berpindah tangan; kendaraan dan alat dicatat keluar dan kembali. */
    public function needsHandover(): bool
    {
        return $this !== self::Room;
    }
}
