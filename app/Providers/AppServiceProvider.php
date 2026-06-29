<?php

namespace App\Providers;

use App\Models\LoginLog;
use App\Services\ActionLogService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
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
        Event::listen(Login::class, function (Login $event): void {
            $user = $event->user;

            if (! $user || ! in_array($user->role, ['admin', 'finance', 'logistics'], true)) {
                return;
            }

            $request = request();

            LoginLog::create([
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'logged_in_at' => now(),
            ]);

            ActionLogService::record(
                $user,
                'login',
                sprintf('%s logged into the backoffice as %s.', $user->name, $user->role)
            );
        });
    }
}
