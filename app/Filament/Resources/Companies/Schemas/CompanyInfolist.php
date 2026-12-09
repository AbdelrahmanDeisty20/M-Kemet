<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Filament\Resources\Users\UserResource;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class CompanyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            Section::make(fn () => __('admin.sec_company_info'))
                                ->icon('heroicon-o-building-office')
                                ->columns(['default' => 1, 'sm' => 3])
                                ->schema([
                                    TextEntry::make('company_name')
                                        ->label(fn () => __('admin.company_name'))
                                        ->weight(FontWeight::Bold)
                                        ->placeholder('-'),
                                    TextEntry::make('industry')
                                        ->label(fn () => __('admin.industry'))
                                        ->badge()
                                        ->color('warning')
                                        ->placeholder('-'),
                                    TextEntry::make('profession.title')
                                        ->label(fn () => __('admin.field_profession'))
                                        ->badge()
                                        ->color('info')
                                        ->placeholder('-'),
                                    TextEntry::make('salary')
                                        ->label(fn () => __('admin.salary'))
                                        ->numeric()
                                        ->placeholder('-'),
                                    TextEntry::make('age')
                                        ->label(fn () => __('admin.age'))
                                        ->placeholder('-'),
                                    TextEntry::make('country.name')
                                        ->label(fn () => __('admin.field_country'))
                                        ->placeholder('-'),
                                    TextEntry::make('city')
                                        ->label(fn () => __('admin.city'))
                                        ->placeholder('-'),
                                    TextEntry::make('address')
                                        ->label(fn () => __('admin.address'))
                                        ->placeholder('-')
                                        ->columnSpan(['default' => 1, 'sm' => 2]),
                                ]),
                        ])->columnSpan(['default' => 1, 'lg' => 2]),

                        Group::make([
                            Section::make(fn () => __('admin.sec_company_account_summary'))
                                ->icon('heroicon-o-user')
                                ->columns(1)
                                ->schema([
                                    TextEntry::make('user.name')
                                        ->label(fn () => __('admin.responsible_user'))
                                        ->visible(fn ($record) => filled($record->user_id))
                                        ->color('primary')
                                        ->url(fn ($record) => $record->user_id ? UserResource::getUrl('view', ['record' => $record->user_id]) : null),
                                    TextEntry::make('user.phone')
                                        ->label(fn () => __('admin.phone'))
                                        ->visible(fn ($record) => filled($record->user_id))
                                        ->copyable()
                                        ->extraAttributes(['dir' => 'ltr'])
                                        ->placeholder('-'),
                                    TextEntry::make('applications_count')
                                        ->label(fn () => __('admin.applications_count'))
                                        ->state(fn ($record) => $record->applications()->count())
                                        ->badge()
                                        ->color('success'),
                                    TextEntry::make('created_at')
                                        ->label(fn () => __('admin.created_at'))
                                        ->since()
                                        ->tooltip(fn ($record) => $record->created_at?->format('Y-m-d H:i:s')),
                                    TextEntry::make('updated_at')
                                        ->label(fn () => __('admin.updated_at'))
                                        ->since()
                                        ->tooltip(fn ($record) => $record->updated_at?->format('Y-m-d H:i:s')),
                                ]),
                        ])->columnSpan(['default' => 1, 'lg' => 1]),
                    ]),
            ]);
    }
}
