<?php

namespace App\Preferences;

class ProjectNamePreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.project.name';
    protected static string $label = 'project-name';
    protected static string $id = 'project-name-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::SYSTEM];
    protected static Category $category = Category::GENERAL;
}
