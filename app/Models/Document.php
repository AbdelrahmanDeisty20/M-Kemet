<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Document extends Model
{
    protected $fillable = ['user_id', 'document_type', 'file_path', 'disk', 'is_approved', 'rejection_reason'];

    protected $casts = [
        'is_approved' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getUrlAttribute(): string
    {
        return $this->secure_url;
    }

    public function getSecureUrlAttribute(): string
    {
        if (filter_var($this->file_path, FILTER_VALIDATE_URL)) {
            return $this->file_path;
        }

        if (Route::has('public.documents.file')) {
            $isPubliclyViewable = $this->disk === 'public'
                || $this->document_type === 'personal_photo'
                || (bool) $this->is_approved
                || $this->user?->candidateProfile?->status === 'approved';

            if ($isPubliclyViewable) {
                return route('public.documents.file', $this->id);
            }

            return URL::temporarySignedRoute(
                'public.documents.file',
                now()->addHours(24),
                ['document' => $this->id]
            );
        }

        if (Route::has('documents.file')) {
            return route('documents.file', $this->id);
        }

        if (Route::has('admin.documents.file')) {
            return route('admin.documents.file', $this->id);
        }

        $cleanPath = ltrim(str_replace(['public/', 'storage/'], '', $this->file_path), '/');

        return asset('storage/' . $cleanPath);
    }

    public function getAdminFileUrlAttribute(): string
    {
        if (\Illuminate\Support\Facades\Route::has('admin.documents.file')) {
            return route('admin.documents.file', $this->id);
        }
        return $this->secure_url;
    }

    public function getAdminDownloadUrlAttribute(): string
    {
        if (\Illuminate\Support\Facades\Route::has('admin.documents.download')) {
            return route('admin.documents.download', $this->id);
        }
        return $this->secure_url;
    }

    public function getAdminPdfUrlAttribute(): string
    {
        if (\Illuminate\Support\Facades\Route::has('admin.documents.pdf')) {
            return route('admin.documents.pdf', $this->id);
        }

        return $this->admin_download_url;
    }

    public function getIsImageAttribute(): bool
    {
        $ext = strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));
        return in_array($ext, [
            'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp', 'heic', 'heif', 'jfif', 'avif', 'tif', 'tiff',
        ]) || $this->document_type === 'personal_photo';
    }

    public function getIsPdfAttribute(): bool
    {
        $ext = strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));
        return $ext === 'pdf' || $this->document_type === 'cv';
    }

    public function getDocumentTypeNameAttribute(): string
    {
        return match ($this->document_type) {
            'cv'             => __('admin.doc_cv'),
            'national_id'    => __('admin.doc_national_id'),
            'passport'       => __('admin.doc_passport'),
            'personal_photo' => __('admin.doc_personal_photo'),
            default          => $this->document_type,
        };
    }
}
