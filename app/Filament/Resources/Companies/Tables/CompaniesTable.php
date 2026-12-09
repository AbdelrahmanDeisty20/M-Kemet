<?php

namespace App\Filament\Resources\Companies\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('company_name')
                    ->label('الشركة')
                    ->state(fn ($record) => $record->company_name ?? $record->user?->name ?? '-')
                    ->searchable(query: function ($query, string $search) {
                        $query->where('company_name', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                    })
                    ->sortable(),
                TextColumn::make('profession.title_ar')
                    ->label('المهنة')
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('salary')
                    ->label('الراتب')
                    ->numeric()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('age')
                    ->label('السن')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('country.name_ar')
                    ->label('الدولة')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('user.phone')
                    ->label('رقم الهاتف')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime('Y-m-d')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('profession_id')
                    ->label('المهنة')
                    ->relationship('profession', 'title_ar'),
                SelectFilter::make('country_id')
                    ->label('الدولة')
                    ->relationship('country', 'name_ar'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
