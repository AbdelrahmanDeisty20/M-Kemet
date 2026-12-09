<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditDocument extends EditRecord
{
    protected static string $resource = DocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->label(fn () => __('admin.delete_documents'))
                ->modalHeading(fn () => __('admin.delete_docs_heading'))
                ->modalDescription(fn () => __('admin.delete_docs_desc'))
                ->action(function (User $record) {
                    DocumentResource::deleteUserDocuments($record);

                    Notification::make()
                        ->title(__('admin.delete_docs_success'))
                        ->body(__('admin.delete_docs_success_body'))
                        ->success()
                        ->send();

                    $this->redirect(DocumentResource::getUrl('index'));
                }),
        ];
    }
}
