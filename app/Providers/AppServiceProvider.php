<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AlcanceAsistentes;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AlcanceAsistentes::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        $permisos = [
            'documents.view',
            'documents.create',
            'documents.update',
            'documents.upload',
            'documents.turn',
            'turns.update',
            'turns.respond',
            'admin.catalogs',
            'catalogs.fields',
            'admin.users',
            'admin.certificates',
            'audit.view',
        ];

        foreach ($permisos as $permiso) {
            Gate::define($permiso, fn (User $user) => $user->hasPermission($permiso));
        }

        Gate::define(
            'catalogs.fields',
            fn (User $user) => $user->hasPermission('catalogs.fields') || $user->hasPermission('admin.catalogs'),
        );

        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(10)->by(Str::transliterate(
                Str::lower($request->string('email')->toString()).'|'.$request->ip()
            ));
        });
    }
}
