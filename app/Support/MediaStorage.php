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

    public static function diskNameForPath(?string $path = null): string
    {
        $disk = self::diskName();
        if ($disk !== 'minio') {
            return $disk;
        }

        // Saat pengujian menggunakan Storage::fake('minio'), pertahankan disk 'minio' agar mock tetap berlaku
        if (Storage::disk('minio')->getAdapter() instanceof \League\Flysystem\Local\LocalFilesystemAdapter
            && ! (Storage::disk('minio_profile')->getAdapter() instanceof \League\Flysystem\Local\LocalFilesystemAdapter)) {
            return 'minio';
        }

        $normalized = ltrim((string) $path, '/');
        if (str_starts_with($normalized, 'profile-photos')) {
            return 'minio_profile';
        }

        return 'minio';
    }

    public static function disk(?string $path = null): Filesystem
    {
        return Storage::disk(self::diskNameForPath($path));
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
        $disk = self::diskNameForPath($directory);

        if (str_starts_with($disk, 'minio') && ! self::isMinioReachable()) {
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

        $disk = self::diskNameForPath($path);

        if ($disk !== 'public' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);

            return;
        }

        if (str_starts_with($disk, 'minio') && ! self::isMinioReachable()) {
            return;
        }

        try {
            Storage::disk($disk)->delete($path);
        } catch (\Throwable) {
            // Abaikan error koneksi saat menghapus dari disk utama
        }
    }

    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $disk = self::diskNameForPath($path);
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

        return Storage::disk($disk)->url($path);
    }
}
