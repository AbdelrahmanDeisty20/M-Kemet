<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    /**
     * Stream/View document file securely (Images, PDFs).
     */
    public function viewFile(Request $request, Document $document): BinaryFileResponse
    {
        $authUser = Auth::guard('sanctum')->user()
            ?? Auth::guard('web')->user()
            ?? $request->user();

        $isOwner = $authUser && $document->user_id === $authUser->id;
        $isAdmin = $authUser && $authUser->user_type === 'admin';
        $isPubliclyViewable = $document->disk === 'public'
            || $document->document_type === 'personal_photo'
            || (bool) $document->is_approved
            || $document->user?->candidateProfile?->status === 'approved';
        $hasValidSignature = $request->hasValidSignature() || $request->hasValidSignature(false);

        if (!$isOwner && !$isAdmin && !$isPubliclyViewable && !$hasValidSignature) {
            abort(403, __('messages.unauthorized'));
        }

        $disk = $document->disk ?? ($document->document_type === 'personal_photo' ? 'public' : 'private');

        if (!Storage::disk($disk)->exists($document->file_path)) {
            $fallbackDisk = $disk === 'public' ? 'private' : 'public';
            if (Storage::disk($fallbackDisk)->exists($document->file_path)) {
                $disk = $fallbackDisk;
            } else {
                abort(404, __('messages.notFound'));
            }
        }

        $path     = Storage::disk($disk)->path($document->file_path);
        $mimeType = Storage::disk($disk)->mimeType($document->file_path) ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type'        => $mimeType,
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"',
        ]);
    }
}
