<?php

namespace App\Preferences;

class MainColumnPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.columns.title';
    protected static string $label = 'columns';
    protected static string $id = 'columns-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::USER, Domain::SYSTEM];
    protected static Category $category = Category::INTERFACE;
}
