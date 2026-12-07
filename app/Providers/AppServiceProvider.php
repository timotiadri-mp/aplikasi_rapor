<?php

namespace App\Providers;

use App\Models\Sekolah;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        View::composer('*', function ($view) {
            static $sekolah = false;

            if ($sekolah === false) {
                $sekolah = Schema::hasTable('sekolahs') ? Sekolah::first() : null;
            }

            if (!array_key_exists('sekolah', $view->getData())) {
                $view->with('sekolah', $sekolah);
            }
        });
    }
}
