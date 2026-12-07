<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaStorage
{
    private static ?bool $minioReachable = null;

    public static function diskName(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    public static function isMinioReachable(): bool
    {
        if (self::$minioReachable !== null) {
            return self::$minioReachable;
        }

        // Jika disk minio sedang di-mock oleh Storage::fake() pada pengujian
        if (self::disk()->getAdapter() instanceof \League\Flysystem\Local\LocalFilesystemAdapter) {
            return true;
        }

        $endpoint = (string) config('filesystems.disks.minio.endpoint', 'http://127.0.0.1:9000');
        $parts = parse_url($endpoint);
        $host = $parts['host'] ?? '127.0.0.1';
        $port = $parts['port'] ?? (($parts['scheme'] ?? 'http') === 'https' ? 443 : 9000);

        $fp = @fsockopen($host, (int) $port, $errno, $errstr, 0.15);
        if (is_resource($fp)) {
            fclose($fp);

            return self::$minioReachable = true;
        }

        return self::$minioReachable = false;
    }

    public static function store(UploadedFile $file, string $directory): string
    {
        $disk = self::diskName();

        if ($disk === 'minio' && ! self::isMinioReachable()) {
            return (string) $file->store($directory, 'public');
        }

        try {
            $stored = $file->store($directory, $disk);
            if (is_string($stored) && $stored !== '') {
                return $stored;
            }
        } catch (\Throwable) {
            // Fallback ke disk public jika MinIO gagal dihubungi
        }

        if ($disk !== 'public') {
            return (string) $file->store($directory, 'public');
        }

        return '';
    }

    public static function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        $disk = self::diskName();

        if ($disk !== 'public' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);

            return;
        }

        if ($disk === 'minio' && ! self::isMinioReachable()) {
            return;
        }

        try {
            self::disk()->delete($path);
        } catch (\Throwable) {
            // Abaikan error koneksi saat menghapus dari disk utama
        }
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

        if (Storage::disk('public')->exists($path)) {
            return '/storage/' . ltrim($path, '/');
        }

        $configuredUrl = config("filesystems.disks.{$disk}.url");
        if (is_string($configuredUrl) && $configuredUrl !== '') {
            return rtrim($configuredUrl, '/') . '/' . ltrim($path, '/');
        }

        return self::disk()->url($path);
    }
}
