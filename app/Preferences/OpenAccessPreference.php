<?php

namespace App\Preferences;

use App\Preferences\Types\BooleanPreference;

class OpenAccessPreference extends BooleanPreference {
    protected static string $title = 'main.preference.key.project.open_access';
    protected static string $label = 'enable-open-access';
    protected static string $id = 'open-access-preference';
    protected static ?array $isHiding = [
        'type' => 'category',
        'name' => Category::OPENACCESS,
        'condition' => false,
    ];
    /** @var list<Domain> */
    protected static array $domains = [Domain::SYSTEM];
    protected static Category $category = Category::GENERAL;
}
