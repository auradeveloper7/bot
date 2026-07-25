<?php

namespace App\Platform;

use App\Billing\SubscriptionPlanService;
use App\Enums\PlanStatus;
use App\Enums\Role;
use App\Enums\TemplateStatus;
use App\Enums\RuleBindingLayer;
use App\Models\Feature;
use App\Models\PlatformCardToCardSetting;
use App\Models\RuleBinding;
use App\Models\RuleDefinition;
use App\Models\SubscriptionPlan;
use App\Models\Template;
use App\Models\User;
use App\Payments\CardToCardDestination;
use App\Rules\RuleBindingService;
use Database\Seeders\DemoFeatureSeeder;
use Database\Seeders\DemoTemplateSeeder;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Idempotent production bootstrap — catalog + platform admin + base plan/bindings.
 * Never hardcodes secrets; card destination only when explicitly provided.
 */
final class ProductionBootstrapService
{
    public const DEFAULT_PLAN_SLUG = 'starter';

    public const DEFAULT_PLAN_NAME = 'Starter';

    public const DEFAULT_PLAN_PRICE_MINOR = 990_000;

    public const DEFAULT_TEMPLATE_SLUG = 'aura-classic';

    /** @var list<string> */
    private const TRIAL_FEATURE_KEYS = ['digital_delivery', 'order_notes'];

    /** @var list<string> */
    private const WEAK_PASSWORDS = [
        'password',
        'password123',
        'secret',
        'admin',
        'admin123',
        'qa-local-only',
        '12345678',
        '123456789012',
    ];

    public function __construct(
        private readonly SubscriptionPlanService $plans,
        private readonly RuleBindingService $bindings,
    ) {}

    /**
     * @param  array{
     *     admin_email: string,
     *     admin_name: string,
     *     admin_password: ?string,
     *     reset_admin_password: bool,
     *     plan_slug: string,
     *     plan_name: string,
     *     plan_price_minor: int,
     *     card_number: ?string,
     *     card_holder: ?string,
     *     card_instructions: ?string,
     *     enforce_production_guards: bool
     * }  $input
     * @return array{actions: list<array{status: string, message: string}>, warnings: list<string>}
     */
    public function bootstrap(array $input): array
    {
        $actions = [];
        $warnings = [];

        $email = strtolower(trim($input['admin_email']));
        $name = trim($input['admin_name']);
        $password = $input['admin_password'];
        $resetPassword = (bool) $input['reset_admin_password'];
        $planSlug = trim($input['plan_slug']);
        $planName = trim($input['plan_name']);
        $planPrice = (int) $input['plan_price_minor'];
        $enforceGuards = (bool) $input['enforce_production_guards'];

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('A valid --admin-email is required.');
        }

        if ($name === '') {
            throw new InvalidArgumentException('Admin name cannot be empty.');
        }

        if ($planSlug === '') {
            throw new InvalidArgumentException('Plan slug cannot be empty.');
        }

        if ($planPrice < 0) {
            throw new InvalidArgumentException('Plan price must be zero or a positive integer (minor units).');
        }

        if ($enforceGuards) {
            $this->assertProductionSafeIdentity($email);
        }

        $actions[] = $this->seedRules();
        $actions[] = $this->seedFeatures();
        $actions = array_merge($actions, $this->seedTemplates());

        $adminResult = $this->ensurePlatformAdmin(
            $email,
            $name,
            $password,
            $resetPassword,
            $enforceGuards,
        );
        $actions[] = $adminResult['action'];
        $admin = $adminResult['user'];

        $actions = array_merge($actions, $this->ensureBasePlan($admin, $planSlug, $planName, $planPrice));
        $actions = array_merge($actions, $this->ensurePlatformBindings($planSlug));

        $cardResult = $this->ensureCardDestination(
            $input['card_number'] ?? null,
            $input['card_holder'] ?? null,
            $input['card_instructions'] ?? null,
        );
        $actions = array_merge($actions, $cardResult['actions']);
        $warnings = array_merge($warnings, $cardResult['warnings']);

