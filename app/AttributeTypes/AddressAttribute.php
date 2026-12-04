<?php

namespace App\AttributeTypes;

class AddressAttribute extends AttributeBase
{
    protected static string $type = "address";
    protected static bool $inTable = false;
    protected static ?string $field = 'json_val';
    protected static bool $hasSelection = false;

    public static function parseImport(int|float|bool|string $data) : mixed {
        // TODO
        return $data;
    }

    public static function parseExport(mixed $data) : string {
        // TODO
        return $data;
    }

    public static function unserialize(mixed $data) : mixed {
        return json_encode($data);
    }

    public static function serialize(mixed $data) : mixed {
        return json_decode($data);
    }
}
