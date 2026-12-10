<?php

namespace App\Preferences;

class ColorPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.color.title';
    protected static string $label = 'color';
    protected static string $id = 'color-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::USER, Domain::SYSTEM];
    protected static Category $category = Category::LAYOUT;

    public static function decode(mixed $data): mixed {
        $decoded = json_decode($data);
        return $decoded->color_key;
    }

    public static function encode(mixed $data): mixed {
        $toEncode = [
            'color_key' => $data,
        ];
        return json_encode($toEncode);
    }
}
