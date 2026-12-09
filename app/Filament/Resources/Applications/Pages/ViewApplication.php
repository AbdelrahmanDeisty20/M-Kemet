<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Filament\Resources\Applications\ApplicationResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewApplication extends ViewRecord
{
    protected static string $resource = ApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('status_accepted_badge')
                ->label(fn () => __('admin.request_accepted_badge'))
                ->icon('heroicon-m-check-circle')
                ->color('success')
                ->outlined()
                ->disabled()
                ->extraAttributes(['class' => 'mk-decision-pill mk-decision-approved'])
                ->visible(fn () => $this->getRecord()?->status === 'accepted'),

            Action::make('status_rejected_badge')
                ->label(fn () => __('admin.status_rejected_badge'))
                ->icon('heroicon-m-x-circle')
                ->color('danger')
                ->outlined()
                ->disabled()
                ->extraAttributes(['class' => 'mk-decision-pill mk-decision-rejected'])
                ->visible(fn () => $this->getRecord()?->status === 'rejected'),

            Action::make('status_completed_badge')
                ->label(fn () => __('admin.status_completed'))
                ->icon('heroicon-m-check-badge')
                ->color('info')
                ->outlined()
                ->disabled()
                ->extraAttributes(['class' => 'mk-decision-pill mk-decision-approved'])
                ->visible(fn () => $this->getRecord()?->status === 'completed'),

            Action::make('accept_request')
                ->label(fn () => __('admin.accept_request_action'))
                ->icon('heroicon-m-check')
                ->color('primary')
                ->modalHeading(fn () => __('admin.accept_request_action'))
                ->visible(fn () => $this->getRecord()?->status === 'pending')
                ->schema([
                    Textarea::make('notes')
                        ->label(fn () => __('admin.notes'))
                        ->default(fn ($record) => $record->notes)
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $application = $this->getRecord();
                    $application->update([
                        'status' => 'accepted',
                        'notes'  => $data['notes'] ?? $application->notes,
                    ]);

                    Notification::make()
                        ->title(__('admin.application_updated_msg'))
                        ->success()
                        ->send();

                    $this->redirect(ApplicationResource::getUrl('view', ['record' => $application->id]));
                }),

            Action::make('reject_request')
                ->label(fn () => __('admin.reject_request_action'))
                ->color('gray')
                ->outlined()
                ->modalHeading(fn () => __('admin.reject_request_action'))
                ->visible(fn () => $this->getRecord()?->status === 'pending')
                ->schema([
                    Textarea::make('notes')
                        ->label(fn () => __('admin.notes'))
                        ->default(fn ($record) => $record->notes)
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $application = $this->getRecord();
                    $application->update([
                        'status' => 'rejected',
                        'notes'  => $data['notes'] ?? $application->notes,
                    ]);

                    Notification::make()
                        ->title(__('admin.application_updated_msg'))
                        ->info()
                        ->send();

                    $this->redirect(ApplicationResource::getUrl('view', ['record' => $application->id]));
                }),
        ];
    }
}
