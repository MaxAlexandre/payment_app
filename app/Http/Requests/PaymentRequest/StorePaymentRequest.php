<?php

namespace App\Http\Requests\PaymentRequest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'amount_local'   => ['required', 'numeric', 'min:0.01', 'max:9999999.99'],
            'currency_local' => ['required', 'string', 'size:3', 'alpha'],
            'description'    => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount_local.min'        => 'O valor deve ser maior que zero.',
            'currency_local.size'     => 'O código de moeda deve ter exatamente 3 caracteres (ex: BRL, USD).',
            'currency_local.alpha'    => 'O código de moeda deve conter apenas letras.',
        ];
    }
}
