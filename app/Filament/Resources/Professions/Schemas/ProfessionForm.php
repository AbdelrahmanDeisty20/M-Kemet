<?php

namespace App\Filament\Resources\Professions\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProfessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_profession_details'))
                    ->icon('heroicon-o-academic-cap')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title_ar')
                            ->label(fn () => __('admin.profession_title_ar'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('title_en')
                            ->label(fn () => __('admin.profession_title_en'))
                            ->maxLength(255),
                        TextInput::make('category')
                            ->label(fn () => __('admin.category'))
                            ->required()
                            ->default('عام')
                            ->maxLength(100),
                        Toggle::make('is_active')
                            ->label(fn () => __('admin.is_active'))
                            ->required()
                            ->default(true),
                    ]),
            ]);
    }
}
