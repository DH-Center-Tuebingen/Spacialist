<?php

namespace App\Preferences;

class ProjectNamePreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.project.name';
    protected static string $label = 'project-name';
    protected static string $id = 'project-name-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::SYSTEM];
    protected static Category $category = Category::GENERAL;

    public static function unserialize(mixed $data): mixed {
        $decoded = json_decode($data);
        return $decoded->name;
    }

    public static function serialize(mixed $data): mixed {
        $toEncode = [
            'name' => $data,
        ];
        return json_encode($toEncode);
    }
}
