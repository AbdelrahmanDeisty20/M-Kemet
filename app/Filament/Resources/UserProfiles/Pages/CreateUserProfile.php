<?php

namespace App\Filament\Resources\UserProfiles\Pages;

use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateUserProfile extends CreateRecord
{
    protected static string $resource = UserProfileResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $user = User::create([
                'name'       => $data['user_name'],
                'phone'      => filled($data['user_phone'] ?? null) ? $data['user_phone'] : null,
                'email'      => filled($data['user_email'] ?? null) ? $data['user_email'] : null,
                'country_id' => $data['current_country_id'] ?? null,
                'user_type'  => 'candidate',
                'status'     => 'active',
                'is_notify'  => true,
                'password'   => filled($data['user_password'] ?? null) ? $data['user_password'] : Str::random(16),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            unset($data['user_name'], $data['user_phone'], $data['user_email'], $data['user_password']);
            $data['user_id'] = $user->id;

            return static::getModel()::create($data);
        });
    }
}
