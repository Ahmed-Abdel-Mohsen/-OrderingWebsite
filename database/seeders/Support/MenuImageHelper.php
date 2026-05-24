<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuImageHelper
{
    /**
     * Copy a bundled seed asset into public storage and return the relative path.
     */
    public static function publish(string $assetRelativePath, string $storageFolder): ?string
    {
        $source = database_path('seeders/assets/'.$assetRelativePath);

        if (! File::exists($source)) {
            return null;
        }

        $filename = basename($assetRelativePath);
        $destination = $storageFolder.'/'.$filename;

        Storage::disk('public')->makeDirectory($storageFolder);
        Storage::disk('public')->put($destination, File::get($source));

        return $destination;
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
