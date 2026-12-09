@php
    $doc = $getRecord();
    $disk = $doc->disk ?? 'private';
    $fileExists = \Illuminate\Support\Facades\Storage::disk($disk)->exists($doc->file_path) || \Illuminate\Support\Facades\Storage::disk('public')->exists($doc->file_path);
@endphp

<div class="rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50/70 dark:bg-slate-900/50 p-3.5 mt-1.5 space-y-3">
    @if(!$fileExists)
        <div class="rounded-lg border border-red-500/30 bg-red-500/10 px-3.5 py-2.5 text-xs text-red-600 dark:text-red-400">
            {{ __('admin.doc_file_missing') }}
            (<code dir="ltr" class="inline-block font-mono">{{ basename($doc->file_path) }}</code>)
        </div>
    @elseif($doc->is_image)
        <div class="rounded-lg bg-slate-950/90 p-2.5 text-center">
            <img src="{{ $doc->admin_file_url }}" alt="{{ $doc->document_type_name }}" class="inline-block max-h-56 max-w-full rounded object-contain" />
        </div>
        <div class="flex flex-wrap gap-3 text-xs font-semibold">
            <a href="{{ $doc->admin_file_url }}" target="_blank" class="text-sky-600 dark:text-sky-400 underline">
                {{ __('admin.open_full_image') }}
            </a>
            <a href="{{ $doc->admin_download_url }}" class="text-emerald-600 dark:text-emerald-400 underline">
                {{ __('admin.download_image') }}
            </a>
        </div>
    @elseif($doc->is_pdf)
        <div class="flex items-center justify-between rounded-lg bg-slate-950/90 p-3">
            <div class="min-w-0">
                <strong dir="ltr" class="block truncate text-xs text-slate-100">{{ basename($doc->file_path) }}</strong>
                <span class="text-xs text-slate-400">{{ __('admin.pdf_cv_document') }}</span>
            </div>
        </div>
        <div class="flex flex-wrap gap-2.5 text-xs font-semibold">
            <a href="{{ $doc->admin_file_url }}" target="_blank" class="rounded-md bg-sky-600 px-3 py-1.5 text-white no-underline hover:bg-sky-500">
                {{ __('admin.open_pdf') }}
            </a>
            <a href="{{ $doc->admin_download_url }}" class="rounded-md bg-emerald-600 px-3 py-1.5 text-white no-underline hover:bg-emerald-500">
                {{ __('admin.download_file') }}
            </a>
        </div>
    @else
        <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-950/90 p-2.5 text-xs">
            <span dir="ltr" class="truncate text-slate-200">{{ basename($doc->file_path) }}</span>
            <div class="flex shrink-0 gap-3 font-semibold">
                <a href="{{ $doc->admin_file_url }}" target="_blank" class="text-sky-400 underline">{{ __('admin.open_file') }}</a>
                <a href="{{ $doc->admin_download_url }}" class="text-emerald-400 underline">{{ __('admin.download_file') }}</a>
            </div>
        </div>
    @endif
</div>
