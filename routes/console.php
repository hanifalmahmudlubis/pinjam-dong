<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('pinjam:sapu', function (BookingService $bookings) {
    $bookings->sweep();
    $this->info('Pinjaman yang lewat waktu sudah diperbarui.');
})->purpose('Menutup pinjaman yang lewat waktu dan mengingatkan keterlambatan');

Artisan::command('pinjam:admin {email} {name}', function (string $email, string $name) {
    $password = $this->secret('Kata sandi (paling sedikit 8 karakter)');
    $validator = Validator::make(compact('email', 'name', 'password'), [
        'email' => ['required', 'email', 'unique:users'],
        'name' => ['required', 'max:255'],
        'password' => ['required', 'min:8'],
    ]);
    if ($validator->fails()) {
        collect($validator->errors()->all())->each(fn (string $message) => $this->error($message));

        return 1;
    }
    User::create($validator->validated() + ['role' => UserRole::Admin]);
    $this->info("Admin $email dibuat.");
})->purpose('Membuat akun admin pertama');

Schedule::command('pinjam:sapu')->everyFiveMinutes()->withoutOverlapping();
