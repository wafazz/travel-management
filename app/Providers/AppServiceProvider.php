<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // AdminLTE runs on Bootstrap 4 — render paginators to match.
        Paginator::useBootstrapFour();

        // Agent-only areas (wallet, marketing, KYC submit) — hides those menu items from HQ users.
        Gate::define('is-agent', fn ($user) => $user->agent()->exists());
    }
}
