<?php

namespace Tests\Feature\Rules;

use App\Enums\RuleDecisionOutcome;
use App\Models\RuleDefinition;
use App\Models\RuleGroup;
use App\Rules\ArrayRuleUsageProvider;
use App\Rules\BusinessRuleEngine;
use App\Rules\EvaluationContext;
use App\Rules\LimitEvaluationService;
use App\Rules\PolicyEvaluationService;
use App\Rules\RuleBindingService;
use App\Rules\RuleCatalog;
use App\Rules\RuleResolutionService;
use Database\Seeders\RuleCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessRuleEngineTest extends TestCase
{
    use RefreshDatabase;

    private BusinessRuleEngine $engine;

    private RuleBindingService $bindings;

    private ArrayRuleUsageProvider $usage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RuleCatalogSeeder::class);

        $this->usage = new ArrayRuleUsageProvider;
        $resolution = app(RuleResolutionService::class);
        $this->engine = new BusinessRuleEngine(
            $resolution,
            new LimitEvaluationService($this->usage),
            app(PolicyEvaluationService::class),
        );
        $this->bindings = app(RuleBindingService::class);
    }

    public function test_catalog_seeds_all_v1_groups_and_definitions(): void
    {
        $this->assertSame(count(RuleCatalog::groups()), RuleGroup::query()->count());
        $this->assertSame(count(RuleCatalog::definitions()), RuleDefinition::query()->count());
        $this->assertTrue(RuleDefinition::query()->where('key', 'product.max_products')->exists());
        $this->assertTrue(RuleDefinition::query()->where('key', 'mkt.stacking_policy')->exists());
        $this->assertTrue(RuleDefinition::query()->where('is_hard_constraint', true)->exists());
    }

    public function test_unknown_rule_fails_closed(): void
    {
        $decision = $this->engine->evaluate('not.a.real.rule');

        $this->assertTrue($decision->denied());
        $this->assertSame('rule.undefined', $decision->reasonCode);
    }

    public function test_hard_constraint_ignores_platform_binding_attempt(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Hard constraint');
        $this->bindings->bindPlatform('tenancy.shops_per_seller', 99);
    }

    public function test_hard_constraint_shops_per_seller(): void
    {
        $ok = $this->engine->evaluate('tenancy.shops_per_seller', new EvaluationContext(proposedUsage: 1));
        $this->assertTrue($ok->allowed());
        $this->assertSame(1, $ok->effectiveValue);

        $deny = $this->engine->evaluate('tenancy.shops_per_seller', new EvaluationContext(proposedUsage: 2));
        $this->assertTrue($deny->denied());
        $this->assertSame('rule.hard_constraint_violation', $deny->reasonCode);
    }

    public function test_platform_plan_capability_shop_resolution_order(): void
    {
        $this->bindings->bindPlatform('product.max_products', 200);
        $this->bindings->bindPlan('product.max_products', 10, 150);
        $this->bindings->bindCapability('product.max_products', 1, 80);
        $this->bindings->bindCapability('product.max_products', 2, 120);
        $this->bindings->bindShop('product.max_products', 5, 40);

        // stacking default min: caps merge to min(80,120)=80; with plan 150 → min(150,80)=80; shop override → 40
        $value = $this->engine->effectiveValue('product.max_products', new EvaluationContext(
            storeId: 5,
            planId: 10,
            capabilityIds: [1, 2],
        ));

        $this->assertSame(40, $value);
    }

    public function test_stacking_policy_max(): void
    {
        $this->bindings->bindPlatform('mkt.stacking_policy', 'max');
        $this->bindings->bindPlan('product.max_products', 1, 50);
        $this->bindings->bindCapability('product.max_products', 7, 90);
        $this->bindings->bindCapability('product.max_products', 8, 70);

        $value = $this->engine->effectiveValue('product.max_products', new EvaluationContext(
            planId: 1,
            capabilityIds: [7, 8],
        ));

        // caps max=90; merge with plan 50 using max → 90
        $this->assertSame(90, $value);
    }

    public function test_shop_override_rejected_when_not_allowed(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Shop override is not allowed');
        $this->bindings->bindShop('trial.enabled', 1, false);
    }

    public function test_boolean_policy_deny_when_disabled(): void
    {
        $this->bindings->bindPlatform('product.physical_enabled', false);

        $decision = $this->engine->evaluate('product.physical_enabled');

        $this->assertSame(RuleDecisionOutcome::Deny, $decision->outcome);
        $this->assertSame('rule.policy_disabled', $decision->reasonCode);
    }

    public function test_list_policy_candidate_membership(): void
    {
        $allowed = $this->engine->evaluate(
            'i18n.platform_language_catalog',
            new EvaluationContext(candidate: 'fa'),
        );
        $this->assertTrue($allowed->allowed());

        $denied = $this->engine->evaluate(
            'i18n.platform_language_catalog',
            new EvaluationContext(candidate: 'de'),
        );
        $this->assertTrue($denied->denied());
        $this->assertSame('rule.list_denied', $denied->reasonCode);
    }

    public function test_limit_uses_usage_provider_never_pay_twice(): void
    {
        $this->bindings->bindPlatform('product.max_products', 5);
        $this->usage->set('product.max_products', 5);

        $atCap = $this->engine->evaluate(
            'product.max_products',
            new EvaluationContext(storeId: 1, proposedUsage: 5),
        );
        $this->assertTrue($atCap->allowed());

        $over = $this->engine->canAllocate('product.max_products', new EvaluationContext(storeId: 1), 1);
        $this->assertTrue($over->denied());
        $this->assertSame('rule.limit_exceeded', $over->reasonCode);
        $this->assertSame(5, $over->effectiveValue);
        $this->assertEquals(6, $over->currentUsage);
    }

    public function test_templates_cannot_grant_capabilities_hard_true(): void
    {
        $decision = $this->engine->evaluate(
            'template.cannot_unlock_capabilities',
            new EvaluationContext(candidate: false),
        );

        $this->assertTrue($decision->denied());
        $this->assertSame(true, $decision->effectiveValue);
    }

    public function test_assert_allowed_throws_on_deny(): void
    {
        $this->bindings->bindPlatform('ship.enabled', false);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('denied');
        $this->engine->assertAllowed('ship.enabled');
    }

    public function test_surface_channel_hard_constraint(): void
    {
        $ok = $this->engine->evaluate(
            'surface.shop_channel',
            new EvaluationContext(candidate: 'telegram_mini_app'),
        );
        $this->assertTrue($ok->allowed());

        $deny = $this->engine->evaluate(
            'surface.shop_channel',
            new EvaluationContext(candidate: 'web'),
        );
        $this->assertTrue($deny->denied());
    }
}
