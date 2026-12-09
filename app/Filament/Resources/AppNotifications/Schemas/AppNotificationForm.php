<?php

namespace App\Filament\Resources\AppNotifications\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AppNotificationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_notification_info'))
                    ->icon('heroicon-o-bell')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        Select::make('user_id')
                            ->label(fn () => __('admin.target_user'))
                            ->relationship('user', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => ($record->name ?: $record->phone ?: $record->email ?: __('admin.user_fallback', ['id' => $record->id])) . ($record->email ? " ({$record->email})" : ''))
                            ->searchable(['name', 'email', 'phone'])
                            ->preload()
                            ->nullable()
                            ->placeholder(fn () => __('admin.all_users_broadcast')),
                        TextInput::make('type')
                            ->label(fn () => __('admin.notification_type'))
                            ->default('general')
                            ->required()
                            ->maxLength(255),
                        Toggle::make('is_read')
                            ->label(fn () => __('admin.is_read'))
                            ->default(false),
                    ]),

                Section::make(fn () => __('admin.sec_notification_body'))
                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title_ar')
                            ->label(fn () => __('admin.title_ar'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('title_en')
                            ->label(fn () => __('admin.title_en'))
                            ->required()
                            ->maxLength(255),
                        Textarea::make('message_ar')
                            ->label(fn () => __('admin.message_ar'))
                            ->required()
                            ->columnSpanFull(),
                        Textarea::make('message_en')
                            ->label(fn () => __('admin.message_en'))
                            ->required()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
