<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'country_id',
        'user_type',
        'status',
        'is_notify',
        'otp_code',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp_code',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_notify'         => 'boolean',
        ];
    }

    // العلاقات Relationships
    public function country(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }
    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function candidateProfile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function companyProfile(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    public function countries(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Country::class, 'user_countries')->withPivot('type')->withTimestamps();
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function video(): HasOne
    {
        return $this->hasOne(Video::class);
    }

    public function otps(): HasMany
    {
        return $this->hasMany(Otp::class);
    }

    public function refreshTokens(): HasMany
    {
        return $this->hasMany(RefreshToken::class);
    }

    public function fcmTokens(): HasMany
    {
        return $this->hasMany(UserFcmToken::class);
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class, 'user_id');
    }

    public function bookmarkedCandidates(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bookmarks', 'user_id', 'candidate_id')->withTimestamps();
    }

    public function isCandidateBookmarked(int $candidateUserId): bool
    {
        return $this->bookmarks()->where('candidate_id', $candidateUserId)->exists();
    }


    // Accessors & Helper Methods
    public function getProfilePhotoUrlAttribute(): ?string
    {
        $photoDoc = $this->documents?->where('document_type', 'personal_photo')->first();
        return $photoDoc?->secure_url;
    }

    public function getPassportStatusDataAttribute(): array
    {
        $passport = $this->documents?->where('document_type', 'passport')->first();
        if (!$passport) {
            return [
                'has_passport' => false,
                'is_approved'  => false,
                'status_label' => 'غير متوفر',
            ];
        }

        return [
            'has_passport' => true,
            'is_approved'  => (bool) $passport->is_approved,
            'status_label' => $passport->is_approved ? 'جواز ساري' : 'قيد المراجعة',
        ];
    }

    public function getAllDocumentImagesAttribute()
    {
        return $this->documents
            ? $this->documents->filter(fn ($doc) => $doc->is_image)->values()
            : collect([]);
    }

    public function getDisplayNameAttribute(): ?string
    {
        if ($this->user_type === 'company') {
            return $this->company?->company_name ?? $this->name ?? $this->phone;
        }
        return $this->name ?? $this->company?->company_name ?? $this->phone;
    }

    public function getIsCandidateAttribute(): bool
    {
        return $this->user_type === 'candidate';
    }

    public function getIsCompanyAttribute(): bool
    {
        return $this->user_type === 'company';
    }

    public function getIsAdminAttribute(): bool
    {
        return $this->user_type === 'admin';
    }

    public function isCandidate(): bool
    {
        return $this->user_type === 'candidate';
    }

    public function isCompany(): bool
    {
        return $this->user_type === 'company';
    }

    /**
     * Determine whether the account has satisfied email OTP verification.
     * Accounts registered without an email address are not gated by email OTP.
     */
    public function isVerifiedAccount(): bool
    {
        return blank($this->email) || ! is_null($this->email_verified_at);
    }
}
