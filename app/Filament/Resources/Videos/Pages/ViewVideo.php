<?php

namespace App\Filament\Resources\Videos\Pages;

use App\Filament\Resources\Videos\VideoResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewVideo extends ViewRecord
{
    protected static string $resource = VideoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('change_status')
                ->label(fn () => __('admin.change_video_status'))
                ->icon('heroicon-o-pencil-square')
                ->color('warning')
                ->form([
                    Select::make('status')
                        ->label(fn () => __('admin.new_video_status'))
                        ->options([
                            'approved' => __('admin.status_approved'),
                            'pending'  => __('admin.status_pending'),
                            'rejected' => __('admin.status_rejected'),
                        ])
                        ->default(fn ($record) => $record->status)
                        ->required()
                        ->reactive(),
                    TextInput::make('rejection_reason')
                        ->label(fn () => __('admin.rejection_reason'))
                        ->visible(fn ($get) => $get('status') === 'rejected')
                        ->required(fn ($get) => $get('status') === 'rejected'),
                ])
                ->action(function (array $data) {
                    $video = $this->getRecord();
                    $video->update([
                        'status'           => $data['status'],
                        'rejection_reason' => $data['status'] === 'rejected' ? ($data['rejection_reason'] ?? __('admin.status_rejected')) : null,
                    ]);

                    Notification::make()
                        ->title(__('admin.video_updated_msg'))
                        ->success()
                        ->send();
                }),

            EditAction::make()
                ->label(fn () => __('admin.edit_details')),
        ];
    }
}
