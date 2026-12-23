<?php

namespace App\Enums;

enum UserRole: string
{
    case Employee = 'employee';
    case Approver = 'approver';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Employee => 'Pegawai',
            self::Approver => 'Penyetuju',
            self::Admin => 'Admin',
        };
    }
}
