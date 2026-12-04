<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParkingAreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage-master-data');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        $area = $this->route('parking_area');

        return [
            'area_name'    => ['required', 'string', 'max:100', Rule::unique('parking_areas', 'area_name')->ignore($area)],
            'max_capacity' => [
                'required', 'integer', 'min:1', 'max:100000',
                function (string $attribute, mixed $value, \Closure $fail) use ($area) {
                    if ($area && (int) $value < $area->occupied_spots) {
                        $fail("Kapasitas tidak boleh kurang dari slot yang sedang terisi ({$area->occupied_spots}).");
                    }
                },
            ],
            'is_active'    => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['area_name' => 'nama area', 'max_capacity' => 'kapasitas maksimal'];
    }

    public function messages(): array
    {
        return ['area_name.unique' => 'Nama area ini sudah dipakai (termasuk data yang pernah dihapus).'];
    }
}
