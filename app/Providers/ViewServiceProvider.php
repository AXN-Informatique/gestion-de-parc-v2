<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\AdminTheme;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // ...
    }

    /**
     * Register bindings in the container.
     */
    public function boot(): void
    {
        // Since Laravel 8 use Tailwind for rendering pagination, fallback to Bootstrap
        Paginator::useBootstrapFive();

        // Thème du back-office posé sur <html> par resources/views/vendor/sb-admin/layout.blade.php.
        // Seul le layout des pages connectées en bénéficie : connexion, erreurs et espace client gardent Horizon.
        $this->app['view']->composer('sb-admin::layout', function (View $view): void {
            $view->with('adminTheme', AdminTheme::forUser(Auth::user()));
        });
    }
}
