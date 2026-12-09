<?php

namespace App\Preferences;

class ShowTooltipsPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.tooltips';
    protected static string $label = 'show-tooltips';
    protected static string $id = 'tooltips-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::USER, Domain::SYSTEM];
    protected static Category $category = Category::INTERFACE;

    public static function unserialize(mixed $data): mixed {
        $decoded = json_decode($data);
        return sp_parse_boolean($decoded->show);
    }

    public static function serialize(mixed $data): mixed {
        $toEncode = [
            'show' => $data,
        ];
        return json_encode($toEncode);
    }
}
