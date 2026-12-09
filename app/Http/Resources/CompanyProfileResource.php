<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyProfileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'user_id'       => $this->user_id,
            'company_name'  => $this->company_name,
            'industry'      => $this->industry,
            'profession_id' => $this->profession_id,
            'profession'    => new ProfessionResource($this->whenLoaded('profession')),
            'salary'        => $this->salary,
            'age'           => $this->age,
            'country_id'    => $this->country_id,
            'country'       => new CountryResource($this->whenLoaded('country')),
            'city'          => $this->city,
            'address'       => $this->address,
            'status'        => $this->status,
        ];
    }
}
