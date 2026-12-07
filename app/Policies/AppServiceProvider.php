<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Outlet;
use App\Models\Role;
use App\Models\User;
use App\Policies\EmployeePolicy;
use App\Policies\OrganizationalUnitPolicy;
use App\Policies\OutletPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(OrganizationalUnit::class, OrganizationalUnitPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Outlet::class, OutletPolicy::class);

        // Route dotted permission strings (e.g. 'audit-logs.view') to User::hasPermission(),
        // while letting model policies handle resource-specific invariants.
        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->is_active) {
                return false;
            }

            if (str_contains($ability, '.')) {
                return $user->hasPermission($ability);
            }

            return null;
        });

        // Build password reset URLs safely without requiring a web 'password.reset' route.
        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            $baseUrl = rtrim((string) config('app.url'), '/');

            return $baseUrl . '/reset-password?token=' . urlencode($token) . '&email=' . urlencode($user->email);
        });
    }
}
