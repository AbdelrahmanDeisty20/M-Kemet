<?php

namespace App\Filament\Resources\Documents\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('admin.sec_doc_owner'))
                    ->icon('heroicon-o-user')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label(fn () => __('admin.full_name'))
                            ->disabled(),
                        TextInput::make('phone')
                            ->label(fn () => __('admin.phone'))
                            ->extraAttributes(['dir' => 'ltr'])
                            ->disabled(),
                    ]),

                Section::make(fn () => __('admin.sec_doc_manage'))
                    ->icon('heroicon-o-document-text')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('documents')
                            ->label(fn () => __('admin.uploaded_documents'))
                            ->relationship('documents')
                            ->columns(['default' => 1, 'sm' => 3])
                            ->schema([
                                Select::make('document_type')
                                    ->label(fn () => __('admin.document_type'))
                                    ->options([
                                        'cv'             => __('admin.doc_cv'),
                                        'national_id'    => __('admin.doc_national_id'),
                                        'passport'       => __('admin.doc_passport'),
                                        'personal_photo' => __('admin.doc_personal_photo'),
                                    ])
                                    ->required(),
                                TextInput::make('file_path')
                                    ->label(fn () => __('admin.file_path'))
                                    ->extraAttributes(['dir' => 'ltr'])
                                    ->required(),
                                Toggle::make('is_approved')
                                    ->label(fn () => __('admin.approved_toggle'))
                                    ->default(false),
                                Textarea::make('rejection_reason')
                                    ->label(fn () => __('admin.rejection_reason'))
                                    ->rows(2)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }
}