        return [
            'actions' => $actions,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function seedRules(): array
    {
        $before = RuleDefinition::query()->count();
        (new RuleCatalogSeeder)->run();
        $after = RuleDefinition::query()->count();

        if ($before === 0) {
            return ['status' => 'created', 'message' => "Rule catalog seeded ({$after} definitions)."];
        }

        return ['status' => 'updated', 'message' => "Rule catalog refreshed ({$after} definitions, was {$before})."];
    }

    /**
     * @return array{status: string, message: string}
     */
    private function seedFeatures(): array
    {
        $before = Feature::query()->count();
        (new DemoFeatureSeeder)->run();
        $after = Feature::query()->count();

        if ($before === 0) {
            return ['status' => 'created', 'message' => "Feature catalog seeded ({$after} features)."];
        }

        if ($after === $before) {
            return ['status' => 'skipped', 'message' => "Feature catalog already present ({$after} features)."];
        }

        return ['status' => 'updated', 'message' => "Feature catalog refreshed ({$after} features)."];
    }

    /**
     * @return list<array{status: string, message: string}>
     */
    private function seedTemplates(): array
    {
        $before = Template::query()->count();
        (new DemoTemplateSeeder)->run();

        $classic = Template::query()->where('slug', self::DEFAULT_TEMPLATE_SLUG)->first();
        $actions = [];

        if ($before === 0) {
            $actions[] = [
                'status' => 'created',
                'message' => 'Demo templates seeded (including '.self::DEFAULT_TEMPLATE_SLUG.').',
            ];
        } else {
            $actions[] = [
                'status' => 'skipped',
                'message' => 'Templates already present; DemoTemplateSeeder left existing rows idempotent.',
            ];
        }

        if ($classic === null || $classic->status !== TemplateStatus::Published) {
            if ($classic !== null) {
                $classic->status = TemplateStatus::Published;
                $classic->save();
                $actions[] = [
                    'status' => 'updated',
                    'message' => 'Template ['.self::DEFAULT_TEMPLATE_SLUG.'] published.',
                ];
            }
        } else {
            $actions[] = [
                'status' => 'skipped',
                'message' => 'Template ['.self::DEFAULT_TEMPLATE_SLUG.'] already published.',
            ];
        }

        return $actions;
    }

    /**
     * @return array{user: User, action: array{status: string, message: string}}
     */
    private function ensurePlatformAdmin(
        string $email,
        string $name,
        ?string $password,
        bool $resetPassword,
        bool $enforceGuards,
    ): array {
        $existing = User::query()->where('email', $email)->first();

        if ($existing === null) {
            if ($password === null || $password === '') {
                throw new InvalidArgumentException(
                    'Admin password is required to create a Platform Admin. Pass --admin-password, set AURA_BOOTSTRAP_ADMIN_PASSWORD, or provide it interactively.',
                );
            }

            $this->assertPasswordStrength($password, $enforceGuards);

            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
            $user->role = Role::PlatformAdmin;
            $user->email_verified_at = now();
            $user->save();

            return [
                'user' => $user->refresh(),
                'action' => [
                    'status' => 'created',
                    'message' => "Platform Admin created [{$email}].",
                ],
            ];
        }

        $changed = false;

        if ($existing->role !== Role::PlatformAdmin) {
            $existing->role = Role::PlatformAdmin;
            $changed = true;
        }

        if ($existing->email_verified_at === null) {
            $existing->email_verified_at = now();
            $changed = true;
        }

        if ($existing->name !== $name) {
            $existing->name = $name;
            $changed = true;
        }

        if ($resetPassword) {
            if ($password === null || $password === '') {
                throw new InvalidArgumentException(
                    '--reset-admin-password requires a password via --admin-password or AURA_BOOTSTRAP_ADMIN_PASSWORD.',
                );
            }
            $this->assertPasswordStrength($password, $enforceGuards);
            $existing->password = $password;
            $changed = true;
        }

        if ($changed) {
            $existing->save();

            return [
                'user' => $existing->refresh(),
                'action' => [
                    'status' => 'updated',
                    'message' => $resetPassword
                        ? "Platform Admin updated and password reset [{$email}]."
                        : "Platform Admin updated [{$email}].",
                ],
            ];
        }

        return [
            'user' => $existing,
            'action' => [
                'status' => 'skipped',
                'message' => "Platform Admin already present [{$email}]; no changes.",
            ],
        ];
    }

    /**
     * @return list<array{status: string, message: string}>
     */
    private function ensureBasePlan(User $admin, string $slug, string $name, int $priceMinor): array
    {
        $actions = [];
        $plan = SubscriptionPlan::query()->where('slug', $slug)->first();

        if ($plan === null) {
            $plan = $this->plans->create($admin, [
                'name' => $name,
                'slug' => $slug,
                'billing_period' => 'monthly',
                'price_minor' => $priceMinor,
                'currency' => 'IRR',
                'trial_days' => 14,
                'configuration' => [
                    'schema_version' => 1,
                    'feature_keys' => self::TRIAL_FEATURE_KEYS,
                    'rule_keys' => [],
                ],
            ]);
            $actions[] = [
                'status' => 'created',
                'message' => "Subscription plan [{$slug}] created as draft.",
            ];
        } else {
            $actions[] = [
                'status' => 'skipped',
                'message' => "Subscription plan [{$slug}] already exists; not duplicated.",
            ];
        }

        if ($plan->status !== PlanStatus::Published) {
            $this->plans->publish($admin, $plan);
            $actions[] = [
                'status' => 'updated',
                'message' => "Subscription plan [{$slug}] published.",
            ];
        } else {
            $actions[] = [
                'status' => 'skipped',
                'message' => "Subscription plan [{$slug}] already published.",
            ];
        }

        return $actions;
    }

    /**
     * @return list<array{status: string, message: string}>
     */
    private function ensurePlatformBindings(string $planSlug): array
    {
        return [
            $this->ensureListBinding('subscription.plans_enabled', [$planSlug]),
            $this->ensureListBinding('trial.capability_pack', self::TRIAL_FEATURE_KEYS),
        ];
    }

    /**
     * @param  list<string>  $desired
     * @return array{status: string, message: string}
     */
    private function ensureListBinding(string $ruleKey, array $desired): array
    {
        $existing = RuleBinding::query()
            ->where('rule_key', $ruleKey)
            ->where('layer', RuleBindingLayer::Platform)
            ->where('subject_id', 0)
            ->first();

        $current = is_array($existing?->value) ? array_values($existing->value) : null;
        $normalizedDesired = array_values($desired);

        if ($current !== null && $current === $normalizedDesired) {
            return [
                'status' => 'skipped',
                'message' => "Platform binding [{$ruleKey}] already set.",
            ];
        }

        $this->bindings->bindPlatform($ruleKey, $normalizedDesired);

        return [
            'status' => $existing === null ? 'created' : 'updated',
            'message' => "Platform binding [{$ruleKey}] => [".implode(', ', $normalizedDesired).'].',
        ];
    }

    /**
     * @return array{actions: list<array{status: string, message: string}>, warnings: list<string>}
     */
    private function ensureCardDestination(?string $number, ?string $holder, ?string $instructions): array
    {
        $number = $number !== null ? trim($number) : '';
        $holder = $holder !== null ? trim($holder) : '';
        $instructions = $instructions !== null ? trim($instructions) : '';

        $anyProvided = $number !== '' || $holder !== '' || $instructions !== '';

        if ($anyProvided) {
            try {
                $normalized = CardToCardDestination::normalizeWritableInput(
                    $number !== '' ? $number : null,
                    $holder !== '' ? $holder : null,
                    $instructions !== '' ? $instructions : null,
                    required: true,
                );
            } catch (ValidationException $e) {
                $messages = collect($e->errors())->flatten()->implode(' ');
                throw new InvalidArgumentException('Invalid Aura card-to-card input: '.$messages);
            }

            $before = PlatformCardToCardSetting::current();
            PlatformCardToCardSetting::upsertDestination($normalized);
            $lastFour = CardToCardDestination::lastFour($normalized['card_number']);

            return [
                'actions' => [[
                    'status' => $before === null ? 'created' : 'updated',
                    'message' => 'Aura card-to-card destination saved (ending '.$lastFour.').',
                ]],
                'warnings' => [],
            ];
        }

        if (CardToCardDestination::platformIsConfigured()) {
            $current = PlatformCardToCardSetting::current();
            $digits = is_string($current?->card_number) ? $current->card_number : '';

            return [
                'actions' => [[
                    'status' => 'skipped',
                    'message' => 'Aura card-to-card already configured (ending '.CardToCardDestination::lastFour($digits).').',
                ]],
                'warnings' => [],
            ];
        }

        return [
            'actions' => [[
                'status' => 'skipped',
                'message' => 'Aura card-to-card destination not provided; left unconfigured.',
            ]],
            'warnings' => [
                'WARNING: Aura platform card-to-card is NOT configured. Subscription card-to-card payments will fail until you set it via `php artisan aura:bootstrap-production --card-number=... --card-holder=...` or Platform → Card to Card settings. No fake card was created.',
            ],
        ];
    }

    private function assertProductionSafeIdentity(string $email): void
    {
        $blockedSuffixes = ['.test', '.example', '.invalid', '.localhost'];
        foreach ($blockedSuffixes as $suffix) {
            if (str_ends_with($email, $suffix)) {
                throw new InvalidArgumentException(
                    "Production bootstrap refuses experimental email domains (*{$suffix}).",
                );
            }
        }

        $local = strstr($email, '@', true) ?: '';
        if (in_array($local, ['test', 'qa', 'demo', 'example'], true)) {
            throw new InvalidArgumentException(
                'Production bootstrap refuses test/qa/demo admin local-parts.',
            );
        }
    }

    private function assertPasswordStrength(string $password, bool $enforceGuards): void
    {
        if (strlen($password) < 12) {
            throw new InvalidArgumentException('Admin password must be at least 12 characters.');
        }

        if (in_array(strtolower($password), self::WEAK_PASSWORDS, true)) {
            throw new InvalidArgumentException('Admin password is too weak / reserved for local QA.');
        }

        if ($enforceGuards && Hash::isHashed($password)) {
            throw new InvalidArgumentException('Pass a plaintext password; hashing is applied by the User model.');
        }
    }
}
