<?php

namespace App\Preferences;

class LinkToThesaurexPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.link_thesaurex';
    protected static string $label = 'link-to-thesaurex';
    protected static string $id = 'thesaurus-link-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::SYSTEM];
    protected static Category $category = Category::GENERAL;
}
