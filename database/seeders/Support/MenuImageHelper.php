<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MenuImageHelper
{
    /**
     * Copy a bundled seed asset into public/images and return the relative path.
     */
    public static function publish(string $assetRelativePath, string $publicFolder): ?string
    {
        $source = database_path('seeders/assets/'.$assetRelativePath);

        if (! File::exists($source)) {
            return null;
        }

        $filename = basename($assetRelativePath);
        $destinationDir = public_path($publicFolder);
        $destinationFile = $destinationDir.'/'.$filename;

        File::ensureDirectoryExists($destinationDir);
        File::copy($source, $destinationFile);

        return $publicFolder.'/'.$filename;
    }

    public static function categoryAsset(string $name): string
    {
        return 'categories/'.Str::slug($name).'.jpg';
    }

    public static function productAsset(string $name): string
    {
        return 'products/'.Str::slug($name).'.jpg';
    }
}
