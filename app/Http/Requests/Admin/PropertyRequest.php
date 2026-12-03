<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'user')->where('status', 'active'),
            ],
            'type' => ['required', 'string', Rule::in(['rumah', 'kios'])],
            'block' => ['nullable', 'string', 'max:20'],
            'number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('properties', 'number')
                    ->where('type', $this->input('type'))
                    ->where('block', $this->input('block'))
                    ->ignore($this->route('property')),
            ],
            'ownership_status' => ['required', 'string', Rule::in(['pemilik', 'penyewa'])],
            'occupancy_status' => ['sometimes', 'string', Rule::in(['occupied', 'empty'])],
            'empty_rate' => ['required_if:occupancy_status,empty', 'nullable', 'numeric', 'min:0', 'max:999999999999'],
            'status' => ['sometimes', 'required', 'string', Rule::in(['active', 'inactive'])],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Warga/pemilik wajib dipilih, termasuk untuk property kosong.',
            'user_id.exists' => 'Warga yang dipilih tidak valid atau tidak aktif.',
            'number.unique' => 'Property dengan kombinasi jenis, blok, dan nomor tersebut sudah terdaftar.',
            'occupancy_status.in' => 'Status hunian tidak valid.',
            'empty_rate.required_if' => 'Tarif rumah kosong wajib diisi.',
            'empty_rate.numeric' => 'Tarif rumah kosong harus berupa angka.',
            'empty_rate.min' => 'Tarif rumah kosong tidak boleh negatif.',
        ];
    }
}
