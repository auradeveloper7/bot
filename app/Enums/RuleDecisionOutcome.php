<?php

namespace App\Enums;

enum RuleDecisionOutcome: string
{
    case Allow = 'allow';
    case Deny = 'deny';
}
