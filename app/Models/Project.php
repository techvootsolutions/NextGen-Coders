<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'language',
        'upload_type',
        'git_repository_url',
        'ignored_folders',
        'zip_filename',
        'extracted_path',
        'total_files',
        'scanned_files',
        'quality_score',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'quality_score' => 'decimal:2',
        ];
    }

    /**
     * Get ignored folders as an array
     *
     * @return array
     */
    public function getIgnoredFoldersArray(): array
    {
        if (empty($this->ignored_folders)) {
            return [];
        }

        $folders = json_decode($this->ignored_folders, true);
        
        if (is_array($folders)) {
            return $folders;
        }

        // Fallback: treat as comma-separated string
        return array_filter(array_map('trim', explode(',', $this->ignored_folders)));
    }

    /**
     * Get the user that owns the project.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the files for the project.
     */
    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    /**
     * Get the violations for the project.
     */
    public function violations(): HasMany
    {
        return $this->hasMany(Violation::class);
    }

    /**
     * Calculate quality score based on violations.
     */
    public function calculateQualityScore(): float
    {
        $violations = $this->violations;
        $totalFiles = $this->total_files ?: 1;
        
        if ($violations->isEmpty()) {
            return 100.0;
        }

        $highSeverity = $violations->where('severity', 'High')->count();
        $mediumSeverity = $violations->where('severity', 'Medium')->count();
        $lowSeverity = $violations->where('severity', 'Low')->count();

        // Weighted penalty system
        $penalty = ($highSeverity * 10) + ($mediumSeverity * 5) + ($lowSeverity * 2);
        $penaltyPerFile = $penalty / $totalFiles;

        $score = max(0, 100 - $penaltyPerFile);
        
        return round($score, 2);
    }
}