<?php

namespace App\Operations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Validates Aura production configuration and optional live dependency probes.
 * Never returns or logs secret values.
 */
final class ProductionReadinessChecker
{
    /**
     * @return array{
     *     ok: bool,
     *     failures: list<string>,
     *     warnings: list<string>,
     *     checks: list<array{name: string, status: string, message: string}>
     * }
     */
    public function check(bool $dryRun = false, bool $requireProductionEnv = true): array
    {
        $checks = [];
        $failures = [];
        $warnings = [];

        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');
        $url = rtrim((string) config('app.url'), '/');
        $key = (string) config('app.key');

        if ($requireProductionEnv) {
            if ($env !== 'production') {
                $failures[] = 'APP_ENV must be production.';
                $checks[] = $this->row('app_env', 'fail', 'APP_ENV is not production.');
            } else {
                $checks[] = $this->row('app_env', 'ok', 'APP_ENV=production.');
            }
        } else {
            $checks[] = $this->row('app_env', 'ok', "APP_ENV={$env} (non-production allowed).");
        }

        if ($debug) {
            $failures[] = 'APP_DEBUG must be false for production readiness.';
            $checks[] = $this->row('app_debug', 'fail', 'APP_DEBUG is true.');
        } else {
            $checks[] = $this->row('app_debug', 'ok', 'APP_DEBUG=false.');
        }

        if ($url === '' || ! preg_match('#^https://.+#i', $url)) {
            $failures[] = 'APP_URL must be a public HTTPS URL (https://...).';
            $checks[] = $this->row('app_url', 'fail', 'APP_URL is missing or not HTTPS.');
        } else {
            $checks[] = $this->row('app_url', 'ok', 'APP_URL uses HTTPS.');
        }

        if ($key === '' || $key === 'base64:' || strlen($key) < 16) {
            $failures[] = 'APP_KEY is missing or invalid.';
            $checks[] = $this->row('app_key', 'fail', 'APP_KEY is not set.');
        } else {
            $checks[] = $this->row('app_key', 'ok', 'APP_KEY is set.');
        }

        $queue = (string) config('queue.default');
        if ($requireProductionEnv && $queue !== 'redis') {
            $failures[] = 'QUEUE_CONNECTION must be redis in production.';
            $checks[] = $this->row('queue', 'fail', "QUEUE_CONNECTION={$queue}; expected redis.");
        } elseif ($queue !== 'redis') {
            $warnings[] = "QUEUE_CONNECTION is [{$queue}]; production should use redis.";
            $checks[] = $this->row('queue', 'warn', "QUEUE_CONNECTION={$queue}.");
        } else {
            $checks[] = $this->row('queue', 'ok', 'QUEUE_CONNECTION=redis.');
        }

        $session = (string) config('session.driver');
        $cache = (string) config('cache.default');
        if ($requireProductionEnv && ($session !== 'redis' || $cache !== 'redis')) {
            $warnings[] = 'SESSION_DRIVER and CACHE_STORE should be redis in production.';
            $checks[] = $this->row('session_cache', 'warn', "session={$session}, cache={$cache}.");
        } else {
            $checks[] = $this->row('session_cache', 'ok', "session={$session}, cache={$cache}.");
        }

        foreach ($this->requiredStoragePaths() as $label => $path) {
            if (! is_dir($path)) {
                if (! @mkdir($path, 0775, true) && ! is_dir($path)) {
                    $failures[] = "Storage path missing and could not be created: {$label}.";
                    $checks[] = $this->row('storage_'.$label, 'fail', "Missing: {$label}.");
                    continue;
                }
            }

            if (! is_writable($path)) {
                $failures[] = "Storage path not writable: {$label}.";
                $checks[] = $this->row('storage_'.$label, 'fail', "Not writable: {$label}.");
            } else {
                $checks[] = $this->row('storage_'.$label, 'ok', "Writable: {$label}.");
            }
        }

        $backupRoot = $this->backupRoot();
        if ($this->isInsidePublicPath($backupRoot)) {
            $failures[] = 'Backup path must not be inside the public web root.';
            $checks[] = $this->row('backup_path', 'fail', 'Backup path is under public/.');
        } else {
            $checks[] = $this->row('backup_path', 'ok', 'Backup path is outside public/.');
        }

        $manifest = public_path('build/manifest.json');
        if (! is_file($manifest)) {
            $warnings[] = 'public/build/manifest.json missing — run npm run build before go-live.';
            $checks[] = $this->row('frontend_build', 'warn', 'Vite manifest missing.');
        } else {
            $checks[] = $this->row('frontend_build', 'ok', 'Vite manifest present.');
        }

        $publicLink = public_path('storage');
        if (! file_exists($publicLink)) {
            $warnings[] = 'public/storage link missing — run php artisan storage:link for public logos.';
            $checks[] = $this->row('storage_link', 'warn', 'storage:link not present.');
        } else {
            $checks[] = $this->row('storage_link', 'ok', 'public/storage link present.');
        }

        if (! $dryRun) {
            $db = $this->probeDatabase();
            $checks[] = $db;
            if ($db['status'] === 'fail') {
                $failures[] = $db['message'];
            }

            $redisRequired = $queue === 'redis' || $session === 'redis' || $cache === 'redis';
            $redis = $this->probeRedis($redisRequired);
            $checks[] = $redis;
            if ($redis['status'] === 'fail') {
                $failures[] = $redis['message'];
            } elseif ($redis['status'] === 'warn') {
                $warnings[] = $redis['message'];
            }
        } else {
            $checks[] = $this->row('database', 'skipped', 'Dry-run: DB probe skipped.');
            $checks[] = $this->row('redis', 'skipped', 'Dry-run: Redis probe skipped.');
        }

        if ($requireProductionEnv && preg_match('#^https://#i', $url)) {
            $checks[] = $this->row(
                'telegram_webhook',
                'ok',
                'APP_URL is HTTPS — Telegram webhook/menu sync may run on bot connect.',
            );
        } elseif (! preg_match('#^https://#i', $url)) {
            $warnings[] = 'Telegram webhook sync requires a public HTTPS APP_URL; do not expect webhooks until HTTPS is ready.';
            $checks[] = $this->row('telegram_webhook', 'warn', 'Webhook sync not safe without HTTPS APP_URL.');
        }

        return [
            'ok' => $failures === [],
            'failures' => $failures,
            'warnings' => $warnings,
            'checks' => $checks,
        ];
    }

