<?php

namespace App\Preferences;

class MaintainerPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.project.maintainer';
    protected static string $label = 'project-maintainer';
    protected static string $id = 'project-maintainer-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::SYSTEM];
    protected static Category $category = Category::OPENACCESS;

    public static function unserialize(mixed $data): mixed {
        return json_decode($data);
    }

    public static function serialize(mixed $data): mixed {
        return json_encode($data);
    }
}
