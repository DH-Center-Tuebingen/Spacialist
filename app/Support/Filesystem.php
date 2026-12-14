<?php

namespace App\Support;

class Filesystem {
    
    public static function toUnixPath(string $path): string {
        return str_replace(["\\", DIRECTORY_SEPARATOR], '/', $path);
    }
}