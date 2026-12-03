<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ];
    }

    public function messages(): array
    {
        return [
            'from.required' => 'Periode awal wajib diisi.',
            'from.date' => 'Periode awal harus berupa tanggal yang valid.',
            'to.required' => 'Periode akhir wajib diisi.',
            'to.date' => 'Periode akhir harus berupa tanggal yang valid.',
            'to.after_or_equal' => 'Periode akhir tidak boleh lebih awal dari periode awal.',
        ];
    }
}
