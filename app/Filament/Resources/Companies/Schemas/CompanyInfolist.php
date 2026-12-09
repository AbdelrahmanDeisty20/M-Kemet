<?php

namespace App\Filament\Resources\Companies\Schemas;

use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CompanyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الشركة الأساسية')
                    ->icon('heroicon-o-building-office')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('company_name')
                            ->label('اسم الشركة')
                            ->placeholder('-'),
                        TextEntry::make('industry')
                            ->label('قطاع النشاط')
                            ->badge()
                            ->color('warning')
                            ->placeholder('-'),
                        TextEntry::make('profession.title_ar')
                            ->label('المهنة')
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('salary')
                            ->label('الراتب')
                            ->numeric()
                            ->placeholder('-'),
                        TextEntry::make('age')
                            ->label('السن')
                            ->placeholder('-'),
                        TextEntry::make('country.name_ar')
                            ->label('الدولة')
                            ->placeholder('-'),
                        TextEntry::make('user.name')
                            ->label('المستخدم المسؤول')
                            ->placeholder('-'),
                        TextEntry::make('user.phone')
                            ->label('رقم الهاتف')
                            ->placeholder('-'),
                    ]),

                Section::make('التواريخ والسجلات')
                    ->icon('heroicon-o-clock')
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        TextEntry::make('created_at')
                            ->label('تاريخ التسجيل')
                            ->dateTime('Y-m-d H:i:s'),
                        TextEntry::make('updated_at')
                            ->label('آخر تحديث')
                            ->dateTime('Y-m-d H:i:s'),
                    ]),
            ]);
    }
}
