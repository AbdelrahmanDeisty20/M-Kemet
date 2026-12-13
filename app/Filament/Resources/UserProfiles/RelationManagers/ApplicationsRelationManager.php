<?php

namespace App\Filament\Resources\UserProfiles\RelationManagers;

use App\Filament\Resources\Applications\ApplicationResource;
use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Application;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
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

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(fn () => __('admin.company_requests_title'))
            ->description(fn () => __('admin.sec_candidate_requests_desc'))
            ->emptyStateHeading(fn () => __('admin.no_applications_heading'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(fn () => __('admin.request_code'))
                    ->badge()
                    ->color('gray')
                    ->extraAttributes(['dir' => 'ltr'])
                    ->searchable(),
                TextColumn::make('company.company_name')
                    ->label(fn () => __('admin.company'))
                    ->description(fn ($record) => $record->company?->user?->phone ?: $record->company?->country?->name)
                    ->badge()
                    ->color('primary')
                    ->url(fn ($record): ?string => $record->company_id
                        ? CompanyResource::getUrl('view', ['record' => $record->company_id])
                        : null)
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('initiated_by')
                    ->label(fn () => __('admin.initiated_by'))
                    ->badge()
                    ->default('company')
                    ->color(fn (?string $state): string => $state === 'candidate' ? 'info' : 'primary')
                    ->formatStateUsing(fn (?string $state): string => $state === 'candidate'
                        ? __('admin.initiated_by_candidate')
                        : __('admin.initiated_by_company')),
                TextColumn::make('status')
                    ->label(fn () => __('admin.request_status'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'accepted'  => 'success',
                        'pending'   => 'warning',
                        'rejected'  => 'danger',
                        'completed' => 'info',
                        default     => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'accepted'  => __('admin.status_accepted'),
                        'pending'   => __('admin.status_waiting'),
                        'rejected'  => __('admin.status_rejected'),
                        'completed' => __('admin.status_completed'),
                        default     => $state ?? '-',
                    }),
                TextColumn::make('notes')
                    ->label(fn () => __('admin.notes'))
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.request_date'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i')),
            ])
            ->filters([
                SelectFilter::make('initiated_by')
                    ->label(fn () => __('admin.initiated_by'))
                    ->options([
                        'candidate' => __('admin.initiated_by_candidate'),
                        'company'   => __('admin.initiated_by_company'),
                    ]),
                SelectFilter::make('status')
                    ->label(fn () => __('admin.status'))
                    ->options([
                        'pending'   => __('admin.status_waiting'),
                        'accepted'  => __('admin.status_accepted'),
                        'rejected'  => __('admin.status_rejected'),
                        'completed' => __('admin.status_completed'),
                    ]),
            ])
            ->recordActions([
                Action::make('change_status')
                    ->label(fn () => __('admin.update_status_action'))
                    ->button()
                    ->outlined()
                    ->size('sm')
                    ->color('primary')
                    ->visible(fn (Application $record): bool => $record->status === 'pending')
                    ->modalHeading(fn () => __('admin.change_status'))
                    ->schema([
                        Radio::make('status')
                            ->label(fn () => __('admin.new_request_status'))
                            ->options([
                                'accepted'  => __('admin.status_accepted'),
                                'completed' => __('admin.status_completed'),
                                'pending'   => __('admin.status_waiting'),
                                'rejected'  => __('admin.status_rejected'),
                            ])
                            ->inline()
                            ->default(fn (Application $record) => $record->status)
                            ->required(),
                        Textarea::make('notes')
                            ->label(fn () => __('admin.notes'))
                            ->default(fn (Application $record) => $record->notes)
                            ->rows(3),
                    ])
                    ->action(function (array $data, Application $record): void {
                        $record->update([
                            'status' => $data['status'],
                            'notes'  => $data['notes'] ?? $record->notes,
                        ]);

                        Notification::make()
                            ->title(__('admin.application_updated_msg'))
                            ->success()
                            ->send();
                    }),
                Action::make('view')
                    ->label(fn () => __('admin.view_details'))
                    ->color('gray')
                    ->url(fn ($record): string => ApplicationResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
