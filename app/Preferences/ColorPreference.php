<?php

namespace App\Preferences;

class ColorPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.color.title';
    protected static string $label = 'color';
    protected static string $id = 'color-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::USER, Domain::SYSTEM];
    protected static Category $category = Category::LAYOUT;
}
