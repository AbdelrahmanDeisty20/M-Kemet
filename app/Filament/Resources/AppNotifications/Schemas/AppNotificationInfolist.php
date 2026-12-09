<?php

namespace App\Filament\Resources\AppNotifications\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppNotificationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_notification_info'))
                    ->description(fn () => __('admin.sec_notification_info_desc'))
                    ->icon('heroicon-o-bell')
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        TextEntry::make('user.name')
                            ->label(fn () => __('admin.target_user'))
                            ->badge()
                            ->placeholder(fn () => __('admin.all_users_broadcast')),
                        TextEntry::make('type')
                            ->label(fn () => __('admin.notification_type'))
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => match ($state) {
                                'general'                 => __('admin.notif_type_general'),
                                'contact_request'         => __('admin.notif_type_contact_request'),
                                'contact_request_update'  => __('admin.notif_type_contact_request_update'),
                                'profile_approved'        => __('admin.notif_type_profile_approved'),
                                'documents_rejected'      => __('admin.notif_type_documents_rejected'),
                                'documents_bulk_approval' => __('admin.notif_type_documents_bulk_approval'),
                                default                   => $state ?? '-',
                            })
                            ->color('info'),
                        IconEntry::make('is_read')
                            ->label(fn () => __('admin.is_read'))
                            ->boolean(),
                    ]),

                Section::make(fn () => __('admin.sec_system_info'))
                    ->description(fn () => __('admin.sec_system_info_desc'))
                    ->icon('heroicon-o-clock')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('created_at')
                            ->label(fn () => __('admin.created_at'))
                            ->since()
                            ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i:s')),
                        TextEntry::make('updated_at')
                            ->label(fn () => __('admin.updated_at'))
                            ->since()
                            ->tooltip(fn ($record) => $record->updated_at?->format('Y-m-d H:i:s')),
                    ]),

                Section::make(fn () => __('admin.sec_notification_body'))
                    ->description(fn () => __('admin.sec_notification_body_desc'))
                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                    ->columns(['default' => 1, 'md' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('title_ar')
                            ->label(fn () => __('admin.title_ar')),
                        TextEntry::make('title_en')
                            ->label(fn () => __('admin.title_en')),
                        TextEntry::make('message_ar')
                            ->label(fn () => __('admin.message_ar')),
                        TextEntry::make('message_en')
                            ->label(fn () => __('admin.message_en')),
                    ]),
            ]);
    }
}
