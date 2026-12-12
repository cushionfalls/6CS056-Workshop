<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\Student;
use App\Models\User;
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
        Gate::define('manage-course', fn (User $user, ?Course $course = null): bool => $user->isAdmin());
        Gate::define('manage-student', fn (User $user, ?Student $student = null): bool => $user->isAdmin());
    }
}
