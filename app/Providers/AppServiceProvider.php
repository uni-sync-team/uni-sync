<?php

namespace App\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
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
        // French verbs for resource routes: /nouveau instead of /create, /modifier instead of /edit
        Route::resourceVerbs([
            'create' => 'nouveau',
            'edit'   => 'modifier',
        ]);
    }
}
