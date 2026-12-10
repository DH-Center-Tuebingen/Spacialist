<?php

namespace App\Preferences\Types;

use App\Preferences\PreferenceBase;
use App\Preferences\Domain;

class BooleanPreference extends PreferenceBase {
    public static function enabled(Domain $domain = Domain::SYSTEM): bool {
        return self::getData($domain);
    }

    public static function decode(mixed $data): mixed {
        $decoded = json_decode($data);
        return sp_parse_boolean($decoded->enable);
    }

    public static function encode(mixed $data): mixed {
        $toEncode = [
            'enable' => $data,
        ];
        return json_encode($toEncode);
    }
}