<?php

namespace App\Models;

use App\Enums\RuleValueType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleDefinition extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'rule_group_id',
        'key',
        'value_type',
        'default_value',
        'allowed_values',
        'min_value',
        'max_value',
        'unit',
        'owner_module',
        'allows_shop_override',
        'is_hard_constraint',
        'is_limit',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value_type' => RuleValueType::class,
            'default_value' => 'json',
            'allowed_values' => 'json',
            'min_value' => 'decimal:6',
            'max_value' => 'decimal:6',
            'allows_shop_override' => 'boolean',
            'is_hard_constraint' => 'boolean',
            'is_limit' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(RuleGroup::class, 'rule_group_id');
    }
}
