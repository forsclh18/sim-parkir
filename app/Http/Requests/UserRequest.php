<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');

        return $target
            ? $this->user()->can('update', $target)
            : $this->user()->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    public function rules(): array
    {
        $target  = $this->route('user'); // null saat tambah baru
        // Role yang boleh diberikan dibatasi sesuai role pembuat (Admin hanya Petugas)
        $allowed = array_map(fn (Role $r) => $r->value, Role::manageableBy($this->user()->role));

        return [
            'name'      => ['required', 'string', 'max:100'],
            'email'     => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target)],
            'role'      => ['required', Rule::in($allowed)],
            'is_active' => ['boolean'],
            'password'  => [
                $target ? 'nullable' : 'required',
                'confirmed',
                Password::min(8)->letters()->numbers(),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama', 'email' => 'email', 'role' => 'role', 'password' => 'password'];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai (termasuk akun yang pernah dihapus).',
            'role.in'      => 'Anda tidak berhak memberikan role tersebut.',
        ];
    }
}
