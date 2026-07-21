<?php

namespace App\Enums;

enum RuleValueType: string
{
    case Boolean = 'boolean';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Enum = 'enum';
    case Duration = 'duration';
    case List = 'list';
    case Json = 'json';
}
