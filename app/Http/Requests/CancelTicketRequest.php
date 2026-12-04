<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi di controller via Policy
    }

    public function rules(): array
    {
        return ['cancel_reason' => ['required', 'string', 'min:10', 'max:500']];
    }

    public function attributes(): array
    {
        return ['cancel_reason' => 'alasan pembatalan'];
    }
}
