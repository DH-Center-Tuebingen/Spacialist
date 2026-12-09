<?php

namespace App\Preferences;

class LanguagePreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.language';
    protected static string $label = 'gui-language';
    protected static string $id = 'gui-language-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::USER, Domain::SYSTEM];
    protected static Category $category = Category::LAYOUT;

    public static function unserialize(mixed $data): mixed {
        $decoded = json_decode($data);
        return $decoded->language_key;
    }

    public static function serialize(mixed $data): mixed {
        $toEncode = [
            'language_key' => $data,
        ];
        return json_encode($toEncode);
    }
}
