<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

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
        $shouldBeStrict = ! app()->isProduction();

        Model::preventLazyLoading($shouldBeStrict);
        Model::preventSilentlyDiscardingAttributes($shouldBeStrict);
        Model::preventAccessingMissingAttributes($shouldBeStrict);

        Factory::guessFactoryNamesUsing(
            fn(string $model) => 'Database\\Factories\\' . class_basename($model) . 'Factory'
        );

        Gate::guessPolicyNamesUsing(
            fn(string $model) => 'App\\Src\\Business\\Policies\\' . class_basename($model) . '\\' . class_basename($model) . 'Policy'
        );
    }
}
