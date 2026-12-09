<?php

namespace App\Filament\Resources\Professions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProfessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->striped()
            ->columns([
                TextColumn::make('title_ar')
                    ->label(fn () => __('admin.profession_title_ar'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('title_en')
                    ->label(fn () => __('admin.profession_title_en'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('category')
                    ->label(fn () => __('admin.category'))
                    ->searchable()
                    ->badge()
                    ->color('info'),
                IconColumn::make('is_active')
                    ->label(fn () => __('admin.is_active'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(fn () => __('admin.added_at'))
                    ->since()
                    ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(fn () => __('admin.status'))
                    ->trueLabel(fn () => __('admin.active_only'))
                    ->falseLabel(fn () => __('admin.inactive_only')),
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
