<?php

namespace App\Console\Commands;

use Aws\S3\S3Client;
use Illuminate\Console\Command;
use Throwable;

class MinioInitCommand extends Command
{
    protected $signature = 'minio:init';

    protected $description = 'Buat bucket MinIO jika belum ada dan aktifkan izin baca publik (read-only)';

    public function handle(): int
    {
        $config = config('filesystems.disks.minio');
        $profileConfig = config('filesystems.disks.minio_profile');
        $buckets = array_values(array_unique([
            (string) ($config['bucket'] ?? 'bugs-report'),
            (string) ($profileConfig['bucket'] ?? 'account-profile'),
        ]));
        $endpoint = (string) ($config['endpoint'] ?? 'http://127.0.0.1:9000');

        $this->info("Menghubungkan ke MinIO di {$endpoint} (bucket: " . implode(', ', $buckets) . ')...');

        try {
            $client = new S3Client([
                'version' => 'latest',
                'region' => $config['region'] ?? 'us-east-1',
                'endpoint' => $endpoint,
                'use_path_style_endpoint' => (bool) ($config['use_path_style_endpoint'] ?? true),
                'credentials' => [
                    'key' => (string) ($config['key'] ?? 'minioadmin'),
                    'secret' => (string) ($config['secret'] ?? 'minioadmin'),
                ],
            ]);

            foreach ($buckets as $bucket) {
                if (! $client->doesBucketExistV2($bucket)) {
                    $client->createBucket(['Bucket' => $bucket]);
                    $this->info("Bucket '{$bucket}' berhasil dibuat.");
                } else {
                    $this->line("Bucket '{$bucket}' sudah tersedia.");
                }

                $policy = json_encode([
                    'Version' => '2012-10-17',
                    'Statement' => [[
                        'Effect' => 'Allow',
                        'Principal' => ['AWS' => ['*']],
                        'Action' => ['s3:GetObject'],
                        'Resource' => ["arn:aws:s3:::{$bucket}/*"],
                    ]],
                ], JSON_THROW_ON_ERROR);

                $client->putBucketPolicy([
                    'Bucket' => $bucket,
                    'Policy' => $policy,
                ]);

                $this->info("Policy public-read untuk bucket '{$bucket}' berhasil diterapkan.");
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Gagal terhubung ke MinIO: ' . $e->getMessage());
            $this->line('Pastikan server MinIO di Ubuntu sudah berjalan (mis. port 9000).');

            return self::FAILURE;
        }
    }
}
