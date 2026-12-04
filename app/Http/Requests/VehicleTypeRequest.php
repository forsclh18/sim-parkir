<?php

namespace App\Http\Requests;

use App\Enums\FareType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VehicleTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-master-data');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code'      => strtoupper((string) $this->input('code')),
            'is_active' => $this->boolean('is_active'),
            // Tarif flat tidak memakai tarif jam berikutnya
            'hourly_fare' => $this->input('fare_type') === FareType::Flat->value ? 0 : $this->input('hourly_fare'),
        ]);
    }

    public function rules(): array
    {
        $type = $this->route('vehicle_type'); // null saat tambah baru

        return [
            'name'                 => ['required', 'string', 'max:50', Rule::unique('vehicle_types', 'name')->ignore($type)],
            'code'                 => ['required', 'alpha_num', 'max:5', Rule::unique('vehicle_types', 'code')->ignore($type)],
            'fare_type'            => ['required', Rule::enum(FareType::class)],
            'base_fare'            => ['required', 'integer', 'min:0', 'max:10000000'],
            'hourly_fare'          => ['required', 'integer', 'min:0', 'max:10000000'],
            'max_daily_fare'       => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'grace_period_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'lost_ticket_penalty'  => ['required', 'integer', 'min:0', 'max:100000000'],
            'is_active'            => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nama jenis kendaraan', 'code' => 'kode', 'fare_type' => 'skema tarif',
            'base_fare' => 'tarif awal', 'hourly_fare' => 'tarif jam berikutnya',
            'max_daily_fare' => 'tarif maksimal per hari', 'grace_period_minutes' => 'masa gratis',
            'lost_ticket_penalty' => 'denda tiket hilang',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Nama ini sudah dipakai (termasuk data yang pernah dihapus).',
            'code.unique' => 'Kode ini sudah dipakai (termasuk data yang pernah dihapus).',
        ];
    }
}
