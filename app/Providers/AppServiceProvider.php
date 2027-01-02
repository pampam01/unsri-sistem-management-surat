<?php

namespace App\Providers;

use App\Contracts\WhatsappProvider;
use App\Models\LetterCopy;
use App\Models\Position;
use App\Models\Unit;
use App\Models\User;
use App\Policies\LetterCopyPolicy;
use App\Policies\PositionPolicy;
use App\Policies\UnitPolicy;
use App\Services\Whatsapp\FakeWhatsappProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(WhatsappProvider::class, FakeWhatsappProvider::class);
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

        if (! $this->app->runningInConsole()) {
            $request = $this->app->make('request');
            if (str_ends_with(strtolower($request->getHost()), '.trycloudflare.com')) {
                URL::forceScheme('https');
            }
        }
    }
}
