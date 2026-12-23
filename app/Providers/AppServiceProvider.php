<?php

namespace App\Providers;

use App\Models\OrganizationalUnit;
use App\Policies\OrganizationalUnitPolicy;
use App\Services\Access\AuditTrail;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(OrganizationalUnit::class, OrganizationalUnitPolicy::class);

        Event::listen(Login::class, function (Login $event): void {
            if (request()->hasSession()) {
                request()->session()->forget(['siprodi.assignment_id', 'siprodi.unit_period_id']);
            }

            app(AuditTrail::class)->record('auth.credentials_accepted', 'authentication', null, (int) $event->user->getAuthIdentifier());
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if (request()->hasSession()) {
                request()->session()->forget(['siprodi.assignment_id', 'siprodi.unit_period_id']);
            }

            app(AuditTrail::class)->record('auth.logout', 'authentication', null, $event->user ? (int) $event->user->getAuthIdentifier() : null);
        });

        Event::listen(Failed::class, function (Failed $event): void {
            // Never record event credentials, submitted identifier or password.
            app(AuditTrail::class)->record('auth.failed', 'authentication', null, $event->user ? (int) $event->user->getAuthIdentifier() : null);
        });
    }
}
