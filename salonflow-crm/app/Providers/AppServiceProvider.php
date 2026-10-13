<?php

namespace App\Providers;

use App\Services\SriLankanLocalizationService;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load reusable Sri Lankan localization helpers
        $helpersPath = app_path('Helpers/helpers.php');
        if (file_exists($helpersPath)) {
            require_once $helpersPath;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Register Sri Lankan Blade Directives
        Blade::directive('currency', function ($expression) {
            return "<?php echo \App\Services\SriLankanLocalizationService::formatCurrency($expression); ?>";
        });

        Blade::directive('date', function ($expression) {
            return "<?php echo \App\Services\SriLankanLocalizationService::formatDate($expression); ?>";
        });

        Blade::directive('time', function ($expression) {
            return "<?php echo \App\Services\SriLankanLocalizationService::formatTime($expression); ?>";
        });

        Blade::directive('datetime', function ($expression) {
            return "<?php echo \App\Services\SriLankanLocalizationService::formatDateTime($expression); ?>";
        });

        Blade::directive('phone', function ($expression) {
            return "<?php echo \App\Services\SriLankanLocalizationService::formatPhone($expression); ?>";
        });
    }
}
