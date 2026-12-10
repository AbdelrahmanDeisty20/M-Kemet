<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_user_account'))
                    ->icon('heroicon-o-user')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label(fn () => __('admin.full_name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label(fn () => __('admin.email'))
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label(fn () => __('admin.phone'))
                            ->tel()
                            ->nullable()
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? $state : null)
                            ->unique(ignoreRecord: true)
                            ->maxLength(20),
                        Select::make('country_id')
                            ->label(fn () => __('admin.field_country'))
                            ->relationship('country', fn () => app()->getLocale() === 'en' ? 'name_en' : 'name_ar')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                            ->searchable(['name_ar', 'name_en'])
                            ->preload()
                            ->nullable(),
                        Select::make('user_type')
                            ->label(fn () => __('admin.user_type'))
                            ->options([
                                'candidate' => __('admin.type_candidate'),
                                'company'   => __('admin.type_company'),
                                'admin'     => __('admin.type_admin'),
                            ])
                            ->default('candidate')
                            ->required(),
                        Select::make('status')
                            ->label(fn () => __('admin.account_status'))
                            ->options([
                                'active'    => __('admin.status_active'),
                                'pending'   => __('admin.status_pending'),
                                'suspended' => __('admin.status_suspended'),
                            ])
                            ->default('active')
                            ->required(),
                        Select::make('roles')
                            ->label(fn () => __('admin.roles'))
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload(),
                        TextInput::make('password')
                            ->label(fn () => __('admin.password'))
                            ->password()
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create'),
                        Toggle::make('is_notify')
                            ->label(fn () => __('admin.is_notify'))
                            ->default(true),
                    ]),
            ]);
    }
}
