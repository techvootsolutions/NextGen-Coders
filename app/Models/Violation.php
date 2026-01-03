<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Violation extends Model
{
    use HasFactory;

    protected $fillable = [
        'file_id',
        'project_id',
        'rule_id',
        'rule_name',
        'description',
        'severity',
        'line_number',
        'code_snippet',
        'suggestion',
        'category',
    ];

    /**
     * Get the file that owns the violation.
     */
    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    /**
     * Get the project that owns the violation.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the rule associated with the violation.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(Rule::class);
    }
}