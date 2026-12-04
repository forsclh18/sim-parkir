<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Pagination bergaya Bootstrap 5
        Paginator::useBootstrapFive();

        // Policy (UserPolicy, ParkingTicketPolicy) otomatis ter-discover lewat konvensi nama.

        // Gate non-model
        Gate::define('manage-master-data', fn (User $u) => $u->hasRole(Role::SuperAdmin, Role::Admin));
        Gate::define('view-reports',       fn (User $u) => $u->hasRole(Role::SuperAdmin, Role::Admin));
        Gate::define('manage-settings',    fn (User $u) => $u->isSuperAdmin());
        Gate::define('view-activity-log',  fn (User $u) => $u->isSuperAdmin());

        // Rate limit endpoint publik cek tiket: 10 request/menit per IP
        RateLimiter::for('ticket-check', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
    }
}
