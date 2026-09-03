<?php

namespace App\Providers;

use App\Models\Employee;
use App\Observers\EmployeeObserver;
use App\Support\Cms;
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
        Employee::observe(EmployeeObserver::class);

        View::composer('site.*', function ($view) {
            if (! \Illuminate\Support\Facades\Schema::hasTable('cms_settings')) {
                return;
            }
            $cms = app(Cms::class);
            $view->with('cms', $cms);
            $view->with('topMenu', $cms->menus('top'));
            $view->with('footerMenu', $cms->menus('footer'));
            $view->with('footerExtraLinks', $cms->links('extra'));
            $view->with('footerImportantLinks', $cms->links('important'));
        });

        \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
            return $user->hasRole(['super_admin', 'Super Admin', 'Admin']) ? true : null;
        });
    }
}
