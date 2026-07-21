<?php

namespace App\Enums;

enum CustomerRewardType: string
{
    case TrialExtension = 'trial_extension';
    case FeatureAccess = 'feature_access';
    case RuleAllowance = 'rule_allowance';
    case InformationalReward = 'informational_reward';
}
