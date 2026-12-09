<?php

namespace App\Filament\Resources\Professions\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProfessionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_profession_details'))
                    ->description(fn () => __('admin.sec_profession_details_desc'))
                    ->icon('heroicon-o-briefcase')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('title_ar')
                            ->label(fn () => __('admin.profession_title_ar')),
                        TextEntry::make('title_en')
                            ->label(fn () => __('admin.profession_title_en'))
                            ->placeholder('-'),
                        TextEntry::make('category')
                            ->label(fn () => __('admin.category'))
                            ->badge()
                            ->color('info'),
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
