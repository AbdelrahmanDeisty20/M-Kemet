<?php

namespace App\Filament\Resources\Qualifications\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class QualificationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_qualification_details'))
                    ->icon('heroicon-o-academic-cap')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name_ar')
                            ->label(fn () => __('admin.qualification_name_ar'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('name_en')
                            ->label(fn () => __('admin.qualification_name_en'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->label(fn () => __('admin.short_code'))
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->extraAttributes(['dir' => 'ltr']),
                        TextInput::make('sort_order')
                            ->label(fn () => __('admin.sort_order'))
                            ->required()
                            ->numeric()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label(fn () => __('admin.is_active'))
                            ->required()
                            ->default(true),
                    ]),
            ]);
    }
}
