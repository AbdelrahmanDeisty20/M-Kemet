<?php

namespace App\Filament\Resources\AppNotifications\Pages;

use App\Filament\Resources\AppNotifications\AppNotificationResource;
use App\Models\AppNotification;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAppNotification extends ViewRecord
{
    protected static string $resource = AppNotificationResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        $notification = $this->getRecord();
        if ($notification instanceof AppNotification && !$notification->is_read) {
            $notification->update(['is_read' => true]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
