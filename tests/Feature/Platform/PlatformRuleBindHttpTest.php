<?php

namespace Tests\Feature\Platform;

use App\Enums\RuleBindingLayer;
use App\Models\RuleBinding;
use App\Models\User;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformRuleBindHttpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(RuleCatalogSeeder::class);
    }

    public function test_platform_admin_can_bind_normal_rule(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->from(route('platform.rules.index'))
            ->post(route('platform.rules.bind'), [
                'rule_key' => 'product.max_products',
                'value' => '50',
            ])
            ->assertRedirect(route('platform.rules.index'))
            ->assertSessionHas('status');

        $effective = app(BusinessRuleEngine::class)
            ->effectiveValue('product.max_products', new EvaluationContext);

        $this->assertSame(50, $effective);
    }

    public function test_bind_hard_constraint_returns_validation_error(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->from(route('platform.rules.index'))
            ->post(route('platform.rules.bind'), [
                'rule_key' => 'tenancy.shops_per_seller',
                'value' => '1',
            ])
            ->assertRedirect(route('platform.rules.index'))
            ->assertSessionHasErrors('rule_key');
    }

    public function test_unknown_rule_key_returns_validation_error(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->from(route('platform.rules.index'))
            ->post(route('platform.rules.bind'), [
                'rule_key' => 'not.a.real.rule',
                'value' => '1',
            ])
            ->assertRedirect(route('platform.rules.index'))
            ->assertSessionHasErrors('rule_key');
    }

    public function test_invalid_value_for_type_returns_validation_error(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->from(route('platform.rules.index'))
            ->post(route('platform.rules.bind'), [
                'rule_key' => 'product.max_products',
                'value' => 'not-an-integer',
            ])
            ->assertRedirect(route('platform.rules.index'))
            ->assertSessionHasErrors('value');

        $this->actingAs($platform)
            ->from(route('platform.rules.index'))
            ->post(route('platform.rules.bind'), [
                'rule_key' => 'trial.enabled',
                'value' => 'maybe',
            ])
            ->assertRedirect(route('platform.rules.index'))
            ->assertSessionHasErrors('value');
    }

    public function test_repeated_bind_updates_same_binding_row(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->post(route('platform.rules.bind'), [
                'rule_key' => 'product.max_products',
                'value' => '40',
            ])
            ->assertRedirect(route('platform.rules.index'));

        $this->actingAs($platform)
            ->post(route('platform.rules.bind'), [
                'rule_key' => 'product.max_products',
                'value' => '60',
            ])
            ->assertRedirect(route('platform.rules.index'));

        $this->assertSame(
            1,
            RuleBinding::query()
                ->where('rule_key', 'product.max_products')
                ->where('layer', RuleBindingLayer::Platform->value)
                ->count(),
        );

        $effective = app(BusinessRuleEngine::class)
            ->effectiveValue('product.max_products', new EvaluationContext);
        $this->assertSame(60, $effective);
    }

    public function test_non_platform_roles_cannot_bind_rules(): void
    {
        $owner = User::factory()->storeOwner()->create();
        $admin = User::factory()->storeAdmin()->create();
        $customer = User::factory()->customer()->create();

        foreach ([$owner, $admin, $customer] as $user) {
            $this->actingAs($user)
                ->post(route('platform.rules.bind'), [
                    'rule_key' => 'product.max_products',
                    'value' => '10',
                ])
                ->assertForbidden();
        }
    }

    public function test_rules_index_marks_hard_constraints_in_payload(): void
    {
        $platform = User::factory()->platformAdmin()->create();

        $this->actingAs($platform)
            ->get(route('platform.rules.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Platform/Rules/Index')
                ->has('definitions')
                ->where('definitions', function ($definitions) {
                    $items = collect($definitions);
                    $hard = $items->firstWhere('key', 'tenancy.shops_per_seller');
                    $normal = $items->firstWhere('key', 'product.max_products');

                    return $hard !== null
                        && ($hard['is_hard_constraint'] ?? false) === true
                        && $normal !== null
                        && ($normal['is_hard_constraint'] ?? true) === false;
                }));
    }
}
