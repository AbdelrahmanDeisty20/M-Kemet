<?php

namespace App\Filament\Resources\Applications\Pages;

use App\Filament\Resources\Applications\ApplicationResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewApplication extends ViewRecord
{
    protected static string $resource = ApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('change_status')
                ->label(fn () => __('admin.change_status'))
                ->icon('heroicon-o-pencil-square')
                ->color('primary')
                ->form([
                    Select::make('status')
                        ->label(fn () => __('admin.new_request_status'))
                        ->options([
                            'pending'   => __('admin.status_waiting'),
                            'accepted'  => __('admin.status_accepted'),
                            'rejected'  => __('admin.status_rejected'),
                            'completed' => __('admin.status_completed'),
                        ])
                        ->default(fn ($record) => $record->status)
                        ->required(),
                    Textarea::make('notes')
                        ->label(fn () => __('admin.notes'))
                        ->default(fn ($record) => $record->notes),
                ])
                ->action(function (array $data) {
                    $application = $this->getRecord();
                    $application->update([
                        'status' => $data['status'],
                        'notes'  => $data['notes'],
                    ]);

                    Notification::make()
                        ->title(__('admin.application_updated_msg'))
                        ->success()
                        ->send();
                }),

            EditAction::make()
                ->label(fn () => __('admin.edit_details')),
        ];
    }
}
