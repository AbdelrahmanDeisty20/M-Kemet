<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()
                ->color('gray')
                ->outlined(),
            DeleteAction::make()
                ->successRedirectUrl(fn () => CompanyResource::getUrl('index'))
                ->using(function (Company $record): bool {
                    CompanyResource::deleteCompanyCompletely($record);

                    return true;
                }),
        ];
    }
}
