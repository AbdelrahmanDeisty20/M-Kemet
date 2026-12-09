<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Section::make(fn () => __('admin.sec_user_account'))
                            ->icon('heroicon-o-user')
                            ->columns(1)
                            ->schema([
                                TextEntry::make('name')
                                    ->label(fn () => __('admin.full_name'))
                                    ->placeholder('-'),
                                TextEntry::make('phone')
                                    ->label(fn () => __('admin.phone'))
                                    ->copyable()
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->placeholder('-'),
                                TextEntry::make('email')
                                    ->label(fn () => __('admin.email'))
                                    ->copyable()
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->placeholder('-'),
                            ]),

                        Section::make(fn () => __('admin.sec_user_access'))
                            ->icon('heroicon-o-shield-check')
                            ->columns(['default' => 1, 'sm' => 2])
                            ->schema([
                                TextEntry::make('user_type')
                                    ->label(fn () => __('admin.user_type'))
                                    ->badge()
                                    ->color(fn (?string $state): string => match ($state) {
                                        'admin'     => 'danger',
                                        'company'   => 'warning',
                                        'candidate' => 'success',
                                        default     => 'gray',
                                    })
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'admin'     => __('admin.type_admin'),
                                        'company'   => __('admin.type_company'),
                                        'candidate' => __('admin.type_candidate'),
                                        default     => $state ?? '-',
                                    }),
                                TextEntry::make('status')
                                    ->label(fn () => __('admin.account_status'))
                                    ->badge()
                                    ->color(fn (?string $state): string => match ($state) {
                                        'active'    => 'success',
                                        'pending'   => 'warning',
                                        'suspended' => 'danger',
                                        default     => 'gray',
                                    })
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'active'    => __('admin.status_active'),
                                        'pending'   => __('admin.status_pending'),
                                        'suspended' => __('admin.status_suspended'),
                                        default     => $state ?? '-',
                                    }),
                                TextEntry::make('roles.name')
                                    ->label(fn () => __('admin.roles'))
                                    ->badge()
                                    ->color('info')
                                    ->placeholder(fn () => __('admin.no_roles')),
                                TextEntry::make('country.name')
                                    ->label(fn () => __('admin.field_country'))
                                    ->placeholder('-'),
                                IconEntry::make('is_notify')
                                    ->label(fn () => __('admin.is_notify'))
                                    ->boolean(),
                            ]),

                        Section::make(fn () => __('admin.sec_system_info'))
                            ->icon('heroicon-o-clock')
                            ->columns(1)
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
                    ]),
            ]);
    }
}
