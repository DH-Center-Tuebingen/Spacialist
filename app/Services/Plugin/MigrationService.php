<?php

namespace App\Services\Plugin;

use App\Enums\LifecycleOperation;
use App\Exceptions\PluginLifecycleException;
use App\Support\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

use App\Models\Plugin\Migration as PluginMigration;
use App\Plugin;
use App\Plugin\Directory as PluginDirectory;
use App\Plugin\Manifest as PluginManifest;

/**
 * Plugins can define Migrations by declaring their directory inside their manifest file.
 * All migrations from all files are loaded and executed in the order of their creation as defined
 * by their file name, which must follow the Laravel migration file naming convention (e.g. "2024_01_01_000000_create_users_table.php").
 * Default directory: If src is not supplied, it will use the directory "Migration".
 *
 * [SO - Opinion] As the `plugin.xml` is the central configuration file for plugin features, I recommend to always document the src path in the xml, even when the default is used.
 *
 * ```xml
 *     <migrations src="Migration" />
 * ```
 */
class MigrationService extends PluginService {

    public const XML_TAG = 'migrations';
    public const DEFAULT_MIGRATION_DIRECTORY = 'Migration';
    public const LEGACY_MIGRATION_DIRECTORY = 'Migration';

    public function install(Plugin $plugin, PluginManifest $manifest): void {
        $this->run($plugin, LifecycleOperation::INSTALLATION);
    }

    public function update(Plugin $plugin, PluginManifest $manifest): void {
        $this->run($plugin, LifecycleOperation::UPDATE);
    }

    public function remove(Plugin $plugin, PluginManifest $manifest): void {
        $this->rollback($plugin, LifecycleOperation::REMOVE);
    }

    public function inspect(Plugin $plugin): array {
        $ranMigrations = PluginMigration::where('plugin_id', $plugin->id)
            ->pluck('migration')
            ->toArray();

        $directory = $this->getMigrationDirectory($plugin);
        $absoluteDirectory = PluginDirectory::fromPlugin($plugin)->getAbsolutePluginPath($directory);
        $allMigrations = $this->getMigrationList($absoluteDirectory);
        $migrations = [];
        foreach($allMigrations as $migration) {
            $migrations[] = [
                'name' => $migration,
                'ran' => in_array($migration, $ranMigrations)
            ];
        }

        return $migrations;
    }

    public function run(Plugin $plugin, ?LifecycleOperation $operation = null): void {
        $this->exec($plugin, operation: $operation);
    }

    public function rollback(Plugin $plugin, ?LifecycleOperation $operation = null): void {
        $this->exec($plugin, true, $operation);
    }

    protected function exec(Plugin $plugin, bool $rollback = false, ?LifecycleOperation $operation = null): void {
        //Determine the next batch number
        $nextBatch = PluginMigration::getNextBatchNumber();
        $directory = $this->getMigrationDirectory($plugin);
        $pluginDir = PluginDirectory::fromPlugin($plugin);
        $absoluteDirectory = $pluginDir->getAbsolutePluginPath($directory);
        if(!file_exists($absoluteDirectory) || !is_dir($absoluteDirectory)) {

            // If the default migration directory does not exist, we assume there are no migrations to run and return early.
            if($directory === static::DEFAULT_MIGRATION_DIRECTORY) {
                return;
            }

            throw new PluginLifecycleException($plugin, "Migration directory not found: '$absoluteDirectory'", $operation);
        }

        $migrations = $this->getMissingMigrations($plugin, $rollback);
        foreach($migrations as $migration) {
            $migrationInstance = $this->getMigrationClassName($plugin, $absoluteDirectory, $migration);
            try {
                call_user_func([$migrationInstance, $rollback ? 'rollback' : 'migrate']);
                if($rollback) {
                    //Remove the record of the migration
                    PluginMigration::where('plugin_id', $plugin->id)
                        ->where('migration', $migration)
                        ->delete();
                } else {
                    //Record the migration as run
                    PluginMigration::create([
                        'plugin_id' => $plugin->id,
                        'migration' => $migration,
                        'batch' => $nextBatch
                    ]);
                }
            } catch(\Exception $e) {
                throw $e;
            }
        }
    }

