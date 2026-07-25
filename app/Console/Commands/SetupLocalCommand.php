<?php

namespace App\Console\Commands;

use Database\Seeders\LocalQaSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/**
 * Local-only QA bootstrap — never run in production.
 *
 *   php artisan aura:setup-local
 */
class SetupLocalCommand extends Command
{
    protected $signature = 'aura:setup-local
                            {--skip-migrate : Skip pending migrations}
                            {--skip-seed : Skip LocalQaSeeder}
                            {--force : Allow when APP_DEBUG is false (still blocked in production)}';

    protected $description = 'Prepare Aura V1 local QA environment (migrate, seed, storage link, print URLs)';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Refused: aura:setup-local cannot run in production.');

            return self::FAILURE;
        }

        if (! app()->environment(['local', 'testing']) && ! $this->option('force')) {
            $this->error('Refused: APP_ENV must be local (or pass --force for staging-like local).');

            return self::FAILURE;
        }

        if (! config('app.debug') && ! app()->environment('testing') && ! $this->option('force')) {
            $this->error('Refused: APP_DEBUG must be true for local QA setup (or pass --force).');

            return self::FAILURE;
        }

        $this->info('Aura local QA setup');
        $this->line('Environment: '.app()->environment().' | debug='.(config('app.debug') ? 'true' : 'false'));
        $this->newLine();

        $this->ensureAppKey();
        $this->ensureSqliteFile();

        if (! $this->option('skip-migrate')) {
            $this->components->task('Running pending migrations', function () {
                Artisan::call('migrate', ['--force' => true]);
            });
            if (trim(Artisan::output()) !== '') {
                $this->line(trim(Artisan::output()));
            }
        }

        $this->components->task('Ensuring storage:link', function () {
            if (! File::exists(public_path('storage'))) {
                Artisan::call('storage:link');
            }
        });

        $this->components->task('Clearing stale config/route/view caches', function () {
            Artisan::call('optimize:clear');
        });

        if (! $this->option('skip-seed')) {
            $this->components->task('Seeding LocalQaSeeder (idempotent)', function () {
                Artisan::call('db:seed', [
                    '--class' => LocalQaSeeder::class,
                    '--force' => true,
                ]);
            });
            $seedOut = trim(Artisan::output());
            if ($seedOut !== '') {
                $this->line($seedOut);
            }
        }

        $this->newLine();
        $this->printBanner();

        return self::SUCCESS;
    }

    private function ensureAppKey(): void
    {
        $key = (string) config('app.key');
        if ($key !== '') {
            $this->components->info('APP_KEY present');

            return;
        }

        $this->components->task('Generating APP_KEY', function () {
            Artisan::call('key:generate', ['--force' => true]);
        });
    }

    private function ensureSqliteFile(): void
    {
        if (config('database.default') !== 'sqlite') {
            return;
        }

        $database = config('database.connections.sqlite.database');
        if (! is_string($database) || $database === '' || $database === ':memory:') {
            return;
        }

        if (! File::exists($database)) {
            File::ensureDirectoryExists(dirname($database));
            File::put($database, '');
            $this->components->info('Created SQLite database file');
        }
    }

    private function printBanner(): void
    {
        $base = rtrim((string) config('app.url'), '/');
        $slug = LocalQaSeeder::QA_STORE_SLUG;
        $password = LocalQaSeeder::QA_PASSWORD;

        $this->info('=== Local QA ready (fake credentials only) ===');
        $this->table(
            ['Role', 'Email', 'Password'],
            [
                ['Platform Admin', 'qa-platform@local.test', $password],
                ['Store Owner', 'qa-owner@local.test', $password],
                ['Store Admin', 'qa-store-admin@local.test', $password],
                ['Customer', 'qa-customer@local.test', $password],
                ['Customer 2', 'qa-customer-2@local.test', $password],
            ],
        );

        $this->line('Base URL: '.$base);
        $this->line('Login: '.$base.'/login');
        $this->line('Owner dashboard: '.$base.'/owner');
        $this->line('Platform overview: '.$base.'/platform');
        $this->line('Mini App boot: '.$base.'/m/'.$slug.'/');
        $this->line('Mini App local preview (no real Telegram): '.$base.'/m/'.$slug.'/local-preview');
        $this->line('Fake bot token (local only): '.LocalQaSeeder::QA_BOT_TOKEN);
        $this->newLine();
        $this->comment('Daily run: php artisan serve  |  npm run dev  |  php artisan queue:work  |  php artisan schedule:work');
        $this->comment('Docs: .project-brain/local/AURA_LOCAL_TESTING.md');
        $this->warn('This dataset is for local QA only. Never use these passwords or tokens in production.');
    }
}
