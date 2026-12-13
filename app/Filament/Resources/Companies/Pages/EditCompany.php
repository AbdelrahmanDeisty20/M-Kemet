<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\Company;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EditCompany extends EditRecord
{
    protected static string $resource = CompanyResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Company $record */
        $record = $this->getRecord();
        $user = $record->user;

        if ($user) {
            $data['user_name']  = $user->name;
            $data['user_phone'] = $user->phone;
            $data['user_email'] = $user->email;
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            /** @var Company $record */
            $user = $record->user;

            if ($user) {
                $userData = [
                    'name'       => filled($data['user_name'] ?? null) ? $data['user_name'] : ($data['company_name'] ?? $user->name),
                    'phone'      => array_key_exists('user_phone', $data)
                        ? (filled($data['user_phone']) ? $data['user_phone'] : null)
                        : $user->phone,
                    'email'      => filled($data['user_email'] ?? null) ? $data['user_email'] : null,
                    'country_id' => $data['country_id'] ?? $user->country_id,
                ];

                if (filled($data['user_password'] ?? null)) {
                    $userData['password'] = $data['user_password'];
                }

                $user->update($userData);
            } elseif (filled($data['user_phone'] ?? null) || filled($data['user_email'] ?? null)) {
                $user = User::create([
                    'name'       => filled($data['user_name'] ?? null) ? $data['user_name'] : ($data['company_name'] ?? $record->company_name),
                    'phone'      => filled($data['user_phone'] ?? null) ? $data['user_phone'] : null,
                    'email'      => filled($data['user_email'] ?? null) ? $data['user_email'] : null,
                    'country_id' => $data['country_id'] ?? $record->country_id,
                    'user_type'  => 'company',
                    'status'     => 'active',
                    'is_notify'  => true,
                    'password'   => filled($data['user_password'] ?? null) ? $data['user_password'] : Str::random(16),
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
                $data['user_id'] = $user->id;
            }

            unset($data['user_name'], $data['user_phone'], $data['user_email'], $data['user_password']);

            $record->update($data);

            return $record;
        });
    }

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
