<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'user_id',
        'company_name',
        'industry',
        'profession_id',
        'salary',
        'age',
        'country_id',
        'city',
        'address',
        'status',
        'rejection_reason',
    ];

    protected $casts = [
        'salary' => 'decimal:2',
        'age'    => 'string',
    ];

    protected $attributes = [
        'status' => 'approved',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function profession(): BelongsTo
    {
        return $this->belongsTo(Profession::class, 'profession_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CompanyDocument::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
}
