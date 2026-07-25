<?php

namespace App\Operations;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Creates timestamped DB + private-file backups outside the public web root.
 */
final class BackupService
{
    public function __construct(
        private readonly ProductionReadinessChecker $readiness,
    ) {}

    /**
     * @return array{path: string, files: list<string>}
     */
    public function run(?int $retentionDays = null): array
    {
        $retentionDays ??= (int) env('BACKUP_RETENTION_DAYS', 7);
        if ($retentionDays < 1) {
            $retentionDays = 7;
        }

        $root = $this->readiness->backupRoot();
        if ($this->readiness->isInsidePublicPath($root)) {
            throw new RuntimeException('Refusing to write backups inside the public web root.');
        }

        if (! is_dir($root) && ! mkdir($root, 0775, true) && ! is_dir($root)) {
            throw new RuntimeException('Unable to create backup root directory.');
        }

        $stamp = now()->format('Ymd_His');
        $dir = $root.DIRECTORY_SEPARATOR.'aura_'.$stamp;
        if (! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('Unable to create backup directory.');
        }

        $created = [];

        try {
            $created[] = $this->backupDatabase($dir);
            $created[] = $this->backupPrivateFiles($dir);
        } catch (Throwable $e) {
            Log::error('aura.backup_failed', [
                'message' => $e->getMessage(),
                'directory' => $dir,
            ]);
            throw $e;
        }

        $this->prune($root, $retentionDays);

        return [
            'path' => $dir,
            'files' => array_values(array_filter($created)),
        ];
    }

    private function backupDatabase(string $dir): string
    {
        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");

        if ($driver === 'sqlite') {
            $database = (string) config("database.connections.{$connection}.database");
            if ($database === ':memory:' || $database === '') {
                $placeholder = $dir.DIRECTORY_SEPARATOR.'database.txt';
                File::put($placeholder, "sqlite_memory_skip\nconnection={$connection}\n");

                return $placeholder;
            }

            $target = $dir.DIRECTORY_SEPARATOR.'database.sqlite';
            if (! is_file($database)) {
                throw new RuntimeException('SQLite database file not found for backup.');
            }
            if (! copy($database, $target)) {
                throw new RuntimeException('Failed to copy SQLite database file.');
            }

            return $target;
        }

        if ($driver === 'pgsql') {
            $target = $dir.DIRECTORY_SEPARATOR.'database.dump';
            $host = (string) config("database.connections.{$connection}.host");
            $port = (string) config("database.connections.{$connection}.port");
            $database = (string) config("database.connections.{$connection}.database");
            $username = (string) config("database.connections.{$connection}.username");
            $password = (string) config("database.connections.{$connection}.password");

            $command = sprintf(
                'pg_dump -h %s -p %s -U %s -Fc -f %s %s',
                escapeshellarg($host),
                escapeshellarg($port),
                escapeshellarg($username),
                escapeshellarg($target),
                escapeshellarg($database),
            );

            $previous = getenv('PGPASSWORD');
            putenv('PGPASSWORD='.$password);
            $exit = 0;
            $output = [];
            exec($command.' 2>&1', $output, $exit);
            if ($previous === false) {
                putenv('PGPASSWORD');
            } else {
                putenv('PGPASSWORD='.$previous);
            }

            if ($exit !== 0 || ! is_file($target)) {
                throw new RuntimeException('pg_dump failed. Ensure pg_dump is installed and DB credentials are valid.');
            }

            return $target;
        }

        throw new RuntimeException("Unsupported database driver for backup: {$driver}");
    }

    private function backupPrivateFiles(string $dir): string
    {
        $private = storage_path('app/private');
        if (! is_dir($private)) {
            mkdir($private, 0775, true);
        }

        $target = $dir.DIRECTORY_SEPARATOR.'private_files.zip';
        $zip = new ZipArchive;
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create private files zip archive.');
        }

        $files = File::allFiles($private);
        foreach ($files as $file) {
            $relative = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($private))), '/');
            $zip->addFile($file->getPathname(), $relative !== '' ? $relative : $file->getFilename());
        }

        // Keep archive valid even when private dir is empty.
        if ($files === []) {
            $zip->addFromString('.keep', '');
        }

        $zip->close();

        return $target;
    }

    private function prune(string $root, int $retentionDays): void
    {
        $cutoff = now()->subDays($retentionDays)->getTimestamp();

        foreach (File::directories($root) as $directory) {
            $name = basename($directory);
            if (! str_starts_with($name, 'aura_')) {
                continue;
            }

            if (File::lastModified($directory) < $cutoff) {
                File::deleteDirectory($directory);
            }
        }
    }
}
