<?php

namespace App\Filament\Resources\Countries\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CountryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_country_details'))
                    ->description(fn () => __('admin.sec_country_details_desc'))
                    ->icon('heroicon-o-globe-alt')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('name_ar')
                            ->label(fn () => __('admin.country_name_ar')),
                        TextEntry::make('name_en')
                            ->label(fn () => __('admin.country_name_en')),
                        TextEntry::make('code')
                            ->label(fn () => __('admin.country_code'))
                            ->badge()
                            ->color('gray'),
                        IconEntry::make('is_active')
                            ->label(fn () => __('admin.activation_status'))
                            ->boolean(),
                    ]),

                Section::make(fn () => __('admin.sec_system_info'))
                    ->description(fn () => __('admin.sec_system_info_desc'))
                    ->icon('heroicon-o-clock')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('created_at')
                            ->label(fn () => __('admin.added_at'))
                            ->since()
                            ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i:s')),
                        TextEntry::make('updated_at')
                            ->label(fn () => __('admin.updated_at'))
                            ->since()
                            ->tooltip(fn ($record) => $record->updated_at?->format('Y-m-d H:i:s')),
                    ]),
            ]);
    }
}
