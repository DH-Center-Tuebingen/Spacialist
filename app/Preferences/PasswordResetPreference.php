<?php

namespace App\Preferences;

class PasswordResetPreference extends PreferenceBase {
    protected static string $title = 'main.preference.key.password_reset';
    protected static string $label = 'enable-password-reset-link';
    protected static string $id = 'reset-email-preference';
    /** @var list<Domain> */
    protected static array $domains = [Domain::SYSTEM];
    protected static Category $category = Category::GENERAL;
}
