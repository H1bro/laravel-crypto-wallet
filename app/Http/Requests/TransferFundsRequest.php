<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferFundsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_wallet_id' => ['required', 'integer', 'min:1'],
            'to_wallet_id' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'integer', 'min:1'],
        ];
    }
}
