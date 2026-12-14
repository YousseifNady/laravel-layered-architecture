<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Factory::guessFactoryNamesUsing(function (string $modelName): string {
            $relative = Str::startsWith($modelName, 'App\\Src\\DataAccess\\Models\\')
                ? Str::after($modelName, 'App\\Src\\DataAccess\\Models\\')
                : class_basename($modelName);

            return 'Database\\Factories\\'.$relative.'Factory';
        });

        Gate::guessPolicyNamesUsing(function (string $modelClass): string {
            $relative = Str::startsWith($modelClass, 'App\\Src\\DataAccess\\Models\\')
                ? Str::after($modelClass, 'App\\Src\\DataAccess\\Models\\')
                : class_basename($modelClass);

            return 'App\\Src\\Business\\Policies\\'.$relative.'Policy';
        });
    }
}
