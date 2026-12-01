<?php

namespace App\Providers;

use App\Models\Agency;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->isAdmin());
        Gate::define('manage-data', fn (User $user) => $user->canManageData());
        Gate::define('work-agency', fn (User $user, Agency $agency) => $user->canWork($agency));
    }
}
