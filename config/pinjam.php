<?php

return [
    // Seberapa jauh ke depan pengajuan boleh dibuat.
    'max_advance_days' => 90,

    'min_duration_minutes' => 15,

    'email_notifications' => (bool) env('PINJAM_EMAIL', false),
];
