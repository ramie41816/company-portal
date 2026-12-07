<?php

namespace App\Providers;

use App\Http\Middleware\EnsureApiKeyIsValid;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Blade;
use App\Services\PermissionRegistry;
use Illuminate\Support\Facades\Schema;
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
        // 5 inquiry submissions a minute per website visitor. Every call comes from the client
        // website's server, so counting by connection IP would make all visitors share one limit.
        RateLimiter::for('inquiries', function (Request $request) {
            return Limit::perMinute(5)->by(EnsureApiKeyIsValid::clientIp($request));
        });

        // The UI is Bootstrap; Laravel's default pagination markup is Tailwind
        Paginator::defaultView('partials.pagination');
        Paginator::defaultSimpleView('pagination::simple-bootstrap-5');

        Blade::directive('money', function ($expression) {
            return "<?php echo config('company.currency_symbol', '₱') . number_format((float)($expression), 2); ?>";
        });
    }
}
