<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Traits\DatabaseSetupTrait;

class DatabaseSetupServiceProvider extends ServiceProvider
{

    use DatabaseSetupTrait;

    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->runLoginSetup();
    }
}
