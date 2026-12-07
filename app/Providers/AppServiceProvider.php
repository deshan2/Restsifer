<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        Gate::define('access-tenant-portal', function (User $user): bool {
            return $user->status === 'active'
                && $user->role === 'tenant';
        });

        Gate::define('access-landlord-portal', function (User $user): bool {
            return $user->status === 'active'
                && $user->role === 'landlord';
        });

        Gate::define('access-agent-portal', function (User $user): bool {
            return $user->status === 'active'
                && $user->role === 'agent';
        });

        Gate::define('manage-own-properties', function (User $user): bool {
            return $user->status === 'active'
                && in_array($user->role, ['landlord', 'agent'], true);
        });

        Gate::define('manage-property-enquiries', function (User $user): bool {
            return $user->status === 'active'
                && in_array($user->role, ['landlord', 'agent'], true);
        });

        Gate::define('manage-viewing-requests', function (User $user): bool {
            return $user->status === 'active'
                && in_array($user->role, ['landlord', 'agent'], true);
        });

        Gate::define('moderate-listings', function (User $user): bool {
            return $user->status === 'active'
                && in_array(
                    $user->role,
                    ['administrator', 'support_moderator'],
                    true
                );
        });

        Gate::define('manage-users', function (User $user): bool {
            return $user->status === 'active'
                && $user->role === 'administrator';
        });

        Gate::define('manage-property-catalog', function (User $user): bool {
            return $user->status === 'active'
                && $user->role === 'administrator';
        });

        Gate::define('view-admin-reports', function (User $user): bool {
            return $user->status === 'active'
                && $user->role === 'administrator';
        });

        Gate::define('view-audit-logs', function (User $user): bool {
            return $user->status === 'active'
                && $user->role === 'administrator';
        });

        Gate::define('review-reports', function (User $user): bool {
            return $user->status === 'active'
                && in_array(
                    $user->role,
                    ['administrator', 'support_moderator'],
                    true
                );
        });

        Gate::define('manage-support-tickets', function (User $user): bool {
            return $user->status === 'active'
                && in_array(
                    $user->role,
                    ['administrator', 'support_moderator'],
                    true
                );
        });

        Gate::define('manage-platform-settings', function (User $user): bool {
            return $user->status === 'active'
                && $user->role === 'administrator';
        });    }
}