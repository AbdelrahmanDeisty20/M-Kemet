<?php

namespace App\Filament\Resources\Countries\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CountryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_country_details'))
                    ->icon('heroicon-o-globe-alt')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name_ar')
                            ->label(fn () => __('admin.country_name_ar'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('name_en')
                            ->label(fn () => __('admin.country_name_en'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->label(fn () => __('admin.country_code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(5)
                            ->extraAttributes(['dir' => 'ltr']),
                        TextInput::make('flag_icon_path')
                            ->label(fn () => __('admin.flag_icon_path'))
                            ->maxLength(500)
                            ->extraAttributes(['dir' => 'ltr']),
                        Toggle::make('is_active')
                            ->label(fn () => __('admin.is_active'))
                            ->required()
                            ->default(true),
                    ]),
            ]);
    }
}
