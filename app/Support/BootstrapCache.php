<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores a compiled set of data, directly as php file inside Laravel's 'bootstrap/cache'
 * directory to allow fast access with little to no overhead.
 */
trait BootstrapCache {
    /**
     * Cached data.
     */
    protected ?array $data = null;
    protected bool $isDirty = false;

    /**
     * Retrieves the cached data. If the cache is not loaded, it will attempt to load it from disk.
     * If the cache file does not exist or is invalid, it will throw an exception.
     */
    public function getData(): array {
        if(!$this->isDirty) {
            try {
                return $this->getCachedData();
            } catch(RuntimeException $e) {
                // Ignore cache loading errors.
            }
        }

        $filePath = $this->getCacheFilePath();
        try {
            $this->cache();
        } catch(\Exception $e) {
            if(!File::exists($filePath)) {
                throw new \Exception(
                    static::class . ' could not rebuild cache. File not found. Original error: ' . $e->getMessage()
                );
            }
        }

        return $this->data ?? [];
    }

    /**
     * Returns the relative path inside 'bootstrap/cache' where the cache should be stored.
     */
    abstract protected function getCacheName(): string;

    /**
     * Defines how the cache should be built from the source of truth.
     * This is used when the cache is built or rebuilt: e.g. from the Database.
     */
    abstract protected function fetch(): array;

    /**
     * Build the cache array from the source of truth.
     */
    public function cache(): array {
        File::ensureDirectoryExists(dirname($this->getCacheFilePath()));

        $this->data = $this->fetch() ?? [];
        File::put(
            $this->getCacheFilePath(),
            $this->export($this->data)
        );

        return $this->data;
    }

    /**
     * Gets the cache from memory or tries to load it from disk.
     * If it cannot be loaded it throws a RuntimeException
     * @throws RuntimeException - When cache file doesn't exist or is corruted.
     * @return array - Array of cached items.
     */
    private function getCachedData(): array {
        if($this->data !== null) {
            return $this->data;
        } else {
            return $this->load();
        }
    }

    /**
     * Load the cache from disk.
     * If it cannot be loaded it throws a RuntimeException
     *
     * @throws RuntimeException - When cache file doesn't exist or is corruted.
     * @return array - Array of cached items.
     */
    public function load(): array {
        if(!File::exists($this->getCacheFilePath())) {
            throw new RuntimeException(
                static::class . ' cached data not found. Run build.'
            );
        }

        $data = require $this->getCacheFilePath();

        if(!is_array($data)) {
            throw new RuntimeException(
                static::class . ' cached data is invalid.'
            );
        }

        return $this->data = $data;
    }

    /**
     * Get's the absolute system path to the cache file.
     * @return string
     */
    protected function getCacheFilePath(): string {
        if(!$this->getCacheName()) {
            throw new RuntimeException(
                static::class . ' cache path is not defined.'
            );
        }

        // To ensure we don't use the same cache file for testing and production,
        // we append '-testing' to the file name when in testing environment.
        $fileName = $this->getCacheName();
        if(env('APP_ENV') === 'testing') {
            $fileName = $fileName . '-testing';
        }

        $phpFile = Str::finish($fileName, '.php');
        return base_path('bootstrap' . DIRECTORY_SEPARATOR . 'cache' . Str::start($phpFile, DIRECTORY_SEPARATOR));
    }

    /**
     * Determine if the cache exists.
     */
    public function cacheExists(): bool {
        return File::exists($this->getCacheFilePath());
    }

    /**
     * Delete the cache.
     */
    public function clearCache(): void {
        File::delete($this->getCacheFilePath());
        $this->data = null;
    }

    /**
     * Export array as a PHP file.
     */
    protected function export(array $data): string {
        return <<<PHP
<?php
return {$this->varExport($data)};
PHP;
    }

    /**
     * Isolated var_export for easy override.
     */
    protected function varExport(array $data): string {
        return var_export($data, true);
    }

    /**
     * Set's the cache dirty so that the next iteration will
     * fetch the data and update the cache.
     * @return void
     */
    protected function markDirty(): void {
        $this->isDirty = true;
    }
}