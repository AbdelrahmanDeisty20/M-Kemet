<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الشركة الأساسية')
                    ->icon('heroicon-o-building-office')
                    ->columns(3)
                    ->schema([
                        Select::make('user_id')
                            ->label('المستخدم المسؤول')
                            ->relationship('user', 'name', modifyQueryUsing: fn ($query) => $query->select(['id', 'name', 'phone']))
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->name ?: ($record->phone ?: "مستخدم #{$record->id}"))
                            ->searchable(['name', 'phone'])
                            ->preload()
                            ->nullable(),
                        TextInput::make('company_name')
                            ->label('اسم الشركة')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('industry')
                            ->label('قطاع النشاط')
                            ->maxLength(255),
                        Select::make('profession_id')
                            ->label('المهنة')
                            ->relationship('profession', 'title_ar')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        TextInput::make('salary')
                            ->label('الراتب')
                            ->numeric()
                            ->minValue(0)
                            ->nullable(),
                        TextInput::make('age')
                            ->label('السن')
                            ->placeholder('مثال: 25 أو من سن 20 الى سن 25')
                            ->maxLength(255)
                            ->nullable(),
                        Select::make('country_id')
                            ->label('الدولة')
                            ->relationship('country', 'name_ar')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                    ]),
            ]);
    }
}
