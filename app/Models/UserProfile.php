<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Carbon\Carbon;

class UserProfile extends Model
{
    public const REQUIRED_DOCUMENT_TYPES = [
        'personal_photo',
        'national_id',
        'passport',
        'cv',
    ];

    protected $fillable = [
        'user_id',
        'birth_date',
        'gender_id',
        'current_country_id',
        'qualification_id',
        'qualification',
        'sub_specialization',
        'profession_id',
        'experience_years',
        'experience_level_id',
        'expected_salary',
        'willing_to_travel',
        'languages',
        'skills',
        'summary',
        'status',
        'rejection_reason',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'willing_to_travel' => 'boolean',
        'languages' => 'array',
        'skills' => 'array',
        'expected_salary' => 'decimal:2',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gender(): BelongsTo
    {
        return $this->belongsTo(Gender::class, 'gender_id');
    }

    public function genderRelation(): BelongsTo
    {
        return $this->belongsTo(Gender::class, 'gender_id');
    }


    public function currentCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'current_country_id');
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class, 'qualification_id');
    }

    public function qualificationRelation(): BelongsTo
    {
        return $this->belongsTo(Qualification::class, 'qualification_id');
    }

    public function experienceLevel(): BelongsTo
    {
        return $this->belongsTo(ExperienceLevel::class, 'experience_level_id');
    }

    public function targetCountries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class, 'user_target_countries');
    }

    public function professions(): BelongsToMany
    {
        return $this->belongsToMany(Profession::class, 'user_professions');
    }

    public function profession(): BelongsTo
    {
        return $this->belongsTo(Profession::class, 'profession_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'candidate_profile_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'user_id', 'user_id');
    }

    public function video(): HasOne
    {
        return $this->hasOne(Video::class, 'user_id', 'user_id');
    }

    // Accessors
    public function getAgeAttribute(): ?int
    {
        return $this->birth_date ? Carbon::parse($this->birth_date)->age : null;
    }

    public function getCompletionPercentageAttribute(): int
    {
        $totalSteps = 10;
        $completedSteps = 0;

        if (!empty($this->qualification_id) || !empty($this->qualification)) $completedSteps++;
        if (!empty($this->sub_specialization)) $completedSteps++;
        if ($this->experience_years > 0 || !empty($this->experience_level_id)) $completedSteps++;
        if (!empty($this->summary)) $completedSteps++;
        if (!empty($this->expected_salary)) $completedSteps++;
        if (!empty($this->languages) && count($this->languages) > 0) $completedSteps++;
        if (!empty($this->skills) && count($this->skills) > 0) $completedSteps++;
        if (!empty($this->profession_id) || $this->professions()->exists()) $completedSteps++;
        if ($this->targetCountries()->exists()) $completedSteps++;
        if ($this->user && $this->user->documents()->where('document_type', 'cv')->exists()) $completedSteps++;

        return (int) round(($completedSteps / $totalSteps) * 100);
    }

    // Scopes
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeFilterCandidates($query, array $filters)
    {
        if (!empty($filters['country_id'])) {
            $query->whereHas('targetCountries', function ($q) use ($filters) {
                $q->where('countries.id', $filters['country_id']);
            });
        }

        if (!empty($filters['profession_id'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('profession_id', $filters['profession_id'])
                  ->orWhereHas('professions', function ($p) use ($filters) {
                      $p->where('professions.id', $filters['profession_id']);
                  });
            });
        }

        if (!empty($filters['experience_level_id'])) {
            $query->where('experience_level_id', $filters['experience_level_id']);
        }

        if (!empty($filters['min_experience'])) {
            $query->where('experience_years', '>=', $filters['min_experience']);
        }

        return $query;
    }

    /**
     * Evaluate whether this candidate profile satisfies all approval gates
     * required to submit their profile and files to a company.
     *
     * @return array{eligible: bool, reason_key: ?string, missing_documents: array<int, string>, unapproved_documents: array<int, string>}
     */
    public function eligibilityForCompanyApplication(): array
    {
        $this->loadMissing(['documents', 'video']);

        $docsByType     = $this->documents->keyBy('document_type');
        $missingDocs    = [];
        $unapprovedDocs = [];
        $hasRejectedDoc = false;

        foreach (self::REQUIRED_DOCUMENT_TYPES as $type) {
            $doc = $docsByType->get($type);
            if (! $doc) {
                $missingDocs[] = $type;
                continue;
            }

            if (! $doc->is_approved) {
                $unapprovedDocs[] = $type;
                if (filled($doc->rejection_reason)) {
                    $hasRejectedDoc = true;
                }
            }
        }

        $video           = $this->video;
        $videoMissing    = ! $video;
        $videoRejected   = $video && ($video->status === 'rejected' || filled($video->rejection_reason));
        $videoUnapproved = $video && $video->status !== 'approved';

        if ($this->status === 'rejected' || $hasRejectedDoc || $videoRejected) {
            return [
                'eligible'             => false,
                'reason_key'           => 'messages.candidateApplicationRejected',
                'missing_documents'    => $missingDocs,
                'unapproved_documents' => $unapprovedDocs,
            ];
        }

        if (
            $this->status !== 'approved'
            || ! empty($missingDocs)
            || ! empty($unapprovedDocs)
            || $videoMissing
            || $videoUnapproved
        ) {
            return [
                'eligible'             => false,
                'reason_key'           => 'messages.candidateApplicationNotApproved',
                'missing_documents'    => $missingDocs,
                'unapproved_documents' => $unapprovedDocs,
            ];
        }

        return [
            'eligible'             => true,
            'reason_key'           => null,
            'missing_documents'    => [],
            'unapproved_documents' => [],
        ];
    }
}
