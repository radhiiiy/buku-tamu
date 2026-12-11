<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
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
        View::composer('layouts.admin', function ($view) {
            /** @var \App\Models\User|null $me */
            $me = Auth::user();

            $view->with([
                'office' => Setting::office(),
                'me' => $me,
                'unread' => $me?->unreadCount() ?? 0,
            ]);
        });
        View::composer(['layouts.public', 'public.*', 'booking.*'], fn($view) => $view->with('office', Setting::office()));
    }
}
