@php
    $record = $getRecord();
    $video = $record instanceof \App\Models\Video ? $record : ($record?->video ?? null);
    $videoUrl = $video?->admin_stream_url ?? $video?->video_url;
@endphp

@if($video)
    <div class="mk-media-box">
        @if($videoUrl)
            <video controls preload="metadata" style="width: 100%; max-width: 640px; max-height: 360px; border-radius: 10px; background: #0f172a; display: block; margin-bottom: 10px;">
                <source src="{{ $videoUrl }}" type="video/mp4">
                <source src="{{ $videoUrl }}" type="video/webm">
                {{ __('admin.browser_no_video_support') }}
            </video>
            <div class="mk-media-actions">
                <a href="{{ $videoUrl }}" target="_blank" class="mk-media-btn-primary">
                    {{ __('admin.open_video_full') }}
                </a>
            </div>
        @else
            <div class="mk-media-alert mk-media-alert-warn">
                {{ __('admin.video_url_unavailable') }}
            </div>
        @endif
    </div>
@endif
