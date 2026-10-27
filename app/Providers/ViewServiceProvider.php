<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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

    }
}
