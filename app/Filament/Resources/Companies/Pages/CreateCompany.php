<?php

namespace App\Filament\Resources\Companies\Pages;

use App\Filament\Resources\Companies\CompanyResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateCompany extends CreateRecord
{
    protected static string $resource = CompanyResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $user = User::create([
                'name'       => filled($data['user_name'] ?? null) ? $data['user_name'] : $data['company_name'],
                'phone'      => filled($data['user_phone'] ?? null) ? $data['user_phone'] : null,
                'email'      => filled($data['user_email'] ?? null) ? $data['user_email'] : null,
                'country_id' => $data['country_id'] ?? null,
                'user_type'  => 'company',
                'status'     => 'active',
                'is_notify'  => true,
                'password'   => $data['user_password'],
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            unset($data['user_name'], $data['user_phone'], $data['user_email'], $data['user_password']);
            $data['user_id'] = $user->id;
            $data['status']  = $data['status'] ?? 'approved';

            return static::getModel()::create($data);
        });
    }
}
