<?php

namespace App\Enums;

enum RuleBindingLayer: string
{
    case Platform = 'platform';
    case Plan = 'plan';
    case Capability = 'capability';
    case Shop = 'shop';
}
