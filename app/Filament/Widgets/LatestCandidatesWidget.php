<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Models\UserProfile;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestCandidatesWidget extends BaseWidget
{
    protected static ?int $sort = 4;
    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn () => __('admin.widget_latest_candidates'))
            ->description(fn () => __('admin.widget_latest_candidates_desc'))
            ->paginated(false)
            ->query(
                UserProfile::query()->with(['user', 'profession'])->latest('created_at')->limit(5)
            )
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label(fn () => __('admin.full_name'))
                    ->searchable()
                    ->default('-')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('user.phone')
                    ->label(fn () => __('admin.phone'))
                    ->extraAttributes(['dir' => 'ltr'])
                    ->default('-'),

                Tables\Columns\TextColumn::make('profession.title')
                    ->label(fn () => __('admin.field_profession'))
                    ->default('-')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('status')
                    ->label(fn () => __('admin.profile_status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending'  => 'warning',
                        'rejected' => 'danger',
                        default    => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'approved' => __('admin.status_approved'),
                        'pending'  => __('admin.status_pending'),
                        'rejected' => __('admin.status_rejected'),
                        default    => $state,
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(fn () => __('admin.created_at'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i'))
                    ->sortable(),
            ])
            ->actions([
                Action::make('view')
                    ->label(fn () => __('admin.view_details'))
                    ->icon('heroicon-m-eye')
                    ->color('gray')
                    ->url(fn (UserProfile $record): string => UserProfileResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
