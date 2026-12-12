<?php

namespace App\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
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
        View::composer('layouts.app', function (\Illuminate\View\View $view): void {
            $view->with('unreadMessageCount', auth()->check() ? DB::table('direct_messages')->where('recipient_id', auth()->id())->whereNull('read_at')->whereNull('deleted_at')->count() : 0);
        });
    }
}
