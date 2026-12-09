<?php

namespace App\Preferences;

class ShowTooltipsPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.tooltips';
    protected static string $label = 'show-tooltips';
    protected static string $id = 'tooltips-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::USER, Domain::SYSTEM];
    protected static Category $category = Category::INTERFACE;
}
