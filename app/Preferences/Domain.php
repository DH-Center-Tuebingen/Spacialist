<?php

namespace App\Preferences;

enum Domain: string {
    case USER = 'user';
    case SYSTEM = 'system';
};