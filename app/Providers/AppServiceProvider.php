<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Observers\AuditTrailObserver;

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
        Paginator::useBootstrapFive();
        Course::observe(AuditTrailObserver::class);
        Participant::observe(AuditTrailObserver::class);
        Enrollment::observe(AuditTrailObserver::class);
    }
}
