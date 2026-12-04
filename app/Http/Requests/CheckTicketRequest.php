<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['query' => ['required', 'string', 'min:3', 'max:30']];
    }

    public function attributes(): array
    {
        return ['query' => 'nomor tiket / plat nomor'];
    }
}
