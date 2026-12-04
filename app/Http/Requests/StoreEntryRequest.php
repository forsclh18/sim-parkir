<?php

namespace App\Http\Requests;

use App\Support\Plate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware role
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['license_plate' => Plate::normalize($this->input('license_plate'))]);
    }

    public function rules(): array
    {
        return [
            'license_plate'   => ['required', 'string', 'min:3', 'max:12', 'regex:/^[A-Z0-9]+$/'],
            'vehicle_type_id' => ['required', Rule::exists('vehicle_types', 'id')
                                    ->where('is_active', true)->whereNull('deleted_at')],
            // Opsional: jika kosong, sistem memilih area dengan slot kosong terbanyak.
            'parking_area_id' => ['nullable', Rule::exists('parking_areas', 'id')
                                    ->where('is_active', true)->whereNull('deleted_at')],
        ];
    }

    public function attributes(): array
    {
        return [
            'license_plate'   => 'plat nomor',
            'vehicle_type_id' => 'jenis kendaraan',
            'parking_area_id' => 'area parkir',
        ];
    }
}
