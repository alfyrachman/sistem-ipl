<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Determine whether the submitted fund equals the record's current fund.
     * When an admin submits an edit without changing the fund, an inactive
     * legacy fund must remain valid so the record is not silently rewritten.
     */
    private function preservingCurrentFund(): bool
    {
        $transaction = $this->route('transaction');

        return $transaction !== null
            && (int) $this->input('fund_type_id') === (int) $transaction->fund_type_id;
    }

    public function rules(): array
    {
        $fundExists = Rule::exists('fund_types', 'id');

        if (! $this->preservingCurrentFund()) {
            $fundExists = $fundExists->where('status', 'active');
        }

        return [
            'type' => ['required', 'string', Rule::in(['income', 'expense'])],
            'fund_type_id' => ['required', 'integer', $fundExists],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transaction_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis transaksi wajib diisi.',
            'type.in' => 'Jenis transaksi tidak valid.',
            'fund_type_id.required' => 'Dana wajib diisi.',
            'fund_type_id.exists' => 'Dana yang dipilih tidak tersedia atau tidak aktif.',
            'amount.required' => 'Nominal wajib diisi.',
            'amount.numeric' => 'Nominal harus berupa angka.',
            'amount.min' => 'Nominal harus lebih besar dari 0.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date' => 'Tanggal transaksi tidak valid.',
            'description.max' => 'Keterangan maksimal 1000 karakter.',
        ];
    }
}
