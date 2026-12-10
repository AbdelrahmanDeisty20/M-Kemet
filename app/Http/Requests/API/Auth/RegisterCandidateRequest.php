<?php

namespace App\Http\Requests\API\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterCandidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'               => ['required', 'string', 'max:255'],
            'email'              => ['nullable', 'required_without:phone', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone'              => ['nullable', 'required_without:email', 'string', 'max:20', 'unique:users,phone'],
            'password'           => ['required', 'confirmed', Password::min(8)],
            'current_country_id' => ['required', 'integer', 'exists:countries,id'],
            'birth_date'         => ['required', 'date', 'date_format:Y-m-d'],
            'gender_id'          => ['required', 'integer', 'exists:genders,id'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name'               => __('validation.attributes.name'),
            'email'              => __('validation.attributes.email'),
            'phone'              => __('validation.attributes.phone'),
            'password'           => __('validation.attributes.password'),
            'current_country_id' => __('validation.attributes.current_country_id'),
            'birth_date'         => __('validation.attributes.birth_date'),
            'gender_id'          => __('validation.attributes.gender'),
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'               => __('validation.required', ['attribute' => __('validation.attributes.name')]),
            'name.string'                 => __('validation.string', ['attribute' => __('validation.attributes.name')]),
            'email.required'              => __('validation.required', ['attribute' => __('validation.attributes.email')]),
            'email.email'                 => __('validation.email', ['attribute' => __('validation.attributes.email')]),
            'email.unique'                => __('validation.unique', ['attribute' => __('validation.attributes.email')]),
            'phone.required'              => __('validation.required', ['attribute' => __('validation.attributes.phone')]),
            'phone.unique'                => __('validation.unique', ['attribute' => __('validation.attributes.phone')]),
            'password.required'           => __('validation.required', ['attribute' => __('validation.attributes.password')]),
            'password.min'                => __('validation.min.string', ['attribute' => __('validation.attributes.password'), 'min' => 8]),
            'password.confirmed'          => __('validation.confirmed', ['attribute' => __('validation.attributes.password')]),
            'current_country_id.required' => __('validation.required', ['attribute' => __('validation.attributes.current_country_id')]),
            'current_country_id.exists'   => __('validation.exists', ['attribute' => __('validation.attributes.current_country_id')]),
            'birth_date.required'         => __('validation.required', ['attribute' => __('validation.attributes.birth_date')]),
            'birth_date.date'             => __('validation.date', ['attribute' => __('validation.attributes.birth_date')]),
            'gender_id.required'          => __('validation.required', ['attribute' => __('validation.attributes.gender')]),
            'gender_id.exists'            => __('validation.exists', ['attribute' => __('validation.attributes.gender')]),
        ];
    }
}
