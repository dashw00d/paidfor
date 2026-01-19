<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Horizon::routeSmsNotificationsTo('15556667777');
        // Horizon::routeMailNotificationsTo('example@example.com');
        // Horizon::routeSlackNotificationsTo('slack-webhook-url', '#channel');

        // Match Horizon's dark theme to PaidFor.net aesthetic
        Horizon::night();
    }

    /**
     * Register the Horizon gate.
     *
     * This gate determines who can access Horizon in non-local environments.
     * Access: paidfor.net/horizon
     *
     * Set HORIZON_ADMIN_EMAILS in .env as comma-separated list:
     * HORIZON_ADMIN_EMAILS=admin@paidfor.net,ryan@example.com
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', function ($user = null) {
            // Always allow in local environment
            if (app()->environment('local')) {
                return true;
            }

            // In production, check against allowed emails
            $allowedEmails = array_filter(
                array_map('trim', explode(',', config('horizon.admin_emails', '')))
            );

            return $user && in_array($user->email, $allowedEmails);
        });
    }
}
