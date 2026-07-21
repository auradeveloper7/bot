<?php

namespace App\Rules;

/**
 * V1 rule catalog — source of truth for groups/definitions/defaults (ARCHITECTURE §2A).
 * Ownership modules hold counters/entities; M16 only evaluates (Never Pay Twice).
 */
final class RuleCatalog
{
    /**
     * @return list<array{key: string, name: string, owner_module: string, description: string}>
     */
    public static function groups(): array
    {
        return [
            ['key' => 'hard_constraints', 'name' => 'Hard Constraints', 'owner_module' => 'M16', 'description' => 'Non-disableable V1 invariants'],
            ['key' => 'subscription', 'name' => 'Subscription', 'owner_module' => 'M12', 'description' => 'Base plan and lock policy'],
            ['key' => 'trial', 'name' => 'Trial', 'owner_module' => 'M12', 'description' => 'Configurable trial'],
            ['key' => 'referral', 'name' => 'Referral', 'owner_module' => 'M13', 'description' => 'Two-sided referral'],
            ['key' => 'store_limits', 'name' => 'Store Limits', 'owner_module' => 'M02', 'description' => 'Shop tenancy limits'],
            ['key' => 'product_limits', 'name' => 'Product Limits', 'owner_module' => 'M04', 'description' => 'Catalog limits'],
            ['key' => 'file_limits', 'name' => 'File Limits', 'owner_module' => 'M04', 'description' => 'Digital file limits'],
            ['key' => 'language_limits', 'name' => 'Language Limits', 'owner_module' => 'M11', 'description' => 'i18n limits'],
            ['key' => 'currency_limits', 'name' => 'Currency Limits', 'owner_module' => 'M11', 'description' => 'Currency limits'],
            ['key' => 'payment_rules', 'name' => 'Payment Policies', 'owner_module' => 'M09', 'description' => 'Shop payment policies'],
            ['key' => 'shipping_rules', 'name' => 'Shipping Policies', 'owner_module' => 'M08', 'description' => 'Shipping policies'],
            ['key' => 'feature_rules', 'name' => 'Feature Policies', 'owner_module' => 'M14', 'description' => 'Capability/feature gates'],
            ['key' => 'template_rules', 'name' => 'Template Policies', 'owner_module' => 'M10', 'description' => 'Appearance templates only'],
            ['key' => 'customer_limits', 'name' => 'Customer Policies', 'owner_module' => 'M07', 'description' => 'Customer commerce limits'],
            ['key' => 'marketplace_rules', 'name' => 'Marketplace Policies', 'owner_module' => 'M14', 'description' => 'Capability marketplace'],
            ['key' => 'business_policies', 'name' => 'Business Policies', 'owner_module' => 'M16', 'description' => 'Cross-cutting policies'],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function definitions(): array
    {
        return array_merge(
            self::hardConstraints(),
            self::subscription(),
            self::trial(),
            self::referral(),
            self::storeLimits(),
            self::productLimits(),
            self::fileLimits(),
            self::languageLimits(),
            self::currencyLimits(),
            self::paymentRules(),
            self::shippingRules(),
            self::featureRules(),
            self::templateRules(),
            self::customerLimits(),
            self::marketplaceRules(),
            self::businessPolicies(),
        );
    }

    /** @return list<array<string, mixed>> */
    private static function hardConstraints(): array
    {
        return [
            self::def('hard_constraints', 'tenancy.shops_per_seller', 'integer', 1, owner: 'M02', hard: true, min: 1, max: 1),
            self::def('hard_constraints', 'tenancy.bots_per_shop', 'integer', 1, owner: 'M03', hard: true, min: 1, max: 1),
            self::def('hard_constraints', 'surface.shop_channel', 'enum', 'telegram_mini_app', owner: 'M03', hard: true, allowed: ['telegram_mini_app']),
            self::def('hard_constraints', 'templates.grant_capabilities', 'boolean', false, owner: 'M10', hard: true),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function subscription(): array
    {
        return [
            self::def('subscription', 'subscription.plans_enabled', 'list', ['starter'], owner: 'M12'),
            self::def('subscription', 'subscription.default_plan', 'enum', 'starter', owner: 'M12', allowed: ['starter']),
            self::def('subscription', 'subscription.grace_days', 'integer', 3, owner: 'M12', min: 0, max: 90),
            self::def('subscription', 'subscription.lock_on_expire', 'boolean', true, owner: 'M12'),
            self::def('subscription', 'subscription.features_matrix', 'json', [], owner: 'M12'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function trial(): array
    {
        return [
            self::def('trial', 'trial.enabled', 'boolean', true, owner: 'M12'),
            self::def('trial', 'trial.duration_days', 'integer', 14, owner: 'M12', min: 0, max: 365),
            self::def('trial', 'trial.one_per_seller', 'boolean', true, owner: 'M12'),
            self::def('trial', 'trial.require_payment_method', 'boolean', false, owner: 'M12'),
            self::def('trial', 'trial.convert_plan', 'enum', 'starter', owner: 'M12', allowed: ['starter']),
            self::def('trial', 'trial.capability_pack', 'list', [], owner: 'M12'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function referral(): array
    {
        return [
            self::def('referral', 'referral.enabled', 'boolean', true, owner: 'M13'),
            self::def('referral', 'referral.both_sides', 'boolean', true, owner: 'M13'),
            self::def('referral', 'referral.attribution_window_days', 'integer', 30, owner: 'M13', min: 1, max: 365),
            self::def('referral', 'referral.reward_referrer', 'json', ['type' => 'subscription_credit', 'amount' => 0], owner: 'M13'),
            self::def('referral', 'referral.reward_referee', 'json', ['type' => 'subscription_credit', 'amount' => 0], owner: 'M13'),
            self::def('referral', 'referral.max_rewards_per_seller', 'integer', 50, owner: 'M13', min: 0, max: 100000, limit: true),
            self::def('referral', 'referral.self_referral_blocked', 'boolean', true, owner: 'M13'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function storeLimits(): array
    {
        return [
            self::def('store_limits', 'store.max_staff_users', 'integer', 3, owner: 'M02', min: 0, max: 100, limit: true, shopOverride: true),
            self::def('store_limits', 'store.status_values', 'list', ['draft', 'active', 'suspended', 'expired'], owner: 'M02'),
            self::def('store_limits', 'store.suspend_blocks_checkout', 'boolean', true, owner: 'M02'),
            self::def('store_limits', 'store.demo_mode_enabled', 'boolean', true, owner: 'M02'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function productLimits(): array
    {
        return [
            self::def('product_limits', 'product.max_products', 'integer', 100, owner: 'M04', min: 0, max: 100000, limit: true, shopOverride: true),
            self::def('product_limits', 'product.max_variants_per_product', 'integer', 50, owner: 'M04', min: 0, max: 10000, limit: true, shopOverride: true),
            self::def('product_limits', 'product.physical_enabled', 'boolean', true, owner: 'M04'),
            self::def('product_limits', 'product.digital_enabled', 'boolean', true, owner: 'M04'),
            self::def('product_limits', 'product.max_categories', 'integer', 50, owner: 'M04', min: 0, max: 10000, limit: true, shopOverride: true),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function fileLimits(): array
    {
        return [
            self::def('file_limits', 'file.max_files_per_digital_product', 'integer', 10, owner: 'M04', min: 0, max: 1000, limit: true, shopOverride: true),
            self::def('file_limits', 'file.max_size_mb', 'integer', 50, owner: 'M04', min: 1, max: 5120, limit: true),
            self::def('file_limits', 'file.max_total_storage_mb', 'integer', 1024, owner: 'M04', min: 0, max: 1_048_576, limit: true, shopOverride: true),
            self::def('file_limits', 'file.allowed_mime_types', 'list', ['application/pdf', 'image/jpeg', 'image/png', 'application/zip'], owner: 'M04'),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function languageLimits(): array
    {
        return [
            self::def('language_limits', 'i18n.max_languages_per_shop', 'integer', 3, owner: 'M11', min: 1, max: 50, limit: true, shopOverride: true),
            self::def('language_limits', 'i18n.platform_language_catalog', 'list', ['fa', 'en'], owner: 'M11'),
            self::def('language_limits', 'i18n.default_language', 'enum', 'fa', owner: 'M11', allowed: ['fa', 'en']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function currencyLimits(): array
    {
        return [
            self::def('currency_limits', 'money.max_currencies_per_shop', 'integer', 2, owner: 'M11', min: 1, max: 50, limit: true, shopOverride: true),
            self::def('currency_limits', 'money.platform_currency_catalog', 'list', ['IRR', 'USD'], owner: 'M11'),
            self::def('currency_limits', 'money.default_currency', 'enum', 'IRR', owner: 'M11', allowed: ['IRR', 'USD']),
            self::def('currency_limits', 'money.fx_mode', 'enum', 'display_only', owner: 'M11', allowed: ['display_only']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function paymentRules(): array
    {
        return [
            self::def('payment_rules', 'pay.card_to_card_enabled', 'boolean', true, owner: 'M09'),
            self::def('payment_rules', 'pay.online_gateway_enabled', 'boolean', true, owner: 'M09'),
            self::def('payment_rules', 'pay.methods_per_shop_max', 'integer', 5, owner: 'M09', min: 0, max: 50, limit: true, shopOverride: true),
            self::def('payment_rules', 'pay.manual_confirm_sla_hours', 'integer', 48, owner: 'M09', min: 1, max: 720),
            self::def('payment_rules', 'pay.auto_cancel_unpaid_minutes', 'integer', 120, owner: 'M09', min: 5, max: 10080),
            self::def('payment_rules', 'pay.min_order_amount', 'decimal', 0, owner: 'M09', min: 0, shopOverride: true),
            self::def('payment_rules', 'pay.max_order_amount', 'decimal', 100000000, owner: 'M09', min: 0, shopOverride: true),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function shippingRules(): array
    {
        return [
            self::def('shipping_rules', 'ship.enabled', 'boolean', true, owner: 'M08'),
            self::def('shipping_rules', 'ship.max_methods_per_shop', 'integer', 10, owner: 'M08', min: 0, max: 100, limit: true, shopOverride: true),
            self::def('shipping_rules', 'ship.require_for_physical', 'boolean', true, owner: 'M08'),
            self::def('shipping_rules', 'ship.digital_skip', 'boolean', true, owner: 'M08'),
            self::def('shipping_rules', 'ship.zones_max', 'integer', 20, owner: 'M08', min: 0, max: 500, limit: true, shopOverride: true),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function featureRules(): array
    {
        return [
            self::def('feature_rules', 'feature.catalog', 'list', ['digital-delivery', 'order-notes', 'priority-support'], owner: 'M14'),
            self::def('feature_rules', 'feature.capability_required_map', 'json', [], owner: 'M14'),
            self::def('feature_rules', 'feature.wizard_required', 'boolean', true, owner: 'M15'),
            self::def('feature_rules', 'feature.request_center_enabled', 'boolean', true, owner: 'M17'),
            self::def('feature_rules', 'feature.request_max_open_per_actor', 'integer', 5, owner: 'M17', min: 0, max: 100, limit: true),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function templateRules(): array
    {
        return [
            self::def('template_rules', 'template.catalog', 'list', ['aura-classic', 'aura-bazaar'], owner: 'M10'),
            self::def('template_rules', 'template.max_active_per_shop', 'integer', 1, owner: 'M10', min: 1, max: 1, limit: true, hard: true),
            self::def('template_rules', 'template.demo_template_id', 'enum', 'aura-classic', owner: 'M10', allowed: ['aura-classic', 'aura-bazaar']),
            self::def('template_rules', 'template.cannot_unlock_capabilities', 'boolean', true, owner: 'M10', hard: true),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function customerLimits(): array
    {
        return [
            self::def('customer_limits', 'customer.max_open_orders', 'integer', 10, owner: 'M07', min: 0, max: 1000, limit: true, shopOverride: true),
            self::def('customer_limits', 'customer.max_addresses', 'integer', 5, owner: 'M07', min: 0, max: 100, limit: true, shopOverride: true),
            self::def('customer_limits', 'customer.checkout_rate_per_hour', 'integer', 30, owner: 'M07', min: 1, max: 10000, limit: true),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function marketplaceRules(): array
    {
        return [
            self::def('marketplace_rules', 'mkt.price_types', 'list', ['free', 'monthly', 'permanent', 'consumable', 'gift'], owner: 'M14'),
            self::def('marketplace_rules', 'mkt.packages_enabled', 'boolean', true, owner: 'M14'),
            self::def('marketplace_rules', 'mkt.gift_enabled', 'boolean', true, owner: 'M14'),
            self::def('marketplace_rules', 'mkt.consumable_enabled', 'boolean', true, owner: 'M14'),
            self::def('marketplace_rules', 'mkt.max_active_entitlements', 'integer', 50, owner: 'M14', min: 0, max: 10000, limit: true),
            self::def('marketplace_rules', 'mkt.stacking_policy', 'enum', 'min', owner: 'M14', allowed: ['min', 'max', 'sum']),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function businessPolicies(): array
    {
        return [
            self::def('business_policies', 'policy.inventory_modes', 'list', ['manual', 'automatic', 'unlimited'], owner: 'M05'),
            self::def('business_policies', 'policy.order_statuses', 'list', ['pending', 'awaiting_payment', 'paid', 'processing', 'completed', 'cancelled'], owner: 'M07'),
            self::def('business_policies', 'policy.refund_window_days', 'integer', 7, owner: 'M09', min: 0, max: 365),
            self::def('business_policies', 'policy.tax_display_mode', 'enum', 'inclusive', owner: 'M16', allowed: ['inclusive', 'exclusive', 'hidden']),
            self::def('business_policies', 'policy.content_moderation_hold', 'boolean', false, owner: 'M16'),
        ];
    }

    /**
     * @param  list<mixed>|null  $allowed
     * @return array<string, mixed>
     */
    private static function def(
        string $group,
        string $key,
        string $type,
        mixed $default,
        string $owner,
        bool $hard = false,
        bool $limit = false,
        bool $shopOverride = false,
        ?array $allowed = null,
        ?float $min = null,
        ?float $max = null,
        ?string $unit = null,
    ): array {
        return [
            'group' => $group,
            'key' => $key,
            'value_type' => $type,
            'default_value' => $default,
            'allowed_values' => $allowed,
            'min_value' => $min,
            'max_value' => $max,
            'unit' => $unit,
            'owner_module' => $owner,
            'allows_shop_override' => $shopOverride,
            'is_hard_constraint' => $hard,
            'is_limit' => $limit,
        ];
    }
}
