<?php

namespace App\Filament\Resources\Companies\RelationManagers;

use App\Filament\Resources\Applications\ApplicationResource;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ApplicationsRelationManager extends RelationManager
{
    protected static string $relationship = 'applications';

    protected static bool $isLazy = false;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.company_requests_title');
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(fn () => __('admin.request_code'))
                    ->badge()
                    ->color('warning')
                    ->extraAttributes(['dir' => 'ltr'])
                    ->searchable(),
                TextColumn::make('candidateProfile.user.name')
                    ->label(fn () => __('admin.job_seeker'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('status')
                    ->label(fn () => __('admin.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'accepted'  => 'success',
                        'pending'   => 'warning',
                        'rejected'  => 'danger',
                        'completed' => 'info',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'accepted'  => __('admin.status_accepted'),
                        'pending'   => __('admin.status_waiting'),
                        'rejected'  => __('admin.status_rejected'),
                        'completed' => __('admin.status_completed'),
                        default     => $state,
                    }),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.request_date'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i')),
            ])
            ->recordActions([
                Action::make('view')
                    ->label(fn () => __('admin.view_details'))
                    ->icon('heroicon-m-eye')
                    ->url(fn ($record): string => ApplicationResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
