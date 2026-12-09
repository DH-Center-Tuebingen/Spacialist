<?php

namespace App\Registries;

use App\Preferences\PreferenceBase;

class PreferenceRegistry {
    private static array $preferences = [];

    private static function reset(): void {
        self::$preferences = [];
    }

    private static function register(PreferenceBase $type): void {
        $key = $type::getId();
        if(array_key_exists($key, self::$preferences)) {
            throw new \Exception("Preference '{$key}' is already registered.");
        }
        self::$preferences[$key] = [
            'class' => $type::class,
        ];
    }

    private static function registerCorePreferences(): void {
        $files = glob(base_path('/app/Preferences') . '/*.php');
        foreach($files as $file) {
            $className = basename($file, '.php');
            $class = "App\\Preferences\\{$className}";

            // Skip all abstract classes and Enums
            $reflection = new \ReflectionClass($class);
            if($reflection->isAbstract()) continue;
            if($reflection->isEnum()) continue;

            self::register(new $class());
        }
    }

    // TODO
    private static function registerPluginPreferences(): void {}

    public static function getTypes(bool $serialized = false, bool $userOnly = false): array {
        self::reset();
        self::registerCorePreferences();
        self::registerPluginPreferences();
        $preferences = self::$preferences;

        if($serialized) {
            return array_values(array_map(function(array $typeDef) {
                return $typeDef['class']::serialized();
            }, $preferences));
        } else {
            return $preferences;
        }
    }

    public static function getByLabel(string $label) : bool|PreferenceBase {
        $preferences = self::getTypes();
        foreach($preferences as $classRef) {
            $preference = new $classRef['class']();
            if(
                $label === $preference->getLabel()
                ||
                $label === 'prefs.' . $preference->getLabel()
            ) {
                return $preference;
            }
        }

        return false;
    }
}