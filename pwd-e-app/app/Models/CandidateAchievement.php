<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateAchievement extends Model
{
    public const CATEGORY_COMPETITION = 'competition';

    public const CATEGORY_ACADEMIC = 'academic';

    public const CATEGORY_PROFESSIONAL = 'professional';

    public const CATEGORY_COMMUNITY = 'community';

    protected $fillable = [
        'candidate_profile_id',
        'title',
        'issuer',
        'category',
        'year_achieved',
        'description',
        'url',
    ];

    /**
     * @return array<string, string>
     */
    public static function categoryLabels(): array
    {
        return [
            self::CATEGORY_COMPETITION => 'Hackathon / CTF / Competition',
            self::CATEGORY_ACADEMIC => 'Academic Honor / Scholarship',
            self::CATEGORY_PROFESSIONAL => 'Workplace / Industry Award',
            self::CATEGORY_COMMUNITY => 'Open-Source / Community Recognition',
        ];
    }

    public function categoryLabel(): string
    {
        return self::categoryLabels()[$this->category ?? self::CATEGORY_COMPETITION]
            ?? 'Achievement / Award';
    }

    public function candidateProfile(): BelongsTo
    {
        return $this->belongsTo(CandidateProfile::class);
    }
}