    /**
     *
     *
     * @param Plugin $plugin
     * @throws \Exception
     * @return string|null
     */
    public function getManifestMigration(Plugin $plugin): ?string {
        $manifest = PluginManifest::fromPlugin($plugin);
        $xmlNodes = $manifest->getTagNodes(static::XML_TAG);

        if(!$xmlNodes || count($xmlNodes) === 0) {
            return null;
        }

        if(count($xmlNodes) > 1) {
            throw new \Exception("Plugin {$plugin->name} has multiple <" . static::XML_TAG . "> tags in its manifest, but only one is allowed.");
        }

        $attributes = $xmlNodes[0]['attributes'] ?? [];
        $src = $attributes['src'] ?? trim((string) ($xmlNodes[0]['text'] ?? ''));

        return $src !== '' ? $src : static::DEFAULT_MIGRATION_DIRECTORY;
    }

    /**
     * Adds a migration entry to the database without running it.
     * This is required for legacy plugins that were not yet using the
     * plugin migration system and ran their migrations without supervision.
     *
     * @param mixed $migrationName
     * @param Plugin $plugin
     * @return void
     */
    public function set($migrationName, Plugin $plugin): void {
        //Determine the next batch number
        $nextBatch = PluginMigration::getNextBatchNumber();
        //Record the migration as run
        PluginMigration::create([
            'plugin_id' => $plugin->id,
            'migration' => $migrationName,
            'batch' => $nextBatch
        ]);
    }

    /**
     * Gets the migration directory for the plugin. If the manifest defines a migration directory,
     * it will be returned, otherwise the legacy migration directory will be used.
     *
     * @param Plugin $plugin
     * @return string - The migration directory path defined in the manifest or the legacy migration directory if not defined in the manifest.
     */
    public function getMigrationDirectory(Plugin $plugin): string {
        $migrationDirectory = $this->getManifestMigration($plugin);

        if(!$migrationDirectory) {
            $migrationDirectory = static::DEFAULT_MIGRATION_DIRECTORY;
        }
        return $migrationDirectory;
    }

    /**
     * Get's the absolute path to the migration directory of the plugin.
     *
     *
     * @param Plugin $plugin
     * @return string
     */
    public function getAbsoluteMigrationDirectory(Plugin $plugin): string {
        $migrationDirectory = $this->getMigrationDirectory($plugin);
        return PluginDirectory::fromPlugin($plugin)->getAbsolutePluginPath($migrationDirectory);
    }

    /**
     * Get's a list of migration files in the plugin on the filesystem.
     *
     * @param mixed $rollback - If true, get the list in descending order. Required for rollbacks to get the last migration first.
     * @return array - A list of migration file names, e.g. ["2024_01_01_000000_create_users_table.php", "2024_01_02_000000_create_posts_table.php"]
     */
    function getMigrationList(string $migrationDirectory, $rollback = false): array {
        if(file_exists($migrationDirectory) && is_dir($migrationDirectory)) {
            $migrations = collect(File::files($migrationDirectory))->map(function($f) {
                return $f->getFilename();
            });

            $migrations = $migrations->filter(function($f) {
                preg_match('/^(\d{4}_\d{2}_\d{2}_\d{6})_(.+)\.php$/', $f, $matches);
                return count($matches) == 3;
            });

            if($rollback) {
                $migrations = $migrations->sortDesc();
            } else {
                $migrations = $migrations->sort();
            }

            return $migrations->values()->toArray();
        } else {
            return [];
        }
    }

