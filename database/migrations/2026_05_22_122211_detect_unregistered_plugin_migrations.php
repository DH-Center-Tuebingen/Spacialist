<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * This migration is required after implementing the PluginMigration system.
 * The app may have already installed plugins, that already ran it's migrations.
 * Therefore we iterate over the legacy migration file of every plugin.
 * When the plugin is installed and has missing migrations, they will be set
 * inside the migration table.
 */
class DetectUnregisteredPluginMigrations extends Migration {
    private function scanPluginsForExistingMigrationFile(callable $callback): void {
        // Read all plugins from plugin directory
        $pluginDirectory = realpath(base_path('app/Plugins'));

        if($pluginDirectory) {
            $pluginDirectories = glob($pluginDirectory . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [];

            foreach($pluginDirectories as $pluginPath) {
                $pluginDirName = basename($pluginPath);
                $migrationPath = $pluginPath . DIRECTORY_SEPARATOR . 'Migration';

                if(is_dir($migrationPath)) {
                    $callback($migrationPath, $pluginDirName);
                }
            }
        }
    }

    public function scanMigrationsInPluginDirectory(string $migrationPath, callable $callback): void {
        $migrationFiles = glob($migrationPath . DIRECTORY_SEPARATOR . '*.php') ?: [];

        foreach($migrationFiles as $migrationFile) {
            $callback(basename($migrationFile));
        }
    }

    /**
     * Run the migrations.
     */
    public function up(): void {
        $this->scanPluginsForExistingMigrationFile(function (string $migrationPath, string $pluginName) {
            $this->scanMigrationsInPluginDirectory($migrationPath, function ($migrationFile) use ($migrationPath, $pluginName) {
                $plugin = DB::table('plugins')->where('name', $pluginName)->first();
                $migrationExists = DB::table('plugin_service_migrations')->where('migration', $migrationFile)->exists();

                if($plugin && $plugin->installed_at && !$migrationExists) {
                    DB::table('plugin_service_migrations')->insert([
                        'plugin_id' => $plugin->id,
                        'migration' => $migrationFile,
                        'batch' => 0,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]);
                }
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void {
        // We don't delete the migration records.
    }
}

return new DetectUnregisteredPluginMigrations();
