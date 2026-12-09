<?php

namespace App\Preferences;

class RootTagPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.tag_root';
    protected static string $label = 'tag-root';
    protected static string $id = 'tags-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::SYSTEM];
    protected static Category $category = Category::GENERAL;

    public static function unserialize(mixed $data): mixed {
        $decoded = json_decode($data);
        return $decoded->uri;
    }

    public static function serialize(mixed $data): mixed {
        $toEncode = [
            'uri' => $data,
        ];
        return json_encode($toEncode);
    }
}
