<?php
namespace App\Services\Plugin;

use App\Plugin;
use App\Models\Plugin\Route as RouteModel;
use App\Support\BootstrapCache;
use Illuminate\Support\Facades\Schema;
use App\Plugin\Directory as PluginDirectory;
use App\Plugin\Manifest as PluginManifest;
use App\Support\Log\PluginLog;
use Exception;
use Illuminate\Support\Facades\Route;

/**
 * Specifies routes defined by the plugin. The routes file will be loaded and registered with the application.
 * If middleware is not defined it defaults to 'api'.
 * If src is not defined, it always defaults to 'routes/api.php'
 * 
 * LEGACY: When no route is specified in the manifest, the default routes at 'routes/api.php' will be evaluated, this will be removed in a future version.
 * 
 * [SO - Opinion] As the `plugin.xml` is the central configuration file for plugin features, I recommend to always document the src path in the xml, even when the default is used. 
 * 
 *
 * ```xml
 * <routes src="/app/routes.php" middleware="api" />
 * ```
 */
class RouteService extends PluginService {
    use BootstrapCache;

    const XML_TAG = "routes";
    const DEFAULT_ROUTE_FILE = 'routes/api.php';
    
    const LEGACY_DEFAULT_ROUTES = self::DEFAULT_ROUTE_FILE;

    protected function getCacheName(): string {
        return 'plugin-routes';
    }

    public function fetch(): array {
        return RouteModel::all()->toArray();
    }

    public function install(Plugin $plugin, PluginManifest $manifest): void {
        $pluginDirectory = PluginDirectory::fromPlugin($plugin);
        $routesNode = $manifest->getTagNodes('routes');
        info(json_encode($routesNode, JSON_PRETTY_PRINT));
        $middleware = 'api';
        if(empty($routesNode)) {
            $src = $this->findDeprecatedDefaultRoutes($plugin, $pluginDirectory);
            // When no deprecated route is set, return.
            if(!$src){
                return;
            }
        } else if(count($routesNode) > 1) {
            throw new Exception("Multiple routes tags found for Plugin '{$plugin->name}'");
        } else {
            $node = $routesNode[0];
            if(!isset($node['attributes']) || !isset($node['attributes']["src"])) {
                PluginLog::for($plugin)->warning("Routes tag found but 'src' attribute is missing. Please ensure your plugin manifest is correctly formatted.");
                return;
            }
            $src = $node['attributes']["src"] ?? self::DEFAULT_ROUTE_FILE;
            $middleware = $node['attributes']["middleware"] ?? 'api';
        }

        $absolutePath = PluginDirectory::fromPlugin($plugin)->getAbsolutePluginPath($src);
        if(!file_exists($absolutePath)) {
            PluginLog::for($plugin)->warning("Routes file not found at path: {$absolutePath}. Please ensure the 'src' attribute in your plugin manifest points to a valid file.");
            return;
        }

        RouteModel::create([
            'plugin_id' => $plugin->id,
            'src' => $src,
            'plugin_name' => $plugin->name,
            'plugin_slug' => $plugin->slugName(),
            'middleware' => $middleware,
        ]);
    }

    public function findDeprecatedDefaultRoutes(Plugin $plugin, PluginDirectory $pluginDirectory): ?string {
        $pluginDir = PluginDirectory::fromPlugin($plugin);
        $absoluteFilePath = $pluginDir->getAbsolutePluginPath(self::LEGACY_DEFAULT_ROUTES);

        if(file_exists($absoluteFilePath)) {
            PluginLog::for($plugin)->warning("Deprecated default routes found. Please update your plugin to use the new route registration method.");
            return self::LEGACY_DEFAULT_ROUTES;
        } else {
            return null;
        }
    }

    public function uninstall(Plugin $plugin, PluginManifest $manifest): void {
        RouteModel::where('plugin_id', $plugin->id)->delete();
    }
    
    public function update(Plugin $plugin, PluginManifest $manifest): void {
        $this->uninstall($plugin, $manifest);
        $this->install($plugin, $manifest);
    }

    public function mapRoutes() {
        if(!Schema::hasTable('plugins'))
            return;

        $pluginRoutes = $this->getData();
        foreach($pluginRoutes as $route) {
            try {
                $prefix = "api/v1/{$route['plugin_slug']}";
                $namespace = "App\\Plugins\\{$route['plugin_name']}\\Controllers";
                $routesPath = PluginDirectory::fromName($route['plugin_name'])->getAbsolutePluginPath($route['src']);
                $api = $route['middleware'] ?? 'api';

                if(file_exists($routesPath)) {
                    Route::prefix($prefix)
                        ->middleware($api)
                        ->namespace($namespace)
                        ->group($routesPath);
                } else {
                    throw new Exception("Routes file not found for plugin {$route['plugin_name']} at path: {$routesPath}");
                }
            } catch(Exception $e) {
                // Log the error or handle it as needed
                PluginLog::logWarning("Failed to load routes for plugin {$route['plugin_name']}: " . $e->getMessage());
            }
        }
    }
}
