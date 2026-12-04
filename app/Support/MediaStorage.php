<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaStorage
{
    public static function diskName(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    public static function store(UploadedFile $file, string $directory): string
    {
        return (string) $file->store($directory, self::diskName());
    }

    public static function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        self::disk()->delete($path);
    }

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = self::diskName();
        if ($disk === 'public') {
            return '/storage/' . ltrim($path, '/');
        }

        $configuredUrl = config("filesystems.disks.{$disk}.url");
        if (is_string($configuredUrl) && $configuredUrl !== '') {
            return rtrim($configuredUrl, '/') . '/' . ltrim($path, '/');
        }

        return self::disk()->url($path);
    }
}