    function resolveDirectoryNamspace(Plugin $plugin, string $migrationDirectory): string {
        $migrationUnixPath = Filesystem::toUnixPath($migrationDirectory);
        $relativeMigrationPath = Str::after($migrationUnixPath, PluginDirectory::getPathByName($plugin->name));
        $normalizedPath = str_replace('/', '\\', $relativeMigrationPath);
        
        // Transform the path into a namespace e.g. app/plugins/my-plugin to App\Plugins\MyPlugin
        $namespace = collect(explode('\\', $normalizedPath))
            ->filter()
            ->map(fn($part) => Str::studly(str_replace('-', '_', $part)))
            ->implode('\\');

        return $namespace;
    }

    /**
     * Get path to the plugin's migration directory (./Migration)
     *
     * @param string $pluginName - The plugin to get the migration path for
     * @param mixed $migrationFile - optional name of specific migration file, e.g. "2024_01_01_000000_create_users_table.php"
     * @return string - The path to the plugin's migration directory or to a specific migration file if $migrationFile is provided
     */
    public static function getLegacyMigrationPath(string $pluginName, ?string $migrationFile = null): string {
        $pluginDir = new PluginDirectory($pluginName);
        $path = $pluginDir->getPluginPath(self::LEGACY_MIGRATION_DIRECTORY);
        if($migrationFile) {
            $path .= '/' . $migrationFile;
        }
        return $path;
    }

    /**
     * Validates if the migration file does match the Laravel migration file naming convention.
     * If it's a valid migration, the migration class will be returned, otherwise an exception will be thrown.
     *
     * @param Plugin $plugin - The plugin the migration belongs to
     * @param string $directory - Absolute path to the migration directory.
     * @param string $migrationFile - The migration file name, e.g. "2024_01_01_000000_create_users_table.php"
     * @throws \Exception throws an exeption if the migration has in incompatible name
     * @return mixed - LEGACY - This should return an instance of "Illuminate\Database\Migrations\Migration" currently plugins don't comply with that,
     *                 this will be changed in a future version.
     */
    function getMigrationClassName(Plugin $plugin, string $directory, string $migrationFile): mixed {
        preg_match('/^(\d{4}_\d{2}_\d{2}_\d{6})_(.+)\.php$/', $migrationFile, $matches);
        if(count($matches) != 3) {
            throw new \Exception("Invalid migration file name: $migrationFile");
        }
        $migrationPath = Str::finish($directory, '/') . $migrationFile;
        // require_once: migration files may be called multiple times within the same process,
        // which would otherwise fatal with "Cannot redeclare class" (e.g. in tests).
        $instantiatedMigration = require_once($migrationPath);

        if(is_object($instantiatedMigration)) {
            return $instantiatedMigration;
        } else {
            $className = Str::studly($matches[2]);
            $pluginNamespacePath = $this->resolveDirectoryNamspace($plugin, $directory);
            $prefixedClassName = "App\\Plugins\\$plugin->name\\$pluginNamespacePath\\$className";
            return new $prefixedClassName();
        }
    }

    /**
     * Get's all plugin migrations in the database and compares them with all file
     * migrations and retuns all migrations that are not yet in the database.
     *
     * @param Plugin $plugin - The plugin to check for missing migrations
     * @param mixed $rollback - If true, get all that are in the database and on the file system. To get a list of migrations that can be rolled back.
     * @return array - A list of migration file names that are missing in the database (or that can be rolled back if $rollback is true)
     */
    function getMissingMigrations(Plugin $plugin, $rollback = false): array {
        $ranMigrations = PluginMigration::where('plugin_id', $plugin->id)
            ->pluck('migration')
            ->toArray();

        $absoluteDirectory = $this->getAbsoluteMigrationDirectory($plugin);
        $allMigrations = $this->getMigrationList($absoluteDirectory);

        if($rollback) {
            $missingMigrations = array_intersect($allMigrations, $ranMigrations);
        } else {
            $missingMigrations = array_diff($allMigrations, $ranMigrations);
        }

        return array_values($missingMigrations);
    }
}