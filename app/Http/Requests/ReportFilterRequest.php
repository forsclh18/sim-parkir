<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view-reports');
    }

    public function rules(): array
    {
        return [
            'period'          => ['nullable', Rule::in(['daily', 'weekly', 'monthly', 'custom'])],
            'date'            => ['nullable', 'date'],
            'start_date'      => ['nullable', 'date'],
            'end_date'        => ['nullable', 'date', Rule::when($this->filled('start_date'), ['after_or_equal:start_date'])],
            'vehicle_type_id' => ['nullable', 'integer', 'exists:vehicle_types,id'],
            'user_id'         => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    public function attributes(): array
    {
        return ['end_date' => 'tanggal akhir', 'start_date' => 'tanggal awal', 'date' => 'tanggal'];
    }
}
