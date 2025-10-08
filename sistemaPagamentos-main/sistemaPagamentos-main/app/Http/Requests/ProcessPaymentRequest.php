<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProcessPaymentRequest extends FormRequest
{
    public function authorize()
    {
        return true; // precisa ser true para aceitar a requisição
    }

    public function rules()
    {
        return [
            'amount' => 'required|numeric|min:0.01',
            'card_number' => 'required|string',
            'card_holder' => 'required|string',
        ];
    }
}
