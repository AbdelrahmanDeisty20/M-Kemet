<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCompany extends ViewRecord
{
    protected static string $resource = CompanyResource::class;

    public function getSubheading(): ?string
    {
        return __('admin.sub_companies_list');
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->color('gray')
                ->outlined(),
        ];
    }
}
