<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use App\Helpers\SvgHelper;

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
        Blade::directive('svg', function ($expression) {
            return "<?php echo \App\Helpers\SvgHelper::render($expression); ?>";
        });
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        \Carbon\Carbon::setLocale('id');
        Paginator::useBootstrapFive();
        Gate::define('admin-action', function ($user) {
            return $user->role === 'admin';
        });
        Schema::defaultStringLength(191);

        if (
            ! $this->app->runningUnitTests()
            && (
                $this->app->environment('production')
                || ($this->app->bound('request') && request()->isSecure())
                || str_starts_with((string) config('app.url'), 'https://')
            )
        ) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // --- Rate Limiters ---
        \Illuminate\Support\Facades\RateLimiter::for('api', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        \Illuminate\Support\Facades\RateLimiter::for('exports', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($request->user()?->id ?: $request->ip());
        });
    }
}
