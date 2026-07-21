<?php

namespace App\Templates;

use App\Enums\TemplateStatus;
use App\Models\Store;
use App\Models\StoreTemplateAssignment;
use App\Models\Template;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Tenancy\CurrentStoreResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Published template catalog + one-active-template assignment per store.
 */
final class TemplateAssignmentService
{
    public function __construct(
        private readonly CurrentStoreResolver $stores,
        private readonly BusinessRuleEngine $rules,
    ) {}

    public function resolveCurrentStore(User $actor): Store
    {
        $store = $this->stores->resolve($actor);

        if ($store === null || ! Gate::forUser($actor)->allows('view', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        return $store;
    }

    /**
     * @return Collection<int, Template>
     */
    public function catalogForActor(User $actor): Collection
    {
        $store = $this->resolveCurrentStore($actor);
        $this->authorizeViewCatalog($actor, $store);

        return $this->publishedAvailableTemplates($store);
    }

    public function previewForActor(User $actor, Template $template): Template
    {
        $store = $this->resolveCurrentStore($actor);
        $this->authorizeViewCatalog($actor, $store);
        $this->assertAssignable($store, $template);

        return $template;
    }

    public function currentForActor(User $actor): ?StoreTemplateAssignment
    {
        $store = $this->resolveCurrentStore($actor);
        $this->authorizeViewCurrent($actor, $store);

        return StoreTemplateAssignment::query()
            ->with('template')
            ->where('store_id', $store->id)
            ->first();
    }

    public function assignForActor(User $actor, Template $template): StoreTemplateAssignment
    {
        $store = $this->resolveCurrentStore($actor);

        return $this->assignForStore($actor, $store, $template);
    }

    public function assignForStore(User $actor, Store $store, Template $template): StoreTemplateAssignment
    {
        if (! Gate::forUser($actor)->allows('selectTemplate', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }

        $this->assertAssignable($store, $template);
        $this->assertCapabilityHardRule();

        $max = $this->rules->effectiveValue('template.max_active_per_shop', new EvaluationContext(storeId: $store->id));
        if (! is_numeric($max) || (int) $max !== 1) {
            throw new RuntimeException('Invalid template.max_active_per_shop configuration.');
        }

        return DB::transaction(function () use ($actor, $store, $template): StoreTemplateAssignment {
            Store::query()->whereKey($store->id)->lockForUpdate()->firstOrFail();

            $assignment = StoreTemplateAssignment::query()
                ->where('store_id', $store->id)
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                $assignment = new StoreTemplateAssignment(['store_id' => $store->id]);
            }

            $assignment->template_id = $template->id;
            $assignment->assigned_by_user_id = $actor->id;
            $assignment->assigned_at = now();
            $assignment->save();

            return $assignment->refresh()->load('template');
        });
    }

    /**
     * @return Collection<int, Template>
     */
    private function publishedAvailableTemplates(Store $store): Collection
    {
        $catalog = $this->rules->effectiveValue(
            'template.catalog',
            new EvaluationContext(storeId: $store->id),
        );

        if (! is_array($catalog)) {
            return collect();
        }

        return Template::query()
            ->where('status', TemplateStatus::Published)
            ->whereIn('slug', $catalog)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    private function assertAssignable(Store $store, Template $template): void
    {
        if (! $template->isPublished()) {
            throw ValidationException::withMessages([
                'template' => 'Only published templates can be selected.',
            ]);
        }

        $decision = $this->rules->evaluate(
            'template.catalog',
            new EvaluationContext(storeId: $store->id, candidate: $template->slug),
        );

        if ($decision->denied()) {
            throw ValidationException::withMessages([
                'template' => 'This template is not available for your store.',
            ]);
        }
    }

    private function assertCapabilityHardRule(): void
    {
        if ($this->rules->effectiveValue('templates.grant_capabilities') !== false) {
            throw new RuntimeException('Templates must never grant capabilities.');
        }

        if ($this->rules->effectiveValue('template.cannot_unlock_capabilities') !== true) {
            throw new RuntimeException('Templates must never unlock capabilities.');
        }
    }

    private function authorizeViewCatalog(User $actor, Store $store): void
    {
        if (! Gate::forUser($actor)->allows('viewTemplateCatalog', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }

    private function authorizeViewCurrent(User $actor, Store $store): void
    {
        if (! Gate::forUser($actor)->allows('viewCurrentTemplate', $store)) {
            throw new AuthorizationException('This action is unauthorized.');
        }
    }
}
