@php
    $doc = $getRecord();
    $disk = $doc->disk ?? 'private';
    $fileExists = \Illuminate\Support\Facades\Storage::disk($disk)->exists($doc->file_path) || \Illuminate\Support\Facades\Storage::disk('public')->exists($doc->file_path);
@endphp

<div class="mk-media-box">
    @if(!$fileExists)
        <div class="mk-media-alert mk-media-alert-danger">
            {{ __('admin.doc_file_missing') }}
            (<code dir="ltr" style="display: inline-block; font-family: var(--font-mono, monospace);">{{ basename($doc->file_path) }}</code>)
        </div>
    @elseif($doc->is_image)
        <div class="mk-media-frame">
            <img src="{{ $doc->admin_file_url }}" alt="{{ $doc->document_type_name }}" style="max-height: 220px; max-width: 100%; object-fit: contain; border-radius: 8px; display: inline-block;" />
        </div>
        <div class="mk-media-actions">
            <a href="{{ $doc->admin_file_url }}" target="_blank" class="mk-media-btn-primary">
                {{ __('admin.open_full_image') }}
            </a>
            <a href="{{ $doc->admin_download_url }}" download class="mk-media-btn-secondary">
                {{ __('admin.download_image') }}
            </a>
            <a href="{{ $doc->admin_pdf_url }}" download class="mk-media-btn-secondary">
                {{ __('admin.download_as_pdf') }}
            </a>
        </div>
    @elseif($doc->is_pdf)
        <div class="mk-media-frame" style="text-align: start; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div style="min-width: 0;">
                <strong dir="ltr" class="mk-media-title" style="display: block;">{{ basename($doc->file_path) }}</strong>
                <span class="mk-media-subtitle">{{ __('admin.pdf_cv_document') }}</span>
            </div>
        </div>
        <div class="mk-media-actions">
            <a href="{{ $doc->admin_file_url }}" target="_blank" class="mk-media-btn-primary">
                {{ __('admin.open_pdf') }}
            </a>
            <a href="{{ $doc->admin_download_url }}" download class="mk-media-btn-secondary">
                {{ __('admin.download_file') }}
            </a>
        </div>
    @else
        <div class="mk-media-frame" style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 0;">
            <span dir="ltr" class="mk-media-title">{{ basename($doc->file_path) }}</span>
            <div class="mk-media-actions" style="flex-shrink: 0;">
                <a href="{{ $doc->admin_file_url }}" target="_blank" class="mk-media-btn-primary">{{ __('admin.open_file') }}</a>
                <a href="{{ $doc->admin_download_url }}" download class="mk-media-btn-secondary">{{ __('admin.download_file') }}</a>
            </div>
        </div>
    @endif
</div>
