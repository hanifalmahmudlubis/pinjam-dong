<?php

return [
    // Seberapa jauh ke depan pengajuan boleh dibuat.
    'max_advance_days' => 90,

    'min_duration_minutes' => 15,

    // Berlaku untuk semua aset; tiap aset bisa punya batas yang lebih pendek.
    'max_duration_days' => 30,

    'email_notifications' => (bool) env('PINJAM_EMAIL', false),
];
