<?php

namespace App\Filament\Resources\UserProfiles\Pages;

use App\Filament\Resources\UserProfiles\UserProfileResource;
use App\Models\User;
use App\Models\UserProfile;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EditUserProfile extends EditRecord
{
    protected static string $resource = UserProfileResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var UserProfile $record */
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
            /** @var UserProfile $record */
            $user = $record->user;

            if ($user) {
                $userData = [
                    'name'       => $data['user_name'] ?? $user->name,
                    'phone'      => array_key_exists('user_phone', $data)
                        ? (filled($data['user_phone']) ? $data['user_phone'] : null)
                        : $user->phone,
                    'email'      => filled($data['user_email'] ?? null) ? $data['user_email'] : null,
                    'country_id' => $data['current_country_id'] ?? $user->country_id,
                ];

                if (filled($data['user_password'] ?? null)) {
                    $userData['password'] = $data['user_password'];
                }

                $user->update($userData);
            } else {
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
                ->label(fn () => __('admin.delete_candidate_action'))
                ->modalHeading(fn () => __('admin.delete_candidate_heading'))
                ->modalDescription(fn () => __('admin.delete_candidate_desc'))
                ->successNotificationTitle(fn () => __('admin.candidate_deleted_success'))
                ->successRedirectUrl(fn () => UserProfileResource::getUrl('index'))
                ->using(function (UserProfile $record): bool {
                    UserProfileResource::deleteCandidateCompletely($record);

                    return true;
                }),
        ];
    }
}
