<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RuleGroup extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'name',
        'owner_module',
        'description',
    ];

    public function definitions(): HasMany
    {
        return $this->hasMany(RuleDefinition::class);
    }
}
