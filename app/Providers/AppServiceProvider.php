<?php

namespace App\Providers;

use App\Models\Technician;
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
        View::composer('shared.technician-filter', function ($view) {
            $view->with('technicians', Technician::withTrashed()->whereHas('workAssignments')
                ->orderBy('name')->orderBy('employee_code')->get(['id', 'name', 'employee_code']));
        });
    }
}
