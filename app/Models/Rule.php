<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'language',
        'severity',
        'category',
        'pattern',
        'ai_prompt',
        'is_active',
        'is_custom',
    ];

    /**
     * Get the user that owns the rule (null for system rules).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the violations that reference this rule.
     */
    public function violations(): HasMany
    {
        return $this->hasMany(Violation::class);
    }
}