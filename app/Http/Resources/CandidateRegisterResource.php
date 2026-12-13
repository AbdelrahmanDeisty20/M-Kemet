<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CandidateRegisterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name'            => $this->name,
            'phone'           => $this->phone,
            'user_type'       => $this->user_type,
            'is_verified'     => (int) !is_null($this->email_verified_at),
            'current_country' => new CountryResource($this->whenLoaded('country')),
            'gender'          => new GenderResource($this->candidateProfile?->genderRelation),
        ];
    }
}
