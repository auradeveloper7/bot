<?php

namespace App\Enums;

enum ReferralRewardTarget: string
{
    case FeatureEntitlement = 'feature_entitlement';
    case TemplateEntitlement = 'template_entitlement';
    case TrialExtensionEntitlement = 'trial_extension_entitlement';
    case RuleEntitlement = 'rule_entitlement';
}
