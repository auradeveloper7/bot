<?php

namespace App\Models;

use App\Enums\RuleBindingLayer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RuleBinding extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'rule_key',
        'layer',
        'subject_id',
        'value',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'layer' => RuleBindingLayer::class,
            'subject_id' => 'integer',
            'value' => 'json',
        ];
    }

    public function definition(): BelongsTo
    {
        return $this->belongsTo(RuleDefinition::class, 'rule_key', 'key');
    }
}
