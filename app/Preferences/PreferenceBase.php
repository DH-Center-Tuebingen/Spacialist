<?php

namespace App\Preferences;

use App\Preference;

abstract class PreferenceBase {
    protected static string $title;
    protected static string $label;
    protected static string $id;
    protected static ?array $isHiding;
    /** @var list<Domain> */
    protected static array $domains;
    protected static Category $category;

    public static function serialized(): array {
        $serializedData = [
            'title' => static::$title,
            'label' => static::$label,
            'id' => static::$id,
            'domains' => array_map(function($domain) {
                return $domain->value;
            }, static::$domains),
            'category' => static::$category->value,
        ];

        if(static::canHide()) {
            $serializedData['isHiding'] = static::$isHiding;
        }

        return $serializedData;
    }

    public static function getType(): string {
        return static::$type;
    }

    public static function getLabel(): string {
        return static::$label;
    }

    public static function getId(): string {
        return static::$id;
    }

    public static function canHide(): bool {
        return isset(static::$isHiding);
    }

    public static function getHiding(): ?array {
        return static::canHide() ? static::$isHiding : null;
    }

    public static function getDomains(): array {
        return static::$domains;
    }

    public static function getCategory(): Category {
        return static::$category;
    }

    public static function hasDomain(PreferenceBase $preference, Domain $domain): bool {
        return in_array($domain, $preference::$domains, true);
    }

    public static function getData(Domain $domain = Domain::SYSTEM): mixed {
        $col = 'default_value';
        if($domain == Domain::USER) {
            $col = 'value';
        }
        $data = Preference::where('label', 'prefs.' . static::$label)
            ->value($col);

        return static::unserialize($data);
    }

    public abstract static function unserialize(mixed $data): mixed;

    public abstract static function serialize(mixed $data): mixed;
}
