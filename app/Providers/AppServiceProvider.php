<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use App\Models\DailyReport;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer('layouts.app', function ($view) {
            $pendingQueueCount = 0;
            try {
                if (Schema::hasTable('daily_reports')) {
                    $pendingQueueCount = DailyReport::where('status', 'draft')->count();
                }
            } catch (\Throwable $e) {
                $pendingQueueCount = 0;
            }
            $view->with('pendingQueueCount', $pendingQueueCount);
        });
    }
}
