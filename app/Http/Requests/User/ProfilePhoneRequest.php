<?php

namespace App\Http\Requests\User;

use App\Rules\IndonesianPhone;
use Illuminate\Foundation\Http\FormRequest;

class ProfilePhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['nullable', 'string', new IndonesianPhone],
        ];
    }
}
