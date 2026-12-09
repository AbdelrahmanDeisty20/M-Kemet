@php
    $record = $getRecord();
    $video = $record instanceof \App\Models\Video ? $record : ($record?->video ?? null);
    $videoUrl = $video?->admin_stream_url ?? $video?->video_url;
@endphp

@if($video)
    <div class="rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50/70 dark:bg-slate-900/60 p-4 mt-2 space-y-3">
        @if($videoUrl)
            <video controls preload="metadata" class="block w-full max-w-2xl max-h-96 rounded-lg bg-black">
                <source src="{{ $videoUrl }}" type="video/mp4">
                <source src="{{ $videoUrl }}" type="video/webm">
                {{ __('admin.browser_no_video_support') }}
            </video>
            <div class="flex flex-wrap gap-3">
                <a href="{{ $videoUrl }}" target="_blank" class="rounded-md bg-sky-600 px-3.5 py-1.5 text-xs font-semibold text-white no-underline hover:bg-sky-500">
                    {{ __('admin.open_video_full') }}
                </a>
            </div>
        @else
            <div class="rounded-lg border border-amber-500/30 bg-amber-500/10 p-3 text-xs text-amber-600 dark:text-amber-400">
                {{ __('admin.video_url_unavailable') }}
            </div>
        @endif
    </div>
@endif
