<?php

namespace App\Providers;

use App\Models\LetterCopy;
use App\Models\Position;
use App\Models\Unit;
use App\Models\User;
use App\Policies\LetterCopyPolicy;
use App\Policies\PositionPolicy;
use App\Policies\UnitPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Unit::class, UnitPolicy::class);
        Gate::policy(Position::class, PositionPolicy::class);
        Gate::policy(LetterCopy::class, LetterCopyPolicy::class);

        Gate::define('manage-global-admin', fn (User $user): bool => $user->adalahSuperAdmin());
    }
}
