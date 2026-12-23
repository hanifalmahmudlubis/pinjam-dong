<?php

namespace App\Providers;

use App\Enums\BookingStatus;
use App\Models\Asset;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('staff', fn (User $user) => $user->isStaff());

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $view->with([
                'unreadCount' => $user->unreadNotifications()->count(),
                'pendingCount' => $user->isStaff()
                    ? Booking::where('status', BookingStatus::Pending)
                        ->where('starts_at', '>', now())
                        ->whereIn('asset_id', Asset::managedBy($user)->select('id'))
                        ->count()
                    : 0,
            ]);
        });
    }
}