    /**
     * @return array{app: string, database: string, redis: string, status: string}
     */
    public function healthPayload(): array
    {
        $app = 'ok';
        $database = $this->probeDatabase()['status'] === 'ok' ? 'ok' : 'error';

        $queue = (string) config('queue.default');
        $session = (string) config('session.driver');
        $cache = (string) config('cache.default');
        $redisRequired = $queue === 'redis' || $session === 'redis' || $cache === 'redis';
        $redisProbe = $this->probeRedis($redisRequired);
        $redis = match ($redisProbe['status']) {
            'ok' => 'ok',
            'skipped' => 'skipped',
            default => 'error',
        };

        $status = 'ok';
        if ($database === 'error') {
            $status = 'error';
        } elseif ($redis === 'error') {
            $status = 'error';
        }

        return [
            'status' => $status,
            'service' => 'aura',
            'checks' => [
                'app' => $app,
                'database' => $database,
                'redis' => $redis,
            ],
        ];
    }

    public function backupRoot(): string
    {
        $configured = env('BACKUP_PATH');
        if (is_string($configured) && trim($configured) !== '') {
            return rtrim(trim($configured), DIRECTORY_SEPARATOR);
        }

        return storage_path('backups');
    }

    /**
     * @return array<string, string>
     */
    public function requiredStoragePaths(): array
    {
        return [
            'private' => storage_path('app/private'),
            'public' => storage_path('app/public'),
            'framework_cache' => storage_path('framework/cache'),
            'framework_sessions' => storage_path('framework/sessions'),
            'framework_views' => storage_path('framework/views'),
            'logs' => storage_path('logs'),
            'backups' => $this->backupRoot(),
        ];
    }

    public function isInsidePublicPath(string $path): bool
    {
        $public = realpath(public_path()) ?: public_path();
        $resolved = realpath($path) ?: $path;
        $public = str_replace('\\', '/', $public);
        $resolved = str_replace('\\', '/', $resolved);

        return str_starts_with($resolved, rtrim($public, '/').'/')
            || $resolved === rtrim($public, '/');
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function probeDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            DB::select('select 1');

            return $this->row('database', 'ok', 'Database connection OK.');
        } catch (Throwable) {
            return $this->row('database', 'fail', 'Database connection failed.');
        }
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function probeRedis(bool $required): array
    {
        if (! $required) {
            return $this->row('redis', 'skipped', 'Redis not required by current drivers.');
        }

        try {
            $pong = Redis::connection()->ping();
            $ok = $pong === true || $pong === 'PONG' || $pong === '+PONG';

            if (! $ok) {
                return $this->row('redis', 'fail', 'Redis ping failed.');
            }

            return $this->row('redis', 'ok', 'Redis connection OK.');
        } catch (Throwable) {
            return $this->row('redis', 'fail', 'Redis connection failed.');
        }
    }

    /**
     * @return array{name: string, status: string, message: string}
     */
    private function row(string $name, string $status, string $message): array
    {
        return [
            'name' => $name,
            'status' => $status,
            'message' => $message,
        ];
    }
}
