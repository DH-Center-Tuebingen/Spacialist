<?php

namespace App\Providers;

use App\Services\Plugin\RouteService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;

class RouteServiceProvider extends ServiceProvider {
    /**
     * This namespace is applied to your controller routes.
     *
     * In addition, it is set as the URL generator's root namespace.
     *
     * @var string
     */
    protected $namespace = 'App\Http\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot(): void {
        parent::boot();
    }

    /**
     * Define the routes for the application.
     *
     * @return void
     */
    public function map(): void {
        $this->mapApiRoutes();
        $this->mapWebRoutes();
        $this->mapPluginRoutes();
    }

    /**
     * Define the "web" routes for the application.
     *
     * These routes all receive session state, CSRF protection, etc.
     *
     * @return void
     */
    protected function mapWebRoutes(): void {
        Route::middleware('web')
             ->namespace($this->namespace)
             ->group(base_path('routes/web.php'));
    }

    /**
     * Define the "api" routes for the application.
     *
     * These routes are typically stateless.
     *
     * @return void
     */
    protected function mapApiRoutes(): void {
        Route::prefix('api')
             ->middleware('api')
             ->namespace($this->namespace)
             ->group(base_path('routes/api.php'));
    }

    /**
     * Define the "plugin" routes for the application.
     *
     * These routes are typically loaded from plugins.
     *
     * @return void
     */
    public function mapPluginRoutes(): void {
        try {
            // This may fail when the relation is not yet created
            // via a migration. Therefore we catch the exception to
            // avoid breaking the application.
            app(RouteService::class)->mapRoutes();
        } catch(\Exception $e) {
            // Log the error but don't interrupt the application
            Log::error("Error loading plugin routes: " . $e->getMessage());
        }
    }
}
