<?php

namespace App\Support;

final class AssetUrl
{
    public static function versioned(string $path): string
    {
        $file = public_path($path);
        $version = is_readable($file) ? hash_file('sha256', $file) : false;

        return asset($path).($version === false ? '' : '?v='.substr($version, 0, 16));
    }
}
