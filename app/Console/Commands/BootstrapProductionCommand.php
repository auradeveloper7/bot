<?php

namespace App\Console\Commands;

use App\Platform\ProductionBootstrapService;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

/**
 * Secure, idempotent production bootstrap for Aura V1 platform baseline data.
 *
 * Usage (non-interactive):
 *   php artisan aura:bootstrap-production \
 *     --admin-email=ops@example.com \
 *     --admin-password="$AURA_BOOTSTRAP_ADMIN_PASSWORD" \
 *     --no-interaction
 *
 * Optional card (never hardcoded in repo):
 *   --card-number=... --card-holder=... --card-instructions=...
 */
class BootstrapProductionCommand extends Command
{
    protected $signature = 'aura:bootstrap-production
                            {--admin-email= : Platform admin email (or AURA_BOOTSTRAP_ADMIN_EMAIL)}
                            {--admin-name=Platform Admin : Platform admin display name}
                            {--admin-password= : Platform admin password (or AURA_BOOTSTRAP_ADMIN_PASSWORD)}
                            {--reset-admin-password : Reset password when the admin already exists}
                            {--plan-slug=starter : Base published plan slug}
                            {--plan-name=Starter : Base plan display name}
                            {--plan-price-minor=990000 : Plan price in minor currency units}
                            {--card-number= : Aura destination card number (or AURA_BOOTSTRAP_CARD_NUMBER)}
                            {--card-holder= : Aura card holder name (or AURA_BOOTSTRAP_CARD_HOLDER)}
                            {--card-instructions= : Optional transfer instructions (or AURA_BOOTSTRAP_CARD_INSTRUCTIONS)}';

    protected $description = 'Bootstrap Aura V1 production baseline (admin, plan, templates, rules, optional card)';

    public function handle(ProductionBootstrapService $bootstrap): int
    {
        try {
            $email = $this->resolveStringOption('admin-email', 'AURA_BOOTSTRAP_ADMIN_EMAIL');
            $password = $this->resolvePassword();
            $cardNumber = $this->resolveStringOption('card-number', 'AURA_BOOTSTRAP_CARD_NUMBER', allowEmpty: true);
            $cardHolder = $this->resolveStringOption('card-holder', 'AURA_BOOTSTRAP_CARD_HOLDER', allowEmpty: true);
            $cardInstructions = $this->resolveStringOption('card-instructions', 'AURA_BOOTSTRAP_CARD_INSTRUCTIONS', allowEmpty: true);

            $result = $bootstrap->bootstrap([
                'admin_email' => $email ?? '',
                'admin_name' => (string) $this->option('admin-name'),
                'admin_password' => $password,
                'reset_admin_password' => (bool) $this->option('reset-admin-password'),
                'plan_slug' => (string) $this->option('plan-slug'),
                'plan_name' => (string) $this->option('plan-name'),
                'plan_price_minor' => (int) $this->option('plan-price-minor'),
                'card_number' => $cardNumber,
                'card_holder' => $cardHolder,
                'card_instructions' => $cardInstructions,
                'enforce_production_guards' => app()->environment('production'),
            ]);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (Throwable $e) {
            report($e);
            $this->error('Bootstrap failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info('Aura production bootstrap finished.');
        $this->newLine();

        foreach ($result['actions'] as $action) {
            $label = strtoupper($action['status']);
            $line = "[{$label}] {$action['message']}";
            match ($action['status']) {
                'created' => $this->info($line),
                'updated' => $this->line($line),
                default => $this->comment($line),
            };
        }

        if ($result['warnings'] !== []) {
            $this->newLine();
            foreach ($result['warnings'] as $warning) {
                $this->warn($warning);
            }
        }

        $this->newLine();
        $this->line('Next: log in to /platform, confirm plans/templates, and configure card-to-card if warned.');

        return self::SUCCESS;
    }

    private function resolvePassword(): ?string
    {
        $fromOption = $this->option('admin-password');
        if (is_string($fromOption) && $fromOption !== '') {
            return $fromOption;
        }

        $fromEnv = env('AURA_BOOTSTRAP_ADMIN_PASSWORD');
        if (is_string($fromEnv) && $fromEnv !== '') {
            return $fromEnv;
        }

        if ($this->option('no-interaction')) {
            return null;
        }

        if (! $this->input->isInteractive()) {
            return null;
        }

        $secret = $this->secret('Platform admin password (min 12 chars, leave empty to skip when admin exists)');

        return is_string($secret) && $secret !== '' ? $secret : null;
    }

    private function resolveStringOption(string $option, string $envKey, bool $allowEmpty = false): ?string
    {
        $fromOption = $this->option($option);
        if (is_string($fromOption) && $fromOption !== '') {
            return $fromOption;
        }

        $fromEnv = env($envKey);
        if (is_string($fromEnv) && $fromEnv !== '') {
            return $fromEnv;
        }

        if ($allowEmpty) {
            return null;
        }

        if ($option === 'admin-email' && ! $this->option('no-interaction') && $this->input->isInteractive()) {
            $asked = $this->ask('Platform admin email');

            return is_string($asked) ? trim($asked) : null;
        }

        return null;
    }
}
