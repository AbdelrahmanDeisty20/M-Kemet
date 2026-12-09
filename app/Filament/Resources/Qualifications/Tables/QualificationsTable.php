<?php

namespace App\Filament\Resources\Qualifications\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class QualificationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->striped()
            ->columns([
                TextColumn::make('name_ar')
                    ->label(fn () => __('admin.qualification_name_ar'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label(fn () => __('admin.qualification_name_en'))
                    ->searchable(),
                TextColumn::make('code')
                    ->label(fn () => __('admin.code'))
                    ->searchable()
                    ->badge()
                    ->color('gray')
                    ->placeholder('-'),
                TextColumn::make('sort_order')
                    ->label(fn () => __('admin.sort_order'))
                    ->numeric()
                    ->sortable(),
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
