<div class="fi-header" style="display: flex; flex-direction: column; gap: 12px; padding-bottom: 16px;">
    <div>
        @if (!empty($breadcrumbs))
            <x-filament::breadcrumbs :breadcrumbs="$breadcrumbs" />
        @endif

        <div style="display: flex; align-items: center; gap: 12px; padding-top: 4px;">
            <h1 class="fi-header-heading">
                {{ $title }}
            </h1>
        </div>
    </div>

    @if (!empty($actions))
        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding-top: 4px;">
            <x-filament::actions :actions="$actions" />
        </div>
    @endif
</div>
