<?php

namespace App\Preferences;

enum Category: string {
    case GENERAL = 'general';
    case LAYOUT = 'layout';
    case INTERFACE = 'interface';
    case OPENACCESS = 'openaccess';
}