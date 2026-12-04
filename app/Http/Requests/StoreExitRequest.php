<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_lost'     => $this->boolean('is_lost'),
            // buang pemisah ribuan jika input berformat "15.000"
            'amount_paid' => preg_replace('/[^\d]/', '', (string) $this->input('amount_paid')),
        ]);
    }

    public function rules(): array
    {
        return [
            'amount_paid' => ['required', 'integer', 'min:0'],
            'is_lost'     => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['amount_paid' => 'nominal bayar'];
    }
}
