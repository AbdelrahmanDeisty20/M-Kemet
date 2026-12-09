@php
    $record = $getRecord();
    $video = $record instanceof \App\Models\Video ? $record : ($record?->video ?? null);
    $videoUrl = $video?->admin_stream_url ?? $video?->video_url;
@endphp

@if($video)
    <div style="background: rgba(15, 23, 42, 0.6); padding: 16px; border-radius: 12px; border: 1px solid rgba(148, 163, 184, 0.2); margin-top: 8px;">
        @if($videoUrl)
            <video controls preload="metadata" style="width: 100%; max-width: 640px; max-height: 360px; border-radius: 8px; background: #000; display: block; margin-bottom: 12px;">
                <source src="{{ $videoUrl }}" type="video/mp4">
                <source src="{{ $videoUrl }}" type="video/webm">
                {{ __('admin.browser_no_video_support') }}
            </video>
            <div style="display: flex; gap: 12px; flex-wrap: wrap;">
                <a href="{{ $videoUrl }}" target="_blank" style="padding: 6px 14px; background: #2563eb; color: #fff; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 600;">
                    {{ __('admin.open_video_full') }}
                </a>
            </div>
        @else
            <div style="padding: 12px; background: rgba(245, 158, 11, 0.12); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 8px; color: #f59e0b; font-size: 13px;">
                {{ __('admin.video_url_unavailable') }}
            </div>
        @endif
    </div>
@endif
