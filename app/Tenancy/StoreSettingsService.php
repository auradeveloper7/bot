<?php

namespace App\Tenancy;

use App\Models\Store;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Trusted store profile/settings updates with tenant isolation (Never trust client store_id).
 */
final class StoreSettingsService
{
    /** @var list<string> */
    public const SAFE_FIELDS = [
        'description',
        'primary_color',
        'default_language',
        'default_currency',
        'price_display_unit',
        'timezone',
        'contact_username',
        'support_phone',
        'contact_instagram',
    ];

    /** @var list<string> */
    public const OWNER_FIELDS = [
        'name',
        'slug',
    ];

    public function __construct(
        private readonly BusinessRuleEngine $rules,
        private readonly StoreLogoStorage $logos,
        private readonly CurrentStoreResolver $stores,
    ) {}

    /**
     * Resolve the actor's store without trusting request store_id (owners/admins).
     * Platform admins must use updateForStore with an already-authorized Store.
     */
    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

        if ($store === null || ! Gate::forUser($actor)->allows('view', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateForActor(User $actor, array $input, ?UploadedFile $logo = null, bool $removeLogo = false): Store
    {
        $store = $this->resolveCurrentStore($actor);

        return $this->updateForStore($actor, $store, $input, $logo, $removeLogo);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function updateForStore(
        User $actor,
        Store $store,
        array $input,
        ?UploadedFile $logo = null,
        bool $removeLogo = false,
    ): Store {
        if (! Gate::forUser($actor)->allows('updateSettings', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $canSensitive = Gate::forUser($actor)->allows('updateSensitiveSettings', $store);
        $payload = $this->filterPayload($input, $canSensitive);

        $this->validateBusinessRules($store, $payload);
        $this->assertSlugAvailable($store, $payload['slug'] ?? null);

        // Store owners never configure timezone; always Asia/Tehran.
        $payload['timezone'] = 'Asia/Tehran';

        if (array_key_exists('price_display_unit', $payload)) {
            $unit = is_string($payload['price_display_unit'])
                ? strtolower(trim($payload['price_display_unit']))
                : '';
            $payload['price_display_unit'] = in_array($unit, ['rial', 'toman'], true)
                ? $unit
                : 'toman';
            // Monetary storage remains IRR regardless of display unit.
            $payload['default_currency'] = 'IRR';
        }

        return DB::transaction(function () use ($store, $payload, $logo, $removeLogo): Store {
            $locked = Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();
            $previousStatus = $locked->status;
            $previousLogo = $locked->logo_path;

            if ($logo !== null) {
                $newPath = $this->logos->store($locked, $logo);
                $payload['logo_path'] = $newPath;
            } elseif ($removeLogo) {
                $payload['logo_path'] = null;
            }

            $locked->fill($payload);
            // Status is never writable via settings.
            $locked->status = $previousStatus;
            $locked->save();

            if (array_key_exists('logo_path', $payload) && $previousLogo !== null && $previousLogo !== $locked->logo_path) {
                $this->logos->deleteIfOwned($locked, $previousLogo);
            }

            return $locked->refresh();
        });
    }

    /**
     * Safe array for Inertia — public logo URL only, never raw private paths as secrets.
     *
     * @return array<string, mixed>
     */
    public function toSettingsPayload(Store $store): array
    {
        $unit = $store->price_display_unit === 'rial' ? 'rial' : 'toman';

        return [
            'id' => $store->id,
            'name' => $store->name,
            'slug' => $store->slug,
            'store_path' => '/m/'.$store->slug,
            'description' => $store->description,
            'logo_url' => $this->logos->publicUrl($store->logo_path),
            'has_logo' => $store->logo_path !== null && $store->logo_path !== '',
            'primary_color' => $store->primary_color,
            'default_language' => $store->default_language ?: 'fa',
            'default_currency' => 'IRR',
            'price_display_unit' => $unit,
            'support_phone' => $store->support_phone,
            'contact_telegram' => $store->contact_username,
            'contact_instagram' => $store->contact_instagram,
            'status' => $store->status?->value,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function filterPayload(array $input, bool $canSensitive): array
    {
        $allowed = self::SAFE_FIELDS;
        if ($canSensitive) {
            $allowed = array_merge(self::OWNER_FIELDS, self::SAFE_FIELDS);
        }

        $payload = [];
        foreach ($allowed as $field) {
            if (! array_key_exists($field, $input)) {
                continue;
            }
            $payload[$field] = $input[$field];
        }

        if (isset($payload['name']) && is_string($payload['name'])) {
            $payload['name'] = trim($payload['name']);
        }

        if (isset($payload['slug']) && is_string($payload['slug'])) {
            $payload['slug'] = Str::slug($payload['slug']);
        }

        if (isset($payload['contact_username']) && is_string($payload['contact_username'])) {
            $payload['contact_username'] = ltrim(trim($payload['contact_username']), '@');
        }

        if (isset($payload['contact_instagram']) && is_string($payload['contact_instagram'])) {
            $payload['contact_instagram'] = ltrim(trim($payload['contact_instagram']), '@');
            if ($payload['contact_instagram'] === '') {
                $payload['contact_instagram'] = null;
            }
        }

        if (isset($payload['support_phone']) && is_string($payload['support_phone'])) {
            $payload['support_phone'] = trim($payload['support_phone']);
            if ($payload['support_phone'] === '') {
                $payload['support_phone'] = null;
            }
        }

        if (array_key_exists('description', $payload) && is_string($payload['description']) && $payload['description'] === '') {
            $payload['description'] = null;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function validateBusinessRules(Store $store, array $payload): void
    {
        $context = new EvaluationContext(storeId: $store->id);

        if (array_key_exists('default_language', $payload) && $payload['default_language'] !== null && $payload['default_language'] !== '') {
            $decision = $this->rules->evaluate(
                'i18n.platform_language_catalog',
                new EvaluationContext(storeId: $store->id, candidate: $payload['default_language']),
            );
            if ($decision->denied()) {
                throw ValidationException::withMessages([
                    'default_language' => 'The selected language is not supported.',
                ]);
            }
        }

        if (array_key_exists('default_currency', $payload) && $payload['default_currency'] !== null && $payload['default_currency'] !== '') {
            $decision = $this->rules->evaluate(
                'money.platform_currency_catalog',
                new EvaluationContext(storeId: $store->id, candidate: $payload['default_currency']),
            );
            if ($decision->denied()) {
                throw ValidationException::withMessages([
                    'default_currency' => 'The selected currency is not supported.',
                ]);
            }
        }

        // Configurable defaults from M16 (informational limits remain owned by M11; we only validate candidates).
        unset($context);
    }

    private function assertSlugAvailable(Store $store, mixed $slug): void
    {
        if (! is_string($slug) || $slug === '') {
            return;
        }

        $taken = Store::query()
            ->where('slug', $slug)
            ->whereKeyNot($store->id)
            ->exists();

        if ($taken) {
            throw ValidationException::withMessages([
                'slug' => 'This store slug is already taken.',
            ]);
        }
    }
}
